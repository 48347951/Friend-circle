<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Shanghai');

define('XY_ROOT', dirname(__DIR__));
define('XY_APP', __DIR__);
define('XY_PUBLIC', XY_ROOT . '/public');
define('XY_UPLOAD', XY_PUBLIC . '/uploads');

if (!is_dir(XY_UPLOAD)) { @mkdir(XY_UPLOAD, 0775, true); }

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function db_config(): array
{
    static $config = null;
    if ($config === null) {
        $loaded = is_file(XY_APP . '/config.php') ? require XY_APP . '/config.php' : [];
        $local = is_file(XY_APP . '/config.local.php') ? require XY_APP . '/config.local.php' : [];
        $config = array_merge([
            'host' => '127.0.0.1',
            'port' => '3306',
            'name' => 'xingyu',
            'user' => 'xingyu',
            'pass' => 'xingyu123',
            'charset' => 'utf8mb4',
        ], $loaded['db'] ?? [], $local['db'] ?? []);
    }
    return $config;
}

function is_installed(): bool
{
    return is_file(XY_APP . '/config.local.php') || is_file(XY_APP . '/installed.lock');
}

function require_installed(): void
{
    if (is_installed()) { return; }
    if (strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), 'api.php') !== false) {
        json_out(['ok' => false, 'error' => '站点尚未安装', 'install' => '/install.php'], 503);
    }
    header('Location: /install.php');
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }

    $cfg = db_config();
    $dsnBase = sprintf('mysql:host=%s;port=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsnBase . ';dbname=' . $cfg['name'], $cfg['user'], $cfg['pass'], $options);
    } catch (PDOException $e) {
        $isMissingDb = $e->getCode() === 1049 || stripos($e->getMessage(), 'Unknown database') !== false;
        if (!$isMissingDb) {
            throw new PDOException('数据库连接失败：' . $e->getMessage(), (int)$e->getCode());
        }
        $server = new PDO($dsnBase, $cfg['user'], $cfg['pass'], $options);
        $server->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            str_replace('`', '', $cfg['name'])
        ));
        $pdo = new PDO($dsnBase . ';dbname=' . $cfg['name'], $cfg['user'], $cfg['pass'], $options);
    }

    $pdo->exec("SET time_zone = '+08:00'");
    $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if (!$hasUsers) {
        init_database($pdo);
    }
    return $pdo;
}

