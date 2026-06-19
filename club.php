<?php
// ============================================================
// 社團資訊頁面（動態）
// club.php?id=1 → 顯示 club_id=1 的社團
// 
// 這一個檔案處理「所有」社團的頁面！
// 不需要為每個社團建立獨立的 PHP 檔案。
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();
$clubId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// --- 取得社團資料 ---
$stmt = $db->prepare(
    'SELECT cl.*, cat.category_name,
            COALESCE(AVG(r.score), 0) AS avg_rating,
            COUNT(DISTINCT r.rating_id) AS rating_count
     FROM clubs cl
     JOIN club_categories cat ON cl.category_id = cat.category_id
     LEFT JOIN ratings r ON cl.club_id = r.club_id
     WHERE cl.club_id = ? AND cl.is_active = 1
     GROUP BY cl.club_id'
);
$stmt->execute([$clubId]);
$club = $stmt->fetch();

if (!$club) {
    http_response_code(404);
    die('找不到此社團。');
}

// --- 取得社團幹部 ---
$officers = $db->prepare(
    'SELECT o.position, u.display_name, u.student_id
     FROM club_officers o
     JOIN users u ON o.user_id = u.user_id
     WHERE o.club_id = ?
     ORDER BY o.assigned_at'
);
$officers->execute([$clubId]);
$officers = $officers->fetchAll();

// --- 取得社團貼文 ---
// 包含：1. 本社團發的貼文  2. 本社團是聯合主辦方的活動
$posts = $db->prepare(
    'SELECT DISTINCT p.*, u.display_name, u.student_id,
            e.event_date, e.location
     FROM posts p
     JOIN users u ON p.author_id = u.user_id
     LEFT JOIN events e ON p.post_id = e.post_id
     LEFT JOIN event_co_hosts ech ON e.event_id = ech.event_id
     WHERE (
           p.club_id = ?
           OR (ech.club_id = ? AND ech.is_confirmed = TRUE)
       )
       AND (
           p.post_type = "announcement"
           OR (
               p.post_type = "event"
               AND e.approval_status = "approved"
               AND e.publish_date <= CURDATE()
           )
       )
     ORDER BY p.is_pinned DESC, p.created_at DESC
     LIMIT 20'
);
$posts->execute([$clubId, $clubId]);
$posts = $posts->fetchAll();

// --- 取得留言板留言 ---
$comments = $db->prepare(
    'SELECT c.*, u.display_name, u.student_id
     FROM comments c
     JOIN users u ON c.user_id = u.user_id
     WHERE c.club_id = ?
     ORDER BY c.created_at DESC
     LIMIT 30'
);
$comments->execute([$clubId]);
$comments = $comments->fetchAll();

// --- 檢查目前使用者的狀態 ---
$isFollowing = false;
$memberStatus = null;
$userRating = null;
$isOfficer = false;

if ($user) {
    // 是否已追蹤
    $stmt = $db->prepare('SELECT COUNT(*) FROM follows WHERE user_id = ? AND club_id = ?');
    $stmt->execute([$user['user_id'], $clubId]);
    $isFollowing = $stmt->fetchColumn() > 0;

    // 成員狀態
    $stmt = $db->prepare('SELECT status FROM club_members WHERE user_id = ? AND club_id = ?');
    $stmt->execute([$user['user_id'], $clubId]);
    $memberStatus = $stmt->fetchColumn();

    // 是否已評分
    $stmt = $db->prepare('SELECT score FROM ratings WHERE user_id = ? AND club_id = ?');
    $stmt->execute([$user['user_id'], $clubId]);
    $userRating = $stmt->fetchColumn();

    // 是否為幹部
    $isOfficer = isOfficerOf($clubId);
}

