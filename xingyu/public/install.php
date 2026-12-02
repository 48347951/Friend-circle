<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

function ilen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function ie($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$installed = is_installed();
if ($installed) {
    @unlink(__FILE__);
}
$checks = [
    ['PHP 版本 ≥ 8.0', version_compare(PHP_VERSION, '8.0.0', '>=')],
    ['PDO MySQL 扩展', extension_loaded('pdo_mysql')],
    ['OpenSSL 扩展', extension_loaded('openssl')],
    ['cURL 扩展', extension_loaded('curl')],
    ['Fileinfo 扩展', extension_loaded('fileinfo')],
    ['Session 会话', session_status() === PHP_SESSION_ACTIVE],
    ['app 目录可写', is_writable(XY_APP)],
    ['uploads 目录可写', is_writable(XY_UPLOAD)],
];
$hardKeys = [0, 1, 5, 6, 7];
$hardOk = true;
foreach ($hardKeys as $i) {
    if (!$checks[$i][1]) { $hardOk = false; }
}

$values = [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'xingyu',
    'db_user' => 'root',
    'db_pass' => '',
    'create_db' => '1',
    'site_name' => '星屿社区',
    'site_desc' => '连接每一座兴趣岛屿',
    'admin_email' => '',
    'admin_nickname' => '屿管家',
];

$errors = [];
$success = null;

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        if (isset($_POST[$key])) { $values[$key] = trim((string)$_POST[$key]); }
    }
    $values['create_db'] = isset($_POST['create_db']) ? '1' : '0';

    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        $errors[] = '页面会话已过期，请刷新后重试。';
    }
    if (!$hardOk) {
        $errors[] = '服务器环境未满足安装要求，请先修复环境检测项。';
    }
    if ($values['db_host'] === '' || $values['db_name'] === '' || $values['db_user'] === '') {
        $errors[] = '数据库地址、库名和用户名不能为空。';
    }
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $values['db_name'])) {
        $errors[] = '数据库名只能包含字母、数字和下划线。';
    }
    $port = (int)$values['db_port'];
    if ($port < 1 || $port > 65535) {
        $errors[] = '数据库端口无效。';
    }
    if ($values['site_name'] === '' || ilen($values['site_name']) > 30) {
        $errors[] = '站点名称需为 1-30 个字符。';
    }
    if (!filter_var($values['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = '请输入有效的管理员邮箱。';
    }
    if (ilen($values['admin_nickname']) < 2 || ilen($values['admin_nickname']) > 20) {
        $errors[] = '管理员昵称需为 2-20 个字符。';
    }
    $password = (string)($_POST['admin_password'] ?? '');
    $password2 = (string)($_POST['admin_password2'] ?? '');
    if (strlen($password) < 8) {
        $errors[] = '管理员密码至少需要 8 位。';
    } elseif (!hash_equals($password, $password2)) {
        $errors[] = '两次输入的管理员密码不一致。';
    }

    if (!$errors) {
        try {
            $dsnBase = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $values['db_host'], $port);
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $server = new PDO($dsnBase, $values['db_user'], $values['db_pass'], $options);
            if ($values['create_db'] === '1') {
                $server->exec(sprintf(
                    'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                    $values['db_name']
                ));
            }
            $pdo = new PDO($dsnBase . ';dbname=' . $values['db_name'], $values['db_user'], $values['db_pass'], $options);
            $pdo->exec("SET time_zone = '+08:00'");

            $hasUsersTable = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
            if ($hasUsersTable) {
                $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                if ($count > 0) {
                    throw new RuntimeException('该数据库已存在用户数据。请更换数据库名，或清空数据库后重新安装。');
                }
            }

            init_database($pdo, false, [
                'email' => $values['admin_email'],
                'password' => $password,
                'nickname' => $values['admin_nickname'],
            ]);

            $set = $pdo->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
            $set->execute(['site_name', $values['site_name']]);
            $set->execute(['site_desc', $values['site_desc']]);
            $set->execute(['smtp_from_name', $values['site_name']]);

            $config = [
                'db' => [
                    'host' => $values['db_host'],
                    'port' => (string)$port,
                    'name' => $values['db_name'],
                    'user' => $values['db_user'],
                    'pass' => $values['db_pass'],
                    'charset' => 'utf8mb4',
                ],
            ];
            $configFile = XY_APP . '/config.local.php';
            $content = "<?php\n// 本文件由安装向导自动生成，请勿提交到版本库。\nreturn " . var_export($config, true) . ";\n";
            $tmp = $configFile . '.tmp' . bin2hex(random_bytes(4));
            if (file_put_contents($tmp, $content) === false) {
                throw new RuntimeException('无法写入数据库配置文件，请检查 app 目录权限。');
            }
            @chmod($tmp, 0600);
            if (!@rename($tmp, $configFile)) {
                @unlink($tmp);
                throw new RuntimeException('无法保存数据库配置文件，请检查 app 目录权限。');
            }

            $lock = XY_APP . '/installed.lock';
            @file_put_contents($lock, json_encode([
                'installed_at' => date('Y-m-d H:i:s'),
                'site_name' => $values['site_name'],
                'admin_email' => $values['admin_email'],
            ], JSON_UNESCAPED_UNICODE));

            $removed = @unlink(__FILE__);
            if (!$removed) {
                $removed = @rename(__FILE__, __FILE__ . '.disabled');
            }

            $success = [
                'site_name' => $values['site_name'],
                'admin_email' => $values['admin_email'],
                'password' => $password,
                'removed' => (bool)$removed,
            ];
        } catch (Throwable $ex) {
            $message = $ex->getMessage();
            if (strpos($message, 'Unknown database') !== false) {
                $message = '数据库不存在，请勾选“自动创建数据库”或先手动创建。';
            } elseif (strpos($message, 'Access denied') !== false) {
                $message = '数据库账号或密码错误，或该账号没有访问权限。';
            }
            $errors[] = '安装失败：' . $message;
        }
    }
}

