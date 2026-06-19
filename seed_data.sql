USE club_platform;

-- ============================================================
-- 更多學生帳號（密碼皆為 admin1234）
-- ============================================================
INSERT INTO users (student_id, display_name, role, is_active, is_verified, password_hash) VALUES
('411000003', '張小美', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000004', '陳大偉', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000005', '林雅婷', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000006', '吳建志', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000007', '黃佳穎', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000008', '蔡明宏', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000009', '許雅文', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G'),
('411000010', '鄭宇翔', 2, 1, 1, '$2y$10$nYmbNGFN14VdiVRHJFEzR.VwfqPQyAetKiZPqmgXEvHQ.jsb2A1/G');

-- ============================================================
-- 幹部補充
-- ============================================================
INSERT INTO club_officers (user_id, club_id, position, semester) VALUES
((SELECT user_id FROM users WHERE student_id='411000003'), 1, '副社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000004'), 1, '活動組長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000003'), 3, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000005'), 4, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000006'), 5, '社長', '114-2'),
((SELECT user_id FROM users WHERE student_id='411000007'), 6, '社長', '114-2');

-- ============================================================
-- 社團成員
-- ============================================================
INSERT INTO club_members (user_id, club_id, status, applied_at, reviewed_at, reviewed_by) VALUES
-- 吉他社 (1)
((SELECT user_id FROM users WHERE student_id='411000003'), 1, 'approved', DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 28 DAY), (SELECT user_id FROM users WHERE student_id='411000001')),
((SELECT user_id FROM users WHERE student_id='411000004'), 1, 'approved', DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 23 DAY), (SELECT user_id FROM users WHERE student_id='411000001')),
((SELECT user_id FROM users WHERE student_id='411000007'), 1, 'approved', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY),  (SELECT user_id FROM users WHERE student_id='411000001')),
((SELECT user_id FROM users WHERE student_id='411000009'), 1, 'pending',  DATE_SUB(NOW(), INTERVAL 2 DAY),  NULL, NULL),
-- 籃球社 (2)
((SELECT user_id FROM users WHERE student_id='411000004'), 2, 'approved', DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 38 DAY), (SELECT user_id FROM users WHERE student_id='411000002')),
((SELECT user_id FROM users WHERE student_id='411000006'), 2, 'approved', DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 33 DAY), (SELECT user_id FROM users WHERE student_id='411000002')),
((SELECT user_id FROM users WHERE student_id='411000008'), 2, 'approved', DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY), (SELECT user_id FROM users WHERE student_id='411000002')),
((SELECT user_id FROM users WHERE student_id='411000010'), 2, 'rejected', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), (SELECT user_id FROM users WHERE student_id='411000002')),
-- 攝影社 (3)
((SELECT user_id FROM users WHERE student_id='411000005'), 3, 'approved', DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY), (SELECT user_id FROM users WHERE student_id='411000003')),
((SELECT user_id FROM users WHERE student_id='411000007'), 3, 'approved', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 13 DAY), (SELECT user_id FROM users WHERE student_id='411000003')),
((SELECT user_id FROM users WHERE student_id='411000009'), 3, 'approved', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY),  (SELECT user_id FROM users WHERE student_id='411000003'));

