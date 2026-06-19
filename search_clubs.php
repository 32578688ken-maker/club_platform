<?php
// ============================================================
// 社團搜尋 API（AJAX 用）
// search_clubs.php?q=吉他
// 回傳 JSON，支援部分名稱搜尋（打 1-2 個字即可）
// ============================================================

require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if (mb_strlen($q) < 1) {
    echo '[]';
    exit;
}

$db = getDB();
$stmt = $db->prepare(
    'SELECT cl.club_id, cl.club_name, cat.category_name
     FROM clubs cl
     JOIN club_categories cat ON cl.category_id = cat.category_id
     WHERE cl.is_active = 1 AND cl.club_name LIKE ?
     ORDER BY cl.club_name
     LIMIT 10'
);
$stmt->execute(['%' . $q . '%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($results, JSON_UNESCAPED_UNICODE);