$cssVersion = '1.0';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>安装向导 · 星屿社区</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  :root{
    --ink:#1d2030;--sub:#737688;--line:#e8eaf1;--accent:#5b6cff;--accent2:#a78bfa;
    --bg:#f4f6fc;--card:#fff;
  }
  body{
    min-height:100vh;background:
      radial-gradient(900px 500px at 12% 0%,#e5e9ff 0%,transparent 60%),
      radial-gradient(800px 500px at 95% 100%,#efe7ff 0%,transparent 55%),
      var(--bg);
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;
    color:var(--ink);display:flex;align-items:center;justify-content:center;padding:32px 18px;
  }
  .shell{
    width:min(1020px,100%);background:var(--card);border:1px solid rgba(120,135,200,.14);
    border-radius:22px;overflow:hidden;display:grid;grid-template-columns:330px minmax(0,1fr);
    box-shadow:0 30px 80px rgba(38,50,110,.14);
  }
  .side{
    position:relative;padding:34px 30px;color:#fff;
    background:linear-gradient(150deg,#161c3f 0%,#3346a8 55%,#7a5ad8 100%);
    display:flex;flex-direction:column;
  }
  .side::after{
    content:"";position:absolute;right:-80px;bottom:-90px;width:260px;height:260px;border-radius:50%;
    background:rgba(255,255,255,.08);
  }
  .brand{display:flex;align-items:center;gap:11px;position:relative;z-index:1}
  .brand-mark{
    width:42px;height:42px;border-radius:13px;display:grid;place-items:center;
    background:linear-gradient(135deg,#6c7cff,#b79bfa);box-shadow:0 10px 24px rgba(8,12,40,.28);
  }
  .brand-mark svg{width:22px;height:22px}
  .brand b{font-size:17px;letter-spacing:.5px}
  .brand span{display:block;margin-top:4px;font-size:10.5px;letter-spacing:2px;color:rgba(255,255,255,.55)}
  .side h1{position:relative;z-index:1;margin-top:44px;font-size:24px;line-height:1.45;font-weight:600}
  .side p{position:relative;z-index:1;margin-top:12px;font-size:12.5px;line-height:1.9;color:rgba(255,255,255,.7)}
  .steps{position:relative;z-index:1;margin-top:34px;display:flex;flex-direction:column;gap:16px}
  .step{display:flex;align-items:center;gap:11px;font-size:12.5px;color:rgba(255,255,255,.6)}
  .step i{
    width:26px;height:26px;border-radius:50%;border:1px solid rgba(255,255,255,.28);
    font-style:normal;display:grid;place-items:center;font-size:11px;color:#fff;
    background:rgba(255,255,255,.06);
  }
  .step.on{color:#fff}
  .step.on i{background:#fff;color:#3c4bc0;border-color:#fff;font-weight:700}
  .side footer{position:relative;z-index:1;margin-top:auto;padding-top:34px;font-size:10.5px;color:rgba(255,255,255,.4)}
  .main{padding:34px 36px 30px;min-width:0}
  .main-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:22px}
  .main-head h2{font-size:21px;font-weight:700}
  .main-head p{margin-top:7px;font-size:12.5px;line-height:1.7;color:var(--sub)}
  .badge{
    flex-shrink:0;padding:5px 11px;border-radius:20px;background:#eef1ff;color:#5060e8;
    font-size:11px;font-weight:600;
  }
  .checks{
    display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px;
    padding:14px;border:1px solid var(--line);border-radius:12px;background:#fafbff;margin-bottom:22px;
  }
  .check{display:flex;align-items:center;gap:8px;font-size:11.5px;color:#5e6172}
  .dot{width:15px;height:15px;border-radius:50%;display:grid;place-items:center;flex-shrink:0;font-size:9px;color:#fff}
  .dot.ok{background:#37b183}
  .dot.no{background:#e35d75}
  .err{
    padding:12px 14px;border-radius:10px;background:#fff2f4;border:1px solid #ffd8df;
    color:#c0455c;font-size:12px;line-height:1.7;margin-bottom:18px;
  }
  .err p + p{margin-top:4px}
  h3.sec{
    font-size:12px;color:#8b8e9e;font-weight:600;letter-spacing:1px;
    margin:22px 0 10px;display:flex;align-items:center;gap:8px;
  }
  h3.sec::after{content:"";height:1px;flex:1;background:var(--line)}
  .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
  .grid .full{grid-column:1/-1}
  label{display:block;font-size:11.5px;color:#6d7080}
  label input{
    display:block;width:100%;height:39px;margin-top:6px;padding:0 11px;
    border:1px solid var(--line);border-radius:9px;background:#fbfcff;color:var(--ink);
    font-size:12.5px;outline:none;transition:.16s;
  }
  label input:focus{border-color:#b9c2ff;background:#fff;box-shadow:0 0 0 3px rgba(85,102,245,.1)}
  .checkline{display:flex;align-items:center;gap:8px;margin-top:12px;font-size:11.5px;color:#6d7080}
  .checkline input{accent-color:var(--accent)}
  .submit{
    width:100%;height:44px;margin-top:24px;border:none;border-radius:11px;cursor:pointer;
    background:linear-gradient(120deg,#4f61f5,#7d67e8);color:#fff;font-size:13.5px;font-weight:600;
    box-shadow:0 12px 26px rgba(79,97,245,.3);transition:.18s;
  }
  .submit:hover{transform:translateY(-1px);box-shadow:0 16px 32px rgba(79,97,245,.36)}
  .submit:disabled{opacity:.55;cursor:not-allowed;transform:none}
  .hint{margin-top:12px;font-size:10.5px;line-height:1.7;color:#a0a2ae;text-align:center}
  .success{text-align:center;padding:20px 4px 8px}
  .success .ok{
    width:62px;height:62px;border-radius:50%;margin:0 auto 18px;display:grid;place-items:center;
    background:#eaf8f2;color:#2fa57b;font-size:28px;
  }
  .success h2{font-size:20px}
  .success .desc{margin-top:9px;font-size:12.5px;color:var(--sub);line-height:1.8}
  .cred{
    margin:20px 0 4px;padding:15px 17px;border:1px solid var(--line);border-radius:12px;
    background:#fafbff;text-align:left;font-size:12px;line-height:2;color:#555969;
  }
  .cred b{color:var(--ink)}
  .links{display:flex;gap:10px;margin-top:20px}
  .links a{
    flex:1;height:40px;border-radius:10px;display:grid;place-items:center;text-decoration:none;
    font-size:12.5px;font-weight:500;
  }
  .links .primary{background:var(--accent);color:#fff}
  .links .ghost{border:1px solid var(--line);color:#5c5f70;background:#fff}
  .note{
    margin-top:16px;padding:11px 13px;border-radius:9px;background:#fff8e9;color:#9c7536;
    font-size:11px;line-height:1.7;text-align:left;
  }
  .installed{padding:10px 0 4px}
  .installed h2{font-size:20px;margin-bottom:10px}
  .installed p{font-size:12.5px;color:var(--sub);line-height:1.9}
  .installed .links{margin-top:22px}
  @media (max-width:820px){
    .shell{grid-template-columns:1fr}
    .side{padding:24px 24px 26px}
    .side h1{margin-top:22px;font-size:20px}
    .side p{display:none}
    .steps{flex-direction:row;gap:14px;margin-top:22px;flex-wrap:wrap}
    .side footer{display:none}
    .main{padding:24px 22px 26px}
    .checks{grid-template-columns:1fr}
    .grid{grid-template-columns:1fr}
  }
  @media (max-width:420px){
    body{padding:12px}
    .shell{border-radius:16px}
    .links{flex-direction:column}
  }
</style>
</head>
<body>
<div class="shell">
  <aside class="side">
    <div class="brand">
      <div class="brand-mark">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 3l2.2 5.6L20 11l-5.8 2.4L12 19l-2.2-5.6L4 11l5.8-2.4Z"/>
        </svg>
      </div>
      <div><b>星屿社区</b><span>INSTALL WIZARD</span></div>
    </div>
    <h1>三步完成部署<br>开启你的兴趣社区</h1>
    <p>无需手动修改任何配置文件。填写数据库与管理员信息后，系统会自动建表、写入配置并移除安装脚本。</p>
    <div class="steps">
      <div class="step on"><i>1</i>环境检测</div>
      <div class="step on"><i>2</i>数据库与站点</div>
      <div class="step on"><i>3</i>创建管理员</div>
    </div>
    <footer>Powered by 星屿社区 · MySQL Edition</footer>
  </aside>

  <main class="main">
    <?php if ($installed): ?>
      <div class="installed">
        <div class="main-head">
          <div>
            <h2>站点已完成安装</h2>
            <p>检测到数据库配置或安装锁文件，安装向导不会重复执行。</p>
          </div>
          <span class="badge">INSTALLED</span>
        </div>
        <p>如果需要重新安装，请先删除 <code>app/config.local.php</code> 与 <code>app/installed.lock</code>，并清空数据库。</p>
        <div class="links">
          <a class="primary" href="/">进入前台</a>
          <a class="ghost" href="/admin.php">进入后台</a>
        </div>
        <div class="note">为安全起见，安装完成后安装脚本会自动删除；如果仍能看到本页，请手动删除 <code>public/install.php</code>。</div>
      </div>
    <?php elseif ($success): ?>
      <div class="success">
        <div class="ok">✓</div>
        <h2>安装完成</h2>
        <div class="desc">数据库表结构、站点设置和管理员账号已经创建。</div>
        <div class="cred">
          <div>站点名称：<b><?= ie($success['site_name']) ?></b></div>
          <div>管理员邮箱：<b><?= ie($success['admin_email']) ?></b></div>
          <div>管理员密码：<b><?= ie($success['password']) ?></b></div>
        </div>
        <div class="links">
          <a class="primary" href="/admin.php">进入后台</a>
          <a class="ghost" href="/">访问前台</a>
        </div>
        <div class="note">
          <?= $success['removed'] ? '安装脚本 public/install.php 已自动移除。' : '安装脚本自动移除失败，请手动删除 public/install.php。' ?>
          请及时登录后台修改默认设置，并配置 SMTP、存储与 TURN 服务。
        </div>
      </div>
    <?php else: ?>
      <div class="main-head">
        <div>
          <h2>安装向导</h2>
          <p>填写数据库连接信息，系统会自动完成初始化，不需要修改任何代码文件。</p>
        </div>
        <span class="badge">MySQL</span>
      </div>

      <div class="checks">
        <?php foreach ($checks as $check): ?>
          <div class="check">
            <span class="dot <?= $check[1] ? 'ok' : 'no' ?>"><?= $check[1] ? '✓' : '!' ?></span>
            <?= ie($check[0]) ?>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($errors): ?>
        <div class="err">
          <?php foreach ($errors as $error): ?><p><?= ie($error) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="/install.php" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= ie(csrf_token()) ?>">

        <h3 class="sec">数据库连接</h3>
        <div class="grid">
          <label>数据库地址<input name="db_host" value="<?= ie($values['db_host']) ?>" placeholder="127.0.0.1" required></label>
          <label>端口<input name="db_port" value="<?= ie($values['db_port']) ?>" placeholder="3306" required></label>
          <label>数据库名<input name="db_name" value="<?= ie($values['db_name']) ?>" placeholder="xingyu" required></label>
          <label>数据库用户名<input name="db_user" value="<?= ie($values['db_user']) ?>" placeholder="root" required></label>
          <label class="full">数据库密码<input type="password" name="db_pass" value="<?= ie($values['db_pass']) ?>" placeholder="没有密码可留空"></label>
        </div>
        <label class="checkline"><input type="checkbox" name="create_db" <?= $values['create_db'] === '1' ? 'checked' : '' ?>> 数据库不存在时自动创建（需要建库权限）</label>

        <h3 class="sec">站点信息</h3>
        <div class="grid">
          <label>站点名称<input name="site_name" value="<?= ie($values['site_name']) ?>" maxlength="30" required></label>
          <label>站点描述<input name="site_desc" value="<?= ie($values['site_desc']) ?>" maxlength="80"></label>
        </div>

        <h3 class="sec">管理员账号</h3>
        <div class="grid">
          <label>管理员邮箱<input type="email" name="admin_email" value="<?= ie($values['admin_email']) ?>" placeholder="you@example.com" required></label>
          <label>管理员昵称<input name="admin_nickname" value="<?= ie($values['admin_nickname']) ?>" maxlength="20" required></label>
          <label>管理员密码<input type="password" name="admin_password" minlength="8" placeholder="至少 8 位" required></label>
          <label>确认密码<input type="password" name="admin_password2" minlength="8" placeholder="再次输入密码" required></label>
        </div>

        <button class="submit" type="submit" <?= $hardOk ? '' : 'disabled' ?>>开始安装</button>
        <div class="hint">安装成功后，public/install.php 会自动移除；数据库密码会写入 app/config.local.php。</div>
      </form>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