// --- 處理 POST 操作 ---
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && verifyCsrf()) {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'follow':
            if (!$isFollowing) {
                $stmt = $db->prepare('INSERT INTO follows (user_id, club_id) VALUES (?, ?)');
                $stmt->execute([$user['user_id'], $clubId]);
                $isFollowing = true;
                $message = '已追蹤此社團！';
                $messageType = 'success';
            }
            break;

        case 'unfollow':
            $stmt = $db->prepare('DELETE FROM follows WHERE user_id = ? AND club_id = ?');
            $stmt->execute([$user['user_id'], $clubId]);
            $isFollowing = false;
            $message = '已取消追蹤。';
            $messageType = 'success';
            break;

        case 'join':
            if (!$memberStatus) {
                $stmt = $db->prepare(
                    'INSERT INTO club_members (user_id, club_id, status) VALUES (?, ?, "pending")'
                );
                $stmt->execute([$user['user_id'], $clubId]);
                $memberStatus = 'pending';
                $message = '已送出加入申請，請等待幹部審核。';
                $messageType = 'success';
            }
            break;

        case 'leave':
            // 幹部不能直接退出，需先卸任
            if ($isOfficer) {
                $message = '您目前是此社團的幹部，請先由社長移除幹部職位後再退出。';
                $messageType = 'danger';
            } elseif ($memberStatus === 'approved') {
                $stmt = $db->prepare(
                    'DELETE FROM club_members WHERE user_id = ? AND club_id = ?'
                );
                $stmt->execute([$user['user_id'], $clubId]);
                $memberStatus = null;
                $message = '已退出此社團。';
                $messageType = 'success';
            }
            break;

        case 'comment':
            $content = trim($_POST['content'] ?? '');
            if (!empty($content)) {
                $stmt = $db->prepare(
                    'INSERT INTO comments (club_id, user_id, content) VALUES (?, ?, ?)'
                );
                $stmt->execute([$clubId, $user['user_id'], $content]);
                $message = '留言成功！';
                $messageType = 'success';
                // 重新載入留言
                header('Location: ' . BASE_URL . '/club.php?id=' . $clubId . '#comments');
                exit;
            }
            break;

        case 'rate':
            $score = (int)($_POST['score'] ?? 0);
            $review = trim($_POST['review'] ?? '');
            if ($score >= 1 && $score <= 5 && $memberStatus === 'approved') {
                if ($userRating) {
                    $stmt = $db->prepare(
                        'UPDATE ratings SET score = ?, review = ?, updated_at = NOW() WHERE user_id = ? AND club_id = ?'
                    );
                    $stmt->execute([$score, $review ?: null, $user['user_id'], $clubId]);
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO ratings (user_id, club_id, score, review) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$user['user_id'], $clubId, $score, $review ?: null]);
                }
                $userRating = $score;
                $message = '評分成功！';
                $messageType = 'success';
                // 重新取得平均分
                $stmt = $db->prepare(
                    'SELECT COALESCE(AVG(score), 0) AS avg_rating, COUNT(*) AS rating_count
                     FROM ratings WHERE club_id = ?'
                );
                $stmt->execute([$clubId]);
                $ratingData = $stmt->fetch();
                $club['avg_rating'] = $ratingData['avg_rating'];
                $club['rating_count'] = $ratingData['rating_count'];
            }
            break;
    }
}

// --- 成員數量 ---
$stmt = $db->prepare(
    'SELECT COUNT(*) FROM club_members WHERE club_id = ? AND status = "approved"'
);
$stmt->execute([$clubId]);
$memberCount = $stmt->fetchColumn();