-- ============================================================
-- 追蹤社團
-- ============================================================
INSERT INTO follows (user_id, club_id, created_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000003'), 2, DATE_SUB(NOW(), INTERVAL 20 DAY)),
((SELECT user_id FROM users WHERE student_id='411000003'), 3, DATE_SUB(NOW(), INTERVAL 18 DAY)),
((SELECT user_id FROM users WHERE student_id='411000004'), 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),
((SELECT user_id FROM users WHERE student_id='411000005'), 1, DATE_SUB(NOW(), INTERVAL 12 DAY)),
((SELECT user_id FROM users WHERE student_id='411000005'), 2, DATE_SUB(NOW(), INTERVAL 10 DAY)),
((SELECT user_id FROM users WHERE student_id='411000006'), 3, DATE_SUB(NOW(), INTERVAL 8 DAY)),
((SELECT user_id FROM users WHERE student_id='411000007'), 2, DATE_SUB(NOW(), INTERVAL 6 DAY)),
((SELECT user_id FROM users WHERE student_id='411000008'), 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
((SELECT user_id FROM users WHERE student_id='411000008'), 4, DATE_SUB(NOW(), INTERVAL 4 DAY)),
((SELECT user_id FROM users WHERE student_id='411000009'), 5, DATE_SUB(NOW(), INTERVAL 3 DAY)),
((SELECT user_id FROM users WHERE student_id='411000010'), 6, DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ============================================================
-- 貼文與活動
-- ============================================================

-- 吉他社公告
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(1, (SELECT user_id FROM users WHERE student_id='411000001'),
 '🎸 114-2 新生招募開始！',
 '吉他社歡迎所有對吉他有興趣的同學加入！不論程度，只要熱愛音樂就好。\n\n招募期間：即日起至 3/31\n練習地點：藝術大樓 B102\n每週三、五晚上 7:00-9:00\n\n歡迎在社團頁面申請加入！',
 'announcement', 1, DATE_SUB(NOW(), INTERVAL 15 DAY)),

(1, (SELECT user_id FROM users WHERE student_id='411000001'),
 '本週練習通知',
 '本週五（3/14）練習照常，請各位社員準時出席。\n預計練習曲目：\n1. 不再讓你孤單\n2. 小情歌\n3. 七里香\n\n有問題請聯絡副社長張小美。',
 'announcement', 0, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- 吉他社活動申請
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(1, (SELECT user_id FROM users WHERE student_id='411000001'),
 '2025 春季吉他成果發表會',
 '吉他社將於本學期末舉辦成果發表會，歡迎全校師生蒞臨欣賞！\n\n表演內容包含：古典吉他、流行彈唱、樂團合奏等多元曲風。\n場地：學生活動中心大廳\n時間：2025/06/15 下午 2:00 開始\n\n入場免費，歡迎帶朋友來！',
 'event', 0, DATE_SUB(NOW(), INTERVAL 20 DAY));

SET @guitar_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, approved_by, approved_at, publish_date, is_published, semester, event_date, location, created_at) VALUES
(@guitar_post_id, 'on_campus', 'free', 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 18 DAY),
 DATE_SUB(CURDATE(), INTERVAL 17 DAY), 1, '114-2',
 DATE_ADD(NOW(), INTERVAL 14 DAY),
 '學生活動中心大廳',
 DATE_SUB(NOW(), INTERVAL 20 DAY));

-- 籃球社公告
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(2, (SELECT user_id FROM users WHERE student_id='411000002'),
 '🏀 114-2 社際籃球賽報名中！',
 '114學年度第2學期社際籃球賽即將開始！\n\n本社將組隊參賽，歡迎社員踴躍報名。\n\n報名條件：已加入籃球社且出席率 70% 以上\n報名截止：3/25\n\n有意願者請聯繫社長李小華。',
 'announcement', 1, DATE_SUB(NOW(), INTERVAL 10 DAY)),

(2, (SELECT user_id FROM users WHERE student_id='411000002'),
 '本週訓練時間調整',
 '因場地借用衝突，本週六（3/15）訓練時間調整為下午 3:00-5:00，地點不變（體育館 2 樓籃球場）。\n\n造成不便，敬請見諒。',
 'announcement', 0, DATE_SUB(NOW(), INTERVAL 3 DAY));

-- 籃球社活動
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(2, (SELECT user_id FROM users WHERE student_id='411000002'),
 '114-2 社際籃球邀請賽',
 '本社將主辦本學期社際籃球邀請賽，邀請各社團派隊參與！\n\n活動詳情：\n- 日期：2025/04/20（日）\n- 時間：上午 9:00 起\n- 地點：體育館 2 樓\n- 報名隊伍：每隊 5 人正式 + 2 人替補\n\n名額有限，先報先得！',
 'event', 0, DATE_SUB(NOW(), INTERVAL 12 DAY));

SET @basket_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, approved_by, approved_at, publish_date, is_published, semester, event_date, location, max_attendees, created_at) VALUES
(@basket_post_id, 'on_campus', 'apply', 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 10 DAY),
 DATE_SUB(CURDATE(), INTERVAL 9 DAY), 1, '114-2',
 DATE_ADD(NOW(), INTERVAL 48 DAY),
 '體育館 2 樓籃球場', 70,
 DATE_SUB(NOW(), INTERVAL 12 DAY));

-- 攝影社活動
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(3, (SELECT user_id FROM users WHERE student_id='411000003'),
 '📷 校園攝影散步活動',
 '攝影社舉辦春季校園攝影散步！帶著你的相機或手機，一起捕捉校園最美的瞬間。\n\n集合時間：2025/03/29 下午 2:00\n集合地點：圖書館正門口\n活動時長：約 2.5 小時\n\n活動結束後將於社群投票選出最佳作品，得獎者將獲得精美獎品！',
 'event', 0, DATE_SUB(NOW(), INTERVAL 8 DAY));

