<?php
// ============================================================
// 按讚 API（AJAX 用）
// POST: target_type=post&target_id=123
// 回傳 JSON: { liked: true/false, count: 15 }
// ============================================================

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => '請先登入']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$user = currentUser();
$db = getDB();

$targetType = $_POST['target_type'] ?? '';
$targetId = (int)($_POST['target_id'] ?? 0);

if (!in_array($targetType, ['post', 'event', 'comment']) || $targetId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

// 檢查是否已按讚
$stmt = $db->prepare(
    'SELECT id FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?'
);
$stmt->execute([$user['user_id'], $targetType, $targetId]);
$existing = $stmt->fetchColumn();

if ($existing) {
    // 取消讚
    $stmt = $db->prepare('DELETE FROM likes WHERE id = ?');
    $stmt->execute([$existing]);
    $liked = false;
} else {
    // 按讚
    $stmt = $db->prepare(
        'INSERT INTO likes (user_id, target_type, target_id) VALUES (?, ?, ?)'
    );
    $stmt->execute([$user['user_id'], $targetType, $targetId]);
    $liked = true;
}

// 取得最新按讚數
$stmt = $db->prepare(
    'SELECT COUNT(*) FROM likes WHERE target_type = ? AND target_id = ?'
);
$stmt->execute([$targetType, $targetId]);
$count = (int)$stmt->fetchColumn();

echo json_encode(['liked' => $liked, 'count' => $count]);
