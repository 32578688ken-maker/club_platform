<?php
// ============================================================
// 獎懲申請頁面
// create_merit.php?club_id=1
//
// 社團幹部填寫獎懲建議表 → 提交課指組初核
// 依據：輔仁大學學生獎懲辦法
// 獎勵與懲處分開填報
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();
$clubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// 取得社團
$stmt = $db->prepare('SELECT * FROM clubs WHERE club_id = ? AND is_active = 1');
$stmt->execute([$clubId]);
$club = $stmt->fetch();

if (!$club) {
    http_response_code(404);
    die('找不到此社團。');
}

// 權限：幹部或行政人員
if (!isOfficerOf($clubId) && currentRole() < ROLE_ADMIN) {
    http_response_code(403);
    die('僅限該社團幹部或行政人員使用此功能。');
}

// 取得該社團已通過的成員（填獎懲對象用）
$stmt = $db->prepare(
    'SELECT u.user_id, u.student_id, u.display_name
     FROM club_members cm
     JOIN users u ON cm.user_id = u.user_id
     WHERE cm.club_id = ? AND cm.status = "approved"
     ORDER BY u.student_id'
);
$stmt->execute([$clubId]);
$members = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {

    $type     = $_POST['type'] ?? '';
    $level    = trim($_POST['level'] ?? '');
    $reason   = trim($_POST['reason'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);

    // 驗證
    if (!in_array($type, ['merit', 'demerit'])) {
        $error = '請選擇獎勵或懲處。';
    } elseif (empty($level)) {
        $error = '請選擇獎懲等級。';
    } elseif (empty($reason)) {
        $error = '請填寫獎勵事蹟或違規事蹟，內容需明確具體。';
    } elseif (empty($semester)) {
        $error = '請填寫所屬學期。';
    } elseif ($targetUserId <= 0) {
        $error = '請選擇獎懲對象。';
    } else {
        // 確認對象是該社團成員
        $isMember = false;
        foreach ($members as $m) {
            if ((int)$m['user_id'] === $targetUserId) {
                $isMember = true;
                break;
            }
        }

        if (!$isMember) {
            $error = '獎懲對象必須是該社團的成員。';
        } else {
            $stmt = $db->prepare(
                'INSERT INTO merit_demerits (user_id, club_id, type, level, reason, semester, applied_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $targetUserId, $clubId, $type, $level, $reason, $semester, $user['user_id']
            ]);

            $typeLabel = $type === 'merit' ? '獎勵' : '懲處';
            $success = "{$typeLabel}建議已提交課指組初核！";
        }
    }
}

// --- 取得該社團已提交的獎懲紀錄 ---
$stmt = $db->prepare(
    'SELECT md.*, 
            target.display_name AS target_name, target.student_id AS target_sid,
            applier.display_name AS applier_name
     FROM merit_demerits md
     JOIN users target ON md.user_id = target.user_id
     JOIN users applier ON md.applied_by = applier.user_id
     WHERE md.club_id = ?
     ORDER BY md.created_at DESC
     LIMIT 20'
);
$stmt->execute([$clubId]);
$records = $stmt->fetchAll();

