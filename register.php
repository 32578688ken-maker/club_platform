<?php
// ============================================================
// 首次驗證 + 設定密碼頁面
// 流程：
//   1. 輸入驗證碼（從學校信箱取得）
//   2. 驗證碼正確 → 設定密碼
//   3. 密碼設定完成 → 自動登入 → 導回首頁
// ============================================================

require_once __DIR__ . '/includes/auth.php';

// 檢查是否有待驗證的學號
if (!isset($_SESSION['pending_student_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$studentId = $_SESSION['pending_student_id'];
$error = '';
$step = $_SESSION['register_step'] ?? 'verify'; // verify 或 set_password

// --- 處理表單提交 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $db = getDB();

    if ($step === 'verify') {
        // --- 驗證碼檢查 ---
        $code = trim($_POST['verify_code'] ?? '');

        $stmt = $db->prepare(
            'SELECT * FROM users 
             WHERE student_id = ? AND verify_code = ? AND verify_expiry > NOW()'
        );
        $stmt->execute([$studentId, $code]);
        $user = $stmt->fetch();

        if ($user) {
            // 驗證成功，進入密碼設定步驟
            $_SESSION['register_step'] = 'set_password';
            $_SESSION['verified_user_id'] = $user['user_id'];
            $step = 'set_password';
        } else {
            $error = '驗證碼錯誤或已過期。請重新檢查信箱，或返回登入頁面重新取得。';
        }

    } elseif ($step === 'set_password') {
        // --- 設定密碼 ---
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (strlen($password) < 6) {
            $error = '密碼長度至少需要 6 個字元。';
        } elseif ($password !== $passwordConfirm) {
            $error = '兩次輸入的密碼不一致。';
        } else {
            $userId = $_SESSION['verified_user_id'];
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $db->prepare(
                'UPDATE users 
                 SET password_hash = ?, is_verified = TRUE, 
                     verify_code = NULL, verify_expiry = NULL 
                 WHERE user_id = ?'
            );
            $stmt->execute([$hash, $userId]);

            // 取得完整使用者資料並登入
            $stmt = $db->prepare('SELECT * FROM users WHERE user_id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            // 清除暫存
            unset($_SESSION['pending_student_id'], $_SESSION['register_step'], $_SESSION['verified_user_id']);

            // 自動登入
            loginUser($user);
            header('Location: ' . BASE_URL . '/');
            exit;
        }
    }
}

// --- 頁面顯示 ---
$pageTitle = '帳號驗證';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['登入', BASE_URL . '/login.php'],
    ['帳號驗證', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <?php if ($step === 'verify'): ?>

        <h1 class="auth-title">輸入驗證碼</h1>
        <p class="auth-subtitle">
            我們已將 6 位數驗證碼寄送至<br>
            <strong><?= htmlspecialchars($studentId . SCHOOL_EMAIL_DOMAIN) ?></strong>
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="form-group">
                    <label class="form-label" for="verify_code">驗證碼</label>
                    <input
                        type="text"
                        id="verify_code"
                        name="verify_code"
                        class="form-input"
                        placeholder="輸入 6 位數驗證碼"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        required
                        autofocus
                        style="text-align: center; font-size: 1.5rem; letter-spacing: 0.5em;"
                    >
                    <p class="form-hint">驗證碼將在 <?= VERIFY_CODE_EXPIRY ?> 分鐘後失效</p>
                </div>
                <button type="submit" class="btn btn-primary btn-block">驗證</button>
            </form>
        </div>

        <p class="auth-footer">
            沒有收到驗證碼？<a href="<?= BASE_URL ?>/login.php">重新發送</a>
        </p>

        <!-- 開發提示：本機環境可能無法寄信 -->
        <div class="alert alert-warning" style="margin-top: 1rem;">
            <strong>開發模式提示：</strong>
            本機環境可能無法實際寄送郵件。<br>
            請至 phpMyAdmin 查看 users 表中的 verify_code 欄位取得驗證碼。
        </div>

    <?php elseif ($step === 'set_password'): ?>

        <h1 class="auth-title">設定密碼</h1>
        <p class="auth-subtitle">驗證成功！請設定你的登入密碼。</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <?= csrfField() ?>
                <div class="form-group">
                    <label class="form-label" for="password">新密碼</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="至少 6 個字元"
                        minlength="6"
                        required
                        autofocus
                    >
                </div>
                <div class="form-group">
                    <label class="form-label" for="password_confirm">確認密碼</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        class="form-input"
                        placeholder="再次輸入密碼"
                        minlength="6"
                        required
                    >
                </div>
                <button type="submit" class="btn btn-primary btn-block">完成設定</button>
            </form>
        </div>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