function init_database(PDO $pdo, bool $withDemo = true, ?array $admin = null): void
{
    $schema = file_get_contents(XY_APP . '/schema.sql');
    foreach (preg_split('/;\s*\n/', (string)$schema) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') { $pdo->exec($stmt); }
    }
    $defaults = [
        'site_name' => '星屿社区',
        'site_desc' => '连接每一座兴趣岛屿',
        'registration_open' => '1',
        'dev_mode' => '1',
        'smtp_host' => '',
        'smtp_port' => '465',
        'smtp_secure' => 'ssl',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_from' => '',
        'smtp_from_name' => '星屿社区',
        'storage_driver' => 'local',
        'storage_config' => '{}',
        'turn_url' => 'stun:stun.l.google.com:19302',
        'turn_username' => '',
        'turn_credential' => '',
        'max_upload_mb' => '200',
    ];
    $ins = $pdo->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
    foreach ($defaults as $k => $v) { $ins->execute([$k, $v]); }

    $now = date('Y-m-d H:i:s');
    if ($admin !== null) {
        $users = [[
            (string)$admin['email'],
            (string)$admin['password'],
            (string)$admin['nickname'],
            'admin',
            '本站管理员。',
        ]];
    } elseif (!$withDemo) {
        $users = [['admin@xingyu.local', 'Admin123456', '屿管家', 'admin', '这里是星屿社区管理员。']];
    } else {
        $users = [
            ['admin@xingyu.local', 'Admin123456', '屿管家', 'admin', '这里是星屿社区管理员。'],
            ['demo@xingyu.local', 'Demo123456', '屿民小星', 'user', '喜欢电影、音乐和夜晚的风。'],
            ['mumu@xingyu.local', 'Demo123456', '木木', 'user', '一起看片吗？'],
            ['sdy@xingyu.local', 'Demo123456', 'SDY', 'user', '记录生活，保持好奇。'],
        ];
    }
    $u = $pdo->prepare('INSERT INTO users(email,password_hash,nickname,role,bio,email_verified,created_at) VALUES(?,?,?,?,?,1,?)');
    $ids = [];
    foreach ($users as $row) {
        $u->execute([$row[0], password_hash($row[1], PASSWORD_DEFAULT), $row[2], $row[3], $row[4], $now]);
        $ids[$row[2]] = (int)$pdo->lastInsertId();
    }

    $movies = [
        ['星海漫游', '2026', '剧集', '中国大陆', 9.6, '一支临时组建的探险队穿越未知星域，在寻找失落文明的路上，重新理解彼此与故乡。', 'p1', '全 12 集'],
        ['星河信使', '2026', '剧集', '中国大陆', 9.2, '跨越星系的信件，承载着一段被遗忘的约定。', 'p1', '更新至 8 集'],
        ['雾城谜案', '2025', '剧集', '中国大陆', 8.8, '浓雾笼罩的城市里，一桩旧案重新浮出水面。', 'p2', '全 16 集'],
        ['晚风与你', '2026', '剧集', '中国大陆', 9.0, '夏天的晚风里，两个人慢慢靠近。', 'p3', '更新至 12 集'],
        ['雪山回声', '2025', '剧集', '中国大陆', 8.6, '一支登山队在雪山深处听见了不该存在的回声。', 'p4', '全 10 集'],
        ['人生风味', '2026', '纪录片', '中国大陆', 9.4, '沿着食物的香气，记录普通人的一日三餐。', 'p5', '更新至 6 集'],
        ['深海奇境', '2024', '纪录片', '英国', 8.9, '潜入深海，遇见从未被记录的生命形态。', 'p6', '全 8 集'],
        ['时光邮局', '2024', '电影', '中国大陆', 9.7, '一封寄往过去的信，改变了三个人的人生。', 'p7', '118 分钟'],
        ['夏日终章', '2023', '电影', '日本', 9.5, '毕业前的最后一个夏天，他们决定不告而别。', 'p8', '106 分钟'],
        ['无声山谷', '2025', '电影', '中国大陆', 9.3, '山谷里没有人说话，但每个人都在讲故事。', 'p9', '124 分钟'],
        ['月球背面', '2026', '电影', '美国', 9.1, '月球背面的信号，来自一个不存在的人。', 'p10', '132 分钟'],
        ['老街旧事', '2022', '电影', '中国大陆', 9.0, '一条老街，几代人的悲欢。', 'p11', '109 分钟'],
        ['风之谷口', '2021', '动漫', '日本', 8.9, '风穿过山谷的时候，少年听见了远方。', 'p12', '98 分钟'],
    ];
    $m = $pdo->prepare('INSERT INTO movies(title,`year`,category,region,rating,description,tone,duration,video_url,created_at) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $sampleVideo = 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4';
    foreach ($movies as $row) {
        $m->execute([$row[0], $row[1], $row[2], $row[3], $row[4], $row[5], $row[6], $row[7], $sampleVideo, $now]);
    }

    if ($withDemo && isset($ids['屿民小星'], $ids['木木'], $ids['SDY'], $ids['屿管家'])) {
        $posts = [
            [$ids['屿民小星'], '今晚有人一起看《星海漫游》吗？想开个语音一起吐槽剧情。', '社区动态'],
            [$ids['木木'], '周末去看了海，风很大，但心情很轻。', '社区动态'],
            [$ids['SDY'], '😂🤣👍❤️', '社区动态'],
            [$ids['屿管家'], '欢迎来到星屿社区。请友善交流，遇到问题可以在重要通知里反馈。', '活动专区'],
        ];
        $p = $pdo->prepare('INSERT INTO posts(user_id,content,category,created_at) VALUES(?,?,?,?)');
        foreach ($posts as $i => $row) {
            $p->execute([$row[0], $row[1], $row[2], date('Y-m-d H:i:s', time() - $i * 900)]);
        }

        $conv = $pdo->prepare('INSERT INTO conversations(user1_id,user2_id,updated_at) VALUES(?,?,?)');
        $conv->execute([$ids['屿民小星'], $ids['木木'], $now]);
        $cid = (int)$pdo->lastInsertId();
        $msg = $pdo->prepare('INSERT INTO messages(conversation_id,sender_id,content,created_at) VALUES(?,?,?,?)');
        $msg->execute([$cid, $ids['木木'], '在吗？晚上一起看电影吗？', $now]);
        $msg->execute([$cid, $ids['屿民小星'], '在的，几点？', $now]);
        $msg->execute([$cid, $ids['木木'], '八点，我开房间邀请你。', $now]);
    } elseif ($admin !== null) {
        $adminId = (int)array_values($ids)[0];
        $pdo->prepare('INSERT INTO posts(user_id,content,category,created_at) VALUES(?,?,?,?)')
            ->execute([$adminId, '欢迎来到' . (string)$admin['nickname'] . '的星屿社区，安装已完成。', '活动专区', $now]);
    }
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT k,v FROM settings') as $row) {
            $cache[$row['k']] = $row['v'];
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
    $stmt->execute([$key, $value]);
}

function csrf_token(): string
{
    return (string)$_SESSION['csrf'];
}

function csrf_verify(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        fail('页面会话已过期，请刷新后重试', 419);
    }
}

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $status = 400): void
{
    json_out(['ok' => false, 'error' => $message], $status);
}

