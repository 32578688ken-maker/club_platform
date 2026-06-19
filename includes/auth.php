<?php
// ============================================================
// 權限檢查與 Session 管理
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// --- 角色常數 ---
define('ROLE_GUEST',    1);
define('ROLE_STUDENT',  2);
define('ROLE_ADMIN',    3);  // 行政人員
define('ROLE_SUPER',    4);  // 平台管理者

/**
 * 檢查是否已登入
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * 取得目前登入使用者的資訊
 * 回傳使用者陣列，或未登入時回傳 null
 */
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }

    // 快取在 session 中，避免每次都查資料庫
    if (!isset($_SESSION['user_data'])) {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE user_id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['user_id']]);
        $_SESSION['user_data'] = $stmt->fetch();
    }

    return $_SESSION['user_data'];
}

/**
 * 取得目前使用者的角色
 * 未登入視為訪客
 */
function currentRole(): int {
    $user = currentUser();
    return $user ? (int)$user['role'] : ROLE_GUEST;
}

/**
 * 檢查目前使用者是否為某社團的幹部
 */
function isOfficerOf(int $clubId): bool {
    if (!isLoggedIn()) return false;

    $db = getDB();
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM club_officers WHERE user_id = ? AND club_id = ? AND ended_at IS NULL'
    );
    $stmt->execute([$_SESSION['user_id'], $clubId]);
    return $stmt->fetchColumn() > 0;
}

/**
 * 檢查目前使用者是否為某社團的成員（已通過審核）
 */
function isMemberOf(int $clubId): bool {
    if (!isLoggedIn()) return false;

    $db = getDB();
    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM club_members 
         WHERE user_id = ? AND club_id = ? AND status = "approved"'
    );
    $stmt->execute([$_SESSION['user_id'], $clubId]);
    return $stmt->fetchColumn() > 0;
}

/**
 * 要求最低權限等級
 * 若不符合則導向登入頁面或顯示錯誤
 */
function requireRole(int $minRole): void {
    if (currentRole() < $minRole) {
        if (!isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        http_response_code(403);
        die('您沒有權限存取此頁面。');
    }
}

/**
 * 要求必須是某社團的幹部
 */
function requireOfficer(int $clubId): void {
    requireRole(ROLE_STUDENT);
    if (!isOfficerOf($clubId) && currentRole() < ROLE_SUPER) {
        http_response_code(403);
        die('僅限該社團幹部操作。');
    }
}

/**
 * 產生隨機驗證碼（6 位數字）
 */
function generateVerifyCode(): string {
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * 登入：設定 session
 */
function loginUser(array $user): void {
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['user_data'] = $user;
    session_regenerate_id(true);  // 防止 session fixation 攻擊
}

/**
 * 登出：清除 session
 */
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']
        );
    }
    session_destroy();
}

/**
 * 簡易的 CSRF token 產生與驗證
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): bool {
    return isset($_POST['csrf_token']) 
        && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}
