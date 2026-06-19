<?php
// ============================================================
// 瀏覽量追蹤 API
// POST: target_type=club&target_id=1
// ============================================================

require_once __DIR__ . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { exit; }

$db = getDB();
$targetType = $_POST['target_type'] ?? '';
$targetId = (int)($_POST['target_id'] ?? 0);

if (!in_array($targetType, ['club', 'post', 'event']) || $targetId <= 0) { exit; }

// 取得使用者 ID（如有登入）
session_start();
$userId = $_SESSION['user_id'] ?? null;

$stmt = $db->prepare(
    'INSERT INTO analytics_views (target_type, target_id, user_id) VALUES (?, ?, ?)'
);
$stmt->execute([$targetType, $targetId, $userId]);

echo '1';