function ok(array $data = []): void
{
    json_out(['ok' => true] + $data);
}

function input(): array
{
    static $data = null;
    if ($data !== null) { return $data; }
    $data = $_POST;
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $json = json_decode((string)$raw, true);
        if (is_array($json)) { $data = array_merge($data, $json); }
    }
    return $data;
}

function param(string $key, $default = null)
{
    return $_GET[$key] ?? input()[$key] ?? $default;
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        $uid = (int)($_SESSION['uid'] ?? 0);
        if ($uid > 0) {
            $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
            $stmt->execute([$uid]);
            $row = $stmt->fetch();
            if ($row) { $user = $row; }
        }
    }
    return $user ?: null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) { fail('请先登录', 401); }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin') { fail('没有后台权限', 403); }
    return $user;
}

function user_public(array $u): array
{
    return [
        'id' => (int)$u['id'],
        'email' => $u['email'],
        'nickname' => $u['nickname'],
        'avatar' => $u['avatar'] ?: '',
        'bio' => $u['bio'] ?: '',
        'role' => $u['role'],
        'allow_dm' => (int)$u['allow_dm'],
        'created_at' => $u['created_at'],
    ];
}

function me_payload(array $user): array
{
    $pdo = db();
    $postCount = (int)$pdo->query('SELECT COUNT(*) FROM posts WHERE user_id = ' . (int)$user['id'])->fetchColumn();
    $likeCount = (int)$pdo->query('SELECT COUNT(*) FROM likes l JOIN posts p ON p.id=l.post_id WHERE p.user_id = ' . (int)$user['id'])->fetchColumn();
    $fans = (int)$pdo->query('SELECT COUNT(*) FROM follows WHERE followee_id = ' . (int)$user['id'])->fetchColumn();
    return ['user' => user_public($user), 'stats' => ['posts' => $postCount, 'likes' => $likeCount, 'fans' => $fans]];
}

function paginate(int $total, int $page, int $per): array
{
    $pages = max(1, (int)ceil($total / $per));
    return ['page' => $page, 'per' => $per, 'total' => $total, 'pages' => $pages];
}

function valid_email(string $email): bool
{
    return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
}

function client_post_or_fail(): array
{
    $user = require_login();
    csrf_verify();
    return $user;
}
