USE club_platform;

-- ============================================================
-- 1. 獎懲審核 — 新增待審核申請（ADMIN001 可審核）
-- ============================================================
INSERT INTO merit_demerits (user_id, club_id, type, level, reason, semester, applied_by, approval_status, created_at) VALUES
-- 待審核：嘉獎
((SELECT user_id FROM users WHERE student_id='411000004'), 2, 'merit', '嘉獎',
 '本學期積極參與社際籃球訓練，出席率高達 95%，表現認真負責。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000002'),
 'pending', DATE_SUB(NOW(), INTERVAL 3 DAY)),

-- 待審核：小功
((SELECT user_id FROM users WHERE student_id='411000003'), 1, 'merit', '小功',
 '代表學校參加全國吉他大賽獲得佳作，為校爭光，表現傑出。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000001'),
 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY)),

-- 待審核：警告
((SELECT user_id FROM users WHERE student_id='411000008'), 2, 'demerit', '警告',
 '本學期無故缺席社團活動超過 3 次，且未事先請假，影響團隊運作。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000002'),
 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY)),

-- 待審核：嘉獎
((SELECT user_id FROM users WHERE student_id='411000005'), 4, 'merit', '嘉獎',
 '擔任義工團幹部期間，自發性聯繫在地社福機構，新增服務場次 3 場，貢獻卓越。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000005'),
 'pending', DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ============================================================
-- 2. 我的申請 — 新增 ADMIN001 發起的活動申請
-- ============================================================
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(1, (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 '114-2 社團成果展覽（課指組主辦）',
 '本校課外活動指導組將於學期末舉辦「114-2 社團成果展覽」，展示各社團本學期的活動成果與精彩回顧。\n\n參展社團：吉他社、籃球社、攝影社、義工團、圍棋社、桌遊社\n\n展覽時間：2025/06/20（五）至 2025/06/22（日）\n展覽地點：學生活動中心 1 樓展覽廳\n\n入場免費，歡迎全校師生參觀！',
 'event', 0, DATE_SUB(NOW(), INTERVAL 4 DAY));

SET @admin_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, semester, event_date, location, publish_date, is_published, created_at) VALUES
(@admin_post_id, 'on_campus', 'free', 'pending', '114-2',
 DATE_ADD(NOW(), INTERVAL 80 DAY),
 '學生活動中心 1 樓展覽廳',
 CURDATE(), 0,
 DATE_SUB(NOW(), INTERVAL 4 DAY));

-- 另一個 ADMIN001 的活動（已核准）
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(2, (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 '全校運動競技週（課指組公告）',
 '本學期全校運動競技週將於 5 月下旬盛大舉行，各項目包含籃球、羽球、桌球、田徑等。\n\n各社團可組隊報名參加，詳細賽程請關注課指組公告。\n\n報名截止：2025/05/01',
 'event', 0, DATE_SUB(NOW(), INTERVAL 10 DAY));

SET @admin_post2_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, approved_by, approved_at, semester, event_date, location, publish_date, is_published, created_at) VALUES
(@admin_post2_id, 'on_campus', 'apply', 'approved',
 (SELECT user_id FROM users WHERE student_id='SUPER001'),
 DATE_SUB(NOW(), INTERVAL 8 DAY),
 '114-2',
 DATE_ADD(NOW(), INTERVAL 55 DAY),
 '各體育館及田徑場',
 DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1,
 DATE_SUB(NOW(), INTERVAL 10 DAY));

-- ============================================================
-- 3. 聯合主辦 — 建立一個邀請吉他社＆籃球社的草稿活動
--    （用 411000003 張小美/攝影社社長 發起，邀請吉他社和籃球社）
-- ============================================================
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(3, (SELECT user_id FROM users WHERE student_id='411000003'),
 '2025 春季音樂攝影聯合展演',
 '攝影社與吉他社、籃球社聯合舉辦春季展演活動！\n\n攝影社將展出本學期優秀作品，吉他社進行現場演奏，籃球社舉行半場球技表演。\n\n活動時間：2025/05/25（日）下午 2:00 – 5:00\n活動地點：學生活動中心大廳\n\n本次活動免費入場，歡迎全校師生共襄盛舉！',
 'event', 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

SET @joint_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, semester, event_date, location, publish_date, created_at) VALUES
(@joint_post_id, 'on_campus', 'free', 'draft', '114-2',
 DATE_ADD(NOW(), INTERVAL 83 DAY),
 '學生活動中心大廳',
 DATE_ADD(CURDATE(), INTERVAL 30 DAY),
 DATE_SUB(NOW(), INTERVAL 1 DAY));

SET @joint_event_id = LAST_INSERT_ID();

-- 邀請吉他社（411000001 王小明 是社長）和籃球社（411000002 李小華 是社長）作為聯合主辦
INSERT INTO event_co_hosts (event_id, club_id, is_confirmed) VALUES
(@joint_event_id, 1, FALSE),
(@joint_event_id, 2, FALSE);

SELECT '功能資料匯入完成！' AS message;
