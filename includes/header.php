<?php
// ============================================================
// 共用頁首 — 導覽列 + 麵包屑
// ============================================================
// 使用前請在頁面中設定：
//   $pageTitle = '頁面標題';
//   $breadcrumbs = [['首頁', '/club_platform/'], ['社團分類', '']];
// ============================================================

if (!isset($pageTitle)) $pageTitle = '社團資訊整合平台';
if (!isset($breadcrumbs)) $breadcrumbs = [];

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — 社團資訊整合平台</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>">
</head>
<body>

<!-- 頂部導覽列 -->
<nav class="navbar">
    <div class="navbar-inner">
        <a href="<?= BASE_URL ?>/" class="navbar-brand">社團平台</a>

        <div class="navbar-links">
            <a href="<?= BASE_URL ?>/">首頁</a>
            <a href="<?= BASE_URL ?>/categories.php">社團分類</a>
            <a href="<?= BASE_URL ?>/forms.php">表單下載</a>
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/my_events.php">我的申請</a>
                <a href="<?= BASE_URL ?>/confirm_cohost.php">聯合主辦</a>
            <?php endif; ?>
            <?php if (currentRole() >= ROLE_ADMIN): ?>
                <a href="<?= BASE_URL ?>/admin/review_events.php">活動審核</a>
                <a href="<?= BASE_URL ?>/admin/review_merits.php">獎懲審核</a>
                <a href="<?= BASE_URL ?>/admin/analytics.php">數據統計</a>
            <?php endif; ?>
        </div>

        <div class="navbar-auth">
            <?php if ($user): ?>
                <a href="<?= BASE_URL ?>/profile.php" class="navbar-user" style="text-decoration: none;">
                    <?= htmlspecialchars($user['display_name'] ?: $user['student_id']) ?>
                </a>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-sm btn-outline">登出</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-sm btn-primary">登入</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- 麵包屑 -->
<?php if (!empty($breadcrumbs)): ?>
<div class="breadcrumb-bar">
    <div class="breadcrumb-inner">
        <?php foreach ($breadcrumbs as $i => $crumb): ?>
            <?php if ($i > 0): ?>
                <span class="breadcrumb-sep">›</span>
            <?php endif; ?>
            <?php if (!empty($crumb[1])): ?>
                <a href="<?= htmlspecialchars($crumb[1]) ?>"><?= htmlspecialchars($crumb[0]) ?></a>
            <?php else: ?>
                <span class="breadcrumb-current"><?= htmlspecialchars($crumb[0]) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- 主內容開始 -->
<main class="main-content">
