-- ============================================================
-- 社團資訊整合平台 — 完整重建（依據官方文件規格）
-- ============================================================

DROP DATABASE IF EXISTS club_platform;
CREATE DATABASE club_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE club_platform;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. users
CREATE TABLE users (
    user_id       INT(11)      NOT NULL AUTO_INCREMENT,
    student_id    VARCHAR(20)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) DEFAULT NULL,
    display_name  VARCHAR(50)  DEFAULT NULL,
    email         VARCHAR(100) AS (CONCAT(student_id, '@cloud.fju.edu.tw')) STORED,
    role          TINYINT(4)   NOT NULL DEFAULT 2,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    is_verified   TINYINT(1)   NOT NULL DEFAULT 0,
    verify_code   VARCHAR(10)  DEFAULT NULL,
    verify_expiry DATETIME     DEFAULT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id)
) ENGINE=InnoDB;

-- 2. club_categories
CREATE TABLE club_categories (
    category_id   INT(11)     NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(50) NOT NULL UNIQUE,
    PRIMARY KEY (category_id)
) ENGINE=InnoDB;

-- 3. clubs
CREATE TABLE clubs (
    club_id     INT(11)      NOT NULL AUTO_INCREMENT,
    club_name   VARCHAR(100) NOT NULL,
    club_type   ENUM('club','department_union') NOT NULL DEFAULT 'club',
    description TEXT         DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    category_id INT(11)      NOT NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (club_id),
    FOREIGN KEY (category_id) REFERENCES club_categories(category_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. club_members
CREATE TABLE club_members (
    member_id   INT(11)  NOT NULL AUTO_INCREMENT,
    user_id     INT(11)  NOT NULL,
    club_id     INT(11)  NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    applied_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME DEFAULT NULL,
    reviewed_by INT(11)  DEFAULT NULL,
    PRIMARY KEY (member_id),
    UNIQUE KEY uk_user_club (user_id, club_id),
    FOREIGN KEY (user_id)     REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (club_id)     REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. club_officers
CREATE TABLE club_officers (
    officer_id  INT(11)      NOT NULL AUTO_INCREMENT,
    user_id     INT(11)      NOT NULL,
    club_id     INT(11)      NOT NULL,
    position    VARCHAR(50)  NOT NULL,
    semester    VARCHAR(10)  DEFAULT NULL,
    ended_at    DATETIME     DEFAULT NULL,
    assigned_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (officer_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. posts
CREATE TABLE posts (
    post_id    INT(11)      NOT NULL AUTO_INCREMENT,
    club_id    INT(11)      NOT NULL,
    author_id  INT(11)      NOT NULL,
    title      VARCHAR(200) NOT NULL,
    content    TEXT         NOT NULL,
    post_type  ENUM('announcement','event') NOT NULL DEFAULT 'announcement',
    is_pinned  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id),
    FOREIGN KEY (club_id)   REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. events
CREATE TABLE events (
    event_id         INT(11)  NOT NULL AUTO_INCREMENT,
    post_id          INT(11)  NOT NULL UNIQUE,
    event_type       ENUM('on_campus','off_campus') NOT NULL DEFAULT 'on_campus',
    join_type        ENUM('free','apply')            NOT NULL DEFAULT 'free',
    approval_status  ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
    approved_by      INT(11)  DEFAULT NULL,
    approved_at      DATETIME DEFAULT NULL,
    rejection_reason TEXT     DEFAULT NULL,
    publish_date     DATE     DEFAULT NULL,
    is_published     TINYINT(1) NOT NULL DEFAULT 0,
    semester         VARCHAR(10) DEFAULT NULL,
    event_date       DATETIME DEFAULT NULL,
    location         VARCHAR(200) DEFAULT NULL,
    reg_deadline     DATETIME DEFAULT NULL,
    max_attendees    INT(11)  DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id),
    FOREIGN KEY (post_id)     REFERENCES posts(post_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. event_co_hosts
CREATE TABLE event_co_hosts (
    id           INT(11)    NOT NULL AUTO_INCREMENT,
    event_id     INT(11)    NOT NULL,
    club_id      INT(11)    NOT NULL,
    is_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    confirmed_by INT(11)    DEFAULT NULL,
    confirmed_at DATETIME   DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_event_club (event_id, club_id),
    FOREIGN KEY (event_id)     REFERENCES events(event_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (club_id)      REFERENCES clubs(club_id)   ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (confirmed_by) REFERENCES users(user_id)   ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. event_participants
CREATE TABLE event_participants (
    id            INT(11)  NOT NULL AUTO_INCREMENT,
    event_id      INT(11)  NOT NULL,
    user_id       INT(11)  NOT NULL,
    status        ENUM('registered','approved','rejected','attended','absent') NOT NULL DEFAULT 'registered',
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    attended_at   DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_event_user (event_id, user_id),
    FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. comments
CREATE TABLE comments (
    comment_id INT(11)  NOT NULL AUTO_INCREMENT,
    club_id    INT(11)  NOT NULL,
    user_id    INT(11)  NOT NULL,
    content    TEXT     NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (comment_id),
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 11. post_comments
CREATE TABLE post_comments (
    id         INT(11)  NOT NULL AUTO_INCREMENT,
    post_id    INT(11)  NOT NULL,
    user_id    INT(11)  NOT NULL,
    content    TEXT     NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (post_id) REFERENCES posts(post_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 12. ratings
CREATE TABLE ratings (
    rating_id  INT(11)     NOT NULL AUTO_INCREMENT,
    user_id    INT(11)     NOT NULL,
    club_id    INT(11)     NOT NULL,
    score      TINYINT(4)  NOT NULL,
    review     TEXT        DEFAULT NULL,
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (rating_id),
    UNIQUE KEY uk_user_club (user_id, club_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 13. follows
CREATE TABLE follows (
    follow_id  INT(11)  NOT NULL AUTO_INCREMENT,
    user_id    INT(11)  NOT NULL,
    club_id    INT(11)  NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follow_id),
    UNIQUE KEY uk_user_club (user_id, club_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(club_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 14. likes
CREATE TABLE likes (
    id          INT(11)  NOT NULL AUTO_INCREMENT,
    user_id     INT(11)  NOT NULL,
    target_type ENUM('post','event','comment') NOT NULL,
    target_id   INT(11)  NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_user_target (user_id, target_type, target_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 15. messages
CREATE TABLE messages (
    message_id  INT(11)    NOT NULL AUTO_INCREMENT,
    sender_id   INT(11)    NOT NULL,
    receiver_id INT(11)    NOT NULL,
    content     TEXT       NOT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id),
    FOREIGN KEY (sender_id)   REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 16. merit_demerits
CREATE TABLE merit_demerits (
    id               INT(11)     NOT NULL AUTO_INCREMENT,
    user_id          INT(11)     NOT NULL,
    club_id          INT(11)     DEFAULT NULL,
    type             ENUM('merit','demerit') NOT NULL,
    level            VARCHAR(50) NOT NULL,
    reason           TEXT        NOT NULL,
    semester         VARCHAR(10) NOT NULL,
    applied_by       INT(11)     NOT NULL,
    approval_status  ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    approved_by      INT(11)     DEFAULT NULL,
    approved_at      DATETIME    DEFAULT NULL,
    rejection_reason TEXT        DEFAULT NULL,
    created_at       DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id)     REFERENCES users(user_id) ON DELETE CASCADE  ON UPDATE CASCADE,
    FOREIGN KEY (club_id)     REFERENCES clubs(club_id) ON DELETE SET NULL  ON UPDATE CASCADE,
    FOREIGN KEY (applied_by)  REFERENCES users(user_id) ON DELETE CASCADE  ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(user_id) ON DELETE SET NULL  ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 17. analytics_views
CREATE TABLE analytics_views (
    id          INT(11)  NOT NULL AUTO_INCREMENT,
    target_type ENUM('club','post','event') NOT NULL,
    target_id   INT(11)  NOT NULL,
    user_id     INT(11)  DEFAULT NULL,
    viewed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_target (target_type, target_id),
    INDEX idx_weekly (viewed_at, target_type)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 範例資料
-- ============================================================

-- 社團分類
INSERT INTO club_categories (category_name) VALUES
('學術性社團'),('休閒聯誼性社團'),('服務性社團'),
('體能性社團'),('藝術性社團'),('音樂性社團');

-- 帳號（密碼皆為 admin1234）
INSERT INTO users (student_id, display_name, role, is_active, is_verified, password_hash) VALUES
('SUPER001', '平台管理員',   4, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('ADMIN001', '課指組管理員', 3, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000001', '王小明',      2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000002', '李小華',      2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G');

-- 範例社團
INSERT INTO clubs (club_name, club_type, category_id, description, is_active) VALUES
('吉他社', 'club', (SELECT category_id FROM club_categories WHERE category_name='音樂性社團'),   '一起彈吉他，享受音樂的快樂！', 1),
('籃球社', 'club', (SELECT category_id FROM club_categories WHERE category_name='體能性社團'),   '熱愛籃球，歡迎各程度球友加入。', 1),
('攝影社', 'club', (SELECT category_id FROM club_categories WHERE category_name='藝術性社團'),   '用鏡頭記錄美好瞬間。', 1),
('義工團', 'club', (SELECT category_id FROM club_categories WHERE category_name='服務性社團'),   '關懷社會，服務人群。', 1),
('圍棋社', 'club', (SELECT category_id FROM club_categories WHERE category_name='學術性社團'),   '黑白棋盤，方圓天地。', 1),
('桌遊社', 'club', (SELECT category_id FROM club_categories WHERE category_name='休閒聯誼性社團'), '多元桌遊，歡樂同行！', 1);

-- 幹部
INSERT INTO club_officers (user_id, club_id, position, semester) VALUES
((SELECT user_id FROM users WHERE student_id='411000001'), 1, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000002'), 2, '社長', '114-2');

-- 成員
INSERT INTO club_members (user_id, club_id, status, applied_at, reviewed_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000001'), 1, 'approved', NOW(), NOW()),
((SELECT user_id FROM users WHERE student_id='411000002'), 2, 'approved', NOW(), NOW());

-- 公告
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned) VALUES
(1,
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 '114學年度第2學期社團博覽會公告',
 '各位同學好，114學年度第2學期社團博覽會將於3月15日在學生活動中心舉辦，歡迎各社團踴躍參與擺攤！',
 'announcement', 1);

SELECT '資料庫重建完成！所有帳號密碼皆為 admin1234' AS message;