// --- 頁面渲染 ---
$pageTitle = $club['club_name'];
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['社團分類', BASE_URL . '/categories.php'],
    [$club['category_name'], BASE_URL . '/categories.php?id=' . $club['category_id']],
    [$club['club_name'], ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- 社團標頭 -->
<div class="club-header">
    <div class="club-header-avatar">
        <?= mb_substr($club['club_name'], 0, 1) ?>
    </div>
    <div class="club-header-info">
        <h1 class="club-header-name"><?= htmlspecialchars($club['club_name']) ?></h1>
        <div class="club-header-meta">
            <span class="club-header-category"><?= htmlspecialchars($club['category_name']) ?></span>
            <span><?= $memberCount ?> 位成員</span>
            <?php if ($club['avg_rating'] > 0): ?>
                <span>⭐ <?= number_format($club['avg_rating'], 1) ?> (<?= $club['rating_count'] ?> 則評分)</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="club-header-actions">
        <?php if ($user): ?>
            <!-- 追蹤按鈕 -->
            <form method="POST" style="display: inline;"
                  data-confirm="<?= $isFollowing ? '確定要取消追蹤此社團嗎？' : '確定要追蹤此社團嗎？' ?>">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>">
                <button type="submit" class="btn <?= $isFollowing ? 'btn-outline' : 'btn-primary' ?> btn-sm">
                    <?= $isFollowing ? '已追蹤' : '追蹤' ?>
                </button>
            </form>
            <!-- 加入按鈕 -->
            <?php if (!$memberStatus && !$isOfficer): ?>
                <form method="POST" style="display: inline;"
                      data-confirm="確定要申請加入此社團嗎？提交後需等待幹部審核。">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="join">
                    <button type="submit" class="btn btn-primary btn-sm">申請加入</button>
                </form>
            <?php elseif ($memberStatus === 'pending'): ?>
                <span class="btn btn-outline btn-sm" style="cursor: default;">審核中</span>
            <?php elseif ($memberStatus === 'approved'): ?>
                <?php if (!$isOfficer): ?>
                    <form method="POST" style="display: inline;"
                          data-confirm="確定要退出此社團嗎？退出後需重新申請加入。">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="leave">
                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--color-success);">
                            已加入 ✕
                        </button>
                    </form>
                <?php else: ?>
                    <span class="btn btn-outline btn-sm" style="cursor: default; color: var(--color-success);">已加入（幹部）</span>
                <?php endif; ?>
            <?php endif; ?>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary btn-sm">登入以互動</a>
        <?php endif; ?>
        <?php if ($isOfficer || currentRole() >= ROLE_ADMIN): ?>
            <a href="<?= BASE_URL ?>/manage_club.php?id=<?= $clubId ?>" class="btn btn-outline btn-sm">
                ⚙ 社團管理
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- 社團介紹 -->
<?php if ($club['description']): ?>
<section class="club-section">
    <h2 class="section-title">社團介紹</h2>
    <div class="card card-compact">
        <p style="white-space: pre-line;"><?= htmlspecialchars($club['description']) ?></p>
    </div>
</section>
<?php endif; ?>

