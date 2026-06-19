-- ============================================================
-- 社團資訊整合平台 — 資料庫擴充（第二版）
-- 新增：活動審核流程、系學會、活動參加、幹部歷程、
--       獎懲申請、數據統計
-- 請在 phpMyAdmin 的 SQL 分頁執行
-- ============================================================

USE club_platform;

-- ============================================================
-- 1. 擴充 CLUBS 表 — 新增 club_type 區分社團與系學會
-- ============================================================
ALTER TABLE clubs
    ADD COLUMN club_type ENUM('club', 'department_union') NOT NULL DEFAULT 'club'
    COMMENT '社團類型：club=社團, department_union=系學會'
    AFTER club_name;

-- ============================================================
-- 2. 擴充 EVENTS 表 — 新增審核流程相關欄位
-- ============================================================
ALTER TABLE events
    ADD COLUMN event_type ENUM('on_campus', 'off_campus') NOT NULL DEFAULT 'on_campus'
    COMMENT '校內/校外活動' AFTER post_id,

    ADD COLUMN join_type ENUM('free', 'apply') NOT NULL DEFAULT 'free'
    COMMENT '自由參加/需申請參加' AFTER event_type,

    ADD COLUMN approval_status ENUM('draft', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'draft'
    COMMENT '審核狀態' AFTER join_type,

    ADD COLUMN approved_by INT DEFAULT NULL
    COMMENT '審核者 user_id' AFTER approval_status,

    ADD COLUMN approved_at DATETIME DEFAULT NULL
    COMMENT '審核時間' AFTER approved_by,

    ADD COLUMN rejection_reason TEXT DEFAULT NULL
    COMMENT '退回原因' AFTER approved_at,

    ADD COLUMN publish_date DATE DEFAULT NULL
    COMMENT '預定發佈日期（審核通過後依此日期發佈）' AFTER rejection_reason,

    ADD COLUMN is_published BOOLEAN NOT NULL DEFAULT FALSE
    COMMENT '是否已發佈' AFTER publish_date,

    ADD COLUMN semester VARCHAR(10) DEFAULT NULL
    COMMENT '所屬學期，如 114-2' AFTER is_published,

    ADD FOREIGN KEY (approved_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL;

-- 新增索引方便查詢
ALTER TABLE events
    ADD INDEX idx_approval (approval_status),
    ADD INDEX idx_publish (is_published, publish_date),
    ADD INDEX idx_semester (semester);

-- ============================================================
-- 3. 新增 EVENT_CO_HOSTS — 活動聯合主辦方
-- ============================================================
CREATE TABLE event_co_hosts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    event_id    INT NOT NULL,
    club_id     INT NOT NULL COMMENT '聯合主辦的社團或系學會',
    is_confirmed BOOLEAN NOT NULL DEFAULT FALSE COMMENT '該主辦方是否已確認',
    confirmed_by INT DEFAULT NULL COMMENT '確認者 user_id',
    confirmed_at DATETIME DEFAULT NULL,

    FOREIGN KEY (event_id) REFERENCES events(event_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (confirmed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    UNIQUE KEY uk_event_club (event_id, club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 4. 新增 EVENT_PARTICIPANTS — 活動參加紀錄
-- ============================================================
CREATE TABLE event_participants (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    event_id    INT NOT NULL,
    user_id     INT NOT NULL,
    status      ENUM('registered', 'approved', 'rejected', 'attended', 'absent')
                NOT NULL DEFAULT 'registered'
                COMMENT 'registered=已報名, approved=報名通過, rejected=報名被拒, attended=已出席, absent=未出席',
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attended_at   DATETIME DEFAULT NULL COMMENT '簽到時間',

    FOREIGN KEY (event_id) REFERENCES events(event_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    UNIQUE KEY uk_event_user (event_id, user_id),
    INDEX idx_status (event_id, status)
) ENGINE=InnoDB;

-- ============================================================
-- 5. 擴充 CLUB_OFFICERS — 新增學期欄位（幹部歷程）
-- ============================================================
ALTER TABLE club_officers
    ADD COLUMN semester VARCHAR(10) DEFAULT NULL
    COMMENT '任職學期，如 114-2' AFTER position,

    ADD COLUMN ended_at DATETIME DEFAULT NULL
    COMMENT '卸任時間（NULL=仍在任）' AFTER semester;

-- ============================================================
-- 6. 新增 MERIT_DEMERITS — 獎懲申請
-- ============================================================
CREATE TABLE merit_demerits (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL COMMENT '被獎懲的學生',
    club_id         INT DEFAULT NULL COMMENT '相關社團（選填）',
    type            ENUM('merit', 'demerit') NOT NULL COMMENT '獎/懲',
    level           VARCHAR(50) NOT NULL COMMENT '等級，如：嘉獎、小功、大功、警告、小過、大過',
    reason          TEXT NOT NULL COMMENT '事由',
    semester        VARCHAR(10) NOT NULL COMMENT '學期',
    applied_by      INT NOT NULL COMMENT '申請者 user_id',
    approval_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    approved_by     INT DEFAULT NULL COMMENT '審核者 user_id',
    approved_at     DATETIME DEFAULT NULL,
    rejection_reason TEXT DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (applied_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL,

    INDEX idx_user (user_id),
    INDEX idx_approval (approval_status),
    INDEX idx_semester (semester)
) ENGINE=InnoDB;

-- ============================================================
-- 7. 新增 ANALYTICS — 瀏覽量與互動統計
-- ============================================================
CREATE TABLE analytics_views (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    target_type ENUM('club', 'post', 'event') NOT NULL COMMENT '被瀏覽的對象類型',
    target_id   INT NOT NULL COMMENT '對應的 club_id / post_id / event_id',
    user_id     INT DEFAULT NULL COMMENT '瀏覽者（NULL=訪客）',
    viewed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_target (target_type, target_id),
    INDEX idx_weekly (viewed_at, target_type)
) ENGINE=InnoDB;

-- ============================================================
-- 8. 新增 LIKES — 按讚功能
-- ============================================================
CREATE TABLE likes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    target_type ENUM('post', 'event', 'comment') NOT NULL,
    target_id   INT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,

    UNIQUE KEY uk_user_target (user_id, target_type, target_id),
    INDEX idx_target (target_type, target_id)
) ENGINE=InnoDB;

-- ============================================================
-- 9. 建立測試帳號
-- ============================================================

-- 學生帳號（3 位）
INSERT INTO users (student_id, display_name, role, is_verified) VALUES
('411000001', '王小明', 2, FALSE),
('411000002', '李小華', 2, FALSE),
('411000003', '張小美', 2, FALSE);

-- 社團幹部（把學生設為幹部，透過 club_officers 表）
-- 先讓王小明成為吉他社社長、李小華成為籃球社社長
INSERT INTO club_officers (user_id, club_id, position, semester) VALUES
((SELECT user_id FROM users WHERE student_id = '411000001'), 1, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id = '411000002'), 2, '社長', '114-2');

-- 同時把他們加入社團成員（幹部也是成員）
INSERT INTO club_members (user_id, club_id, status, applied_at, reviewed_at) VALUES
((SELECT user_id FROM users WHERE student_id = '411000001'), 1, 'approved', NOW(), NOW()),
((SELECT user_id FROM users WHERE student_id = '411000002'), 2, 'approved', NOW(), NOW());

-- 行政人員帳號（課指組）
INSERT INTO users (student_id, display_name, role, is_verified) VALUES
('ADMIN001', '課指組管理員', 3, FALSE);

-- ============================================================
SELECT '資料庫擴充完成！' AS message;
