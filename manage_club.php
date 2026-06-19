<?php
// ============================================================
// 社團管理頁面
// manage_club.php?id=1
//
// 三大功能合一頁面（用 tab 切換）：
//   1. 社團資訊編輯（幹部皆可）
//   2. 幹部管理（僅社長）
//   3. 成員審核（幹部皆可）
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();
$clubId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// 取得社團資料
$stmt = $db->prepare(
    'SELECT cl.*, cat.category_name
     FROM clubs cl
     JOIN club_categories cat ON cl.category_id = cat.category_id
     WHERE cl.club_id = ? AND cl.is_active = 1'
);
$stmt->execute([$clubId]);
$club = $stmt->fetch();

if (!$club) {
    http_response_code(404);
    die('找不到此社團。');
}

// 權限檢查
$isOfficer = isOfficerOf($clubId);
$isAdmin = currentRole() >= ROLE_ADMIN;

if (!$isOfficer && !$isAdmin) {
    http_response_code(403);
    die('僅限該社團幹部或行政人員使用此功能。');
}

// 檢查是否為社長
$stmt = $db->prepare(
    'SELECT position FROM club_officers WHERE user_id = ? AND club_id = ? AND ended_at IS NULL'
);
$stmt->execute([$user['user_id'], $clubId]);
$myPosition = $stmt->fetchColumn();
$isPresident = ($myPosition === '社長') || $isAdmin;

// 取得所有分類
$categories = $db->query('SELECT * FROM club_categories ORDER BY category_name')->fetchAll();

// 取得目前的 tab
$tab = $_GET['tab'] ?? 'info';
if (!in_array($tab, ['info', 'officers', 'members'])) $tab = 'info';

$message = '';
$messageType = '';

// ============================================================
// 處理 POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenOk = isset($_POST['csrf_token'])
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

    if ($tokenOk) {
        $action = $_POST['action'] ?? '';

        // --- 1. 更新社團資訊 ---
        if ($action === 'update_info') {
            $clubName    = trim($_POST['club_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $categoryId  = (int)($_POST['category_id'] ?? 0);

            if (empty($clubName)) {
                $message = '社團名稱不可為空。';
                $messageType = 'danger';
            } else {
                $stmt = $db->prepare(
                    'UPDATE clubs SET club_name = ?, description = ?, category_id = ?, updated_at = NOW()
                     WHERE club_id = ?'
                );
                $stmt->execute([$clubName, $description, $categoryId, $clubId]);

                // 更新本頁的社團資料
                $club['club_name'] = $clubName;
                $club['description'] = $description;
                $club['category_id'] = $categoryId;

                header('Location: ' . BASE_URL . '/manage_club.php?id=' . $clubId . '&tab=info&done=info_updated');
                exit;
            }

        // --- 2. 指派幹部（僅社長）---
        } elseif ($action === 'assign_officer' && $isPresident) {
            $targetUserId = (int)($_POST['target_user_id'] ?? 0);
            $position     = trim($_POST['position'] ?? '');
            $semester     = trim($_POST['semester'] ?? '');

            if ($targetUserId <= 0 || empty($position) || empty($semester)) {
                $message = '請填寫完整的幹部資訊。';
                $messageType = 'danger';
            } elseif ($position === '社長') {
                $message = '無法指派社長職位，社長僅能由系統管理者設定。';
                $messageType = 'danger';
            } else {
                // 檢查是否已是該社團幹部
                $stmt = $db->prepare(
                    'SELECT COUNT(*) FROM club_officers
                     WHERE user_id = ? AND club_id = ? AND position = ? AND ended_at IS NULL'
                );
                $stmt->execute([$targetUserId, $clubId, $position]);
                if ($stmt->fetchColumn() > 0) {
                    $message = '此成員已擔任該職位。';
                    $messageType = 'danger';
                } else {
                    $stmt = $db->prepare(
                        'INSERT INTO club_officers (user_id, club_id, position, semester)
                         VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$targetUserId, $clubId, $position, $semester]);

                    header('Location: ' . BASE_URL . '/manage_club.php?id=' . $clubId . '&tab=officers&done=officer_assigned');
                    exit;
                }
            }

        // --- 3. 移除幹部（僅社長）---
        } elseif ($action === 'remove_officer' && $isPresident) {
            $officerId = (int)($_POST['officer_id'] ?? 0);
            if ($officerId > 0) {
                // 不能移除社長自己
                $stmt = $db->prepare(
                    'SELECT position FROM club_officers WHERE officer_id = ? AND club_id = ?'
                );
                $stmt->execute([$officerId, $clubId]);
                $targetPos = $stmt->fetchColumn();

                if ($targetPos === '社長') {
                    $message = '無法移除社長職位。';
                    $messageType = 'danger';
                } else {
                    $stmt = $db->prepare(
                        'UPDATE club_officers SET ended_at = NOW() WHERE officer_id = ? AND club_id = ?'
                    );
                    $stmt->execute([$officerId, $clubId]);
                    header('Location: ' . BASE_URL . '/manage_club.php?id=' . $clubId . '&tab=officers&done=officer_removed');
                    exit;
                }
            }

        // --- 4. 審核成員加入 ---
        } elseif ($action === 'review_member') {
            $memberId = (int)($_POST['member_id'] ?? 0);
            $decision = $_POST['decision'] ?? '';

            if ($memberId > 0 && in_array($decision, ['approved', 'rejected'])) {
                $stmt = $db->prepare(
                    'UPDATE club_members SET status = ?, reviewed_at = NOW(), reviewed_by = ?
                     WHERE member_id = ? AND club_id = ? AND status = "pending"'
                );
                $stmt->execute([$decision, $user['user_id'], $memberId, $clubId]);

                $doneMsg = ($decision === 'approved') ? 'member_approved' : 'member_rejected';
                header('Location: ' . BASE_URL . '/manage_club.php?id=' . $clubId . '&tab=members&done=' . $doneMsg);
                exit;
            }
        }
    }
}

