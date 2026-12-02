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
    migrate_db($pdo);
    $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if (!$hasUsers) {
        init_database($pdo);
    }
    return $pdo;
}

/**
 * 轻量迁移：兼容已安装站点，补齐新字段与默认采集源。
 */
function migrate_db(PDO $pdo): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;

    $hasMovies = $pdo->query("SHOW TABLES LIKE 'movies'")->fetchColumn();
    if ($hasMovies) {
        $cols = [
            'play_from' => "VARCHAR(500) NOT NULL DEFAULT ''",
            'play_sources' => 'TEXT DEFAULT NULL',
        ];
        foreach ($cols as $col => $def) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
            $stmt->execute(['movies', $col]);
            if (!(int)$stmt->fetchColumn()) {
                $pdo->exec('ALTER TABLE movies ADD COLUMN ' . $col . ' ' . $def);
            }
        }
    }

    $hasSources = $pdo->query("SHOW TABLES LIKE 'sources'")->fetchColumn();
    if ($hasSources) {
        $cnt = (int)$pdo->query('SELECT COUNT(*) FROM sources')->fetchColumn();
        if ($cnt === 0) {
            $pdo->prepare('INSERT INTO sources(name,api_url,api_key,adapter,enabled,created_at) VALUES(?,?,?,?,?,?)')
                ->execute(['极速资源(jszyapi)', 'https://jszyapi.com/api.php/provide/vod', '', 'apple', 1, date('Y-m-d H:i:s')]);
        }
    }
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

    // 默认采集源（极速资源 jszyapi，苹果 CMS 适配器）
    $srcIns = $pdo->prepare('INSERT INTO sources(name,api_url,api_key,adapter,enabled,created_at) SELECT ?,?,?,?,?,? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sources LIMIT 1)');
    $srcIns->execute(['极速资源(jszyapi)', 'https://jszyapi.com/api.php/provide/vod', '', 'apple', 1, $now]);

    // 仅创建管理员账号，不再预置演示用户/影视/动态；影视由后台采集获得
    if ($admin !== null) {
        $adminEmail = (string)$admin['email'];
        $adminPass = (string)$admin['password'];
        $adminName = (string)$admin['nickname'];
        $adminBio = '本站管理员。';
    } else {
        $adminEmail = 'admin@xingyu.local';
        $adminPass = 'Admin123456';
        $adminName = '屿管家';
        $adminBio = '这里是星屿社区管理员。';
    }
    $u = $pdo->prepare('INSERT INTO users(email,password_hash,nickname,role,bio,email_verified,created_at) VALUES(?,?,?,?,?,1,?)');
    $u->execute([$adminEmail, password_hash($adminPass, PASSWORD_DEFAULT), $adminName, 'admin', $adminBio, $now]);
    $adminId = (int)$pdo->lastInsertId();

    // 仅留一条欢迎动态
    $welcome = $admin !== null
        ? '欢迎来到' . $adminName . '的星屿社区，安装已完成。前往后台「采集接口」一键拉取影视资源。'
        : '欢迎来到星屿社区。前往后台「采集接口」一键拉取影视资源，开始你的一起看之旅。';
    $pdo->prepare('INSERT INTO posts(user_id,content,category,created_at) VALUES(?,?,?,?)')
        ->execute([$adminId, $welcome, '活动专区', $now]);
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
