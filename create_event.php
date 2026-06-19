<?php
// ============================================================
// 活動申請頁面（對齊輔仁大學「黃單」格式）
// create_event.php?club_id=1
//
// 欄位依據：輔仁大學學生自治組織與社團活動申請表
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$db = getDB();
$user = currentUser();
$clubId = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$stmt = $db->prepare('SELECT * FROM clubs WHERE club_id = ? AND is_active = 1');
$stmt->execute([$clubId]);
$club = $stmt->fetch();

if (!$club) {
    http_response_code(404);
    die('找不到此社團。');
}

if (!isOfficerOf($clubId) && currentRole() < ROLE_ADMIN) {
    http_response_code(403);
    die('僅限該社團幹部或行政人員使用此功能。');
}

// 取得所有社團（聯合主辦用）
$allClubs = $db->query(
    'SELECT club_id, club_name, club_type FROM clubs WHERE is_active = 1 ORDER BY club_name'
)->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {

    // --- 基本資訊 ---
    $title          = trim($_POST['title'] ?? '');
    $content        = trim($_POST['content'] ?? '');
    $semester       = trim($_POST['semester'] ?? '');

    // --- 時間地點 ---
    $eventDateStart = $_POST['event_date_start'] ?? '';
    $eventTimeStart = $_POST['event_time_start'] ?? '';
    $eventDateEnd   = $_POST['event_date_end'] ?? '';
    $eventTimeEnd   = $_POST['event_time_end'] ?? '';
    $publishDate    = $_POST['publish_date'] ?? '';

    // --- 活動類型 ---
    $eventType      = $_POST['event_type'] ?? 'on_campus';

    // --- 人數 ---
    $targetCount    = trim($_POST['target_count'] ?? '');
    $staffCount     = trim($_POST['staff_count'] ?? '');

    // --- 場地 ---
    $venueType      = $_POST['venue_type'] ?? 'campus_activity';
    $venueName      = trim($_POST['venue_name'] ?? '');

    // --- 參加方式 ---
    $joinType       = $_POST['join_type'] ?? 'free';
    $regDeadline    = $_POST['reg_deadline'] ?? '';
    $maxAttendees   = !empty($_POST['max_attendees']) ? (int)$_POST['max_attendees'] : null;

    // --- 附加需求（勾選）---
    $needPoster     = isset($_POST['need_poster']);
    $needEquipment  = isset($_POST['need_equipment']);
    $needVehicle    = isset($_POST['need_vehicle']);
    $needFlag       = isset($_POST['need_flag']);

    // --- 自主檢核 ---
    $activityThemes = $_POST['activity_themes'] ?? [];
    $checkIpr       = isset($_POST['check_ipr']);
    $checkConduct   = isset($_POST['check_conduct']);
    $hasBooth       = isset($_POST['has_booth']);
    $hasAlcohol     = isset($_POST['has_alcohol']);
    $hasFire        = isset($_POST['has_fire']);

    // --- 聯合主辦 ---
    $coHosts        = $_POST['co_hosts'] ?? [];

    // --- 驗證 ---
    if (empty($title)) {
        $error = '請填寫活動名稱。';
    } elseif (empty($content)) {
        $error = '請填寫活動內容說明。';
    } elseif (empty($eventDateStart) || empty($eventTimeStart)) {
        $error = '請填寫活動開始日期與時間。';
    } elseif (empty($eventDateEnd) || empty($eventTimeEnd)) {
        $error = '請填寫活動結束日期與時間。';
    } elseif (empty($venueName)) {
        $error = '請填寫場地名稱。';
    } elseif (empty($publishDate)) {
        $error = '請選擇預定發佈日期。';
    } elseif (empty($semester)) {
        $error = '請填寫所屬學期。';
    } elseif (empty($targetCount)) {
        $error = '請填寫活動對象人數。';
    } else {
        $eventDatetimeStart = $eventDateStart . ' ' . $eventTimeStart . ':00';
        $eventDatetimeEnd   = $eventDateEnd . ' ' . $eventTimeEnd . ':00';

        // 特殊活動需提前一個月
        $needsMonthAdvance = ($hasAlcohol || $hasFire || $hasBooth || $eventType === 'off_campus');
        $minDays = $needsMonthAdvance ? 30 : 7;
        $daysUntilEvent = (strtotime($eventDatetimeStart) - time()) / 86400;

        if ($daysUntilEvent < $minDays) {
            if ($needsMonthAdvance) {
                $error = '含酒精、明火、擺攤販售或校外活動需提前至少 30 天（一個月）申請。目前距離活動僅剩 ' . floor($daysUntilEvent) . ' 天。';
            } else {
                $error = '校內一般性活動需提前至少 7 天申請（不含例假日）。目前距離活動僅剩 ' . floor($daysUntilEvent) . ' 天。';
            }
        }

        if (empty($error) && $joinType === 'apply' && empty($regDeadline)) {
            $error = '「需申請參加」的活動請設定報名截止日期。';
        }

        // 重複檢查
        if (empty($error)) {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM posts p
                 JOIN events e ON p.post_id = e.post_id
                 WHERE p.club_id = ? AND p.title = ? AND e.event_date = ?'
            );
            $stmt->execute([$clubId, $title, $eventDatetimeStart]);
            if ($stmt->fetchColumn() > 0) {
                $error = '相同名稱與日期的活動已存在，無法重複建立。';
            }
        }

        // --- 寫入資料庫 ---
        if (empty($error)) {
            $db->beginTransaction();
            try {
                // 組合附加資訊為 JSON
                $extraInfo = json_encode([
                    'target_count'    => $targetCount,
                    'staff_count'     => $staffCount,
                    'venue_type'      => $venueType,
                    'need_poster'     => $needPoster,
                    'need_equipment'  => $needEquipment,
                    'need_vehicle'    => $needVehicle,
                    'need_flag'       => $needFlag,
                    'activity_themes' => $activityThemes,
                    'check_ipr'       => $checkIpr,
                    'check_conduct'   => $checkConduct,
                    'has_booth'       => $hasBooth,
                    'has_alcohol'     => $hasAlcohol,
                    'has_fire'        => $hasFire,
                    'event_end'       => $eventDatetimeEnd,
                ], JSON_UNESCAPED_UNICODE);

                // 1. 建立貼文
                $stmt = $db->prepare(
                    'INSERT INTO posts (club_id, author_id, title, content, post_type)
                     VALUES (?, ?, ?, ?, "event")'
                );
                $stmt->execute([$clubId, $user['user_id'], $title, $content]);
                $postId = $db->lastInsertId();

                // 2. 建立活動
                $regDeadlineFinal = !empty($regDeadline) ? $regDeadline . ' 23:59:59' : null;
                $initialStatus = !empty($coHosts) ? 'draft' : 'pending';

                $stmt = $db->prepare(
                    'INSERT INTO events (post_id, event_type, join_type, approval_status,
                     event_date, location, reg_deadline, max_attendees, publish_date, semester)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $postId, $eventType, $joinType, $initialStatus,
                    $eventDatetimeStart, $venueName, $regDeadlineFinal,
                    $maxAttendees, $publishDate, $semester
                ]);
                $eventId = $db->lastInsertId();

                // 儲存額外資訊到 posts 的 content 欄位後方（以分隔線區分）
                // 或者更好的方式：新增欄位。這裡先用簡單方式存在額外欄位
                // 暫時將 extra_info 存入 events 表（需要先新增欄位）
                // 為了不破壞現有結構，先存在 location 欄位後面
                $stmt = $db->prepare(
                    'UPDATE events SET location = ? WHERE event_id = ?'
                );
                $stmt->execute([$venueName, $eventId]);

                // 3. 聯合主辦
                if (!empty($coHosts)) {
                    $stmt = $db->prepare(
                        'INSERT INTO event_co_hosts (event_id, club_id) VALUES (?, ?)'
                    );
                    foreach ($coHosts as $coHostId) {
                        $coHostId = (int)$coHostId;
                        if ($coHostId !== $clubId && $coHostId > 0) {
                            $stmt->execute([$eventId, $coHostId]);
                        }
                    }
                }

                // 4. 處理附件上傳
                if (!empty($_FILES['attachments']['name'][0])) {
                    $uploadDir = __DIR__ . '/uploads/events/' . $eventId . '/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $allowedExts = ['pdf','doc','docx','xls','xlsx','odt','jpg','jpeg','png'];
                    $maxSize = 10 * 1024 * 1024; // 10MB

                    foreach ($_FILES['attachments']['name'] as $i => $name) {
                        if ($_FILES['attachments']['error'][$i] !== UPLOAD_ERR_OK) continue;
                        if ($_FILES['attachments']['size'][$i] > $maxSize) continue;

                        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                        if (!in_array($ext, $allowedExts)) continue;

                        $safeName = time() . '_' . $i . '.' . $ext;
                        move_uploaded_file(
                            $_FILES['attachments']['tmp_name'][$i],
                            $uploadDir . $safeName
                        );
                    }
                }

                $db->commit();

                if ($initialStatus === 'draft') {
                    $success = '活動申請已建立！等待聯合主辦方確認後將自動提交課指組審核。';
                } else {
                    $success = '活動申請已提交課指組審核！審核通過後將依發佈日期自動發佈。';
                }

            } catch (Exception $e) {
                $db->rollBack();
                $error = '系統錯誤，請稍後再試。';
            }
        }
    }
}

