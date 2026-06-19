<?php
// ============================================================
// 個人資料頁面
// profile.php        → 自己的個人頁面
// profile.php?id=3   → 查看其他使用者的頁面
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();

// 判斷查看的是誰的頁面
$viewUserId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isOwn = false;

if ($viewUserId === 0) {
    // 未指定 → 自己的頁面
    if (!$user) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    $viewUserId = $user['user_id'];
    $isOwn = true;
} elseif ($user && $viewUserId === (int)$user['user_id']) {
    $isOwn = true;
}

// --- 取得目標使用者資料 ---
$stmt = $db->prepare('SELECT * FROM users WHERE user_id = ? AND is_active = 1');
$stmt->execute([$viewUserId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    http_response_code(404);
    die('找不到此使用者。');
}

// --- 處理個人資料更新（僅本人）---
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwn && verifyCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $displayName = trim($_POST['display_name'] ?? '');
        if (!empty($displayName) && mb_strlen($displayName) <= 50) {
            $stmt = $db->prepare('UPDATE users SET display_name = ? WHERE user_id = ?');
            $stmt->execute([$displayName, $viewUserId]);
            $profileUser['display_name'] = $displayName;
            // 更新 session 中的快取
            $_SESSION['user_data']['display_name'] = $displayName;
            $message = '個人資料已更新！';
            $messageType = 'success';
        } else {
            $message = '顯示名稱不可為空，且不超過 50 字。';
            $messageType = 'danger';
        }
    }
}

// --- 取得幹部歷程 ---
$stmt = $db->prepare(
    'SELECT co.position, co.semester, co.assigned_at, co.ended_at,
            cl.club_id, cl.club_name
     FROM club_officers co
     JOIN clubs cl ON co.club_id = cl.club_id
     WHERE co.user_id = ?
     ORDER BY co.assigned_at DESC'
);
$stmt->execute([$viewUserId]);
$officerHistory = $stmt->fetchAll();

// --- 取得已加入的社團 ---
$stmt = $db->prepare(
    'SELECT cm.status, cm.applied_at, cm.reviewed_at,
            cl.club_id, cl.club_name
     FROM club_members cm
     JOIN clubs cl ON cm.club_id = cl.club_id
     WHERE cm.user_id = ? AND cm.status = "approved"
     ORDER BY cm.reviewed_at DESC'
);
$stmt->execute([$viewUserId]);
$joinedClubs = $stmt->fetchAll();

// --- 取得活動參與紀錄 ---
$stmt = $db->prepare(
    'SELECT ep.status, ep.registered_at, ep.attended_at,
            p.title, e.event_date, e.location, e.semester,
            cl.club_name
     FROM event_participants ep
     JOIN events e ON ep.event_id = e.event_id
     JOIN posts p ON e.post_id = p.post_id
     JOIN clubs cl ON p.club_id = cl.club_id
     WHERE ep.user_id = ?
     ORDER BY e.event_date DESC'
);
$stmt->execute([$viewUserId]);
$activityRecords = $stmt->fetchAll();

// --- 取得追蹤的社團（僅本人可見）---
$followedClubs = [];
if ($isOwn) {
    $stmt = $db->prepare(
        'SELECT cl.club_id, cl.club_name, cl.description
         FROM follows f
         JOIN clubs cl ON f.club_id = cl.club_id
         WHERE f.user_id = ? AND cl.is_active = 1
         ORDER BY f.created_at DESC'
    );
    $stmt->execute([$viewUserId]);
    $followedClubs = $stmt->fetchAll();
}

// --- 取得獎懲紀錄（僅本人或行政人員可見）---
$meritDemerits = [];
if ($isOwn || currentRole() >= ROLE_ADMIN) {
    $stmt = $db->prepare(
        'SELECT md.*, cl.club_name,
                applier.display_name AS applier_name
         FROM merit_demerits md
         LEFT JOIN clubs cl ON md.club_id = cl.club_id
         JOIN users applier ON md.applied_by = applier.user_id
         WHERE md.user_id = ? AND md.approval_status = "approved"
         ORDER BY md.created_at DESC'
    );
    $stmt->execute([$viewUserId]);
    $meritDemerits = $stmt->fetchAll();
}

// --- 角色名稱 ---
$roleNames = [
    1 => '訪客',
    2 => '學生',
    3 => '行政人員',
    4 => '平台管理者',
];