// --- GET 參數訊息 ---
$doneMsg = $_GET['done'] ?? '';
$doneMessages = [
    'info_updated'     => ['社團資訊已更新！', 'success'],
    'officer_assigned' => ['幹部已成功指派！', 'success'],
    'officer_removed'  => ['幹部已移除。', 'success'],
    'member_approved'  => ['已通過成員申請。', 'success'],
    'member_rejected'  => ['已拒絕成員申請。', 'success'],
];
if (isset($doneMessages[$doneMsg])) {
    $message = $doneMessages[$doneMsg][0];
    $messageType = $doneMessages[$doneMsg][1];
}

// ============================================================
// 取得各 tab 需要的資料
// ============================================================

// --- 幹部列表 ---
$stmt = $db->prepare(
    'SELECT co.*, u.display_name, u.student_id
     FROM club_officers co
     JOIN users u ON co.user_id = u.user_id
     WHERE co.club_id = ? AND co.ended_at IS NULL
     ORDER BY co.assigned_at'
);
$stmt->execute([$clubId]);
$currentOfficers = $stmt->fetchAll();

// --- 已通過的成員（指派幹部用）---
$stmt = $db->prepare(
    'SELECT u.user_id, u.student_id, u.display_name
     FROM club_members cm
     JOIN users u ON cm.user_id = u.user_id
     WHERE cm.club_id = ? AND cm.status = "approved"
     ORDER BY u.student_id'
);
$stmt->execute([$clubId]);
$approvedMembers = $stmt->fetchAll();

// --- 待審核成員 ---
$stmt = $db->prepare(
    'SELECT cm.*, u.display_name, u.student_id
     FROM club_members cm
     JOIN users u ON cm.user_id = u.user_id
     WHERE cm.club_id = ? AND cm.status = "pending"
     ORDER BY cm.applied_at'
);
$stmt->execute([$clubId]);
$pendingMembers = $stmt->fetchAll();

// --- 所有成員（含已通過和已拒絕）---
$stmt = $db->prepare(
    'SELECT cm.*, u.display_name, u.student_id,
            reviewer.display_name AS reviewer_name
     FROM club_members cm
     JOIN users u ON cm.user_id = u.user_id
     LEFT JOIN users reviewer ON cm.reviewed_by = reviewer.user_id
     WHERE cm.club_id = ? AND cm.status != "pending"
     ORDER BY cm.reviewed_at DESC'
);
$stmt->execute([$clubId]);
$allMembers = $stmt->fetchAll();

