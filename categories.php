<?php
// ============================================================
// 社團分類頁面
// categories.php         → 顯示所有分類
// categories.php?id=1    → 顯示該分類下的社團
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($categoryId > 0) {
    // --- 顯示特定分類下的社團 ---
    $stmt = $db->prepare('SELECT * FROM club_categories WHERE category_id = ?');
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch();

    if (!$category) {
        http_response_code(404);
        die('找不到此分類。');
    }

    // 取得該分類的社團
    $stmt = $db->prepare(
        'SELECT cl.*, 
                COALESCE(AVG(r.score), 0) AS avg_rating,
                COUNT(DISTINCT r.rating_id) AS rating_count,
                COUNT(DISTINCT m.member_id) AS member_count
         FROM clubs cl
         LEFT JOIN ratings r ON cl.club_id = r.club_id
         LEFT JOIN club_members m ON cl.club_id = m.club_id AND m.status = "approved"
         WHERE cl.category_id = ? AND cl.is_active = 1
         GROUP BY cl.club_id
         ORDER BY cl.club_name'
    );
    $stmt->execute([$categoryId]);
    $clubs = $stmt->fetchAll();

    $pageTitle = $category['category_name'] . ' 社團';
    $breadcrumbs = [
        ['首頁', BASE_URL . '/'],
        ['社團分類', BASE_URL . '/categories.php'],
        [$category['category_name'], ''],
    ];

} else {
    // --- 顯示所有分類 ---
    $categories = $db->query(
        'SELECT c.*, COUNT(cl.club_id) AS club_count 
         FROM club_categories c 
         LEFT JOIN clubs cl ON c.category_id = cl.category_id AND cl.is_active = 1
         GROUP BY c.category_id 
         ORDER BY c.category_name'
    )->fetchAll();

    $pageTitle = '社團分類';
    $breadcrumbs = [
        ['首頁', BASE_URL . '/'],
        ['社團分類', ''],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($categoryId > 0): ?>
    <!-- 特定分類的社團列表 -->
    <h2 class="page-title"><?= htmlspecialchars($category['category_name']) ?> 社團</h2>

    <?php if (empty($clubs)): ?>
        <div class="card" style="text-align: center; padding: 3rem;">
            <p style="color: var(--color-text-secondary);">此分類目前沒有社團。</p>
        </div>
    <?php else: ?>
        <div class="club-grid">
            <?php foreach ($clubs as $club): ?>
                <a href="<?= BASE_URL ?>/club.php?id=<?= $club['club_id'] ?>" class="club-card card card-compact">
                    <div class="club-card-avatar">
                        <?= mb_substr($club['club_name'], 0, 1) ?>
                    </div>
                    <div class="club-card-info">
                        <h3 class="club-card-name"><?= htmlspecialchars($club['club_name']) ?></h3>
                        <p class="club-card-desc">
                            <?= htmlspecialchars(mb_substr($club['description'] ?? '', 0, 60)) ?>
                            <?= mb_strlen($club['description'] ?? '') > 60 ? '...' : '' ?>
                        </p>
                        <div class="club-card-stats">
                            <?php if ($club['avg_rating'] > 0): ?>
                                <span class="club-card-rating">
                                    ⭐ <?= number_format($club['avg_rating'], 1) ?>
                                    <span class="club-card-rating-count">(<?= $club['rating_count'] ?>)</span>
                                </span>
                            <?php endif; ?>
                            <span class="club-card-members"><?= $club['member_count'] ?> 位成員</span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- 所有分類總覽 -->
    <h2 class="page-title">社團分類</h2>
    <div class="category-grid">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= BASE_URL ?>/categories.php?id=<?= $cat['category_id'] ?>" class="category-card card card-compact">
                <h3 class="category-card-name"><?= htmlspecialchars($cat['category_name']) ?></h3>
                <p class="category-card-count"><?= $cat['club_count'] ?> 個社團</p>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