SET @photo_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, approved_by, approved_at, publish_date, is_published, semester, event_date, location, created_at) VALUES
(@photo_post_id, 'on_campus', 'free', 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 6 DAY),
 DATE_SUB(CURDATE(), INTERVAL 5 DAY), 1, '114-2',
 DATE_ADD(NOW(), INTERVAL 27 DAY),
 '圖書館正門口出發',
 DATE_SUB(NOW(), INTERVAL 8 DAY));

-- 義工團公告
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(4, (SELECT user_id FROM users WHERE student_id='411000005'),
 '❤️ 3月社區服務活動招募志工',
 '義工團本月將前往新莊老人日間照護中心進行陪伴服務活動，誠摯邀請同學一起加入！\n\n活動內容：\n- 陪老人家聊天、玩桌遊\n- 協助手工藝教學\n- 合唱表演\n\n名額：15 人\n時間：3/30（日）上午 9:00–12:00\n交通：學校統一安排交通車',
 'event', 0, DATE_SUB(NOW(), INTERVAL 6 DAY));

SET @volun_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, approved_by, approved_at, publish_date, is_published, semester, event_date, location, max_attendees, created_at) VALUES
(@volun_post_id, 'off_campus', 'apply', 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 4 DAY),
 DATE_SUB(CURDATE(), INTERVAL 3 DAY), 1, '114-2',
 DATE_ADD(NOW(), INTERVAL 28 DAY),
 '新莊老人日間照護中心', 15,
 DATE_SUB(NOW(), INTERVAL 6 DAY));

-- 待審核活動（讓活動審核頁面有資料）
INSERT INTO posts (club_id, author_id, title, content, post_type, is_pinned, created_at) VALUES
(5, (SELECT user_id FROM users WHERE student_id='411000006'),
 '2025 圍棋段位認定賽',
 '圍棋社舉辦本學期段位認定賽，歡迎所有對圍棋有興趣的同學參與！\n\n不論初學者或有段者皆可報名，依程度分組比賽。\n比賽規則採台灣棋院標準棋規。\n\n時間：2025/05/10（六）上午 10:00\n地點：文思樓 3 樓多功能教室\n報名費：免費',
 'event', 0, DATE_SUB(NOW(), INTERVAL 2 DAY));

