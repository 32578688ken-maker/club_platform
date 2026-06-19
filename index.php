<?php
// ============================================================
// 首頁 — 社群風格重設計
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();

// --- 社團分類 + emoji 圖示 ---
$categoryEmojis = [
    '學術性社團'     => '📚',
    '休閒聯誼性社團' => '🎲',
    '服務性社團'     => '🤝',
    '體能性社團'     => '⚽',
    '藝術性社團'     => '🎨',
    '音樂性社團'     => '🎵',
];

$categories = $db->query(
    'SELECT c.*, COUNT(cl.club_id) AS club_count 
     FROM club_categories c 
     LEFT JOIN clubs cl ON c.category_id = cl.category_id AND cl.is_active = 1
     GROUP BY c.category_id 
     ORDER BY c.category_name'
)->fetchAll();

// --- 已追蹤的社團 ---
$followedClubs = [];
if ($user) {
    $stmt = $db->prepare(
        'SELECT cl.club_id, cl.club_name
         FROM follows f 
         JOIN clubs cl ON f.club_id = cl.club_id 
         WHERE f.user_id = ? AND cl.is_active = 1
         ORDER BY f.created_at DESC'
    );
    $stmt->execute([$user['user_id']]);
    $followedClubs = $stmt->fetchAll();
}

// --- 校方公告（最新 4 則，行政人員發的）---
$officialPosts = $db->query(
    'SELECT p.*, cl.club_name, cl.club_id
     FROM posts p
     JOIN clubs cl ON p.club_id = cl.club_id
     JOIN users u ON p.author_id = u.user_id
     WHERE cl.is_active = 1 AND u.role >= 3
       AND (
           p.post_type = "announcement"
           OR (p.post_type = "event" AND EXISTS (
               SELECT 1 FROM events e WHERE e.post_id = p.post_id 
               AND e.approval_status = "approved" AND e.publish_date <= CURDATE()
           ))
       )
     ORDER BY p.created_at DESC
     LIMIT 3'
)->fetchAll();

// --- 動態牆標籤 ---
$feedTab = $_GET['feed'] ?? 'latest';
if (!in_array($feedTab, ['latest', 'following', 'official'])) $feedTab = 'latest';

$latestPosts = [];

if ($feedTab === 'latest') {
    $latestPosts = $db->query(
        'SELECT p.*, cl.club_name, cl.club_id,
                u.display_name, u.student_id,
                e.event_date, e.location
         FROM posts p
         JOIN clubs cl ON p.club_id = cl.club_id
         JOIN users u ON p.author_id = u.user_id
         LEFT JOIN events e ON p.post_id = e.post_id
         WHERE cl.is_active = 1
           AND (
               p.post_type = "announcement"
               OR (
                   p.post_type = "event"
                   AND e.approval_status = "approved"
                   AND e.publish_date <= CURDATE()
               )
           )
         ORDER BY p.created_at DESC
         LIMIT 15'
    )->fetchAll();

} elseif ($feedTab === 'following' && $user) {
    $stmt = $db->prepare(
        'SELECT p.*, cl.club_name, cl.club_id,
                u.display_name, u.student_id,
                e.event_date, e.location
         FROM posts p
         JOIN clubs cl ON p.club_id = cl.club_id
         JOIN users u ON p.author_id = u.user_id
         LEFT JOIN events e ON p.post_id = e.post_id
         JOIN follows f ON f.club_id = cl.club_id AND f.user_id = ?
         WHERE cl.is_active = 1
           AND (
               p.post_type = "announcement"
               OR (
                   p.post_type = "event"
                   AND e.approval_status = "approved"
                   AND e.publish_date <= CURDATE()
               )
           )
         ORDER BY p.created_at DESC
         LIMIT 15'
    );
    $stmt->execute([$user['user_id']]);
    $latestPosts = $stmt->fetchAll();

} elseif ($feedTab === 'official') {
    $latestPosts = $db->query(
        'SELECT p.*, cl.club_name, cl.club_id,
                u.display_name, u.student_id,
                e.event_date, e.location
         FROM posts p
         JOIN clubs cl ON p.club_id = cl.club_id
         JOIN users u ON p.author_id = u.user_id
         LEFT JOIN events e ON p.post_id = e.post_id
         WHERE cl.is_active = 1
           AND u.role >= 3
           AND (
               p.post_type = "announcement"
               OR (
                   p.post_type = "event"
                   AND e.approval_status = "approved"
                   AND e.publish_date <= CURDATE()
               )
           )
         ORDER BY p.created_at DESC
         LIMIT 15'
    )->fetchAll();
}

