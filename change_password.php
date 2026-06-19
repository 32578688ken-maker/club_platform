<?php
// ============================================================
// 修改密碼
// change_password.php
// ============================================================

require_once __DIR__ . '/includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$db = getDB();
$user = currentUser();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenOk = isset($_POST['csrf_token'])
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

    if ($tokenOk) {
        $oldPw   = $_POST['old_password'] ?? '';
        $newPw   = $_POST['new_password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        // 取得目前密碼雜湊
        $stmt = $db->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$user['user_id']]);
        $currentHash = $stmt->fetchColumn();

        if (!password_verify($oldPw, $currentHash)) {
            $message = '舊密碼不正確。';
            $messageType = 'danger';
        } elseif (strlen($newPw) < 6) {
            $message = '新密碼長度至少需要 6 個字元。';
            $messageType = 'danger';
        } elseif ($newPw !== $confirmPw) {
            $message = '兩次輸入的新密碼不一致。';
            $messageType = 'danger';
        } elseif ($oldPw === $newPw) {
            $message = '新密碼不可與舊密碼相同。';
            $messageType = 'danger';
        } else {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([$newHash, $user['user_id']]);

            $message = '密碼已成功更新！';
            $messageType = 'success';
        }
    }
}

$pageTitle = '修改密碼';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['個人頁面', BASE_URL . '/profile.php'],
    ['修改密碼', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <h1 class="auth-title">修改密碼</h1>
    <p class="auth-subtitle">請輸入舊密碼以驗證身份，然後設定新密碼。</p>

    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" data-confirm="確定要更改密碼嗎？">
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="old_password">舊密碼 <span class="required">*</span></label>
                <input type="password" id="old_password" name="old_password" class="form-input"
                       placeholder="輸入目前的密碼" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="new_password">新密碼 <span class="required">*</span></label>
                <input type="password" id="new_password" name="new_password" class="form-input"
                       placeholder="至少 6 個字元" minlength="6" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">確認新密碼 <span class="required">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input"
                       placeholder="再次輸入新密碼" minlength="6" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">更改密碼</button>
        </form>
    </div>

    <p class="auth-footer">
        <a href="<?= BASE_URL ?>/profile.php">返回個人頁面</a>
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