// --- 頁面渲染 ---
$pageTitle = '獎懲申請 — ' . $club['club_name'];
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    [$club['club_name'], BASE_URL . '/club.php?id=' . $clubId],
    ['獎懲申請', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-container" style="max-width: 680px;">
    <h1 class="page-title">學生獎懲建議表</h1>
    <p style="color: var(--color-text-secondary); margin-bottom: 1.5rem;">
        以「<?= htmlspecialchars($club['club_name']) ?>」名義提交獎懲建議
        <span style="font-size: 0.78rem; color: var(--color-text-hint);">（獎勵與懲處請分開填報）</span>
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" class="card" data-confirm="確定要提交此獎懲建議嗎？提交後將送課指組初核。">
        <?= csrfField() ?>

        <fieldset class="form-fieldset">
            <legend class="form-legend">獎懲資訊</legend>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">獎懲類別 <span class="required">*</span></label>
                    <div style="display: flex; gap: 1rem; margin-top: 0.35rem;">
                        <label class="check-item" style="flex: 1; justify-content: center;">
                            <input type="radio" name="type" value="merit"
                                <?= ($_POST['type'] ?? '') === 'merit' ? 'checked' : '' ?> required
                                onchange="updateLevelOptions()">
                            <span style="color: var(--color-success); font-weight: 500;">獎勵</span>
                        </label>
                        <label class="check-item" style="flex: 1; justify-content: center;">
                            <input type="radio" name="type" value="demerit"
                                <?= ($_POST['type'] ?? '') === 'demerit' ? 'checked' : '' ?>
                                onchange="updateLevelOptions()">
                            <span style="color: var(--color-danger); font-weight: 500;">懲處</span>
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="semester">所屬學期 <span class="required">*</span></label>
                    <input type="text" id="semester" name="semester" class="form-input"
                           value="<?= htmlspecialchars($_POST['semester'] ?? '114-2') ?>"
                           placeholder="例：114-2" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="level">獎懲等級 <span class="required">*</span></label>
                <select id="level" name="level" class="form-input" required>
                    <option value="">— 請先選擇獎懲類別 —</option>
                </select>
                <p class="form-hint">
                    獎勵參考：主要幹部表現優異者記小功，其他幹部記嘉獎。如超敘獎勵請詳加說明。
                </p>
            </div>

            <div class="form-group">
                <label class="form-label" for="target_user_id">獎懲對象 <span class="required">*</span></label>
                <select id="target_user_id" name="target_user_id" class="form-input" required>
                    <option value="">— 請選擇社團成員 —</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= $m['user_id'] ?>"
                            <?= (int)($_POST['target_user_id'] ?? 0) === (int)$m['user_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['student_id']) ?>
                            <?= $m['display_name'] ? ' — ' . htmlspecialchars($m['display_name']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($members)): ?>
                    <p class="form-hint" style="color: var(--color-warning);">
                        ⚠ 此社團目前沒有已通過審核的成員，請先審核成員加入申請。
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="reason">
                    獎勵事蹟 / 違規事蹟 <span class="required">*</span>
                </label>
                <textarea id="reason" name="reason" class="form-input" rows="4"
                          placeholder="請明確、具體描述事蹟內容。懲處/獎勵依據及建議內容應與學生獎懲辦法各款規定相符合。"
                          required style="resize: vertical;"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
            </div>
        </fieldset>

        <div style="text-align: center; margin-top: 1rem;">
            <button type="submit" class="btn btn-primary" style="min-width: 200px;">
                提交獎懲建議
            </button>
        </div>
    </form>

    <!-- 已提交的獎懲紀錄 -->
    <?php if (!empty($records)): ?>
    <section style="margin-top: 2rem;">
        <h2 class="section-title">已提交的獎懲紀錄</h2>
        <?php foreach ($records as $r): ?>
            <div class="card card-compact" style="margin-bottom: 0.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span class="status-badge <?= $r['type'] === 'merit' ? 'status-success' : 'status-danger' ?>">
                            <?= $r['type'] === 'merit' ? '獎勵' : '懲處' ?>
                        </span>
                        <strong style="font-size: 0.88rem;"><?= htmlspecialchars($r['level']) ?></strong>
                        <span style="font-size: 0.82rem; color: var(--color-text-secondary);">
                            — <?= htmlspecialchars($r['target_name'] ?: $r['target_sid']) ?>
                        </span>
                    </div>
                    <div>
                        <?php
                        $aStatus = [
                            'pending'  => ['待審核', 'primary'],
                            'approved' => ['已核准', 'success'],
                            'rejected' => ['已退回', 'danger'],
                        ];
                        $as = $aStatus[$r['approval_status']] ?? ['未知', 'secondary'];
                        ?>
                        <span class="status-badge status-<?= $as[1] ?>"><?= $as[0] ?></span>
                    </div>
                </div>
                <p style="font-size: 0.82rem; color: var(--color-text-secondary); margin-top: 0.35rem;">
                    事由：<?= htmlspecialchars(mb_substr($r['reason'], 0, 100)) ?>
                    <?= mb_strlen($r['reason']) > 100 ? '...' : '' ?>
                </p>
                <?php if ($r['approval_status'] === 'rejected' && $r['rejection_reason']): ?>
                    <p style="font-size: 0.82rem; color: var(--color-danger); margin-top: 0.25rem;">
                        退回原因：<?= htmlspecialchars($r['rejection_reason']) ?>
                    </p>
                <?php endif; ?>
                <p style="font-size: 0.75rem; color: var(--color-text-hint); margin-top: 0.25rem;">
                    <?= htmlspecialchars($r['semester']) ?> ｜申請人：<?= htmlspecialchars($r['applier_name']) ?>
                    ｜<?= date('Y/n/j', strtotime($r['created_at'])) ?>
                </p>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
</div>

<script>
function updateLevelOptions() {
    const type = document.querySelector('input[name="type"]:checked')?.value;
    const select = document.getElementById('level');
    select.innerHTML = '';

    if (type === 'merit') {
        const options = ['嘉獎', '小功', '大功', '其他獎勵'];
        options.forEach(o => {
            const opt = document.createElement('option');
            opt.value = o; opt.textContent = o;
            select.appendChild(opt);
        });
    } else if (type === 'demerit') {
        const options = ['警告', '小過', '大過', '其他懲處'];
        options.forEach(o => {
            const opt = document.createElement('option');
            opt.value = o; opt.textContent = o;
            select.appendChild(opt);
        });
    } else {
        const opt = document.createElement('option');
        opt.value = ''; opt.textContent = '— 請先選擇獎懲類別 —';
        select.appendChild(opt);
    }

    // 恢復之前選中的值
    const prev = '<?= htmlspecialchars($_POST['level'] ?? '') ?>';
    if (prev) {
        for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].value === prev) {
                select.selectedIndex = i;
                break;
            }
        }
    }
}
// 頁面載入時初始化
document.addEventListener('DOMContentLoaded', updateLevelOptions);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
