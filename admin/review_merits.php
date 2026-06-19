<?php
// ============================================================
// 獎懲審核頁面（重寫版）
// admin/review_merits.php
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
requireRole(ROLE_ADMIN);

$db = getDB();
$user = currentUser();

// --- 處理 GET 參數的訊息 ---
$message = '';
$messageType = '';
if (isset($_GET['done'])) {
    if ($_GET['done'] === 'approved') {
        $message = '獎懲建議已核准，已記錄至學生個人紀錄。';
        $messageType = 'success';
    } elseif ($_GET['done'] === 'rejected') {
        $message = '獎懲建議已退回。';
        $messageType = 'success';
    } elseif ($_GET['done'] === 'error_reason') {
        $message = '退回時請填寫退回原因。';
        $messageType = 'danger';
    }
}

// --- 處理審核操作 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 手動驗證 CSRF
    $tokenOk = isset($_POST['csrf_token'])
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

    if ($tokenOk) {
        $meritId = (int)($_POST['merit_id'] ?? 0);
        $action  = $_POST['action'] ?? '';
        $reason  = trim($_POST['rejection_reason'] ?? '');

        if ($meritId > 0) {
            if ($action === 'approve') {
                $stmt = $db->prepare(
                    'UPDATE merit_demerits SET approval_status = "approved",
                     approved_by = ?, approved_at = NOW()
                     WHERE id = ? AND approval_status = "pending"'
                );
                $stmt->execute([$user['user_id'], $meritId]);
                header('Location: ' . BASE_URL . '/admin/review_merits.php?filter=approved&done=approved');
                exit;

            } elseif ($action === 'reject') {
                if (empty($reason)) {
                    header('Location: ' . BASE_URL . '/admin/review_merits.php?filter=pending&done=error_reason');
                    exit;
                }
                $stmt = $db->prepare(
                    'UPDATE merit_demerits SET approval_status = "rejected",
                     approved_by = ?, approved_at = NOW(), rejection_reason = ?
                     WHERE id = ? AND approval_status = "pending"'
                );
                $stmt->execute([$user['user_id'], $reason, $meritId]);
                header('Location: ' . BASE_URL . '/admin/review_merits.php?filter=rejected&done=rejected');
                exit;
            }
        }
    }
    // 如果 CSRF 失敗或其他問題，重導回頁面
    header('Location: ' . BASE_URL . '/admin/review_merits.php');
    exit;
}

// --- 篩選 ---
$filter = $_GET['filter'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'])) {
    $filter = 'pending';
}

$whereClause = ($filter !== 'all') ? "AND md.approval_status = '{$filter}'" : '';

$records = $db->query(
    "SELECT md.*,
            target.display_name AS target_name, target.student_id AS target_sid,
            applier.display_name AS applier_name, applier.student_id AS applier_sid,
            cl.club_name,
            reviewer.display_name AS reviewer_name
     FROM merit_demerits md
     JOIN users target ON md.user_id = target.user_id
     JOIN users applier ON md.applied_by = applier.user_id
     LEFT JOIN clubs cl ON md.club_id = cl.club_id
     LEFT JOIN users reviewer ON md.approved_by = reviewer.user_id
     WHERE 1=1 {$whereClause}
     ORDER BY md.created_at DESC"
)->fetchAll();

$counts = $db->query(
    "SELECT approval_status, COUNT(*) as cnt FROM merit_demerits GROUP BY approval_status"
)->fetchAll(PDO::FETCH_KEY_PAIR);

// --- 頁面渲染 ---
$pageTitle = '獎懲審核';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['後台管理', ''],
    ['獎懲審核', ''],
];
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">獎懲審核（課指組初核）</h1>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="filter-tabs">
    <a href="?filter=pending" class="filter-tab <?= $filter === 'pending' ? 'active' : '' ?>">
        待審核 <?php if (!empty($counts['pending'])): ?><span class="filter-count"><?= $counts['pending'] ?></span><?php endif; ?>
    </a>
    <a href="?filter=approved" class="filter-tab <?= $filter === 'approved' ? 'active' : '' ?>">已核准</a>
    <a href="?filter=rejected" class="filter-tab <?= $filter === 'rejected' ? 'active' : '' ?>">已退回</a>
    <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">全部</a>
</div>

<?php if (empty($records)): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--color-text-secondary);">目前沒有<?= $filter === 'pending' ? '待審核的' : '' ?>獎懲建議。</p>
    </div>
<?php else: ?>
    <?php foreach ($records as $r): ?>
        <div class="review-card card card-compact">
            <div class="review-header">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="status-badge <?= $r['type'] === 'merit' ? 'status-success' : 'status-danger' ?>">
                        <?= $r['type'] === 'merit' ? '獎勵' : '懲處' ?>
                    </span>
                    <strong style="font-size: 1rem;"><?= htmlspecialchars($r['level']) ?></strong>
                    <?php
                    $labels = ['pending' => ['待審核','primary'], 'approved' => ['已核准','success'], 'rejected' => ['已退回','danger']];
                    $lbl = $labels[$r['approval_status']] ?? ['未知','secondary'];
                    ?>
                    <span class="status-badge status-<?= $lbl[1] ?>"><?= $lbl[0] ?></span>
                </div>
                <span class="review-date"><?= date('Y/n/j H:i', strtotime($r['created_at'])) ?></span>
            </div>

            <div class="review-meta">
                <span>對象：<strong><?= htmlspecialchars($r['target_sid']) ?><?= $r['target_name'] ? ' — '.htmlspecialchars($r['target_name']) : '' ?></strong></span>
                <span>社團：<?= htmlspecialchars($r['club_name'] ?? '—') ?></span>
                <span>學期：<?= htmlspecialchars($r['semester']) ?></span>
                <span>申請人：<?= htmlspecialchars($r['applier_name'] ?: $r['applier_sid']) ?></span>
            </div>

            <div class="review-content" style="margin-top: 0.5rem;">
                <strong><?= $r['type'] === 'merit' ? '獎勵事蹟' : '違規事蹟' ?>：</strong>
                <p><?= nl2br(htmlspecialchars($r['reason'])) ?></p>
            </div>

            <?php if ($r['approval_status'] === 'approved'): ?>
                <div class="review-result review-result-approved">
                    核准者：<?= htmlspecialchars($r['reviewer_name'] ?? '—') ?>
                    ｜核准時間：<?= date('Y/n/j H:i', strtotime($r['approved_at'])) ?>
                </div>
            <?php elseif ($r['approval_status'] === 'rejected'): ?>
                <div class="review-result review-result-rejected">
                    退回者：<?= htmlspecialchars($r['reviewer_name'] ?? '—') ?>
                    ｜退回原因：<?= htmlspecialchars($r['rejection_reason']) ?>
                </div>
            <?php endif; ?>

            <?php if ($r['approval_status'] === 'pending'): ?>
                <div class="review-actions">
                    <form method="POST" data-confirm="確定要核准此獎懲建議嗎？" style="display: inline;">
                        <?= csrfField() ?>
                        <input type="hidden" name="merit_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-success btn-sm">核准</button>
                    </form>

                    <form method="POST" style="display: inline-flex; gap: 0.5rem; align-items: center; flex: 1;">
                        <?= csrfField() ?>
                        <input type="hidden" name="merit_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <input type="text" name="rejection_reason" class="form-input"
                               placeholder="退回原因（必填）" style="flex: 1; margin: 0;" required>
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="if(!this.form.rejection_reason.value.trim()){alert('請填寫退回原因');this.form.rejection_reason.focus();return false;}return confirm('確定要退回嗎？');">
                            退回
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
