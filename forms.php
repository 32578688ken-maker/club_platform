<?php
// ============================================================
// 表單下載專區
// forms.php
// 直接連結到課指組原有的檔案下載網址
// ============================================================

require_once __DIR__ . '/includes/auth.php';

$pageTitle = '表單下載專區';
$breadcrumbs = [
    ['首頁', BASE_URL . '/'],
    ['表單下載', ''],
];
require_once __DIR__ . '/includes/header.php';

// 下載基底 URL
$dlBase = 'https://activity.fju.edu.tw/DownloadSubLabelFileServlet?menuID=4&labelID=21';

// 所有表單分類
$formCategories = [
    [
        'icon' => '📋',
        'title' => '活動申請資料',
        'files' => [
            ['活動名冊', $dlBase . '&subLabelID=861&fileID=2'],
            ['車輛進出知會單 1140729', $dlBase . '&subLabelID=861&fileID=3'],
            ['活動申請表（黃單）1141120', $dlBase . '&subLabelID=861&fileID=4'],
        ],
    ],
    [
        'icon' => '🍷',
        'title' => '辦理提供酒精飲品活動相關文件',
        'files' => [
            ['辦理提供酒精飲品活動辦理實施要點', $dlBase . '&subLabelID=821&fileID=1'],
            ['酒精飲品活動辦理須知', $dlBase . '&subLabelID=821&fileID=2'],
        ],
    ],
    [
        'icon' => '🏪',
        'title' => '臨時攤位申請文件',
        'files' => [
            ['附表一、攤位圖冊', $dlBase . '&subLabelID=890&fileID=1'],
            ['附表二、一般臨時攤位申請表', $dlBase . '&subLabelID=890&fileID=2'],
            ['附表三、特別臨時攤位申請表', $dlBase . '&subLabelID=890&fileID=3'],
            ['附表四、臨時食品攤位衛生安全自主管理檢核表', $dlBase . '&subLabelID=890&fileID=4'],
        ],
    ],
    [
        'icon' => '🏟',
        'title' => '場地器材相關表格',
        'files' => [
            ['例行活動場地核定登記表', $dlBase . '&subLabelID=863&fileID=3'],
            ['旗幟插立申請表', $dlBase . '&subLabelID=863&fileID=18'],
            ['旗幟桿地圖', $dlBase . '&subLabelID=863&fileID=19'],
            ['行政及教學單位場地借用申請表', $dlBase . '&subLabelID=863&fileID=20'],
            ['課指組 器材一覽表 115.02.01', $dlBase . '&subLabelID=863&fileID=22'],
            ['課指組 器材借用申請表 115.02.01', $dlBase . '&subLabelID=863&fileID=23'],
            ['總務處場地申請表', $dlBase . '&subLabelID=863&fileID=24'],
            ['課指組場地收費一覽表', $dlBase . '&subLabelID=863&fileID=25'],
        ],
    ],
    [
        'icon' => '🧾',
        'title' => '核銷相關表格',
        'files' => [
            ['單據報銷清單', $dlBase . '&subLabelID=862&fileID=1'],
            ['請款單', $dlBase . '&subLabelID=862&fileID=2'],
            ['黏貼憑證用紙', $dlBase . '&subLabelID=862&fileID=3'],
            ['非合格收據證明單', $dlBase . '&subLabelID=862&fileID=9'],
            ['支出分攤表', $dlBase . '&subLabelID=862&fileID=10'],
            ['「餐費」明細表', $dlBase . '&subLabelID=862&fileID=12'],
            ['「住宿費」明細表', $dlBase . '&subLabelID=862&fileID=13'],
            ['「交通費」明細表', $dlBase . '&subLabelID=862&fileID=14'],
            ['「門票、場地費」明細表', $dlBase . '&subLabelID=862&fileID=15'],
            ['個人領據', $dlBase . '&subLabelID=862&fileID=16'],
        ],
    ],
    [
        'icon' => '📝',
        'title' => '成果相關表格',
        'files' => [
            ['學生活動成果報告書', $dlBase . '&subLabelID=864&fileID=1'],
        ],
    ],
    [
        'icon' => '📄',
        'title' => '相關範例',
        'files' => [
            ['函稿 — 大專體總', $dlBase . '&subLabelID=865&fileID=14'],
            ['函稿 — 民間團體經費', $dlBase . '&subLabelID=865&fileID=15'],
            ['函稿 — 服務隊行政協助', $dlBase . '&subLabelID=865&fileID=16'],
            ['函稿 — 門票優待', $dlBase . '&subLabelID=865&fileID=17'],
            ['函稿 — 參賽公文', $dlBase . '&subLabelID=865&fileID=18'],
            ['企畫書 — 服務隊', $dlBase . '&subLabelID=865&fileID=19'],
            ['企畫書 — 週系列', $dlBase . '&subLabelID=865&fileID=20'],
            ['企畫書 — 體育競賽', $dlBase . '&subLabelID=865&fileID=21'],
            ['開會通知單', $dlBase . '&subLabelID=865&fileID=22'],
            ['會議議程格式', $dlBase . '&subLabelID=865&fileID=23'],
            ['會議紀錄格式', $dlBase . '&subLabelID=865&fileID=24'],
            ['報告書 — 經費取消（新）', $dlBase . '&subLabelID=865&fileID=26'],
            ['報告書 — 經費轉移（新）', $dlBase . '&subLabelID=865&fileID=27'],
        ],
    ],
    [
        'icon' => '📜',
        'title' => '負責人證書補發申請',
        'files' => [
            ['自治組織或社團負責人證書補發換發申請表', $dlBase . '&subLabelID=738&fileID=1'],
        ],
    ],
    [
        'icon' => '🔥',
        'title' => '用火相關參考資訊',
        'files' => [
            ['輔仁大學學生活動上火安全細則', $dlBase . '&subLabelID=526&fileID=1'],
            ['輔仁大學學生活動上火確認表（光火藝術社範例）', $dlBase . '&subLabelID=526&fileID=2'],
        ],
    ],
    [
        'icon' => '🎫',
        'title' => '校內申請免徵娛樂稅證明文件',
        'files' => [
            ['校內申請免徵娛樂稅證明文件', $dlBase . '&subLabelID=557&fileID=1'],
        ],
    ],
    [
        'icon' => '📦',
        'title' => '紙本交接資料下載',
        'files' => [
            ['紙本交接檔案 odt 格式', $dlBase . '&subLabelID=609&fileID=1'],
            ['紙本交接檔案 docx 格式', $dlBase . '&subLabelID=609&fileID=2'],
        ],
    ],
];
?>

<div style="max-width: 800px; margin: 0 auto;">
    <h1 class="page-title">📥 表單下載專區</h1>
    <p style="color: var(--color-text-secondary); margin-bottom: 1.5rem;">
        輔仁大學課外活動指導組 — 社團相關表單
    </p>

    <?php foreach ($formCategories as $cat): ?>
        <div class="dl-category">
            <h3 class="dl-category-title"><?= $cat['icon'] ?> <?= $cat['title'] ?></h3>
            <div class="dl-list">
                <?php foreach ($cat['files'] as $file): ?>
                    <a href="<?= htmlspecialchars($file[1]) ?>" target="_blank" rel="noopener" class="dl-item"
                       onclick="return confirm('確定要下載「<?= htmlspecialchars($file[0]) ?>」嗎？');">
                        <span class="dl-item-icon">⬇</span>
                        <span class="dl-item-name"><?= htmlspecialchars($file[0]) ?></span>
                        <span class="dl-item-ext">↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
