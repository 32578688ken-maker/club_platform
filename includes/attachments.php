<?php
// ============================================================
// 附件顯示元件
// includes/attachments.php
// 用法：showAttachments($eventId);
// ============================================================

function getAttachments(int $eventId): array {
    $dir = __DIR__ . '/../uploads/events/' . $eventId . '/';
    if (!is_dir($dir)) return [];

    $files = [];
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        $files[] = [
            'name' => $f,
            'ext'  => $ext,
            'size' => filesize($dir . $f),
            'url'  => BASE_URL . '/uploads/events/' . $eventId . '/' . $f,
        ];
    }
    return $files;
}

function showAttachments(int $eventId): void {
    $files = getAttachments($eventId);
    if (empty($files)) return;

    $extIcons = [
        'pdf' => '📄', 'doc' => '📝', 'docx' => '📝',
        'xls' => '📊', 'xlsx' => '📊', 'odt' => '📝',
        'jpg' => '🖼', 'jpeg' => '🖼', 'png' => '🖼',
    ];

    echo '<div class="attachments-box">';
    echo '<p class="attachments-title">📎 附加文件（' . count($files) . '）</p>';
    foreach ($files as $file) {
        $icon = $extIcons[$file['ext']] ?? '📁';
        $sizeKB = round($file['size'] / 1024);
        $sizeLabel = $sizeKB > 1024 ? round($sizeKB / 1024, 1) . ' MB' : $sizeKB . ' KB';
        echo '<a href="' . htmlspecialchars($file['url']) . '" target="_blank" class="attachment-item">';
        echo '<span class="attachment-icon">' . $icon . '</span>';
        echo '<span class="attachment-name">' . htmlspecialchars($file['name']) . '</span>';
        echo '<span class="attachment-size">' . $sizeLabel . '</span>';
        echo '</a>';
    }
    echo '</div>';
}
