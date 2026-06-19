<?php
// ============================================================
// 活動留言 API（AJAX 用）
// GET:  post_id=123 → 取得該貼文的留言
// POST: post_id=123&content=留言內容 → 新增留言
// ============================================================

require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $postId = (int)($_GET['post_id'] ?? 0);
    if ($postId <= 0) {
        echo '[]';
        exit;
    }

    // 使用 post_comments 表（如果不存在就用通用方式）
    // 我們複用 comments 表，但用 post_id 欄位區分
    // 先檢查 comments 表是否有 post_id 欄位
    // 為了不改動 comments 表結構，我們建立一個新的查詢方式
    // 使用 likes 表的 target_type='post_comment' 概念
    // 實際上，活動留言存在一個新表 post_comments

    $stmt = $db->prepare(
        'SELECT pc.*, u.display_name, u.student_id
         FROM post_comments pc
         JOIN users u ON pc.user_id = u.user_id
         WHERE pc.post_id = ?
         ORDER BY pc.created_at ASC'
    );
    $stmt->execute([$postId]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 格式化時間
    foreach ($comments as &$c) {
        $c['created_at_formatted'] = date('n/j H:i', strtotime($c['created_at']));
        $c['display'] = $c['display_name'] ?: $c['student_id'];
    }

    echo json_encode($comments, JSON_UNESCAPED_UNICODE);

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['error' => '請先登入']);
        exit;
    }

    $user = currentUser();
    $postId = (int)($_POST['post_id'] ?? 0);
    $content = trim($_POST['content'] ?? '');

    if ($postId <= 0 || empty($content)) {
        http_response_code(400);
        echo json_encode(['error' => '請填寫留言內容']);
        exit;
    }

    $stmt = $db->prepare(
        'INSERT INTO post_comments (post_id, user_id, content) VALUES (?, ?, ?)'
    );
    $stmt->execute([$postId, $user['user_id'], $content]);

    echo json_encode([
        'success' => true,
        'comment' => [
            'display' => $user['display_name'] ?: $user['student_id'],
            'content' => $content,
            'created_at_formatted' => date('n/j H:i'),
        ]
    ], JSON_UNESCAPED_UNICODE);
}