// --- 頁面渲染 ---
$displayName = $profileUser['display_name'] ?: $profileUser['student_id'];
$pageTitle = $isOwn ? '我的個人頁面' : $displayName . ' 的個人頁面';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    [$pageTitle, ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- 個人資料標頭 -->
<div class="profile-header">
    <div class="profile-avatar">
        <?= mb_substr($displayName, 0, 1) ?>
    </div>
    <div class="profile-info">
        <h1 class="profile-name"><?= htmlspecialchars($displayName) ?></h1>
        <div class="profile-meta">
            <span><?= htmlspecialchars($roleNames[(int)$profileUser['role']] ?? '未知') ?></span>
            <span>學號：<?= htmlspecialchars($profileUser['student_id']) ?></span>
            <?php if (!empty($officerHistory)): ?>
                <?php
                $currentPositions = array_filter($officerHistory, fn($o) => $o['ended_at'] === null);
                foreach ($currentPositions as $pos): ?>
                    <span class="profile-badge-officer">
                        <?= htmlspecialchars($pos['club_name']) ?> <?= htmlspecialchars($pos['position']) ?>
                    </span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($isOwn): ?>
        <div style="display: flex; gap: 0.5rem;">
            <a href="#edit-profile" class="btn btn-outline btn-sm" onclick="document.getElementById('edit-section').style.display='block'; this.style.display='none';">
                編輯個人資料
            </a>
            <a href="<?= BASE_URL ?>/change_password.php" class="btn btn-outline btn-sm">
                🔒 修改密碼
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- 編輯個人資料（預設隱藏）-->
<?php if ($isOwn): ?>
<div id="edit-section" class="card card-compact" style="display: none; margin-bottom: 1.5rem;">
    <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group">
            <label class="form-label" for="display_name">顯示名稱</label>
            <input type="text" id="display_name" name="display_name" class="form-input"
                   value="<?= htmlspecialchars($profileUser['display_name'] ?? '') ?>"
                   placeholder="設定你的顯示名稱" maxlength="50" required>
            <p class="form-hint">此名稱將顯示在留言、貼文等公開場合。</p>
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary btn-sm">儲存</button>
            <button type="button" class="btn btn-outline btn-sm"
                    onclick="document.getElementById('edit-section').style.display='none';">取消</button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- 統計概覽 -->
<div class="profile-stats">
    <div class="profile-stat">
        <span class="profile-stat-num"><?= count($joinedClubs) ?></span>
        <span class="profile-stat-label">已加入社團</span>
    </div>
    <div class="profile-stat">
        <span class="profile-stat-num"><?= count($officerHistory) ?></span>
        <span class="profile-stat-label">幹部經歷</span>
    </div>
    <div class="profile-stat">
        <span class="profile-stat-num"><?= count($activityRecords) ?></span>
        <span class="profile-stat-label">活動參與</span>
    </div>
    <?php if ($isOwn): ?>
    <div class="profile-stat">
        <span class="profile-stat-num"><?= count($followedClubs) ?></span>
        <span class="profile-stat-label">追蹤中</span>
    </div>
    <?php endif; ?>
</div>

<!-- 幹部歷程紀錄 -->
<section class="profile-section">
    <h2 class="section-title">幹部歷程紀錄</h2>
    <?php if (empty($officerHistory)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">尚無幹部經歷。</p>
        </div>
    <?php else: ?>
        <div class="timeline">
            <?php foreach ($officerHistory as $record): ?>
                <div class="timeline-item">
                    <div class="timeline-dot <?= $record['ended_at'] === null ? 'timeline-dot-active' : '' ?>"></div>
                    <div class="timeline-content card card-compact">
                        <div class="timeline-header">
                            <a href="<?= BASE_URL ?>/club.php?id=<?= $record['club_id'] ?>" class="timeline-club">
                                <?= htmlspecialchars($record['club_name']) ?>
                            </a>
                            <span class="timeline-position"><?= htmlspecialchars($record['position']) ?></span>
                        </div>
                        <div class="timeline-period">
                            <?= htmlspecialchars($record['semester'] ?? '—') ?>
                            <?php if ($record['ended_at'] === null): ?>
                                <span class="status-badge status-success" style="margin-left: 0.5rem;">現任</span>
                            <?php else: ?>
                                <span style="color: var(--color-text-hint);">
                                    （至 <?= date('Y/n', strtotime($record['ended_at'])) ?>）
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 活動參與紀錄 -->
<section class="profile-section">
    <h2 class="section-title">活動參與紀錄</h2>
    <?php if (empty($activityRecords)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">尚無活動參與紀錄。</p>
        </div>
    <?php else: ?>
        <?php foreach ($activityRecords as $record): ?>
            <div class="card card-compact" style="margin-bottom: 0.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <strong style="font-size: 0.9rem;"><?= htmlspecialchars($record['title']) ?></strong>
                        <p style="font-size: 0.8rem; color: var(--color-text-secondary); margin-top: 2px;">
                            <?= htmlspecialchars($record['club_name']) ?>
                            ｜<?= date('Y/n/j', strtotime($record['event_date'])) ?>
                            ｜<?= htmlspecialchars($record['location']) ?>
                        </p>
                    </div>
                    <div>
                        <?php
                        $statusMap = [
                            'registered' => ['已報名', 'primary'],
                            'approved'   => ['報名通過', 'success'],
                            'rejected'   => ['報名被拒', 'danger'],
                            'attended'   => ['已出席', 'success'],
                            'absent'     => ['未出席', 'warning'],
                        ];
                        $s = $statusMap[$record['status']] ?? ['未知', 'secondary'];
                        ?>
                        <span class="status-badge status-<?= $s[1] ?>"><?= $s[0] ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- 已加入的社團 -->
<section class="profile-section">
    <h2 class="section-title">已加入的社團</h2>
    <?php if (empty($joinedClubs)): ?>
        <div class="card card-compact" style="text-align: center; padding: 2rem;">
            <p style="color: var(--color-text-secondary);">尚未加入任何社團。</p>
        </div>
    <?php else: ?>
        <div class="profile-club-grid">
            <?php foreach ($joinedClubs as $jc): ?>
                <a href="<?= BASE_URL ?>/club.php?id=<?= $jc['club_id'] ?>" class="profile-club-item card card-compact">
                    <div class="followed-avatar" style="width: 40px; height: 40px; font-size: 1rem;">
                        <?= mb_substr($jc['club_name'], 0, 1) ?>
                    </div>
                    <span style="font-weight: 500; font-size: 0.88rem;"><?= htmlspecialchars($jc['club_name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 已追蹤的社團（僅本人可見）-->
<?php if ($isOwn && !empty($followedClubs)): ?>
<section class="profile-section">
    <h2 class="section-title">追蹤中的社團</h2>
    <div class="profile-club-grid">
        <?php foreach ($followedClubs as $fc): ?>
            <a href="<?= BASE_URL ?>/club.php?id=<?= $fc['club_id'] ?>" class="profile-club-item card card-compact">
                <div class="followed-avatar" style="width: 40px; height: 40px; font-size: 1rem;">
                    <?= mb_substr($fc['club_name'], 0, 1) ?>
                </div>
                <div>
                    <span style="font-weight: 500; font-size: 0.88rem;"><?= htmlspecialchars($fc['club_name']) ?></span>
                    <p style="font-size: 0.75rem; color: var(--color-text-hint); margin-top: 2px;">
                        <?= htmlspecialchars(mb_substr($fc['description'] ?? '', 0, 30)) ?>
                        <?= mb_strlen($fc['description'] ?? '') > 30 ? '...' : '' ?>
                    </p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- 獎懲紀錄（僅本人或行政人員可見）-->
<?php if (!empty($meritDemerits)): ?>
<section class="profile-section">
    <h2 class="section-title">獎懲紀錄</h2>
    <?php foreach ($meritDemerits as $md): ?>
        <div class="card card-compact" style="margin-bottom: 0.5rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <span class="status-badge <?= $md['type'] === 'merit' ? 'status-success' : 'status-danger' ?>">
                        <?= $md['type'] === 'merit' ? '獎勵' : '懲處' ?>
                    </span>
                    <strong style="font-size: 0.88rem; margin-left: 0.5rem;">
                        <?= htmlspecialchars($md['level']) ?>
                    </strong>
                </div>
                <span style="font-size: 0.78rem; color: var(--color-text-hint);">
                    <?= htmlspecialchars($md['semester']) ?>
                </span>
            </div>
            <p style="font-size: 0.82rem; color: var(--color-text-secondary); margin-top: 0.35rem;">
                事由：<?= htmlspecialchars($md['reason']) ?>
            </p>
            <?php if ($md['club_name']): ?>
                <p style="font-size: 0.78rem; color: var(--color-text-hint); margin-top: 0.2rem;">
                    相關社團：<?= htmlspecialchars($md['club_name']) ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
