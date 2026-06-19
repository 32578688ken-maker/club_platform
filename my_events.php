<?php
// ============================================================
// 我的活動申請
// my_events.php
//
// 讓幹部查看自己提交的活動申請狀態、退回原因等
// ============================================================

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/attachments.php';

$db = getDB();
$user = currentUser();

if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

requireRole(ROLE_STUDENT);

// --- 取得使用者提交的所有活動申請 ---
$stmt = $db->prepare(
    'SELECT e.*, p.title, p.content, p.club_id, p.created_at AS submitted_at,
            cl.club_name,
            reviewer.display_name AS reviewer_name
     FROM events e
     JOIN posts p ON e.post_id = p.post_id
     JOIN clubs cl ON p.club_id = cl.club_id
     LEFT JOIN users reviewer ON e.approved_by = reviewer.user_id
     WHERE p.author_id = ?
     ORDER BY p.created_at DESC'
);
$stmt->execute([$user['user_id']]);
$myEvents = $stmt->fetchAll();

// --- 取得聯合主辦資訊 ---
function getCoHostsForEvent($db, $eventId) {
    $stmt = $db->prepare(
        'SELECT ech.*, cl.club_name
         FROM event_co_hosts ech
         JOIN clubs cl ON ech.club_id = cl.club_id
         WHERE ech.event_id = ?'
    );
    $stmt->execute([$eventId]);
    return $stmt->fetchAll();
}

// --- 頁面渲染 ---
$pageTitle = '我的活動申請';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['我的活動申請', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">我的活動申請</h1>
<p style="color: var(--color-text-secondary); margin-bottom: 1.5rem;">
    查看您提交的活動申請狀態。
</p>

<?php if (empty($myEvents)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--color-text-secondary);">您還沒有提交過活動申請。</p>
    </div>
<?php else: ?>
    <?php foreach ($myEvents as $event): ?>
        <?php $coHosts = getCoHostsForEvent($db, $event['event_id']); ?>
        <div class="review-card card card-compact">
            <div class="review-header">
                <div>
                    <?php
                    $statusLabels = [
                        'draft'    => ['等待主辦方確認', 'warning'],
                        'pending'  => ['課指組審核中', 'primary'],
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
                    申請時間：<?= date('Y/n/j H:i', strtotime($event['submitted_at'])) ?>
                </span>
            </div>

            <h3 class="review-title"><?= htmlspecialchars($event['title']) ?></h3>

            <div class="review-meta">
                <span>主辦方：<?= htmlspecialchars($event['club_name']) ?></span>
                <span>學期：<?= htmlspecialchars($event['semester']) ?></span>
            </div>

            <?php if (!empty($coHosts)): ?>
                <div class="review-co-hosts">
                    聯合主辦：
                    <?php foreach ($coHosts as $ch): ?>
                        <span class="co-host-badge <?= $ch['is_confirmed'] ? 'confirmed' : 'pending' ?>">
                            <?= htmlspecialchars($ch['club_name']) ?>
                            <?= $ch['is_confirmed'] ? '✓ 已確認' : '⏳ 待確認' ?>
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
                </div>
            </div>

            <?php showAttachments($event['event_id']); ?>

            <!-- 退回原因（重點！）-->
            <?php if ($event['approval_status'] === 'rejected'): ?>
                <div class="review-result review-result-rejected">
                    <strong>退回原因：</strong><?= htmlspecialchars($event['rejection_reason']) ?><br>
                    退回者：<?= htmlspecialchars($event['reviewer_name'] ?? '—') ?>
                    ｜退回時間：<?= date('Y/n/j H:i', strtotime($event['approved_at'])) ?>
                </div>
            <?php elseif ($event['approval_status'] === 'approved'): ?>
                <div class="review-result review-result-approved">
                    核准者：<?= htmlspecialchars($event['reviewer_name'] ?? '—') ?>
                    ｜核准時間：<?= date('Y/n/j H:i', strtotime($event['approved_at'])) ?>
                    <?php if (!$event['is_published']): ?>
                        ｜預定發佈日期：<?= $event['publish_date'] ?>
                    <?php else: ?>
                        ｜已發佈
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