<!-- 社團幹部 -->
<?php if (!empty($officers)): ?>
<section class="club-section">
    <h2 class="section-title">社團幹部</h2>
    <div class="card card-compact">
        <div class="officer-list">
            <?php foreach ($officers as $officer): ?>
                <div class="officer-item">
                    <span class="officer-position"><?= htmlspecialchars($officer['position']) ?></span>
                    <span class="officer-name">
                        <?= htmlspecialchars($officer['display_name'] ?: $officer['student_id']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 最新貼文 -->
<section class="club-section">
    <div class="section-header">
        <h2 class="section-title">最新公告</h2>
        <?php if ($isOfficer || currentRole() >= ROLE_ADMIN): ?>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= BASE_URL ?>/create_event.php?club_id=<?= $clubId ?>" class="btn btn-primary btn-sm">
                    活動申請
                </a>
                <a href="<?= BASE_URL ?>/create_merit.php?club_id=<?= $clubId ?>" class="btn btn-outline btn-sm">
                    獎懲申請
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($posts)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">目前沒有公告。</p>
        </div>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <?php
            // 取得此活動的所有主辦方（含主辦 + 聯合主辦）
            $eventHosts = [];
            if ($post['post_type'] === 'event') {
                // 主辦方
                $hStmt = $db->prepare('SELECT club_name FROM clubs WHERE club_id = ?');
                $hStmt->execute([$post['club_id']]);
                $mainClub = $hStmt->fetchColumn();
                $eventHosts[] = $mainClub;

                // 聯合主辦方
                $hStmt = $db->prepare(
                    'SELECT cl.club_name FROM event_co_hosts ech
                     JOIN clubs cl ON ech.club_id = cl.club_id
                     JOIN events e ON ech.event_id = e.event_id
                     WHERE e.post_id = ? AND ech.is_confirmed = TRUE'
                );
                $hStmt->execute([$post['post_id']]);
                while ($coName = $hStmt->fetchColumn()) {
                    $eventHosts[] = $coName;
                }
            }
            ?>
            <article class="post-card card card-compact">
                <div class="post-header">
                    <div class="post-meta">
                        <span class="post-author">
                            <?= htmlspecialchars($post['display_name'] ?: $post['student_id']) ?>
                        </span>
                        <span class="post-time">
                            <?= date('Y/n/j H:i', strtotime($post['created_at'])) ?>
                            <?php if ($post['is_pinned']): ?>
                                <span class="post-badge post-badge-pin">置頂</span>
                            <?php endif; ?>
                            <?php if ($post['post_type'] === 'event'): ?>
                                <span class="post-badge post-badge-event">活動</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <?php if (count($eventHosts) > 1): ?>
                    <p class="post-co-hosts">
                        🤝 <?= htmlspecialchars(implode(' × ', $eventHosts)) ?> 聯合舉辦
                    </p>
                <?php endif; ?>

                <h3 class="post-title"><?= htmlspecialchars($post['title']) ?></h3>
                <p class="post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></p>

                <?php if ($post['post_type'] === 'event' && $post['event_date']): ?>
                    <div class="post-event-info">
                        <span>📅 <?= date('Y/n/j (D) H:i', strtotime($post['event_date'])) ?></span>
                        <?php if ($post['location']): ?>
                            <span>📍 <?= htmlspecialchars($post['location']) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- 按讚 + 留言按鈕列 -->
                <?php
                // 取得按讚數和目前使用者是否已按讚
                $likeCount = $db->prepare('SELECT COUNT(*) FROM likes WHERE target_type = "post" AND target_id = ?');
                $likeCount->execute([$post['post_id']]);
                $likeCount = (int)$likeCount->fetchColumn();

                $userLiked = false;
                if ($user) {
                    $chk = $db->prepare('SELECT COUNT(*) FROM likes WHERE user_id = ? AND target_type = "post" AND target_id = ?');
                    $chk->execute([$user['user_id'], $post['post_id']]);
                    $userLiked = $chk->fetchColumn() > 0;
                }

                // 取得留言數
                $commentCount = $db->prepare('SELECT COUNT(*) FROM post_comments WHERE post_id = ?');
                $commentCount->execute([$post['post_id']]);
                $commentCount = (int)$commentCount->fetchColumn();
                ?>
                <div class="post-actions">
                    <button class="post-action-btn <?= $userLiked ? 'liked' : '' ?>"
                            onclick="toggleLike(this, <?= $post['post_id'] ?>)"
                            <?= !$user ? 'disabled title="請先登入"' : '' ?>>
                        <span class="like-icon"><?= $userLiked ? '❤️' : '🤍' ?></span>
                        <span class="like-count"><?= $likeCount ?></span>
                    </button>
                    <button class="post-action-btn"
                            onclick="toggleComments(<?= $post['post_id'] ?>)">
                        💬 <span id="comment-count-<?= $post['post_id'] ?>"><?= $commentCount ?></span>
                    </button>
                </div>

                <!-- 留言區（預設收合）-->
                <div class="post-comments-section" id="comments-section-<?= $post['post_id'] ?>" style="display: none;">
                    <div class="post-comments-list" id="comments-list-<?= $post['post_id'] ?>">
                        <p style="color: var(--color-text-hint); font-size: 0.82rem; text-align: center; padding: 0.5rem;">載入中...</p>
                    </div>
                    <?php if ($user): ?>
                    <div class="post-comment-form">
                        <input type="text" class="form-input" id="comment-input-<?= $post['post_id'] ?>"
                               placeholder="留下你的想法..." style="flex: 1; margin: 0; font-size: 0.85rem;">
                        <button class="btn btn-primary btn-sm"
                                onclick="submitComment(<?= $post['post_id'] ?>)">送出</button>
                    </div>
                    <?php else: ?>
                    <p style="font-size: 0.82rem; color: var(--color-text-hint); text-align: center; padding: 0.5rem;">
                        <a href="<?= BASE_URL ?>/login.php">登入</a>後即可留言
                    </p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 評分與評論 -->
<section class="club-section" id="ratings">
    <h2 class="section-title">社團評分與評論</h2>

    <!-- 評分表單（已加入的成員）-->
    <?php if ($user && $memberStatus === 'approved'): ?>
    <div class="card card-compact" style="margin-bottom: 1rem;">
        <form method="POST" class="rating-form" data-confirm="確定要送出評分嗎？">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="rate">
            <div style="text-align: center; margin-bottom: 0.75rem;">
                <p style="font-size: 0.85rem; color: var(--color-text-secondary); margin-bottom: 0.5rem;">
                    <?= $userRating ? '你目前的評分：' . $userRating . ' 星' : '為此社團評分' ?>
                </p>
                <div class="rating-stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="score" value="<?= $i ?>" id="star<?= $i ?>"
                               <?= $userRating == $i ? 'checked' : '' ?> required>
                        <label for="star<?= $i ?>" title="<?= $i ?> 星">★</label>
                    <?php endfor; ?>
                </div>
            </div>
            <textarea name="review" class="form-input" rows="3"
                      placeholder="分享你對這個社團的心得、體驗或建議（選填）"
                      style="resize: vertical; margin-bottom: 0.5rem;"><?php
                // 取得使用者之前的評論
                $prevReview = $db->prepare('SELECT review FROM ratings WHERE user_id = ? AND club_id = ?');
                $prevReview->execute([$user['user_id'], $clubId]);
                echo htmlspecialchars($prevReview->fetchColumn() ?: '');
            ?></textarea>
            <div style="text-align: center;">
                <button type="submit" class="btn btn-primary btn-sm">
                    <?= $userRating ? '更新評分' : '送出評分' ?>
                </button>
            </div>
        </form>
    </div>
    <?php elseif ($user && $memberStatus !== 'approved'): ?>
    <div class="card card-compact" style="text-align: center; margin-bottom: 1rem;">
        <p style="color: var(--color-text-secondary); font-size: 0.85rem;">
            加入此社團後即可評分。
        </p>
    </div>
    <?php endif; ?>

    <!-- 評論列表 -->
    <?php
    $allRatings = $db->prepare(
        'SELECT r.*, u.display_name, u.student_id
         FROM ratings r
         JOIN users u ON r.user_id = u.user_id
         WHERE r.club_id = ?
         ORDER BY r.updated_at DESC'
    );
    $allRatings->execute([$clubId]);
    $allRatings = $allRatings->fetchAll();
    ?>

    <?php if (empty($allRatings)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">還沒有人評分，成為第一位吧！</p>
        </div>
    <?php else: ?>
        <?php foreach ($allRatings as $rating): ?>
            <div class="review-item card card-compact">
                <div class="review-item-header">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <strong style="font-size: 0.88rem;">
                            <?= htmlspecialchars($rating['display_name'] ?: $rating['student_id']) ?>
                        </strong>
                        <span class="review-item-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span style="color: <?= $i <= $rating['score'] ? '#f59e0b' : 'var(--color-border)' ?>;">★</span>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <span style="font-size: 0.75rem; color: var(--color-text-hint);">
                        <?= date('Y/n/j', strtotime($rating['updated_at'])) ?>
                    </span>
                </div>
                <?php if (!empty($rating['review'])): ?>
                    <p class="review-item-text"><?= nl2br(htmlspecialchars($rating['review'])) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 公開留言板 -->
<section class="club-section" id="comments">
    <h2 class="section-title">公開留言板</h2>

    <!-- 留言表單（登入後才能用）-->
    <?php if ($user): ?>
        <div class="card card-compact" style="margin-bottom: 1rem;">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="comment">
                <textarea name="content" class="form-input" rows="3"
                          placeholder="留下你的想法..." required
                          style="resize: vertical;"></textarea>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-top: 0.5rem;">
                    發表留言
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="card card-compact" style="text-align: center; margin-bottom: 1rem;">
            <p style="color: var(--color-text-secondary);">
                <a href="<?= BASE_URL ?>/login.php">登入</a>後即可留言。
            </p>
        </div>
    <?php endif; ?>

    <!-- 留言列表 -->
    <?php if (empty($comments)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">還沒有留言，成為第一個留言的人吧！</p>
        </div>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <div class="comment-item card card-compact">
                <div class="comment-header">
                    <span class="comment-author">
                        <?= htmlspecialchars($comment['display_name'] ?: $comment['student_id']) ?>
                    </span>
                    <span class="comment-time">
                        <?= date('n/j H:i', strtotime($comment['created_at'])) ?>
                    </span>
                </div>
                <p class="comment-content"><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script>
// --- 按讚 ---
function toggleLike(btn, postId) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= BASE_URL ?>/api_like.php');
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) {
            var data = JSON.parse(xhr.responseText);
            btn.querySelector('.like-icon').textContent = data.liked ? '❤️' : '🤍';
            btn.querySelector('.like-count').textContent = data.count;
            if (data.liked) { btn.classList.add('liked'); } else { btn.classList.remove('liked'); }
        } else if (xhr.status === 401) {
            alert('請先登入才能按讚');
        }
    };
    xhr.send('target_type=post&target_id=' + postId);
}