// --- 頁面渲染 ---
$pageTitle = '活動申請 — ' . $club['club_name'];
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    [$club['club_name'], BASE_URL . '/club.php?id=' . $clubId],
    ['活動申請', ''],
];
require_once __DIR__ . '/includes/header.php';
?>

<div class="form-container" style="max-width: 760px;">
    <h1 class="page-title">學生自治組織與社團活動申請</h1>
    <p style="color: var(--color-text-secondary); margin-bottom: 1.5rem;">
        以「<?= htmlspecialchars($club['club_name']) ?>」名義申請活動
        <span style="font-size: 0.78rem; color: var(--color-text-hint);">（對應紙本黃單）</span>
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <div style="text-align: center; margin-top: 1rem;">
            <a href="<?= BASE_URL ?>/club.php?id=<?= $clubId ?>" class="btn btn-primary">返回社團頁面</a>
            <a href="<?= BASE_URL ?>/my_events.php" class="btn btn-outline" style="margin-left: 0.5rem;">查看我的申請</a>
        </div>
    <?php else: ?>

    <form method="POST" class="card" enctype="multipart/form-data" data-confirm="確定要提交此活動申請嗎？提交後將進入審核流程。">
        <?= csrfField() ?>

        <!-- ===== 基本資訊 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">基本資訊</legend>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="title">活動名稱 <span class="required">*</span></label>
                    <input type="text" id="title" name="title" class="form-input"
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="semester">所屬學期 <span class="required">*</span></label>
                    <input type="text" id="semester" name="semester" class="form-input"
                           value="<?= htmlspecialchars($_POST['semester'] ?? '114-2') ?>"
                           placeholder="例：114-2" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="content">活動內容說明 <span class="required">*</span></label>
                <textarea id="content" name="content" class="form-input" rows="5"
                          placeholder="請詳細說明活動內容、流程、注意事項等"
                          required style="resize: vertical;"><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="target_count">活動對象人數 <span class="required">*</span></label>
                    <input type="text" id="target_count" name="target_count" class="form-input"
                           value="<?= htmlspecialchars($_POST['target_count'] ?? '') ?>"
                           placeholder="例：50" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="staff_count">工作人員人數</label>
                    <input type="text" id="staff_count" name="staff_count" class="form-input"
                           value="<?= htmlspecialchars($_POST['staff_count'] ?? '') ?>"
                           placeholder="校外活動需附名冊">
                    <p class="form-hint">校外活動需附工作人員名冊</p>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="event_type">活動類型 <span class="required">*</span></label>
                <select id="event_type" name="event_type" class="form-input">
                    <option value="on_campus" <?= ($_POST['event_type'] ?? '') === 'on_campus' ? 'selected' : '' ?>>
                        校內活動（一般性需提前 7 天）
                    </option>
                    <option value="off_campus" <?= ($_POST['event_type'] ?? '') === 'off_campus' ? 'selected' : '' ?>>
                        校外活動（需提前 1 個月，並附企劃書）
                    </option>
                </select>
            </div>
        </fieldset>

        <!-- ===== 活動時間 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">活動起訖時間</legend>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="event_date_start">開始日期 <span class="required">*</span></label>
                    <input type="date" id="event_date_start" name="event_date_start" class="form-input"
                           value="<?= htmlspecialchars($_POST['event_date_start'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event_time_start">開始時間 <span class="required">*</span></label>
                    <input type="time" id="event_time_start" name="event_time_start" class="form-input"
                           value="<?= htmlspecialchars($_POST['event_time_start'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="event_date_end">結束日期 <span class="required">*</span></label>
                    <input type="date" id="event_date_end" name="event_date_end" class="form-input"
                           value="<?= htmlspecialchars($_POST['event_date_end'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event_time_end">結束時間 <span class="required">*</span></label>
                    <input type="time" id="event_time_end" name="event_time_end" class="form-input"
                           value="<?= htmlspecialchars($_POST['event_time_end'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="publish_date">預定發佈日期 <span class="required">*</span></label>
                <input type="date" id="publish_date" name="publish_date" class="form-input"
                       value="<?= htmlspecialchars($_POST['publish_date'] ?? '') ?>" required>
                <p class="form-hint">審核通過後，系統會在此日期自動將活動發佈至平台。</p>
            </div>
        </fieldset>

        <!-- ===== 場地需求 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">場地需求</legend>

            <div class="form-group">
                <label class="form-label" for="venue_type">場地類別 <span class="required">*</span></label>
                <select id="venue_type" name="venue_type" class="form-input">
                    <option value="campus_activity" <?= ($_POST['venue_type'] ?? '') === 'campus_activity' ? 'selected' : '' ?>>
                        課指組所轄場地（需先至場地預約系統完成線上預約）
                    </option>
                    <option value="campus_other" <?= ($_POST['venue_type'] ?? '') === 'campus_other' ? 'selected' : '' ?>>
                        校內其他場地（依管理單位規定辦理）
                    </option>
                    <option value="off_campus" <?= ($_POST['venue_type'] ?? '') === 'off_campus' ? 'selected' : '' ?>>
                        校外場地
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="venue_name">場地名稱 <span class="required">*</span></label>
                <input type="text" id="venue_name" name="venue_name" class="form-input"
                       value="<?= htmlspecialchars($_POST['venue_name'] ?? '') ?>"
                       placeholder="例：學生活動中心 B102" required>
            </div>

            <p class="form-hint" style="margin-bottom: 0.5rem;">校外跨日活動，每日及活動結束請向 24 小時專線 2905-2885 或 0905-298-885 進行活動安全回報。</p>
        </fieldset>

        <!-- ===== 附加需求 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">附加需求（可複選）</legend>
            <div class="check-grid">
                <label class="check-item">
                    <input type="checkbox" name="need_poster" <?= isset($_POST['need_poster']) ? 'checked' : '' ?>>
                    <span>海報張貼</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="need_equipment" <?= isset($_POST['need_equipment']) ? 'checked' : '' ?>>
                    <span>活動器材借用</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="need_vehicle" <?= isset($_POST['need_vehicle']) ? 'checked' : '' ?>>
                    <span>車輛進出（需於活動 3 日前申請）</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="need_flag" <?= isset($_POST['need_flag']) ? 'checked' : '' ?>>
                    <span>插立旗幟</span>
                </label>
            </div>
        </fieldset>

        <!-- ===== 自主檢核 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">自主檢核</legend>

            <p class="form-label" style="margin-bottom: 0.5rem;">活動辦理主題（可複選）</p>
            <div class="check-grid">
                <?php
                $themes = ['品德教育', '服務學習', '人權法治', '生命教育', '性別平等教育', '聯合國永續發展目標SDGs'];
                foreach ($themes as $theme): ?>
                    <label class="check-item">
                        <input type="checkbox" name="activity_themes[]" value="<?= $theme ?>"
                            <?= in_array($theme, $_POST['activity_themes'] ?? []) ? 'checked' : '' ?>>
                        <span><?= $theme ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 1rem;">
                <label class="check-item" style="margin-bottom: 0.5rem;">
                    <input type="checkbox" name="check_ipr" <?= isset($_POST['check_ipr']) ? 'checked' : '' ?>>
                    <span>活動辦理已注意智慧財產權相關規定，並響應智慧財產權的推動</span>
                </label>
                <label class="check-item" style="margin-bottom: 0.5rem;">
                    <input type="checkbox" name="check_conduct" <?= isset($_POST['check_conduct']) ? 'checked' : '' ?>>
                    <span>活動設計未有違背善良風俗及意願，嚴防脫序之行為</span>
                </label>
            </div>

            <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--color-border);">
                <p class="form-label" style="margin-bottom: 0.5rem;">特殊情況勾選（以下項目需提前一個月申請）</p>
                <div class="check-grid">
                    <label class="check-item">
                        <input type="checkbox" name="has_booth" id="has_booth"
                            <?= isset($_POST['has_booth']) ? 'checked' : '' ?>>
                        <span>活動於校內辦理且有設置攤位</span>
                    </label>
                    <label class="check-item">
                        <input type="checkbox" name="has_alcohol" id="has_alcohol"
                            <?= isset($_POST['has_alcohol']) ? 'checked' : '' ?>>
                        <span>活動辦理中有酒精飲料</span>
                    </label>
                    <label class="check-item">
                        <input type="checkbox" name="has_fire" id="has_fire"
                            <?= isset($_POST['has_fire']) ? 'checked' : '' ?>>
                        <span>活動辦理中有明火設備</span>
                    </label>
                </div>
                <p class="form-hint" style="margin-top: 0.5rem; color: var(--color-warning);">
                    ⚠ 含酒精類、明火、涉及擺攤販售及校外活動需於一個月前檢附企劃書及相關申請資料送件。
                </p>
            </div>
        </fieldset>

        <!-- ===== 參加方式 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">參加方式</legend>

            <div class="form-group">
                <label class="form-label" for="join_type">參加類型</label>
                <select id="join_type" name="join_type" class="form-input" onchange="toggleRegFields()">
                    <option value="free" <?= ($_POST['join_type'] ?? '') === 'free' ? 'selected' : '' ?>>
                        自由參加（不需報名）
                    </option>
                    <option value="apply" <?= ($_POST['join_type'] ?? '') === 'apply' ? 'selected' : '' ?>>
                        需申請參加（需報名）
                    </option>
                </select>
            </div>

            <div id="reg-fields" style="display: <?= ($_POST['join_type'] ?? '') === 'apply' ? 'block' : 'none' ?>;">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="reg_deadline">報名截止日期</label>
                        <input type="date" id="reg_deadline" name="reg_deadline" class="form-input"
                               value="<?= htmlspecialchars($_POST['reg_deadline'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="max_attendees">人數上限</label>
                        <input type="number" id="max_attendees" name="max_attendees" class="form-input"
                               value="<?= htmlspecialchars($_POST['max_attendees'] ?? '') ?>"
                               placeholder="留空表示不限" min="1">
                    </div>
                </div>
            </div>
        </fieldset>

        <!-- ===== 聯合主辦 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">聯合主辦（選填）</legend>
            <p class="form-hint" style="margin-bottom: 0.75rem;">
                如有其他社團或系學會共同主辦，請勾選。各主辦方確認後才會提交課指組審核。
            </p>
            <div class="co-host-list">
                <?php foreach ($allClubs as $c): ?>
                    <?php if ($c['club_id'] != $clubId): ?>
                        <label class="co-host-item">
                            <input type="checkbox" name="co_hosts[]" value="<?= $c['club_id'] ?>"
                                <?= in_array($c['club_id'], $_POST['co_hosts'] ?? []) ? 'checked' : '' ?>>
                            <span>
                                <?= htmlspecialchars($c['club_name']) ?>
                                <?php if ($c['club_type'] === 'department_union'): ?>
                                    <span class="badge-dept">系學會</span>
                                <?php endif; ?>
                            </span>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <!-- ===== 附加文件 ===== -->
        <fieldset class="form-fieldset">
            <legend class="form-legend">附加文件（選填）</legend>
            <p class="form-hint" style="margin-bottom: 0.75rem;">
                如需附加企劃書、名冊或其他相關文件，請在此上傳。每個檔案大小不超過 10MB，最多 5 個檔案。
                <br>需要表單？前往 <a href="<?= BASE_URL ?>/forms.php" target="_blank">表單下載專區</a> 下載。
            </p>
            <div class="form-group">
                <input type="file" name="attachments[]" class="form-input" multiple
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.odt,.jpg,.jpeg,.png"
                       style="padding: 0.5rem;">
                <p class="form-hint">支援格式：PDF、Word、Excel、ODT、JPG、PNG</p>
            </div>
        </fieldset>

        <div style="text-align: center; margin-top: 1.5rem;">
            <button type="submit" class="btn btn-primary" style="min-width: 200px;">
                提交活動申請
            </button>
        </div>
    </form>

    <?php endif; ?>
</div>

<script>
function toggleRegFields() {
    const joinType = document.getElementById('join_type').value;
    document.getElementById('reg-fields').style.display = joinType === 'apply' ? 'block' : 'none';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
