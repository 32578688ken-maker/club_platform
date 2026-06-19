<?php
// ============================================================
// 數據統計儀表板（課指組 / 管理者）
// admin/analytics.php
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
requireRole(ROLE_ADMIN);

$db = getDB();

// --- 本週熱門社團（瀏覽量 TOP 10）---
$hotClubs = $db->query(
    'SELECT cl.club_id, cl.club_name, cat.category_name,
            COUNT(av.id) AS view_count,
            (SELECT COUNT(*) FROM likes l 
             JOIN posts p ON l.target_id = p.post_id AND l.target_type = "post"
             WHERE p.club_id = cl.club_id) AS total_likes,
            COALESCE(AVG(r.score), 0) AS avg_rating,
            (SELECT COUNT(*) FROM club_members cm 
             WHERE cm.club_id = cl.club_id AND cm.status = "approved") AS member_count
     FROM clubs cl
     JOIN club_categories cat ON cl.category_id = cat.category_id
     LEFT JOIN analytics_views av ON av.target_type = "club" AND av.target_id = cl.club_id
         AND av.viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     LEFT JOIN ratings r ON r.club_id = cl.club_id
     WHERE cl.is_active = 1
     GROUP BY cl.club_id
     ORDER BY view_count DESC
     LIMIT 10'
)->fetchAll();

// --- 整體統計 ---
$totalUsers = $db->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
$totalClubs = $db->query('SELECT COUNT(*) FROM clubs WHERE is_active = 1')->fetchColumn();
$totalPosts = $db->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$totalEvents = $db->query('SELECT COUNT(*) FROM events')->fetchColumn();
$weeklyViews = $db->query(
    'SELECT COUNT(*) FROM analytics_views WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'
)->fetchColumn();
$totalLikes = $db->query('SELECT COUNT(*) FROM likes')->fetchColumn();

// --- 各分類社團數 ---
$categoryStats = $db->query(
    'SELECT cat.category_name, COUNT(cl.club_id) AS cnt
     FROM club_categories cat
     LEFT JOIN clubs cl ON cat.category_id = cl.category_id AND cl.is_active = 1
     GROUP BY cat.category_id
     ORDER BY cnt DESC'
)->fetchAll();

// --- 最近 7 天每日瀏覽量 ---
$dailyViews = $db->query(
    'SELECT DATE(viewed_at) AS day, COUNT(*) AS cnt
     FROM analytics_views
     WHERE viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY DATE(viewed_at)
     ORDER BY day'
)->fetchAll();

// --- 處理匯出 ---
if (isset($_GET['export']) && $_GET['export'] === 'clubs') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=club_analytics_' . date('Ymd') . '.csv');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM

    $fp = fopen('php://output', 'w');
    fputcsv($fp, ['排名', '社團名稱', '分類', '本週瀏覽量', '總按讚數', '平均評分', '成員數']);
    foreach ($hotClubs as $i => $club) {
        fputcsv($fp, [
            $i + 1,
            $club['club_name'],
            $club['category_name'],
            $club['view_count'],
            $club['total_likes'],
            number_format($club['avg_rating'], 1),
            $club['member_count'],
        ]);
    }
    fclose($fp);
    exit;
}

// --- 頁面渲染 ---
$pageTitle = '數據統計';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['後台管理', ''],
    ['數據統計', ''],
];
require_once __DIR__ . '/../includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
    <h1 class="page-title" style="margin-bottom: 0;">數據統計儀表板</h1>
    <a href="?export=clubs" class="btn btn-outline btn-sm">📥 匯出 CSV</a>
</div>

<!-- 統計概覽 -->
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($totalUsers) ?></span>
        <span class="stat-card-label">總使用者數</span>
    </div>
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($totalClubs) ?></span>
        <span class="stat-card-label">社團數</span>
    </div>
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($totalPosts) ?></span>
        <span class="stat-card-label">總貼文數</span>
    </div>
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($totalEvents) ?></span>
        <span class="stat-card-label">活動數</span>
    </div>
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($weeklyViews) ?></span>
        <span class="stat-card-label">本週瀏覽量</span>
    </div>
    <div class="stat-card">
        <span class="stat-card-num"><?= number_format($totalLikes) ?></span>
        <span class="stat-card-label">總按讚數</span>
    </div>
</div>

<!-- 本週熱門社團 -->
<section style="margin-bottom: 2rem;">
    <h2 class="section-title">🔥 本週熱門社團 TOP 10</h2>
    <?php if (empty($hotClubs)): ?>
        <div class="card" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">本週尚無瀏覽資料。</p>
        </div>
    <?php else: ?>
        <?php foreach ($hotClubs as $i => $club): ?>
            <div class="card card-compact" style="margin-bottom: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <span class="hot-rank"><?= $i + 1 ?></span>
                    <div style="flex: 1; min-width: 150px;">
                        <a href="<?= BASE_URL ?>/club.php?id=<?= $club['club_id'] ?>" style="font-weight: 600; font-size: 0.95rem;">
                            <?= htmlspecialchars($club['club_name']) ?>
                        </a>
                        <span style="font-size: 0.78rem; color: var(--color-text-hint); margin-left: 0.5rem;">
                            <?= htmlspecialchars($club['category_name']) ?>
                        </span>
                    </div>
                    <div class="hot-stats">
                        <span>👁 <?= number_format($club['view_count']) ?></span>
                        <span>❤️ <?= number_format($club['total_likes']) ?></span>
                        <span>⭐ <?= number_format($club['avg_rating'], 1) ?></span>
                        <span>👥 <?= $club['member_count'] ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 各分類社團數 -->
<section style="margin-bottom: 2rem;">
    <h2 class="section-title">各分類社團數</h2>
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));">
        <?php foreach ($categoryStats as $cs): ?>
            <div class="stat-card">
                <span class="stat-card-num"><?= $cs['cnt'] ?></span>
                <span class="stat-card-label"><?= htmlspecialchars($cs['category_name']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 每日瀏覽量趨勢 -->
<section style="margin-bottom: 2rem;">
    <h2 class="section-title">近 7 日瀏覽量趨勢</h2>
    <div class="card">
        <div class="chart-bars">
            <?php
            $maxViews = max(array_column($dailyViews, 'cnt') ?: [1]);
            foreach ($dailyViews as $dv):
                $pct = ($dv['cnt'] / $maxViews) * 100;
                $dayLabel = date('n/j', strtotime($dv['day']));
            ?>
                <div class="chart-bar-col">
                    <span class="chart-bar-val"><?= $dv['cnt'] ?></span>
                    <div class="chart-bar" style="height: <?= max($pct, 5) ?>%;"></div>
                    <span class="chart-bar-label"><?= $dayLabel ?></span>
                </div>
            <?php endforeach; ?>
            <?php if (empty($dailyViews)): ?>
                <p style="color: var(--color-text-hint); text-align: center; width: 100%; padding: 2rem;">尚無瀏覽資料</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
