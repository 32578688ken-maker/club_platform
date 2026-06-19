<?php
// ============================================================
// 活動審核頁面（課指組 / 平台管理者專用）
// admin/review_events.php
//
// 顯示所有待審核的活動，提供通過/退回操作
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

// 權限檢查：行政人員（role=3）以上
requireRole(ROLE_ADMIN);

$db = getDB();
$user = currentUser();

$message = '';
$messageType = '';

// --- 處理審核操作 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $eventId = (int)($_POST['event_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $reason  = trim($_POST['rejection_reason'] ?? '');

    if ($eventId > 0 && in_array($action, ['approve', 'reject'])) {
        if ($action === 'approve') {
            $stmt = $db->prepare(
                'UPDATE events SET approval_status = "approved",
                 approved_by = ?, approved_at = NOW()
                 WHERE event_id = ?'
            );
            $stmt->execute([$user['user_id'], $eventId]);
            $message = '活動已核准！將於預定發佈日期自動發佈。';
            $messageType = 'success';

        } elseif ($action === 'reject') {
            if (empty($reason)) {
                $message = '退回時請填寫退回原因。';
                $messageType = 'danger';
            } else {
                $stmt = $db->prepare(
                    'UPDATE events SET approval_status = "rejected",
                     approved_by = ?, approved_at = NOW(), rejection_reason = ?
                     WHERE event_id = ?'
                );
                $stmt->execute([$user['user_id'], $eventId, $reason]);
                $message = '活動已退回，申請人將收到退回通知。';
                $messageType = 'success';
            }
        }
    }
}

// --- 取得篩選條件 ---
$filter = $_GET['filter'] ?? 'pending';
$validFilters = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $validFilters)) $filter = 'pending';

// --- 查詢活動 ---
$whereClause = '';
if ($filter !== 'all') {
    $whereClause = 'AND e.approval_status = "' . $filter . '"';
}

$events = $db->query(
    "SELECT e.*, p.title, p.content, p.club_id, p.author_id,
            cl.club_name, cl.club_type,
            u.display_name AS author_name, u.student_id AS author_sid,
            reviewer.display_name AS reviewer_name
     FROM events e
     JOIN posts p ON e.post_id = p.post_id
     JOIN clubs cl ON p.club_id = cl.club_id
     JOIN users u ON p.author_id = u.user_id
     LEFT JOIN users reviewer ON e.approved_by = reviewer.user_id
     WHERE 1=1 {$whereClause}
     ORDER BY
         CASE e.approval_status
             WHEN 'pending' THEN 0
             WHEN 'draft' THEN 1
             WHEN 'approved' THEN 2
             WHEN 'rejected' THEN 3
         END,
         e.created_at DESC"
)->fetchAll();

// 取得各狀態數量
$counts = $db->query(
    "SELECT approval_status, COUNT(*) as cnt
     FROM events GROUP BY approval_status"
)->fetchAll(\PDO::FETCH_KEY_PAIR);

// --- 取得聯合主辦資訊 ---
function getCoHosts($db, $eventId) {
    $stmt = $db->prepare(
        'SELECT ech.*, cl.club_name, cl.club_type
         FROM event_co_hosts ech
         JOIN clubs cl ON ech.club_id = cl.club_id
         WHERE ech.event_id = ?'
    );
    $stmt->execute([$eventId]);
    return $stmt->fetchAll();
}

// --- 頁面渲染 ---
$pageTitle = '活動審核';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['後台管理', ''],
    ['活動審核', ''],
];
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">活動審核</h1>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- 篩選標籤 -->
<div class="filter-tabs">
    <a href="?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">
        待審核
        <?php if (!empty($counts['pending'])): ?>
            <span class="filter-count"><?= $counts['pending'] ?></span>
        <?php endif; ?>
    </a>
    <a href="?filter=approved" class="filter-tab <?= $filter === 'approved' ? 'active' : '' ?>">
        已核准
    </a>
    <a href="?filter=rejected" class="filter-tab <?= $filter === 'rejected' ? 'active' : '' ?>">
        已退回
    </a>
    <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">
        全部
    </a>
</div>

<!-- 活動列表 -->
<?php if (empty($events)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--color-text-secondary);">目前沒有<?= $filter === 'pending' ? '待審核的' : '' ?>活動。</p>
    </div>
