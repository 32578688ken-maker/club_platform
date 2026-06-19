-- ============================================================
-- 社團資訊整合平台 — 資料庫初始建立（第一版）
-- ============================================================

CREATE DATABASE IF NOT EXISTS club_platform
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE club_platform;

-- ============================================================
-- 1. 使用者
-- ============================================================
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    student_id    VARCHAR(20)  NOT NULL UNIQUE COMMENT '學號或職號',
    display_name  VARCHAR(100) DEFAULT NULL,
    email         VARCHAR(200) DEFAULT NULL,
    role          TINYINT      NOT NULL DEFAULT 2 COMMENT '1=訪客, 2=學生, 3=行政, 4=超管',
    is_active     BOOLEAN      NOT NULL DEFAULT TRUE,
    is_verified   BOOLEAN      NOT NULL DEFAULT FALSE,
    verify_code   VARCHAR(10)  DEFAULT NULL,
    verify_expiry DATETIME     DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB;

-- ============================================================
-- 2. 社團分類
-- ============================================================
CREATE TABLE club_categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ============================================================
-- 3. 社團
-- ============================================================
CREATE TABLE clubs (
    club_id     INT AUTO_INCREMENT PRIMARY KEY,
    club_name   VARCHAR(100) NOT NULL,
    club_type   ENUM('club','department_union') NOT NULL DEFAULT 'club',
    category_id INT NOT NULL,
    description TEXT DEFAULT NULL,
    is_active   BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES club_categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

-- ============================================================
-- 4. 貼文
-- ============================================================
CREATE TABLE posts (
    post_id    INT AUTO_INCREMENT PRIMARY KEY,
    club_id    INT NOT NULL,
    author_id  INT NOT NULL,
    title      VARCHAR(200) NOT NULL,
    content    TEXT         NOT NULL,
    post_type  ENUM('announcement','event') NOT NULL DEFAULT 'announcement',
    is_pinned  BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id)   REFERENCES clubs(club_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_club_type (club_id, post_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- 5. 活動（附屬於貼文）
-- ============================================================
CREATE TABLE events (
    event_id         INT AUTO_INCREMENT PRIMARY KEY,
    post_id          INT NOT NULL UNIQUE,
    event_type       ENUM('on_campus','off_campus') NOT NULL DEFAULT 'on_campus',
    join_type        ENUM('free','apply') NOT NULL DEFAULT 'free',
    approval_status  ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
    approved_by      INT DEFAULT NULL,
    approved_at      DATETIME DEFAULT NULL,
    rejection_reason TEXT DEFAULT NULL,
    event_date       DATETIME DEFAULT NULL,
    location         VARCHAR(200) DEFAULT NULL,
    reg_deadline     DATETIME DEFAULT NULL,
    max_attendees    INT DEFAULT NULL,
    publish_date     DATE DEFAULT NULL,
    is_published     BOOLEAN NOT NULL DEFAULT FALSE,
    semester         VARCHAR(10) DEFAULT NULL,
    FOREIGN KEY (post_id)     REFERENCES posts(post_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_approval  (approval_status),
    INDEX idx_publish   (is_published, publish_date),
    INDEX idx_semester  (semester)
) ENGINE=InnoDB;

-- ============================================================
-- 6. 追蹤
-- ============================================================
CREATE TABLE follows (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    club_id    INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uk_user_club (user_id, club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 7. 社團成員
-- ============================================================
CREATE TABLE club_members (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    club_id     INT NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    applied_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uk_user_club (user_id, club_id),
    INDEX idx_status (club_id, status)
) ENGINE=InnoDB;

-- ============================================================
-- 8. 社團幹部
-- ============================================================
CREATE TABLE club_officers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    club_id     INT NOT NULL,
    position    VARCHAR(100) NOT NULL,
    semester    VARCHAR(10) DEFAULT NULL,
    ended_at    DATETIME DEFAULT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_club (club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 9. 社團公開留言板
-- ============================================================
CREATE TABLE comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    club_id    INT NOT NULL,
    user_id    INT NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_club (club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 10. 貼文留言（AJAX）
-- ============================================================
CREATE TABLE post_comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    post_id    INT NOT NULL,
    user_id    INT NOT NULL,
    content    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(post_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_post (post_id)
) ENGINE=InnoDB;

-- ============================================================
-- 11. 評分
-- ============================================================
CREATE TABLE ratings (
    rating_id  INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    club_id    INT NOT NULL,
    score      TINYINT NOT NULL COMMENT '1~5',
    review     TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uk_user_club (user_id, club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 12. 活動聯合主辦
-- ============================================================
CREATE TABLE event_co_hosts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    event_id     INT NOT NULL,
    club_id      INT NOT NULL,
    is_confirmed BOOLEAN NOT NULL DEFAULT FALSE,
    confirmed_by INT DEFAULT NULL,
    confirmed_at DATETIME DEFAULT NULL,
    FOREIGN KEY (event_id)     REFERENCES events(event_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id)      REFERENCES clubs(club_id)   ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (confirmed_by) REFERENCES users(user_id)   ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uk_event_club (event_id, club_id)
) ENGINE=InnoDB;

-- ============================================================
-- 13. 活動參加紀錄
-- ============================================================
CREATE TABLE event_participants (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    event_id      INT NOT NULL,
    user_id       INT NOT NULL,
    status        ENUM('registered','approved','rejected','attended','absent') NOT NULL DEFAULT 'registered',
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attended_at   DATETIME DEFAULT NULL,
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uk_event_user (event_id, user_id),
    INDEX idx_status (event_id, status)
) ENGINE=InnoDB;

-- ============================================================
-- 14. 獎懲申請
-- ============================================================
CREATE TABLE merit_demerits (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    club_id          INT DEFAULT NULL,
    type             ENUM('merit','demerit') NOT NULL,
    level            VARCHAR(50)  NOT NULL,
    reason           TEXT         NOT NULL,
    semester         VARCHAR(10)  NOT NULL,
    applied_by       INT          NOT NULL,
    approval_status  ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    approved_by      INT DEFAULT NULL,
    approved_at      DATETIME DEFAULT NULL,
    rejection_reason TEXT DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (club_id)     REFERENCES clubs(club_id)  ON UPDATE CASCADE ON DELETE SET NULL,
    FOREIGN KEY (applied_by)  REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id)  ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_user     (user_id),
    INDEX idx_approval (approval_status),
    INDEX idx_semester (semester)
) ENGINE=InnoDB;

-- ============================================================
-- 15. 瀏覽量統計
-- ============================================================
CREATE TABLE analytics_views (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    target_type ENUM('club','post','event') NOT NULL,
    target_id   INT NOT NULL,
    user_id     INT DEFAULT NULL,
    viewed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_target (target_type, target_id),
    INDEX idx_weekly (viewed_at, target_type)
) ENGINE=InnoDB;

-- ============================================================
-- 16. 按讚
-- ============================================================
CREATE TABLE likes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    target_type ENUM('post','event','comment') NOT NULL,
    target_id   INT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uk_user_target (user_id, target_type, target_id),
    INDEX idx_target (target_type, target_id)
) ENGINE=InnoDB;

-- ============================================================
-- 17. 範例資料
-- ============================================================

-- 社團分類
INSERT INTO club_categories (category_name) VALUES
('學術性社團'),
('休閒聯誼性社團'),
('服務性社團'),
('體能性社團'),
('藝術性社團'),
('音樂性社團');

-- 超管帳號（密碼：admin1234）
INSERT INTO users (student_id, display_name, email, role, is_active, is_verified, password_hash) VALUES
('SUPER001', '平台管理員', 'admin@club-platform.fju.edu.tw', 4, TRUE, TRUE,
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- 行政帳號（密碼：admin1234）
INSERT INTO users (student_id, display_name, email, role, is_active, is_verified, password_hash) VALUES
('ADMIN001', '課指組管理員', 'office@club-platform.fju.edu.tw', 3, TRUE, TRUE,
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- 學生測試帳號（密碼：admin1234）
INSERT INTO users (student_id, display_name, email, role, is_active, is_verified, password_hash) VALUES
('411000001', '王小明', '411000001@cloud.fju.edu.tw', 2, TRUE, TRUE,
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('411000002', '李小華', '411000002@cloud.fju.edu.tw', 2, TRUE, TRUE,
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- 範例社團
INSERT INTO clubs (club_name, club_type, category_id, description, is_active) VALUES
('吉他社',   'club', (SELECT category_id FROM club_categories WHERE category_name='音樂性社團'),   '一起彈吉他，享受音樂的快樂！', TRUE),
('籃球社',   'club', (SELECT category_id FROM club_categories WHERE category_name='體能性社團'),   '熱愛籃球，歡迎各程度球友加入。', TRUE),
('攝影社',   'club', (SELECT category_id FROM club_categories WHERE category_name='藝術性社團'),   '用鏡頭記錄美好瞬間。', TRUE),
('義工團',   'club', (SELECT category_id FROM club_categories WHERE category_name='服務性社團'),   '關懷社會，服務人群。', TRUE),
('圍棋社',   'club', (SELECT category_id FROM club_categories WHERE category_name='學術性社團'),   '黑白棋盤，方圓天地。', TRUE),
('桌遊社',   'club', (SELECT category_id FROM club_categories WHERE category_name='休閒聯誼性社團'), '多元桌遊，歡樂同行！', TRUE);

-- 幹部設定
INSERT INTO club_officers (user_id, club_id, position, semester) VALUES
((SELECT user_id FROM users WHERE student_id='411000001'), 1, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000002'), 2, '社長', '114-2');

-- 成員
INSERT INTO club_members (user_id, club_id, status, applied_at, reviewed_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000001'), 1, 'approved', NOW(), NOW()),
((SELECT user_id FROM users WHERE student_id='411000002'), 2, 'approved', NOW(), NOW());

-- 課指組公告貼文
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned) VALUES
(1,
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 '114學年度第2學期社團博覽會公告',
 '各位同學好，114學年度第2學期社團博覽會將於3月15日在學生活動中心舉辦，歡迎各社團踴躍參與擺攤！',
 'announcement', TRUE);

SELECT '資料庫建立完成！所有測試帳號密碼均為：admin1234' AS message;
