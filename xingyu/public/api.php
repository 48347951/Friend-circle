<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_installed();
require_once __DIR__ . '/../app/Storage.php';
require_once __DIR__ . '/../app/Mailer.php';

$action = (string)($_GET['action'] ?? (input()['action'] ?? ''));
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$csrfExempt = ['send_code', 'register', 'login'];
if ($method === 'POST' && !in_array($action, $csrfExempt, true)) {
    csrf_verify();
}

try {
    switch ($action) {
        /* ---------------- 认证 ---------------- */
        case 'send_code': {
            $email = strtolower(trim((string)param('email', '')));
            $purpose = (string)param('purpose', 'register');
            if (!valid_email($email)) { fail('邮箱格式不正确'); }
            if (!in_array($purpose, ['register', 'reset'], true)) { $purpose = 'register'; }
            $exists = db()->prepare('SELECT id FROM users WHERE email = ?');
            $exists->execute([$email]);
            $hasUser = (bool)$exists->fetchColumn();
            if ($purpose === 'register' && $hasUser) { fail('该邮箱已注册'); }
            if ($purpose === 'reset' && !$hasUser) { fail('该邮箱尚未注册'); }
            $last = db()->prepare('SELECT created_at FROM email_codes WHERE email = ? ORDER BY id DESC LIMIT 1');
            $last->execute([$email]);
            $lastAt = $last->fetchColumn();
            if ($lastAt && strtotime((string)$lastAt) > time() - 60) {
                fail('验证码发送过于频繁，请 60 秒后再试');
            }
            $code = (string)random_int(100000, 999999);
            $stmt = db()->prepare('INSERT INTO email_codes(email,code,purpose,expires_at,created_at) VALUES(?,?,?,?,?)');
            $stmt->execute([$email, $code, $purpose, date('Y-m-d H:i:s', time() + 600), date('Y-m-d H:i:s')]);
            $sent = false;
            if (Mailer::configured()) {
                $site = setting('site_name', '星屿社区');
                $subject = $purpose === 'register' ? "{$site} 注册验证码" : "{$site} 重置密码验证码";
                $html = '<div style="font-family:sans-serif"><h2>' . htmlspecialchars($site, ENT_QUOTES, 'UTF-8') . '</h2><p>你的验证码是：</p><p style="font-size:28px;font-weight:700;letter-spacing:6px;color:#5566f5">' . $code . '</p><p>10 分钟内有效。如果不是你本人操作，请忽略此邮件。</p></div>';
                $sent = Mailer::send($email, $subject, $html);
            }
            $resp = ['email_sent' => $sent];
            if (!$sent) {
                if (setting('dev_mode', '1') === '1') {
                    $resp['debug_code'] = $code;
                    $resp['notice'] = '开发模式下验证码直接返回：' . $code;
                } elseif (!Mailer::configured()) {
                    fail('邮件服务未配置，请联系管理员');
                } else {
                    fail('邮件发送失败：' . Mailer::lastError());
                }
            }
            ok($resp);
        }

        case 'register': {
            if (setting('registration_open', '1') !== '1') { fail('当前未开放注册'); }
            $email = strtolower(trim((string)param('email', '')));
            $code = trim((string)param('code', ''));
            $password = (string)param('password', '');
            $nickname = trim((string)param('nickname', ''));
            if (!valid_email($email)) { fail('邮箱格式不正确'); }
            if (mb_strlen($password) < 8) { fail('密码至少 8 位'); }
            if ($nickname === '') { $nickname = explode('@', $email)[0]; }
            if (mb_strlen($nickname) > 20) { fail('昵称过长'); }
            $check = db()->prepare('SELECT id FROM users WHERE email = ?');
            $check->execute([$email]);
            if ($check->fetchColumn()) { fail('该邮箱已注册'); }
            $stmt = db()->prepare('SELECT id FROM email_codes WHERE email = ? AND purpose = "register" AND used = 0 AND expires_at > ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$email, date('Y-m-d H:i:s')]);
            $row = $stmt->fetch();
            if (!$row) { fail('验证码已失效，请重新获取'); }
            $codeCheck = db()->prepare('SELECT id FROM email_codes WHERE id = ? AND code = ?');
            $codeCheck->execute([(int)$row['id'], $code]);
            if (!$codeCheck->fetchColumn()) { fail('验证码不正确'); }
            $ins = db()->prepare('INSERT INTO users(email,password_hash,nickname,role,email_verified,created_at) VALUES(?,?,?,"user",1,?)');
            $ins->execute([$email, password_hash($password, PASSWORD_DEFAULT), $nickname, date('Y-m-d H:i:s')]);
            $uid = (int)db()->lastInsertId();
            db()->prepare('UPDATE email_codes SET used = 1 WHERE id = ?')->execute([(int)$row['id']]);
            session_regenerate_id(true);
            $_SESSION['uid'] = $uid;
            $u = db()->prepare('SELECT * FROM users WHERE id = ?');
            $u->execute([$uid]);
            $payload = me_payload($u->fetch());
            $payload['csrf'] = csrf_token();
            $payload['ok'] = true;
            json_out($payload);
        }

        case 'login': {
            $email = strtolower(trim((string)param('email', '')));
            $password = (string)param('password', '');
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if (!$user || !password_verify($password, $user['password_hash'])) { fail('邮箱或密码不正确'); }
            if (($user['status'] ?? '') !== 'active') { fail('账号已被禁用', 403); }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$user['id'];
            $payload = me_payload($user);
            $payload['csrf'] = csrf_token();
            $payload['ok'] = true;
            json_out($payload);
        }

        case 'logout': {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
            }
            session_destroy();
            ok();
        }

        case 'me': {
            $user = current_user();
            if (!$user) { ok(['user' => null, 'stats' => null]); }
            $payload = me_payload($user);
            $payload['csrf'] = csrf_token();
            $payload['ok'] = true;
            json_out($payload);
        }

        case 'reset_password': {
            $email = strtolower(trim((string)param('email', '')));
            $code = trim((string)param('code', ''));
            $password = (string)param('password', '');
            if (!valid_email($email)) { fail('邮箱格式不正确'); }
            if (mb_strlen($password) < 8) { fail('密码至少 8 位'); }
            $stmt = db()->prepare('SELECT id FROM email_codes WHERE email = ? AND purpose = "reset" AND used = 0 AND expires_at > ? AND code = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$email, date('Y-m-d H:i:s'), $code]);
            $row = $stmt->fetch();
            if (!$row) { fail('验证码无效或已过期'); }
            db()->prepare('UPDATE users SET password_hash = ? WHERE email = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $email]);
            db()->prepare('UPDATE email_codes SET used = 1 WHERE id = ?')->execute([(int)$row['id']]);
            ok();
        }

        case 'update_profile': {
            $user = client_post_or_fail();
            $nickname = trim((string)param('nickname', $user['nickname']));
            $bio = trim((string)param('bio', $user['bio']));
            $allowDm = (int)param('allow_dm', $user['allow_dm']);
            if ($nickname === '' || mb_strlen($nickname) > 20) { fail('昵称需为 1-20 个字符'); }
            if (mb_strlen($bio) > 200) { fail('简介不能超过 200 字'); }
            $avatar = $user['avatar'];
            if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = Storage::upload($_FILES['avatar'], 'image');
                $avatar = $up['path'];
            }
            db()->prepare('UPDATE users SET nickname = ?, bio = ?, allow_dm = ?, avatar = ? WHERE id = ?')
                ->execute([$nickname, $bio, $allowDm ? 1 : 0, $avatar, (int)$user['id']]);
            $fresh = db()->prepare('SELECT * FROM users WHERE id = ?');
            $fresh->execute([(int)$user['id']]);
            $payload = me_payload($fresh->fetch());
            $payload['ok'] = true;
            json_out($payload);
        }

        /* ---------------- 动态 ---------------- */
        case 'posts': {
            $page = max(1, (int)param('page', 1));
            $per = min(30, max(1, (int)param('per', 12)));
            $tab = (string)param('tab', 'all');
            $userId = (int)param('user_id', 0);
            $user = current_user();
            $where = [];
            $args = [];
            if ($user && $user['role'] === 'admin') {
                $where[] = '1=1';
            } else {
                $where[] = '(p.privacy = "public"' . ($user ? ' OR p.user_id = ' . (int)$user['id'] : '') . ')';
            }
            $allowedCats = ['社区动态', '活动专区', '账号讨论区', '功能讨论区', '反诈讨论区'];
            if (in_array($tab, $allowedCats, true)) {
                $where[] = 'p.category = ?';
                $args[] = $tab;
            }
            if ($userId > 0) {
                $where[] = 'p.user_id = ?';
                $args[] = $userId;
            }
            $whereSql = implode(' AND ', $where);
            $count = db()->prepare('SELECT COUNT(*) FROM posts p WHERE ' . $whereSql);
            $count->execute($args);
            $total = (int)$count->fetchColumn();
            $order = $tab === 'hot' ? 'like_count DESC, p.id DESC' : 'p.id DESC';
            $uid = $user ? (int)$user['id'] : 0;
            $sql = 'SELECT p.*, u.nickname, u.avatar, u.role,
                    (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
                    EXISTS(SELECT 1 FROM likes l2 WHERE l2.post_id = p.id AND l2.user_id = ?) AS liked
                    FROM posts p JOIN users u ON u.id = p.user_id
                    WHERE ' . $whereSql . ' ORDER BY ' . $order . ' LIMIT ? OFFSET ?';
            $stmt = db()->prepare($sql);
            $stmt->execute(array_merge([$uid], $args, [$per, ($page - 1) * $per]));
            $rows = $stmt->fetchAll();
            ok(['posts' => serialize_posts($rows, $uid), 'pagination' => paginate($total, $page, $per)]);
        }

        case 'post': {
            $id = (int)param('id', 0);
            $row = get_post_row($id);
            if (!$row) { fail('动态不存在', 404); }
            $user = current_user();
            $uid = $user ? (int)$user['id'] : 0;
            if (($row['privacy'] ?? '') === 'private' && $uid !== (int)$row['user_id'] && (!$user || $user['role'] !== 'admin')) {
                fail('动态不存在或无权查看', 404);
            }
            ok(['post' => serialize_posts([$row], $uid)[0]]);
        }

        case 'create_post': {
            $user = client_post_or_fail();
            $content = trim((string)param('content', ''));
            $category = (string)param('category', '社区动态');
            $privacy = (string)param('privacy', 'public');
            $allowedCats = ['社区动态', '活动专区', '账号讨论区', '功能讨论区', '反诈讨论区'];
            if (!in_array($category, $allowedCats, true)) { $category = '社区动态'; }
            if (!in_array($privacy, ['public', 'private'], true)) { $privacy = 'public'; }
            if (mb_strlen($content) > 2000) { fail('动态内容不能超过 2000 字'); }
            $files = normalize_files('files');
            if ($content === '' && count($files) === 0) { fail('请输入内容或选择图片/视频'); }
            if (count($files) > 9) { fail('最多上传 9 个文件'); }
            $uploaded = [];
            foreach ($files as $file) {
                $uploaded[] = Storage::uploadAny($file);
            }
            $now = date('Y-m-d H:i:s');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO posts(user_id,content,category,privacy,created_at) VALUES(?,?,?,?,?)');
                $stmt->execute([(int)$user['id'], $content, $category, $privacy, $now]);
                $postId = (int)$pdo->lastInsertId();
                $m = $pdo->prepare('INSERT INTO post_media(post_id,path,type,sort) VALUES(?,?,?,?)');
                foreach ($uploaded as $i => $up) { $m->execute([$postId, $up['path'], $up['type'], $i]); }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                throw $e;
            }
            ok(['post' => serialize_posts([get_post_row($postId)], (int)$user['id'])[0]]);
        }

        case 'delete_post': {
            $user = client_post_or_fail();
            $id = (int)param('id', 0);
            $stmt = db()->prepare('SELECT user_id FROM posts WHERE id = ?');
            $stmt->execute([$id]);
            $owner = (int)$stmt->fetchColumn();
            if (!$owner) { fail('动态不存在', 404); }
            if ($owner !== (int)$user['id'] && $user['role'] !== 'admin') { fail('无权删除', 403); }
            db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
            ok();
        }

        case 'like_post': {
            $user = client_post_or_fail();
            $id = (int)param('id', 0);
            $exists = db()->prepare('SELECT 1 FROM posts WHERE id = ?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) { fail('动态不存在', 404); }
            $check = db()->prepare('SELECT 1 FROM likes WHERE post_id = ? AND user_id = ?');
            $check->execute([$id, (int)$user['id']]);
            if ($check->fetchColumn()) {
                db()->prepare('DELETE FROM likes WHERE post_id = ? AND user_id = ?')->execute([$id, (int)$user['id']]);
                $liked = false;
            } else {
                db()->prepare('INSERT INTO likes(post_id,user_id) VALUES(?,?)')->execute([$id, (int)$user['id']]);
                $liked = true;
            }
            $cnt = db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ?');
            $cnt->execute([$id]);
            ok(['liked' => $liked, 'likes' => (int)$cnt->fetchColumn()]);
        }

        case 'comments': {
            $postId = (int)param('post_id', 0);
            $stmt = db()->prepare('SELECT c.*, u.nickname, u.avatar FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? ORDER BY c.id ASC LIMIT 200');
            $stmt->execute([$postId]);
            $list = [];
            foreach ($stmt->fetchAll() as $r) {
                $list[] = [
                    'id' => (int)$r['id'],
                    'content' => $r['content'],
                    'created_at' => $r['created_at'],
                    'user' => ['id' => (int)$r['user_id'], 'nickname' => $r['nickname'], 'avatar' => $r['avatar'] ?: ''],
                ];
            }
            ok(['comments' => $list]);
        }

        case 'add_comment': {
            $user = client_post_or_fail();
            $postId = (int)param('post_id', 0);
            $content = trim((string)param('content', ''));
            if ($content === '' || mb_strlen($content) > 500) { fail('评论需为 1-500 字'); }
            $exists = db()->prepare('SELECT 1 FROM posts WHERE id = ?');
            $exists->execute([$postId]);
            if (!$exists->fetchColumn()) { fail('动态不存在', 404); }
            db()->prepare('INSERT INTO comments(post_id,user_id,content,created_at) VALUES(?,?,?,?)')
                ->execute([$postId, (int)$user['id'], $content, date('Y-m-d H:i:s')]);
            ok(['id' => (int)db()->lastInsertId()]);
        }

        /* ---------------- 用户与私信 ---------------- */
        case 'search_users': {
            $user = require_login();
            $q = trim((string)param('q', ''));
            if ($q === '') { ok(['users' => []]); }
            $like = '%' . $q . '%';
            $stmt = db()->prepare('SELECT * FROM users WHERE status = "active" AND id <> ? AND (nickname LIKE ? OR email LIKE ?) ORDER BY id DESC LIMIT 12');
            $stmt->execute([(int)$user['id'], $like, $like]);
            $list = array_map('user_public', $stmt->fetchAll());
            ok(['users' => $list]);
        }

        case 'start_conversation': {
            $user = require_login();
            $targetId = (int)param('user_id', 0);
            if ($targetId === (int)$user['id']) { fail('不能和自己私信'); }
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND status = "active"');
            $stmt->execute([$targetId]);
            $target = $stmt->fetch();
            if (!$target) { fail('用户不存在', 404); }
            if ((int)$target['allow_dm'] !== 1) { fail('对方已关闭私信'); }
            $a = min((int)$user['id'], $targetId);
            $b = max((int)$user['id'], $targetId);
            $find = db()->prepare('SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?');
            $find->execute([$a, $b]);
            $cid = (int)$find->fetchColumn();
            if (!$cid) {
                db()->prepare('INSERT INTO conversations(user1_id,user2_id,updated_at) VALUES(?,?,?)')->execute([$a, $b, date('Y-m-d H:i:s')]);
                $cid = (int)db()->lastInsertId();
            }
            ok(['conversation_id' => $cid, 'user' => user_public($target)]);
        }

        case 'conversations': {
            $user = require_login();
            $uid = (int)$user['id'];
            $sql = 'SELECT c.*, u.id AS other_id, u.nickname, u.avatar, u.allow_dm,
                    (SELECT content FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_content,
                    (SELECT type FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_type,
                    (SELECT created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_at,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> ? AND m.read_at IS NULL) AS unread
                    FROM conversations c
                    JOIN users u ON u.id = (CASE WHEN c.user1_id = ? THEN c.user2_id ELSE c.user1_id END)
                    WHERE c.user1_id = ? OR c.user2_id = ?
                    ORDER BY c.updated_at DESC LIMIT 100';
            $stmt = db()->prepare($sql);
            $stmt->execute([$uid, $uid, $uid, $uid]);
            $list = [];
            foreach ($stmt->fetchAll() as $r) {
                $list[] = [
                    'id' => (int)$r['id'],
                    'updated_at' => $r['updated_at'],
                    'unread' => (int)$r['unread'],
                    'last_content' => $r['last_type'] === 'image' ? '[图片]' : (string)$r['last_content'],
                    'last_at' => $r['last_at'],
                    'user' => ['id' => (int)$r['other_id'], 'nickname' => $r['nickname'], 'avatar' => $r['avatar'] ?: '', 'allow_dm' => (int)$r['allow_dm']],
                ];
            }
            ok(['conversations' => $list]);
        }

        case 'messages': {
            $user = require_login();
            $cid = (int)param('conversation_id', 0);
            $afterId = (int)param('after_id', 0);
            $conv = get_conversation_for_user($cid, (int)$user['id']);
            $stmt = db()->prepare('SELECT m.*, u.nickname, u.avatar FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT 100');
            $stmt->execute([$cid, $afterId]);
            $list = [];
            foreach ($stmt->fetchAll() as $r) {
                $list[] = [
                    'id' => (int)$r['id'],
                    'content' => $r['content'],
                    'type' => $r['type'],
                    'created_at' => $r['created_at'],
                    'mine' => (int)$r['sender_id'] === (int)$user['id'],
                    'user' => ['id' => (int)$r['sender_id'], 'nickname' => $r['nickname'], 'avatar' => $r['avatar'] ?: ''],
                ];
            }
            db()->prepare('UPDATE messages SET read_at = ? WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')
                ->execute([date('Y-m-d H:i:s'), $cid, (int)$user['id']]);
            $other = (int)$conv['user1_id'] === (int)$user['id'] ? (int)$conv['user2_id'] : (int)$conv['user1_id'];
            $uStmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $uStmt->execute([$other]);
            $otherUser = user_public($uStmt->fetch());
            ok(['messages' => $list, 'conversation' => ['id' => $cid, 'user' => $otherUser]]);
        }

        case 'send_message': {
            $user = require_login();
            csrf_verify();
            $targetId = (int)param('to_user_id', 0);
            $cid = (int)param('conversation_id', 0);
            if ($cid > 0) {
                $conv = get_conversation_for_user($cid, (int)$user['id']);
                $otherId = (int)$conv['user1_id'] === (int)$user['id'] ? (int)$conv['user2_id'] : (int)$conv['user1_id'];
                $otherStmt = db()->prepare('SELECT allow_dm, status FROM users WHERE id = ?');
                $otherStmt->execute([$otherId]);
                $otherUser = $otherStmt->fetch();
                if (!$otherUser || $otherUser['status'] !== 'active') { fail('对方账号不可用', 404); }
                if ((int)$otherUser['allow_dm'] !== 1) { fail('对方已关闭私信'); }
            } else {
                if ($targetId <= 0) { fail('缺少私信对象'); }
                $t = db()->prepare('SELECT * FROM users WHERE id = ? AND status = "active"');
                $t->execute([$targetId]);
                $target = $t->fetch();
                if (!$target) { fail('用户不存在', 404); }
                if ((int)$target['allow_dm'] !== 1) { fail('对方已关闭私信'); }
                $a = min((int)$user['id'], $targetId);
                $b = max((int)$user['id'], $targetId);
                $find = db()->prepare('SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?');
                $find->execute([$a, $b]);
                $cid = (int)$find->fetchColumn();
                if (!$cid) {
                    db()->prepare('INSERT INTO conversations(user1_id,user2_id,updated_at) VALUES(?,?,?)')->execute([$a, $b, date('Y-m-d H:i:s')]);
                    $cid = (int)db()->lastInsertId();
                }
            }
            $content = trim((string)param('content', ''));
            $type = (string)param('type', 'text');
            if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = Storage::upload($_FILES['image'], 'image');
                $content = $up['path'];
                $type = 'image';
            }
            if ($content === '' || mb_strlen($content) > 1000) { fail('消息内容不能为空且不超过 1000 字'); }
            if (!in_array($type, ['text', 'emoji', 'image'], true)) { $type = 'text'; }
            $now = date('Y-m-d H:i:s');
            db()->prepare('INSERT INTO messages(conversation_id,sender_id,content,type,created_at) VALUES(?,?,?,?,?)')
                ->execute([$cid, (int)$user['id'], $content, $type, $now]);
            $mid = (int)db()->lastInsertId();
            db()->prepare('UPDATE conversations SET updated_at = ? WHERE id = ?')->execute([$now, $cid]);
            ok(['message' => ['id' => $mid, 'content' => $content, 'type' => $type, 'created_at' => $now, 'mine' => true]]);
        }

        /* ---------------- 影视 ---------------- */
        case 'movies': {
            $q = trim((string)param('q', ''));
            $category = trim((string)param('category', ''));
            $page = max(1, (int)param('page', 1));
            $per = min(60, max(1, (int)param('per', 24)));
            $where = [];
            $args = [];
            if ($q !== '') {
                $where[] = '(title LIKE ? OR description LIKE ?)';
                $args[] = '%' . $q . '%';
                $args[] = '%' . $q . '%';
            }
            if ($category !== '' && $category !== '精选') {
                $where[] = 'category = ?';
                $args[] = $category;
            }
            $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
            $count = db()->prepare('SELECT COUNT(*) FROM movies ' . $whereSql);
            $count->execute($args);
            $total = (int)$count->fetchColumn();
            $stmt = db()->prepare('SELECT * FROM movies ' . $whereSql . ' ORDER BY rating DESC, id DESC LIMIT ? OFFSET ?');
            $stmt->execute(array_merge($args, [$per, ($page - 1) * $per]));
            ok(['movies' => array_map('serialize_movie', $stmt->fetchAll()), 'pagination' => paginate($total, $page, $per)]);
        }

        case 'movie': {
            $id = (int)param('id', 0);
            $stmt = db()->prepare('SELECT * FROM movies WHERE id = ?');
            $stmt->execute([$id]);
            $movie = $stmt->fetch();
            if (!$movie) { fail('影视不存在', 404); }
            ok(['movie' => serialize_movie($movie)]);
        }

        /* ---------------- 一起看 ---------------- */
        case 'create_party': {
            $user = require_login();
            csrf_verify();
            $movieId = (int)param('movie_id', 0);
            $stmt = db()->prepare('SELECT * FROM movies WHERE id = ?');
            $stmt->execute([$movieId]);
            if (!$stmt->fetch()) { fail('影视不存在', 404); }
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
                $exists = db()->prepare('SELECT 1 FROM watch_parties WHERE code = ?');
                $exists->execute([$code]);
                if (!$exists->fetchColumn()) { break; }
            }
            $now = date('Y-m-d H:i:s');
            db()->prepare('INSERT INTO watch_parties(code,host_id,movie_id,status,position,playing,created_at,updated_at) VALUES(?,?,?,"active",0,0,?,?)')
                ->execute([$code, (int)$user['id'], $movieId, $now, $now]);
            $pid = (int)db()->lastInsertId();
            db()->prepare('INSERT INTO party_members(party_id,user_id,joined_at,last_seen) VALUES(?,?,?,?)')
                ->execute([$pid, (int)$user['id'], $now, $now]);
            ok(['party' => ['id' => $pid, 'code' => $code], 'url' => '/player.php?code=' . $code]);
        }

        case 'join_party': {
            $user = require_login();
            csrf_verify();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            if ($party['status'] !== 'active') { fail('房间已结束', 410); }
            $now = date('Y-m-d H:i:s');
            db()->prepare('INSERT IGNORE INTO party_members(party_id,user_id,joined_at,last_seen) VALUES(?,?,?,?)')
                ->execute([(int)$party['id'], (int)$user['id'], $now, $now]);
            ok(['party' => ['id' => (int)$party['id'], 'code' => $party['code']]]);
        }

        case 'party_state': {
            $user = require_login();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            $uid = (int)$user['id'];
            $now = date('Y-m-d H:i:s');
            db()->prepare('INSERT IGNORE INTO party_members(party_id,user_id,joined_at,last_seen) VALUES(?,?,?,?)')
                ->execute([(int)$party['id'], $uid, $now, $now]);
            db()->prepare('UPDATE party_members SET last_seen = ? WHERE party_id = ? AND user_id = ?')
                ->execute([$now, (int)$party['id'], $uid]);
            $members = db()->prepare('SELECT pm.user_id, pm.last_seen, u.nickname, u.avatar FROM party_members pm JOIN users u ON u.id = pm.user_id WHERE pm.party_id = ? ORDER BY pm.joined_at ASC');
            $members->execute([(int)$party['id']]);
            $memberList = [];
            foreach ($members->fetchAll() as $m) {
                $memberList[] = [
                    'id' => (int)$m['user_id'],
                    'nickname' => $m['nickname'],
                    'avatar' => $m['avatar'] ?: '',
                    'online' => strtotime($m['last_seen']) > time() - 45,
                    'host' => (int)$m['user_id'] === (int)$party['host_id'],
                ];
            }
            $movie = db()->prepare('SELECT * FROM movies WHERE id = ?');
            $movie->execute([(int)$party['movie_id']]);
            $afterChat = (int)param('after_chat', 0);
            $chatStmt = db()->prepare('SELECT pm.*, u.nickname, u.avatar FROM party_messages pm JOIN users u ON u.id = pm.user_id WHERE pm.party_id = ? AND pm.id > ? ORDER BY pm.id ASC LIMIT 80');
            $chatStmt->execute([(int)$party['id'], $afterChat]);
            $chat = [];
            foreach ($chatStmt->fetchAll() as $c) {
                $chat[] = [
                    'id' => (int)$c['id'],
                    'content' => $c['content'],
                    'type' => $c['type'],
                    'created_at' => $c['created_at'],
                    'user' => ['id' => (int)$c['user_id'], 'nickname' => $c['nickname'], 'avatar' => $c['avatar'] ?: ''],
                ];
            }
            $afterSignal = (int)param('after_signal', 0);
            $sigStmt = db()->prepare('SELECT * FROM rtc_signals WHERE party_id = ? AND to_user = ? AND id > ? ORDER BY id ASC LIMIT 60');
            $sigStmt->execute([(int)$party['id'], $uid, $afterSignal]);
            $signals = [];
            $lastSignal = $afterSignal;
            foreach ($sigStmt->fetchAll() as $s) {
                $signals[] = ['id' => (int)$s['id'], 'from' => (int)$s['from_user'], 'payload' => json_decode($s['payload'], true)];
                $lastSignal = (int)$s['id'];
            }
            $position = (float)$party['position'];
            if ((int)$party['playing'] === 1) {
                $position += max(0, time() - strtotime($party['updated_at']));
            }
            $lastChat = $chat ? (int)$chat[count($chat) - 1]['id'] : $afterChat;
            ok([
                'party' => [
                    'id' => (int)$party['id'],
                    'code' => $party['code'],
                    'host_id' => (int)$party['host_id'],
                    'is_host' => (int)$party['host_id'] === $uid,
                    'status' => $party['status'],
                    'playing' => (int)$party['playing'],
                    'position' => $position,
                    'updated_at' => $party['updated_at'],
                ],
                'movie' => serialize_movie($movie->fetch()),
                'members' => $memberList,
                'chat' => $chat,
                'last_chat' => $lastChat,
                'signals' => $signals,
                'last_signal' => $lastSignal,
                'server_time' => microtime(true),
            ]);
        }

        case 'party_control': {
            $user = require_login();
            csrf_verify();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            if ((int)$party['host_id'] !== (int)$user['id']) { fail('只有房主可以控制播放', 403); }
            $act = (string)param('control', '');
            $pos = max(0, (float)param('position', 0));
            if (!in_array($act, ['play', 'pause', 'seek'], true)) { fail('未知控制指令'); }
            $playing = (int)$party['playing'];
            if ($act === 'play') { $playing = 1; }
            if ($act === 'pause') { $playing = 0; }
            db()->prepare('UPDATE watch_parties SET position = ?, playing = ?, updated_at = ? WHERE id = ?')
                ->execute([$pos, $playing, date('Y-m-d H:i:s'), (int)$party['id']]);
            ok(['position' => $pos, 'playing' => $playing]);
        }

        case 'party_chat': {
            $user = require_login();
            csrf_verify();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            $content = trim((string)param('content', ''));
            if ($content === '' || mb_strlen($content) > 500) { fail('消息不能为空且不超过 500 字'); }
            $member = db()->prepare('SELECT 1 FROM party_members WHERE party_id = ? AND user_id = ?');
            $member->execute([(int)$party['id'], (int)$user['id']]);
            if (!$member->fetchColumn()) { fail('请先加入房间', 403); }
            db()->prepare('INSERT INTO party_messages(party_id,user_id,content,type,created_at) VALUES(?,?,?,"text",?)')
                ->execute([(int)$party['id'], (int)$user['id'], $content, date('Y-m-d H:i:s')]);
            ok(['id' => (int)db()->lastInsertId()]);
        }

        case 'party_leave': {
            $user = require_login();
            csrf_verify();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            if ((int)$party['host_id'] === (int)$user['id']) {
                db()->prepare('UPDATE watch_parties SET status = "ended", updated_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int)$party['id']]);
            } else {
                db()->prepare('DELETE FROM party_members WHERE party_id = ? AND user_id = ?')->execute([(int)$party['id'], (int)$user['id']]);
                db()->prepare('DELETE FROM rtc_signals WHERE party_id = ? AND (from_user = ? OR to_user = ?)')->execute([(int)$party['id'], (int)$user['id'], (int)$user['id']]);
            }
            ok();
        }

        case 'rtc_send': {
            $user = require_login();
            csrf_verify();
            $code = strtoupper(trim((string)param('code', '')));
            $party = party_by_code($code);
            $to = (int)param('to', 0);
            if ($to <= 0 || $to === (int)$user['id']) { fail('信令目标无效'); }
            $member = db()->prepare('SELECT 1 FROM party_members WHERE party_id = ? AND user_id = ?');
            $member->execute([(int)$party['id'], $to]);
            if (!$member->fetchColumn()) { fail('对方不在房间', 404); }
            $payload = param('payload', null);
            if (!is_array($payload)) {
                $raw = (string)param('payload', '');
                $payload = json_decode($raw, true);
            }
            if (!is_array($payload)) { fail('信令内容无效'); }
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (strlen($encoded) > 30000) { fail('信令内容过大'); }
            db()->prepare('INSERT INTO rtc_signals(party_id,from_user,to_user,payload,created_at) VALUES(?,?,?,?,?)')
                ->execute([(int)$party['id'], (int)$user['id'], $to, $encoded, date('Y-m-d H:i:s')]);
            ok(['id' => (int)db()->lastInsertId()]);
        }

        default:
            fail('未知接口: ' . $action, 404);
    }
} catch (Throwable $e) {
    fail($e->getMessage(), 500);
}

/* ---------------- 辅助函数 ---------------- */

function serialize_movie(array $m): array
{
    $sources = [];
    if (!empty($m['play_sources'])) {
        $decoded = json_decode((string)$m['play_sources'], true);
        if (is_array($decoded)) { $sources = $decoded; }
    }
    if (!$sources && !empty($m['video_url'])) {
        $sources = [['name' => '默认', 'episodes' => [['name' => '播放', 'url' => $m['video_url']]]]];
    }
    return [
        'id' => (int)$m['id'],
        'title' => $m['title'],
        'year' => $m['year'],
        'category' => $m['category'],
        'region' => $m['region'],
        'rating' => (float)$m['rating'],
        'description' => $m['description'],
        'cover' => $m['cover'] ?: '',
        'video_url' => $m['video_url'] ?: '',
        'play_from' => $m['play_from'] ?? '',
        'play_sources' => $sources,
        'duration' => $m['duration'],
        'tone' => $m['tone'] ?: 'p1',
        'source_id' => $m['source_id'] ? (int)$m['source_id'] : null,
        'remote_id' => $m['remote_id'] ?: '',
        'created_at' => $m['created_at'],
    ];
}

function serialize_posts(array $rows, int $uid): array
{
    if (!$rows) { return []; }
    $ids = array_map(fn($r) => (int)$r['id'], $rows);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $mediaStmt = db()->prepare("SELECT * FROM post_media WHERE post_id IN ($in) ORDER BY sort ASC, id ASC");
    $mediaStmt->execute($ids);
    $media = [];
    foreach ($mediaStmt->fetchAll() as $m) {
        $media[(int)$m['post_id']][] = ['path' => $m['path'], 'type' => $m['type']];
    }
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id' => (int)$r['id'],
            'content' => $r['content'],
            'category' => $r['category'],
            'privacy' => $r['privacy'],
            'created_at' => $r['created_at'],
            'likes' => (int)$r['like_count'],
            'comments' => (int)$r['comment_count'],
            'liked' => (bool)$r['liked'],
            'is_owner' => (int)$r['user_id'] === $uid,
            'user' => ['id' => (int)$r['user_id'], 'nickname' => $r['nickname'], 'avatar' => $r['avatar'] ?: '', 'role' => $r['role']],
            'media' => $media[(int)$r['id']] ?? [],
        ];
    }
    return $out;
}

function get_post_row(int $id): array
{
    $sql = 'SELECT p.*, u.nickname, u.avatar, u.role,
            (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
            EXISTS(SELECT 1 FROM likes l2 WHERE l2.post_id = p.id AND l2.user_id = ?) AS liked
            FROM posts p JOIN users u ON u.id = p.user_id WHERE p.id = ?';
    $stmt = db()->prepare($sql);
    $stmt->execute([(int)(current_user()['id'] ?? 0), $id]);
    return $stmt->fetch();
}

function normalize_files(string $field): array
{
    if (!isset($_FILES[$field])) { return []; }
    $f = $_FILES[$field];
    if (!is_array($f['name'])) { return [$f]; }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { continue; }
        $out[] = [
            'name' => $name,
            'type' => $f['type'][$i] ?? '',
            'tmp_name' => $f['tmp_name'][$i] ?? '',
            'error' => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $f['size'][$i] ?? 0,
        ];
    }
    return $out;
}

function get_conversation_for_user(int $cid, int $uid): array
{
    $stmt = db()->prepare('SELECT * FROM conversations WHERE id = ?');
    $stmt->execute([$cid]);
    $conv = $stmt->fetch();
    if (!$conv) { fail('会话不存在', 404); }
    if ((int)$conv['user1_id'] !== $uid && (int)$conv['user2_id'] !== $uid) { fail('无权查看该会话', 403); }
    return $conv;
}

function party_by_code(string $code): array
{
    if ($code === '') { fail('缺少房间号'); }
    $stmt = db()->prepare('SELECT * FROM watch_parties WHERE code = ?');
    $stmt->execute([$code]);
    $party = $stmt->fetch();
    if (!$party) { fail('房间不存在', 404); }
    return $party;
}