SET @go_post_id = LAST_INSERT_ID();
INSERT INTO events (post_id, event_type, join_type, approval_status, semester, event_date, location, created_at) VALUES
(@go_post_id, 'on_campus', 'apply', 'pending', '114-2',
 DATE_ADD(NOW(), INTERVAL 68 DAY),
 '文思樓 3 樓多功能教室',
 DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ============================================================
-- 社團留言板
-- ============================================================
INSERT INTO comments (club_id, user_id, content, created_at) VALUES
(1, (SELECT user_id FROM users WHERE student_id='411000005'), '吉他社好棒！之前在博覽會聽到你們表演，超厲害的！', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(1, (SELECT user_id FROM users WHERE student_id='411000006'), '請問需要自備吉他嗎？社團有提供借用嗎？', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, (SELECT user_id FROM users WHERE student_id='411000001'), '你好！社團有提供 2 把借用吉他，但建議有自己的樂器練習效果更好～', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, (SELECT user_id FROM users WHERE student_id='411000003'), '籃球社加油！這學期社際賽要拿冠軍！💪', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, (SELECT user_id FROM users WHERE student_id='411000009'), '請問女生可以加入嗎？', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, (SELECT user_id FROM users WHERE student_id='411000002'), '當然歡迎！我們有混合訓練時間，歡迎來試打！', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, (SELECT user_id FROM users WHERE student_id='411000008'), '攝影社什麼時候有下一次活動呀？', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, (SELECT user_id FROM users WHERE student_id='411000003'), '3/29 有校園攝影散步，歡迎來！', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ============================================================
-- 評分
-- ============================================================
INSERT INTO ratings (user_id, club_id, score, review, created_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000003'), 1, 5, '社團氣氛超好！學長姐都很熱心教學，每次練習都很充實，強力推薦！', DATE_SUB(NOW(), INTERVAL 10 DAY)),
((SELECT user_id FROM users WHERE student_id='411000004'), 1, 4, '活動豐富，社長很認真帶領，唯一可惜是練習室有點小。', DATE_SUB(NOW(), INTERVAL 7 DAY)),
((SELECT user_id FROM users WHERE student_id='411000004'), 2, 5, '訓練很扎實，隊友感情好，一起打球超快樂！', DATE_SUB(NOW(), INTERVAL 12 DAY)),
((SELECT user_id FROM users WHERE student_id='411000006'), 2, 4, '社長很用心安排訓練，競賽成績也不錯，值得加入。', DATE_SUB(NOW(), INTERVAL 8 DAY)),
((SELECT user_id FROM users WHERE student_id='411000005'), 3, 5, '攝影社讓我的技術進步很多！社長會分享很多拍攝技巧和後製教學。', DATE_SUB(NOW(), INTERVAL 6 DAY)),
((SELECT user_id FROM users WHERE student_id='411000007'), 3, 4, '活動辦得很有趣，同學們都很有創意，每次看大家的作品都很有收穫！', DATE_SUB(NOW(), INTERVAL 4 DAY));

-- ============================================================
-- 按讚
-- ============================================================
INSERT INTO likes (user_id, target_type, target_id, created_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000003'), 'post', 2, DATE_SUB(NOW(), INTERVAL 4 DAY)),
((SELECT user_id FROM users WHERE student_id='411000004'), 'post', 2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
((SELECT user_id FROM users WHERE student_id='411000005'), 'post', 2, DATE_SUB(NOW(), INTERVAL 2 DAY)),
((SELECT user_id FROM users WHERE student_id='411000006'), 'post', 2, DATE_SUB(NOW(), INTERVAL 1 DAY)),
((SELECT user_id FROM users WHERE student_id='411000007'), 'post', 3, DATE_SUB(NOW(), INTERVAL 3 DAY)),
((SELECT user_id FROM users WHERE student_id='411000008'), 'post', 3, DATE_SUB(NOW(), INTERVAL 2 DAY)),
((SELECT user_id FROM users WHERE student_id='411000003'), 'post', 4, DATE_SUB(NOW(), INTERVAL 5 DAY)),
((SELECT user_id FROM users WHERE student_id='411000005'), 'post', 4, DATE_SUB(NOW(), INTERVAL 4 DAY)),
((SELECT user_id FROM users WHERE student_id='411000009'), 'post', 4, DATE_SUB(NOW(), INTERVAL 2 DAY)),
((SELECT user_id FROM users WHERE student_id='411000010'), 'post', 1, DATE_SUB(NOW(), INTERVAL 10 DAY));

-- ============================================================
-- 瀏覽量（讓首頁熱門社團有資料）
-- ============================================================
INSERT INTO analytics_views (target_type, target_id, user_id, viewed_at) VALUES
('club', 1, (SELECT user_id FROM users WHERE student_id='411000003'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 1, (SELECT user_id FROM users WHERE student_id='411000004'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 1, (SELECT user_id FROM users WHERE student_id='411000005'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 1, (SELECT user_id FROM users WHERE student_id='411000006'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 1, (SELECT user_id FROM users WHERE student_id='411000007'), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('club', 1, (SELECT user_id FROM users WHERE student_id='411000008'), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('club', 1, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 1, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 2, (SELECT user_id FROM users WHERE student_id='411000003'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 2, (SELECT user_id FROM users WHERE student_id='411000005'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 2, (SELECT user_id FROM users WHERE student_id='411000007'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 2, (SELECT user_id FROM users WHERE student_id='411000009'), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('club', 2, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 3, (SELECT user_id FROM users WHERE student_id='411000004'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 3, (SELECT user_id FROM users WHERE student_id='411000006'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 3, (SELECT user_id FROM users WHERE student_id='411000008'), DATE_SUB(NOW(), INTERVAL 3 DAY)),
('club', 4, (SELECT user_id FROM users WHERE student_id='411000005'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 4, (SELECT user_id FROM users WHERE student_id='411000010'), DATE_SUB(NOW(), INTERVAL 2 DAY)),
('club', 5, (SELECT user_id FROM users WHERE student_id='411000009'), DATE_SUB(NOW(), INTERVAL 1 DAY)),
('club', 6, (SELECT user_id FROM users WHERE student_id='411000010'), DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ============================================================
-- 獎懲資料（已核准）
-- ============================================================
INSERT INTO merit_demerits (user_id, club_id, type, level, reason, semester, applied_by, approval_status, approved_by, approved_at, created_at) VALUES
((SELECT user_id FROM users WHERE student_id='411000001'), 1, 'merit', '嘉獎',
 '積極帶領吉他社參與校慶表演，展現優秀團隊精神，表現傑出。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000001'),
 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),

((SELECT user_id FROM users WHERE student_id='411000002'), 2, 'merit', '小功',
 '帶領籃球社在113學年度社際盃獲得亞軍，為校爭光，表現卓越。', '114-2',
 (SELECT user_id FROM users WHERE student_id='411000002'),
 'approved',
 (SELECT user_id FROM users WHERE student_id='ADMIN001'),
 DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY));

SELECT '範例資料匯入完成！' AS message;