// --- 留言區展開/收合 ---
function toggleComments(postId) {
    var section = document.getElementById('comments-section-' + postId);
    if (section.style.display === 'none') {
        section.style.display = 'block';
        loadComments(postId);
    } else {
        section.style.display = 'none';
    }
}

// --- 載入留言 ---
function loadComments(postId) {
    var list = document.getElementById('comments-list-' + postId);
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= BASE_URL ?>/api_post_comments.php?post_id=' + postId);
    xhr.onload = function() {
        if (xhr.status === 200) {
            var comments = JSON.parse(xhr.responseText);
            if (comments.length === 0) {
                list.innerHTML = '<p style="color:var(--color-text-hint);font-size:0.82rem;text-align:center;padding:0.75rem;">還沒有留言，來當第一個吧！</p>';
            } else {
                var html = '';
                for (var i = 0; i < comments.length; i++) {
                    var c = comments[i];
                    html += '<div class="post-comment-item">'
                        + '<strong>' + escapeHtml(c.display) + '</strong>'
                        + '<span class="post-comment-time">' + c.created_at_formatted + '</span>'
                        + '<p>' + escapeHtml(c.content) + '</p>'
                        + '</div>';
                }
                list.innerHTML = html;
            }
        }
    };
    xhr.send();
}

// --- 送出留言 ---
function submitComment(postId) {
    var input = document.getElementById('comment-input-' + postId);
    var content = input.value.trim();
    if (!content) { input.focus(); return; }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= BASE_URL ?>/api_post_comments.php');
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status === 200) {
            var data = JSON.parse(xhr.responseText);
            if (data.success) {
                input.value = '';
                loadComments(postId);
                // 更新留言數
                var countEl = document.getElementById('comment-count-' + postId);
                countEl.textContent = parseInt(countEl.textContent) + 1;
            }
        }
    };
    xhr.send('post_id=' + postId + '&content=' + encodeURIComponent(content));
}

function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// --- 瀏覽量追蹤（頁面載入時記錄）---
(function() {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= BASE_URL ?>/api_view.php');
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.send('target_type=club&target_id=<?= $clubId ?>');
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