// --- 頁面渲染 ---
$pageTitle = '首頁';
$breadcrumbs = [];
require_once __DIR__ . '/includes/header.php';
?>

<!-- ===== 社團分類 + 搜尋 ===== -->
<section class="cat-section">
    <div class="cat-header-row">
        <h3 class="cat-section-title">社團類別</h3>
        <div class="club-search-box">
            <input type="text" id="club-search" class="form-input" placeholder="🔍 搜尋社團名稱..." autocomplete="off">
            <div id="search-results" class="search-dropdown"></div>
        </div>
    </div>
    <div class="cat-icons">
        <?php foreach ($categories as $cat): ?>
            <a href="<?= BASE_URL ?>/categories.php?id=<?= $cat['category_id'] ?>" class="cat-icon-item">
                <div class="cat-icon-circle">
                    <?= $categoryEmojis[$cat['category_name']] ?? '📌' ?>
                </div>
                <span class="cat-icon-label"><?= htmlspecialchars($cat['category_name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===== 校方公告（醒目橫幅）===== -->
<?php if (!empty($officialPosts)): ?>
<section class="official-section">
    <div class="official-header">
        <h3 class="official-title">📢 校方公告</h3>
        <?php if (currentRole() >= ROLE_ADMIN): ?>
            <span style="font-size: 0.78rem; color: var(--color-text-hint);">行政人員可透過社團頁面發佈公告</span>
        <?php endif; ?>
    </div>
    <div class="official-cards">
        <?php foreach ($officialPosts as $op): ?>
            <div class="official-card">
                <div class="official-card-icon">📌</div>
                <div class="official-card-body">
                    <h4 class="official-card-title"><?= htmlspecialchars($op['title']) ?></h4>
                    <p class="official-card-text">
                        <?= htmlspecialchars(mb_substr($op['content'], 0, 80)) ?>
                        <?= mb_strlen($op['content']) > 80 ? '...' : '' ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===== 本週熱門社團 TOP 3 ===== -->
<?php
$weeklyHot = $db->query(
    'SELECT cl.club_id, cl.club_name, COUNT(av.id) AS view_count
     FROM clubs cl
     LEFT JOIN analytics_views av ON av.target_type = "club" AND av.target_id = cl.club_id
         AND av.viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     WHERE cl.is_active = 1
     GROUP BY cl.club_id
     HAVING view_count > 0
     ORDER BY view_count DESC
     LIMIT 3'
)->fetchAll();
?>
<?php if (!empty($weeklyHot)): ?>
<section class="hot-section">
    <h3 class="cat-section-title">🔥 本週熱門</h3>
    <div class="hot-clubs-row">
        <?php foreach ($weeklyHot as $i => $hot): ?>
            <a href="<?= BASE_URL ?>/club.php?id=<?= $hot['club_id'] ?>" class="hot-club-card">
                <span class="hot-club-rank"><?= $i + 1 ?></span>
                <div class="hot-club-avatar"><?= mb_substr($hot['club_name'], 0, 1) ?></div>
                <div class="hot-club-info">
                    <span class="hot-club-name"><?= htmlspecialchars($hot['club_name']) ?></span>
                    <span class="hot-club-views">👁 <?= number_format($hot['view_count']) ?> 次瀏覽</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===== 已追蹤社團（橫列）===== -->
<?php if (!empty($followedClubs)): ?>
<section class="followed-bar">
    <h3 class="followed-title">追蹤中</h3>
    <div class="followed-list">
        <?php foreach ($followedClubs as $club): ?>
            <a href="<?= BASE_URL ?>/club.php?id=<?= $club['club_id'] ?>" class="followed-item">
                <div class="followed-avatar">
                    <?= mb_substr($club['club_name'], 0, 1) ?>
                </div>
                <span class="followed-name"><?= htmlspecialchars($club['club_name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===== 動態牆 ===== -->
<section class="feed-section">
    <!-- 標籤切換（全寬）-->
    <div class="feed-tabs-bar">
        <a href="<?= BASE_URL ?>/?feed=latest" class="feed-tab <?= $feedTab === 'latest' ? 'active' : '' ?>">
            全部動態
        </a>
        <?php if ($user): ?>
            <a href="<?= BASE_URL ?>/?feed=following" class="feed-tab <?= $feedTab === 'following' ? 'active' : '' ?>">
                我的追蹤
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/?feed=official" class="feed-tab <?= $feedTab === 'official' ? 'active' : '' ?>">
            校方公告
        </a>
    </div>

    <!-- 貼文列表 -->
    <div class="feed-list">
        <?php if (empty($latestPosts)): ?>
            <div class="feed-empty">
                <?php if ($feedTab === 'following'): ?>
                    <span class="feed-empty-icon">👀</span>
                    <p>你追蹤的社團目前沒有新動態</p>
                    <a href="<?= BASE_URL ?>/categories.php" class="btn btn-outline btn-sm" style="margin-top: 0.75rem;">探索社團</a>
                <?php elseif ($feedTab === 'official'): ?>
                    <span class="feed-empty-icon">📋</span>
                    <p>目前沒有校方公告</p>
                <?php else: ?>
                    <span class="feed-empty-icon">🌱</span>
                    <p>目前還沒有任何貼文</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($latestPosts as $post): ?>
                <article class="post-card card card-compact">
                    <div class="post-header">
                        <a href="<?= BASE_URL ?>/club.php?id=<?= $post['club_id'] ?>" class="post-club-avatar">
                            <?= mb_substr($post['club_name'], 0, 1) ?>
                        </a>
                        <div class="post-meta">
                            <a href="<?= BASE_URL ?>/club.php?id=<?= $post['club_id'] ?>" class="post-club-name">
                                <?= htmlspecialchars($post['club_name']) ?>
                            </a>
                            <span class="post-time">
                                <?= date('n/j H:i', strtotime($post['created_at'])) ?>
                                <?php if ($post['post_type'] === 'event'): ?>
                                    <span class="post-badge post-badge-event">活動</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <h3 class="post-title"><?= htmlspecialchars($post['title']) ?></h3>
                    <p class="post-excerpt">
                        <?= htmlspecialchars(mb_substr($post['content'], 0, 150)) ?>
                        <?= mb_strlen($post['content']) > 150 ? '...' : '' ?>
                    </p>

                    <?php if ($post['post_type'] === 'event' && $post['event_date']): ?>
                        <div class="post-event-info">
                            <span>📅 <?= date('n/j (D) H:i', strtotime($post['event_date'])) ?></span>
                            <?php if ($post['location']): ?>
                                <span>📍 <?= htmlspecialchars($post['location']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<script>
(function() {
    var searchInput = document.getElementById('club-search');
    var resultsDiv = document.getElementById('search-results');
    var timer = null;

    if (!searchInput) return;

    searchInput.addEventListener('input', function() {
        var q = this.value.trim();
        if (timer) clearTimeout(timer);
        if (q.length < 1) {
            resultsDiv.style.display = 'none';
            resultsDiv.innerHTML = '';
            return;
        }
        // 延遲 200ms 才搜尋，避免每個字都發請求
        timer = setTimeout(function() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '<?= BASE_URL ?>/search_clubs.php?q=' + encodeURIComponent(q));
            xhr.onload = function() {
                if (xhr.status === 200) {
                    var clubs = JSON.parse(xhr.responseText);
                    if (clubs.length === 0) {
                        resultsDiv.innerHTML = '<div class="search-item search-empty">找不到符合的社團</div>';
                    } else {
                        var html = '';
                        for (var i = 0; i < clubs.length; i++) {
                            html += '<a href="<?= BASE_URL ?>/club.php?id=' + clubs[i].club_id + '" class="search-item">'
                                + '<span class="search-item-name">' + clubs[i].club_name + '</span>'
                                + '<span class="search-item-cat">' + clubs[i].category_name + '</span>'
                                + '</a>';
                        }
                        resultsDiv.innerHTML = html;
                    }
                    resultsDiv.style.display = 'block';
                }
            };
            xhr.send();
        }, 200);
    });

    // 點擊外部關閉搜尋結果
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