<?php else: ?>
    <?php foreach ($events as $event): ?>
        <?php $coHosts = getCoHosts($db, $event['event_id']); ?>
        <div class="review-card card card-compact">
            <!-- 狀態標籤 -->
            <div class="review-header">
                <div>
                    <?php
                    $statusLabels = [
                        'draft'    => ['等待主辦方確認', 'warning'],
                        'pending'  => ['待審核', 'primary'],
                        'approved' => ['已核准', 'success'],
                        'rejected' => ['已退回', 'danger'],
                    ];
                    $sl = $statusLabels[$event['approval_status']] ?? ['未知', 'secondary'];
                    ?>
                    <span class="status-badge status-<?= $sl[1] ?>"><?= $sl[0] ?></span>
                    <span class="review-type">
                        <?= $event['event_type'] === 'off_campus' ? '校外活動' : '校內活動' ?>
                    </span>
                </div>
                <span class="review-date">
                    申請時間：<?= date('Y/n/j H:i', strtotime($event['created_at'])) ?>
                </span>
            </div>

            <!-- 活動資訊 -->
            <h3 class="review-title"><?= htmlspecialchars($event['title']) ?></h3>

            <div class="review-meta">
                <span>主辦方：<?= htmlspecialchars($event['club_name']) ?>
                    <?= $event['club_type'] === 'department_union' ? '（系學會）' : '' ?>
                </span>
                <span>申請人：<?= htmlspecialchars($event['author_name'] ?: $event['author_sid']) ?></span>
                <span>學期：<?= htmlspecialchars($event['semester']) ?></span>
            </div>

            <?php if (!empty($coHosts)): ?>
                <div class="review-co-hosts">
                    聯合主辦：
                    <?php foreach ($coHosts as $ch): ?>
                        <span class="co-host-badge <?= $ch['is_confirmed'] ? 'confirmed' : 'pending' ?>">
                            <?= htmlspecialchars($ch['club_name']) ?>
                            <?= $ch['is_confirmed'] ? '✓' : '（待確認）' ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="review-details">
                <div class="review-detail-row">
                    <span>📅 活動日期：<?= date('Y/n/j (D) H:i', strtotime($event['event_date'])) ?></span>
                    <span>📍 地點：<?= htmlspecialchars($event['location']) ?></span>
                </div>
                <div class="review-detail-row">
                    <span>📢 發佈日期：<?= $event['publish_date'] ?></span>
                    <span>👥 參加方式：<?= $event['join_type'] === 'free' ? '自由參加' : '需申請' ?></span>
                    <?php if ($event['max_attendees']): ?>
                        <span>人數上限：<?= $event['max_attendees'] ?> 人</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="review-content">
                <strong>活動說明：</strong>
                <p><?= nl2br(htmlspecialchars($event['content'])) ?></p>
            </div>

            <!-- 審核結果（已審核的顯示）-->
            <?php if ($event['approval_status'] === 'approved'): ?>
                <div class="review-result review-result-approved">
                    核准者：<?= htmlspecialchars($event['reviewer_name'] ?? '—') ?>
                    ｜核准時間：<?= date('Y/n/j H:i', strtotime($event['approved_at'])) ?>
                </div>
            <?php elseif ($event['approval_status'] === 'rejected'): ?>
                <div class="review-result review-result-rejected">
                    退回者：<?= htmlspecialchars($event['reviewer_name'] ?? '—') ?>
                    ｜退回原因：<?= htmlspecialchars($event['rejection_reason']) ?>
                </div>
            <?php endif; ?>

            <!-- 審核操作（僅待審核的顯示）-->
            <?php if ($event['approval_status'] === 'pending'): ?>
                <div class="review-actions">
                    <!-- 核准 -->
                    <form method="POST" style="display: inline;"
                          data-confirm="確定要核准此活動嗎？核准後將於預定發佈日期自動發佈。">
                        <?= csrfField() ?>
                        <input type="hidden" name="event_id" value="<?= $event['event_id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-success btn-sm">核准</button>
                    </form>

                    <!-- 退回 -->
                    <form method="POST" style="display: inline-flex; gap: 0.5rem; align-items: center; flex: 1;"
                          onsubmit="return validateReject(this);">
                        <?= csrfField() ?>
                        <input type="hidden" name="event_id" value="<?= $event['event_id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="text" name="rejection_reason" class="form-input"
                               placeholder="退回原因（必填）" style="flex: 1; margin: 0;" required>
                        <button type="submit" class="btn btn-danger btn-sm">退回</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
