<?php
// ============================================================
// 聯合主辦確認頁面
// confirm_cohost.php
//
// 當社團被邀請作為聯合主辦方時，該社團幹部可在此確認或拒絕
// 所有主辦方確認後，活動自動轉為 pending 送交課指組審核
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

$message = '';
$messageType = '';

// --- 處理確認/拒絕操作 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $cohostId = (int)($_POST['cohost_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    if ($cohostId > 0 && in_array($action, ['confirm', 'decline'])) {
        // 確認此人是該社團的幹部
        $stmt = $db->prepare(
            'SELECT ech.*, e.event_id, e.approval_status, p.title
             FROM event_co_hosts ech
             JOIN events e ON ech.event_id = e.event_id
             JOIN posts p ON e.post_id = p.post_id
             WHERE ech.id = ?'
        );
        $stmt->execute([$cohostId]);
        $cohost = $stmt->fetch();

        if ($cohost && isOfficerOf($cohost['club_id'])) {
            if ($action === 'confirm') {
                $stmt = $db->prepare(
                    'UPDATE event_co_hosts SET is_confirmed = TRUE,
                     confirmed_by = ?, confirmed_at = NOW()
                     WHERE id = ?'
                );
                $stmt->execute([$user['user_id'], $cohostId]);
                $message = '已確認聯合主辦。';
                $messageType = 'success';

                // 檢查是否所有主辦方都已確認
                $stmt = $db->prepare(
                    'SELECT COUNT(*) AS total,
                            SUM(is_confirmed) AS confirmed
                     FROM event_co_hosts WHERE event_id = ?'
                );
                $stmt->execute([$cohost['event_id']]);
                $counts = $stmt->fetch();

                if ($counts['total'] == $counts['confirmed']) {
                    // 全部確認，自動轉為 pending
                    $stmt = $db->prepare(
                        'UPDATE events SET approval_status = "pending" WHERE event_id = ?'
                    );
                    $stmt->execute([$cohost['event_id']]);
                    $message .= ' 所有主辦方已確認，活動已自動提交課指組審核。';
                }

            } elseif ($action === 'decline') {
                // 拒絕聯合主辦：移除此聯合主辦紀錄
                $stmt = $db->prepare('DELETE FROM event_co_hosts WHERE id = ?');
                $stmt->execute([$cohostId]);
                $message = '已拒絕聯合主辦邀請。';
                $messageType = 'success';

                // 如果沒有其他聯合主辦方了，直接轉為 pending
                $stmt = $db->prepare(
                    'SELECT COUNT(*) FROM event_co_hosts WHERE event_id = ?'
                );
                $stmt->execute([$cohost['event_id']]);
                if ($stmt->fetchColumn() == 0) {
                    $stmt = $db->prepare(
                        'UPDATE events SET approval_status = "pending" WHERE event_id = ?'
                    );
                    $stmt->execute([$cohost['event_id']]);
                    $message .= ' 活動已自動提交課指組審核。';
                }
            }
        } else {
            $message = '您沒有權限執行此操作。';
            $messageType = 'danger';
        }
    }
}

// --- 取得需要確認的邀請（使用者擔任幹部的社團被邀請聯合主辦的活動）---
$stmt = $db->prepare(
    'SELECT ech.*, e.event_id, e.event_date, e.location, e.event_type,
            p.title, p.content, p.club_id AS main_club_id,
            cl.club_name AS main_club_name,
            my_club.club_name AS my_club_name,
            u.display_name AS author_name
     FROM event_co_hosts ech
     JOIN events e ON ech.event_id = e.event_id
     JOIN posts p ON e.post_id = p.post_id
     JOIN clubs cl ON p.club_id = cl.club_id
     JOIN clubs my_club ON ech.club_id = my_club.club_id
     JOIN users u ON p.author_id = u.user_id
     JOIN club_officers co ON co.club_id = ech.club_id AND co.user_id = ?
     WHERE ech.is_confirmed = FALSE
       AND e.approval_status = "draft"
     ORDER BY e.created_at DESC'
);
$stmt->execute([$user['user_id']]);
$pendingInvites = $stmt->fetchAll();

// --- 頁面渲染 ---
$pageTitle = '聯合主辦確認';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['聯合主辦確認', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">聯合主辦確認</h1>
<p style="color: var(--color-text-secondary); margin-bottom: 1.5rem;">
    以下活動邀請您的社團作為聯合主辦方，請確認或拒絕。
</p>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (empty($pendingInvites)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--color-text-secondary);">目前沒有待確認的聯合主辦邀請。</p>
    </div>
<?php else: ?>
    <?php foreach ($pendingInvites as $invite): ?>
        <div class="review-card card card-compact">
            <div class="review-header">
                <span class="status-badge status-warning">待確認</span>
                <span class="review-type">
                    <?= $invite['event_type'] === 'off_campus' ? '校外活動' : '校內活動' ?>
                </span>
            </div>

            <h3 class="review-title"><?= htmlspecialchars($invite['title']) ?></h3>

            <div class="review-meta">
                <span>主辦方：<?= htmlspecialchars($invite['main_club_name']) ?></span>
                <span>申請人：<?= htmlspecialchars($invite['author_name']) ?></span>
                <span>邀請對象：<strong><?= htmlspecialchars($invite['my_club_name']) ?></strong></span>
            </div>

            <div class="review-details">
                <div class="review-detail-row">
                    <span>📅 活動日期：<?= date('Y/n/j (D) H:i', strtotime($invite['event_date'])) ?></span>
                    <span>📍 地點：<?= htmlspecialchars($invite['location']) ?></span>
                </div>
            </div>

            <div class="review-content">
                <strong>活動說明：</strong>
                <p><?= nl2br(htmlspecialchars(mb_substr($invite['content'], 0, 300))) ?>
                   <?= mb_strlen($invite['content']) > 300 ? '...' : '' ?></p>
            </div>

            <?php showAttachments($invite['event_id']); ?>

            <div class="review-actions">
                <form method="POST" style="display: inline;"
                      data-confirm="確定要確認聯合主辦「<?= htmlspecialchars($invite['title']) ?>」嗎？">
                    <?= csrfField() ?>
                    <input type="hidden" name="cohost_id" value="<?= $invite['id'] ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button type="submit" class="btn btn-success btn-sm">確認聯合主辦</button>
                </form>
                <form method="POST" style="display: inline;"
                      data-confirm="確定要拒絕聯合主辦邀請嗎？">
                    <?= csrfField() ?>
                    <input type="hidden" name="cohost_id" value="<?= $invite['id'] ?>">
                    <input type="hidden" name="action" value="decline">
                    <button type="submit" class="btn btn-outline btn-sm">拒絕</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
