<?php
// ============================================================
// 登入頁面
// 流程：
//   1. 輸入學號
//   2. 若帳號尚未驗證 → 寄驗證碼 → 導向 register.php
//   3. 若帳號已驗證 → 輸入密碼登入
// ============================================================

require_once __DIR__ . '/includes/auth.php';

// 已登入就導回首頁
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$error = '';
$step = 'student_id'; // 預設步驟：輸入學號

// --- 處理表單提交 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {

    $studentId = trim($_POST['student_id'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (!empty($studentId)) {
        $db = getDB();

        // 查找使用者
        $stmt = $db->prepare('SELECT * FROM users WHERE student_id = ? AND is_active = 1');
        $stmt->execute([$studentId]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = '此學號不存在於系統中。請確認輸入是否正確。';
        } elseif (!$user['is_verified']) {
            // --- 尚未驗證：產生驗證碼並寄送 ---
            $code = generateVerifyCode();
            $expiry = date('Y-m-d H:i:s', strtotime('+' . VERIFY_CODE_EXPIRY . ' minutes'));

            $stmt = $db->prepare(
                'UPDATE users SET verify_code = ?, verify_expiry = ? WHERE user_id = ?'
            );
            $stmt->execute([$code, $expiry, $user['user_id']]);

            // 寄送驗證碼信件
            $email = $user['email'];
            $subject = '社團平台 — 帳號驗證碼';
            $body = "您的驗證碼為：{$code}\n\n此驗證碼將在 " . VERIFY_CODE_EXPIRY . " 分鐘後失效。\n如非本人操作，請忽略此信件。";
            $headers = "From: noreply@club-platform.fju.edu.tw\r\n"
                     . "Content-Type: text/plain; charset=UTF-8\r\n";

            // mail() 在本機開發環境可能無法實際寄送
            // 開發階段可以直接看資料庫中的 verify_code
            @mail($email, $subject, $body, $headers);

            // 將學號存入 session，導向驗證頁面
            $_SESSION['pending_student_id'] = $studentId;
            header('Location: ' . BASE_URL . '/register.php');
            exit;

        } else {
            // --- 帳號已驗證：檢查是否有密碼輸入 ---
            if (!empty($password)) {
                // 驗證密碼
                if (password_verify($password, $user['password_hash'])) {
                    loginUser($user);
                    header('Location: ' . BASE_URL . '/');
                    exit;
                } else {
                    $error = '密碼錯誤，請重新輸入。';
                    $step = 'password';
                    $_POST['student_id'] = $studentId; // 保留學號
                }
            } else {
                // 顯示密碼輸入欄位
                $step = 'password';
            }
        }
    } else {
        $error = '請輸入學號。';
    }
}

// --- 頁面顯示 ---
$pageTitle = '登入';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['登入', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-container">
    <h1 class="auth-title">歡迎回來</h1>
    <p class="auth-subtitle">使用你的學號登入社團資訊整合平台</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="">
            <?= csrfField() ?>

            <!-- 步驟 1：輸入學號 -->
            <div class="form-group">
                <label class="form-label" for="student_id">學號</label>
                <input
                    type="text"
                    id="student_id"
                    name="student_id"
                    class="form-input"
                    placeholder="請輸入你的學號"
                    value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>"
                    required
                    <?= $step === 'password' ? 'readonly' : 'autofocus' ?>
                >
                <p class="form-hint">首次登入會寄送驗證碼至 學號<?= SCHOOL_EMAIL_DOMAIN ?></p>
            </div>

            <!-- 步驟 2：輸入密碼（帳號已驗證過的使用者） -->
            <?php if ($step === 'password'): ?>
                <div class="form-group">
                    <label class="form-label" for="password">密碼</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="請輸入密碼"
                        required
                        autofocus
                    >
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block">
                <?= $step === 'password' ? '登入' : '下一步' ?>
            </button>
        </form>
    </div>

    <p class="auth-footer">
        首次使用？輸入學號後系統將引導你完成帳號設定。
    </p>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