// --- 頁面渲染 ---
$pageTitle = '管理 — ' . $club['club_name'];
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    [$club['club_name'], BASE_URL . '/club.php?id=' . $clubId],
    ['社團管理', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="club-header" style="margin-bottom: 1rem;">
    <div class="club-header-avatar"><?= mb_substr($club['club_name'], 0, 1) ?></div>
    <div class="club-header-info">
        <h1 class="club-header-name"><?= htmlspecialchars($club['club_name']) ?> — 社團管理</h1>
        <div class="club-header-meta">
            <?php if ($isPresident): ?>
                <span class="profile-badge-officer">社長權限</span>
            <?php else: ?>
                <span class="profile-badge-officer">幹部權限</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- Tab 切換 -->
<div class="filter-tabs" style="margin-bottom: 1.5rem;">
    <a href="?id=<?= $clubId ?>&tab=info" class="filter-tab <?= $tab === 'info' ? 'active' : '' ?>">社團資訊</a>
    <a href="?id=<?= $clubId ?>&tab=officers" class="filter-tab <?= $tab === 'officers' ? 'active' : '' ?>">
        幹部管理 <?php if (!$isPresident): ?><span style="font-size:0.7rem;">（僅社長）</span><?php endif; ?>
    </a>
    <a href="?id=<?= $clubId ?>&tab=members" class="filter-tab <?= $tab === 'members' ? 'active' : '' ?>">
        成員審核 <?php if (count($pendingMembers) > 0): ?><span class="filter-count"><?= count($pendingMembers) ?></span><?php endif; ?>
    </a>
</div>

<!-- ===== TAB 1: 社團資訊編輯 ===== -->
<?php if ($tab === 'info'): ?>
<div class="form-container">
    <form method="POST" class="card">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_info">

        <div class="form-group">
            <label class="form-label" for="club_name">社團名稱 <span class="required">*</span></label>
            <input type="text" id="club_name" name="club_name" class="form-input"
                   value="<?= htmlspecialchars($club['club_name']) ?>" required>
        </div>

        <div class="form-group">
            <label class="form-label" for="category_id">社團分類</label>
            <select id="category_id" name="category_id" class="form-input">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['category_id'] ?>"
                        <?= (int)$club['category_id'] === (int)$cat['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="description">社團介紹</label>
            <textarea id="description" name="description" class="form-input" rows="8"
                      placeholder="介紹你的社團..."
                      style="resize: vertical;"><?= htmlspecialchars($club['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">儲存變更</button>
    </form>
</div>

<!-- ===== TAB 2: 幹部管理 ===== -->
<?php elseif ($tab === 'officers'): ?>

<!-- 目前幹部 -->
<section style="margin-bottom: 2rem;">
    <h2 class="section-title">目前幹部</h2>
    <?php if (empty($currentOfficers)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">目前沒有幹部。</p>
        </div>
    <?php else: ?>
        <?php foreach ($currentOfficers as $officer): ?>
            <div class="card card-compact" style="margin-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <strong style="font-size: 0.9rem;">
                        <?= htmlspecialchars($officer['display_name'] ?: $officer['student_id']) ?>
                    </strong>
                    <span style="font-size: 0.82rem; color: var(--color-text-secondary); margin-left: 0.5rem;">
                        <?= htmlspecialchars($officer['student_id']) ?>
                    </span>
                    <span class="timeline-position" style="margin-left: 0.5rem;">
                        <?= htmlspecialchars($officer['position']) ?>
                    </span>
                    <span style="font-size: 0.78rem; color: var(--color-text-hint); margin-left: 0.5rem;">
                        <?= htmlspecialchars($officer['semester'] ?? '') ?>
                    </span>
                </div>
                <?php if ($isPresident && $officer['position'] !== '社長'): ?>
                    <form method="POST" style="display: inline;"
                          data-confirm="確定要移除「<?= htmlspecialchars($officer['display_name'] ?: $officer['student_id']) ?>」的幹部職位嗎？">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove_officer">
                        <input type="hidden" name="officer_id" value="<?= $officer['officer_id'] ?>">
                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger);">
                            移除
                        </button>
                    </form>
                <?php elseif ($officer['position'] === '社長'): ?>
                    <span class="status-badge status-success">社長</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 指派新幹部（僅社長）-->
<?php if ($isPresident): ?>
<section>
    <h2 class="section-title">指派新幹部</h2>
    <div class="card">
        <?php if (empty($approvedMembers)): ?>
            <p style="color: var(--color-text-secondary); text-align: center; padding: 1rem;">
                目前沒有已通過的社團成員，無法指派幹部。請先在「成員審核」中通過成員申請。
            </p>
        <?php else: ?>
            <form method="POST" data-confirm="確定要指派此成員為幹部嗎？">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="assign_officer">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="target_user_id">選擇成員 <span class="required">*</span></label>
                        <select id="target_user_id" name="target_user_id" class="form-input" required>
                            <option value="">— 請選擇 —</option>
                            <?php foreach ($approvedMembers as $m): ?>
                                <option value="<?= $m['user_id'] ?>">
                                    <?= htmlspecialchars($m['student_id']) ?>
                                    <?= $m['display_name'] ? ' — ' . htmlspecialchars($m['display_name']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="position">職位名稱 <span class="required">*</span></label>
                        <input type="text" id="position" name="position" class="form-input"
                               placeholder="例：副社長、公關、文書" required>
                        <p class="form-hint">不可指派「社長」職位</p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="officer_semester">任職學期 <span class="required">*</span></label>
                    <input type="text" id="officer_semester" name="semester" class="form-input"
                           value="114-2" placeholder="例：114-2" required>
                </div>

                <button type="submit" class="btn btn-primary">指派幹部</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php else: ?>
    <div class="card" style="text-align: center; padding: 2rem;">
        <p style="color: var(--color-text-secondary);">僅有社長可以指派或移除幹部。</p>
    </div>
<?php endif; ?>

<!-- ===== TAB 3: 成員審核 ===== -->
<?php elseif ($tab === 'members'): ?>

<!-- 待審核 -->
<section style="margin-bottom: 2rem;">
    <h2 class="section-title">待審核申請 (<?= count($pendingMembers) ?>)</h2>
    <?php if (empty($pendingMembers)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">目前沒有待審核的加入申請。</p>
        </div>
    <?php else: ?>
        <?php foreach ($pendingMembers as $pm): ?>
            <div class="card card-compact" style="margin-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <strong style="font-size: 0.9rem;">
                        <?= htmlspecialchars($pm['display_name'] ?: $pm['student_id']) ?>
                    </strong>
                    <span style="font-size: 0.82rem; color: var(--color-text-secondary); margin-left: 0.5rem;">
                        <?= htmlspecialchars($pm['student_id']) ?>
                    </span>
                    <span style="font-size: 0.78rem; color: var(--color-text-hint); margin-left: 0.5rem;">
                        申請於 <?= date('Y/n/j H:i', strtotime($pm['applied_at'])) ?>
                    </span>
                </div>
                <div style="display: flex; gap: 0.35rem;">
                    <form method="POST" data-confirm="確定要通過此成員的加入申請嗎？">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="review_member">
                        <input type="hidden" name="member_id" value="<?= $pm['member_id'] ?>">
                        <input type="hidden" name="decision" value="approved">
                        <button type="submit" class="btn btn-success btn-sm">通過</button>
                    </form>
                    <form method="POST" data-confirm="確定要拒絕此成員的加入申請嗎？">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="review_member">
                        <input type="hidden" name="member_id" value="<?= $pm['member_id'] ?>">
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--color-danger); border-color: var(--color-danger);">拒絕</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 已處理的成員 -->
<section>
    <h2 class="section-title">社團成員</h2>
    <?php if (empty($allMembers)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">目前沒有已處理的成員紀錄。</p>
        </div>
    <?php else: ?>
        <?php foreach ($allMembers as $am): ?>
            <div class="card card-compact" style="margin-bottom: 0.35rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <strong style="font-size: 0.88rem;">
                        <?= htmlspecialchars($am['display_name'] ?: $am['student_id']) ?>
                    </strong>
                    <span style="font-size: 0.8rem; color: var(--color-text-secondary); margin-left: 0.5rem;">
                        <?= htmlspecialchars($am['student_id']) ?>
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <?php if ($am['status'] === 'approved'): ?>
                        <span class="status-badge status-success">已加入</span>
                    <?php else: ?>
                        <span class="status-badge status-danger">已拒絕</span>
                    <?php endif; ?>
                    <span style="font-size: 0.75rem; color: var(--color-text-hint);">
                        <?= $am['reviewed_at'] ? date('n/j', strtotime($am['reviewed_at'])) : '' ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
