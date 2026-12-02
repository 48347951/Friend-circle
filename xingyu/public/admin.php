<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_installed();
require_once __DIR__ . '/../app/Storage.php';
require_once __DIR__ . '/../app/Mailer.php';
require_once __DIR__ . '/../app/SourceCollector.php';

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function admin_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$do = $isPost ? (string)($_POST['do'] ?? '') : '';

if ($isPost && $do === 'admin_login') {
    csrf_verify();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password_hash']) && $u['role'] === 'admin' && $u['status'] === 'active') {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        admin_redirect('/admin.php?page=dashboard');
    }
    flash('error', '管理员邮箱或密码不正确');
    admin_redirect('/admin.php');
}

$admin = current_user();
$isAdmin = $admin && $admin['role'] === 'admin';

if (!$isAdmin) {
    $f = take_flash();
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>光年后台 · 星屿社区</title>
<link rel="stylesheet" href="/assets/admin.css">
</head>
<body class="login-body">
<div class="login-card">
  <div class="login-brand"><span class="login-logo">✦</span><div><b>星屿社区</b><small>光年 · 运营后台</small></div></div>
  <?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
  <?php if ($admin && !$isAdmin): ?>
    <p class="login-tip">当前账号没有后台权限，请使用管理员邮箱登录。</p>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="do" value="admin_login">
    <label>管理员邮箱<input type="email" name="email" placeholder="admin@xingyu.local" required></label>
    <label>密码<input type="password" name="password" placeholder="请输入密码" required></label>
    <button type="submit">进入后台</button>
  </form>
  <a class="login-back" href="/">返回星屿社区</a>
</div>
</body>
</html>
    <?php
    exit;
}

if ($isPost && $do !== '') {
    csrf_verify();
    try {
        switch ($do) {
            case 'user_save': {
                $id = (int)($_POST['id'] ?? 0);
                $email = strtolower(trim((string)($_POST['email'] ?? '')));
                $nickname = trim((string)($_POST['nickname'] ?? ''));
                $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
                $allowDm = isset($_POST['allow_dm']) ? 1 : 0;
                $status = ($_POST['status'] ?? 'active') === 'banned' ? 'banned' : 'active';
                $password = (string)($_POST['password'] ?? '');
                if (!valid_email($email) || $nickname === '') { throw new RuntimeException('邮箱或昵称不合法'); }
                if ($id > 0) {
                    db()->prepare('UPDATE users SET email=?, nickname=?, role=?, allow_dm=?, status=? WHERE id=?')
                        ->execute([$email, $nickname, $role, $allowDm, $status, $id]);
                    if ($password !== '') {
                        if (strlen($password) < 8) { throw new RuntimeException('密码至少 8 位'); }
                        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                    }
                    flash('success', '用户已更新');
                } else {
                    if (strlen($password) < 8) { throw new RuntimeException('新用户密码至少 8 位'); }
                    $stmt = db()->prepare('INSERT INTO users(email,password_hash,nickname,role,allow_dm,status,email_verified,created_at) VALUES(?,?,?,?,?,?,1,?)');
                    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $nickname, $role, $allowDm, $status, date('Y-m-d H:i:s')]);
                    flash('success', '用户已创建');
                }
                break;
            }
            case 'user_flag': {
                $id = (int)($_POST['id'] ?? 0);
                $field = (string)($_POST['field'] ?? '');
                $value = (string)($_POST['value'] ?? '');
                if ($id === (int)$admin['id'] && in_array($field, ['status', 'role'], true)) {
                    throw new RuntimeException('不能修改自己的状态或角色');
                }
                if ($field === 'status' && in_array($value, ['active', 'banned'], true)) {
                    db()->prepare('UPDATE users SET status=? WHERE id=?')->execute([$value, $id]);
                } elseif ($field === 'allow_dm' && in_array($value, ['0', '1'], true)) {
                    db()->prepare('UPDATE users SET allow_dm=? WHERE id=?')->execute([(int)$value, $id]);
                } elseif ($field === 'role' && in_array($value, ['user', 'admin'], true)) {
                    db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$value, $id]);
                } else {
                    throw new RuntimeException('无效操作');
                }
                flash('success', '已更新用户状态');
                break;
            }
            case 'user_delete': {
                $id = (int)($_POST['id'] ?? 0);
                if ($id === (int)$admin['id']) { throw new RuntimeException('不能删除当前登录账号'); }
                db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                flash('success', '用户已删除');
                break;
            }
            case 'movie_save': {
                $id = (int)($_POST['id'] ?? 0);
                $data = [
                    trim((string)($_POST['title'] ?? '')),
                    trim((string)($_POST['year'] ?? '')),
                    trim((string)($_POST['category'] ?? '电影')),
                    trim((string)($_POST['region'] ?? '')),
                    (float)($_POST['rating'] ?? 0),
                    trim((string)($_POST['description'] ?? '')),
                    trim((string)($_POST['cover'] ?? '')),
                    trim((string)($_POST['video_url'] ?? '')),
                    trim((string)($_POST['duration'] ?? '')),
                    preg_match('/^p(1[0-2]|[1-9])$/', (string)($_POST['tone'] ?? '')) ? $_POST['tone'] : 'p1',
                ];
                if ($data[0] === '') { throw new RuntimeException('影视标题不能为空'); }
                if ($id > 0) {
                    db()->prepare('UPDATE movies SET title=?,`year`=?,category=?,region=?,rating=?,description=?,cover=?,video_url=?,duration=?,tone=? WHERE id=?')
                        ->execute([...$data, $id]);
                    flash('success', '影视已更新');
                } else {
                    db()->prepare('INSERT INTO movies(title,`year`,category,region,rating,description,cover,video_url,duration,tone,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?)')
                        ->execute([...$data, date('Y-m-d H:i:s')]);
                    flash('success', '影视已新增');
                }
                break;
            }
            case 'movie_delete': {
                db()->prepare('DELETE FROM movies WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
                flash('success', '影视已删除');
                break;
            }
            case 'source_save': {
                $id = (int)($_POST['id'] ?? 0);
                $name = trim((string)($_POST['name'] ?? ''));
                $url = trim((string)($_POST['api_url'] ?? ''));
                $key = trim((string)($_POST['api_key'] ?? ''));
                $adapter = (string)($_POST['adapter'] ?? 'apple');
                $enabled = isset($_POST['enabled']) ? 1 : 0;
                if ($name === '' || $url === '') { throw new RuntimeException('接口名称和地址不能为空'); }
                if (!in_array($adapter, ['apple', 'tmdb', 'json'], true)) { $adapter = 'json'; }
                if ($id > 0) {
                    db()->prepare('UPDATE sources SET name=?,api_url=?,api_key=?,adapter=?,enabled=? WHERE id=?')
                        ->execute([$name, $url, $key, $adapter, $enabled, $id]);
                    flash('success', '采集接口已更新');
                } else {
                    db()->prepare('INSERT INTO sources(name,api_url,api_key,adapter,enabled,created_at) VALUES(?,?,?,?,?,?)')
                        ->execute([$name, $url, $key, $adapter, $enabled, date('Y-m-d H:i:s')]);
                    flash('success', '采集接口已新增');
                }
                break;
            }
            case 'source_delete': {
                db()->prepare('DELETE FROM sources WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
                flash('success', '采集接口已删除');
                break;
            }
            case 'source_test': {
                $src = db()->prepare('SELECT * FROM sources WHERE id=?');
                $src->execute([(int)($_POST['id'] ?? 0)]);
                $source = $src->fetch();
                if (!$source) { throw new RuntimeException('接口不存在'); }
                $res = SourceCollector::fetch($source, '', 1);
                $names = array_slice(array_column($res['items'], 'title'), 0, 5);
                flash('success', '接口可用，返回 ' . $res['count'] . ' 条数据。示例：' . implode('、', $names));
                break;
            }
            case 'collect': {
                $src = db()->prepare('SELECT * FROM sources WHERE id=?');
                $src->execute([(int)($_POST['source_id'] ?? 0)]);
                $source = $src->fetch();
                if (!$source) { throw new RuntimeException('请选择采集接口'); }
                $res = SourceCollector::collect($source, trim((string)($_POST['keyword'] ?? '')), max(1, (int)($_POST['page'] ?? 1)));
                flash('success', '采集完成：发现 ' . $res['found'] . ' 条，导入/更新 ' . $res['imported'] . ' 条');
                break;
            }
            case 'post_delete': {
                db()->prepare('DELETE FROM posts WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
                flash('success', '动态已删除');
                break;
            }
            case 'comment_delete': {
                db()->prepare('DELETE FROM comments WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
                flash('success', '评论已删除');
                break;
            }
            case 'storage_save': {
                $driver = ($_POST['storage_driver'] ?? 'local') === 's3' ? 's3' : 'local';
                $cfg = [
                    'endpoint' => trim((string)($_POST['endpoint'] ?? '')),
                    'bucket' => trim((string)($_POST['bucket'] ?? '')),
                    'region' => trim((string)($_POST['region'] ?? 'us-east-1')),
                    'access_key' => trim((string)($_POST['access_key'] ?? '')),
                    'secret_key' => trim((string)($_POST['secret_key'] ?? '')),
                    'public_base' => trim((string)($_POST['public_base'] ?? '')),
                    'path_style' => isset($_POST['path_style']) ? 1 : 0,
                ];
                set_setting('storage_driver', $driver);
                set_setting('storage_config', json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                flash('success', '存储配置已保存');
                break;
            }
            case 'storage_test': {
                $res = Storage::test();
                flash('success', '存储测试成功（' . $res['driver'] . '）：' . $res['url']);
                break;
            }
            case 'settings_save': {
                $keys = ['site_name', 'site_desc', 'registration_open', 'dev_mode', 'max_upload_mb', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name', 'turn_url', 'turn_username', 'turn_credential'];
                foreach ($keys as $k) {
                    $v = trim((string)($_POST[$k] ?? ''));
                    if (in_array($k, ['registration_open', 'dev_mode'], true)) { $v = isset($_POST[$k]) ? '1' : '0'; }
                    set_setting($k, $v);
                }
                flash('success', '系统设置已保存');
                break;
            }
            case 'mail_test': {
                $to = trim((string)($_POST['test_email'] ?? ''));
                if (!valid_email($to)) { throw new RuntimeException('测试邮箱格式不正确'); }
                $okSend = Mailer::send($to, '星屿社区邮件测试', '<p>这是一封来自星屿社区后台的测试邮件，说明 SMTP 配置可用。</p>');
                if (!$okSend) { throw new RuntimeException('发送失败：' . Mailer::lastError()); }
                flash('success', '测试邮件已发送到 ' . $to);
                break;
            }
            case 'logout': {
                $_SESSION = [];
                session_destroy();
                admin_redirect('/admin.php');
            }
        }
    } catch (Throwable $ex) {
        flash('error', $ex->getMessage());
    }
    $back = (string)($_POST['back'] ?? '/admin.php?page=dashboard');
    admin_redirect($back);
}

$page = (string)($_GET['page'] ?? 'dashboard');
$maps = [
    'dashboard' => '仪表盘',
    'users' => '用户管理',
    'movies' => '影视资源',
    'sources' => '采集接口',
    'posts' => '动态管理',
    'storage' => '存储配置',
    'settings' => '系统设置',
];
if (!isset($maps[$page])) { $page = 'dashboard'; }
$f = take_flash();

$stats = [];
if ($page === 'dashboard') {
    $stats = [
        'users' => (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'movies' => (int)db()->query('SELECT COUNT(*) FROM movies')->fetchColumn(),
        'posts' => (int)db()->query('SELECT COUNT(*) FROM posts')->fetchColumn(),
        'messages' => (int)db()->query('SELECT COUNT(*) FROM messages')->fetchColumn(),
        'sources' => (int)db()->query('SELECT COUNT(*) FROM sources')->fetchColumn(),
        'parties' => (int)db()->query('SELECT COUNT(*) FROM watch_parties')->fetchColumn(),
    ];
}

$editUser = null;
$editMovie = null;
$editSource = null;
if ($page === 'users' && isset($_GET['edit'])) {
    $s = db()->prepare('SELECT * FROM users WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editUser = $s->fetch() ?: null;
}
if ($page === 'movies' && isset($_GET['edit'])) {
    $s = db()->prepare('SELECT * FROM movies WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editMovie = $s->fetch() ?: null;
}
if ($page === 'sources' && isset($_GET['edit'])) {
    $s = db()->prepare('SELECT * FROM sources WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editSource = $s->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($maps[$page]) ?> · 光年后台</title>
<link rel="stylesheet" href="/assets/admin.css">
</head>
<body>
<div class="a-shell">
  <aside class="a-side" id="aSide">
    <div class="a-brand">
      <span class="a-logo">✦</span>
      <div><b>星屿社区</b><small>光年 · 运营后台</small></div>
    </div>
    <nav class="a-nav">
      <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="/admin.php?page=dashboard"><i>◈</i>仪表盘</a>
      <a class="<?= $page === 'users' ? 'active' : '' ?>" href="/admin.php?page=users"><i>◉</i>用户管理</a>
      <a class="<?= $page === 'movies' ? 'active' : '' ?>" href="/admin.php?page=movies"><i>▤</i>影视资源</a>
      <a class="<?= $page === 'sources' ? 'active' : '' ?>" href="/admin.php?page=sources"><i>⌁</i>采集接口</a>
      <a class="<?= $page === 'posts' ? 'active' : '' ?>" href="/admin.php?page=posts"><i>✎</i>动态管理</a>
      <a class="<?= $page === 'storage' ? 'active' : '' ?>" href="/admin.php?page=storage"><i>☁</i>存储配置</a>
      <a class="<?= $page === 'settings' ? 'active' : '' ?>" href="/admin.php?page=settings"><i>⚙</i>系统设置</a>
    </nav>
    <div class="a-side-foot">
      <a href="/" target="_blank">返回前台</a>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="do" value="logout">
        <button type="submit">退出登录</button>
      </form>
    </div>
  </aside>
  <div class="a-main">
    <header class="a-top">
      <button class="a-menu" id="aMenu" type="button">☰</button>
      <div><h1><?= e($maps[$page]) ?></h1><p>星屿社区 · 内容与资源运营</p></div>
      <div class="a-user"><span class="a-avatar"><?= e(mb_substr($admin['nickname'], 0, 1)) ?></span><?= e($admin['nickname']) ?><em>管理员</em></div>
    </header>
    <main class="a-content">
      <?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>

      <?php if ($page === 'dashboard'): ?>
        <section class="stat-grid">
          <div class="stat-card"><span>总用户</span><b><?= $stats['users'] ?></b><em>注册账号</em></div>
          <div class="stat-card"><span>影视资源</span><b><?= $stats['movies'] ?></b><em>可播放条目</em></div>
          <div class="stat-card"><span>社区动态</span><b><?= $stats['posts'] ?></b><em>全部帖子</em></div>
          <div class="stat-card"><span>私信消息</span><b><?= $stats['messages'] ?></b><em>会话消息</em></div>
          <div class="stat-card"><span>采集接口</span><b><?= $stats['sources'] ?></b><em>已配置源</em></div>
          <div class="stat-card"><span>一起看房间</span><b><?= $stats['parties'] ?></b><em>累计创建</em></div>
        </section>
        <div class="a-cols">
          <section class="card">
            <div class="card-head"><h2>最新用户</h2><a href="/admin.php?page=users">全部</a></div>
            <table class="a-table">
              <thead><tr><th>用户</th><th>邮箱</th><th>状态</th><th>注册时间</th></tr></thead>
              <tbody>
              <?php foreach (db()->query('SELECT * FROM users ORDER BY id DESC LIMIT 6') as $u): ?>
                <tr><td><b><?= e($u['nickname']) ?></b></td><td><?= e($u['email']) ?></td><td><span class="badge <?= $u['status'] === 'active' ? 'ok' : 'off' ?>"><?= $u['status'] === 'active' ? '正常' : '禁用' ?></span></td><td><?= e($u['created_at']) ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </section>
          <section class="card">
            <div class="card-head"><h2>最新动态</h2><a href="/admin.php?page=posts">全部</a></div>
            <?php foreach (db()->query('SELECT p.*, u.nickname FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT 6') as $p): ?>
              <div class="feed-row"><span class="mini-avatar"><?= e(mb_substr($p['nickname'], 0, 1)) ?></span><div><b><?= e($p['nickname']) ?></b><p><?= e(mb_substr($p['content'], 0, 60)) ?></p></div><time><?= e(substr($p['created_at'], 5, 11)) ?></time></div>
            <?php endforeach; ?>
          </section>
        </div>

      <?php elseif ($page === 'users'): ?>
        <div class="a-cols users-cols">
          <section class="card">
            <div class="card-head"><h2>用户列表</h2><span class="muted">共 <?= (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() ?> 人</span></div>
            <table class="a-table">
              <thead><tr><th>昵称</th><th>邮箱</th><th>角色</th><th>私信</th><th>状态</th><th>操作</th></tr></thead>
              <tbody>
              <?php foreach (db()->query('SELECT * FROM users ORDER BY id DESC') as $u): ?>
                <tr>
                  <td><b><?= e($u['nickname']) ?></b><small>#<?= (int)$u['id'] ?> · <?= e(substr($u['created_at'], 0, 10)) ?></small></td>
                  <td><?= e($u['email']) ?></td>
                  <td><span class="badge <?= $u['role'] === 'admin' ? 'warn' : 'ok' ?>"><?= $u['role'] === 'admin' ? '管理员' : '用户' ?></span></td>
                  <td><span class="badge <?= (int)$u['allow_dm'] ? 'ok' : 'off' ?>"><?= (int)$u['allow_dm'] ? '允许' : '关闭' ?></span></td>
                  <td><span class="badge <?= $u['status'] === 'active' ? 'ok' : 'off' ?>"><?= $u['status'] === 'active' ? '正常' : '禁用' ?></span></td>
                  <td class="ops">
                    <a href="/admin.php?page=users&edit=<?= (int)$u['id'] ?>">编辑</a>
                    <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="user_flag"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="field" value="status"><input type="hidden" name="value" value="<?= $u['status'] === 'active' ? 'banned' : 'active' ?>"><button type="submit"><?= $u['status'] === 'active' ? '禁用' : '启用' ?></button></form>
                    <form method="post" onsubmit="return confirm('确定删除该用户及其内容？')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="user_delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button type="submit" class="danger">删除</button></form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </section>
          <section class="card form-card">
            <div class="card-head"><h2><?= $editUser ? '编辑用户' : '新增用户' ?></h2><?php if ($editUser): ?><a href="/admin.php?page=users">取消</a><?php endif; ?></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="user_save">
              <input type="hidden" name="id" value="<?= (int)($editUser['id'] ?? 0) ?>">
              <label>邮箱<input type="email" name="email" value="<?= e($editUser['email'] ?? '') ?>" required></label>
              <label>昵称<input name="nickname" value="<?= e($editUser['nickname'] ?? '') ?>" required></label>
              <label>密码<?= $editUser ? '（留空不修改）' : '' ?><input type="password" name="password" <?= $editUser ? '' : 'required' ?> placeholder="至少 8 位"></label>
              <div class="form-row">
                <label>角色<select name="role"><option value="user" <?= ($editUser['role'] ?? '') === 'user' ? 'selected' : '' ?>>用户</option><option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>管理员</option></select></label>
                <label>状态<select name="status"><option value="active" <?= ($editUser['status'] ?? '') === 'active' ? 'selected' : '' ?>>正常</option><option value="banned" <?= ($editUser['status'] ?? '') === 'banned' ? 'selected' : '' ?>>禁用</option></select></label>
              </div>
              <label class="check"><input type="checkbox" name="allow_dm" <?= (int)($editUser['allow_dm'] ?? 1) ? 'checked' : '' ?>> 允许接收私信</label>
              <button class="btn-primary" type="submit">保存用户</button>
            </form>
          </section>
        </div>

      <?php elseif ($page === 'movies'): ?>
        <div class="a-cols users-cols">
          <section class="card">
            <div class="card-head"><h2>影视资源</h2><span class="muted">共 <?= (int)db()->query('SELECT COUNT(*) FROM movies')->fetchColumn() ?> 条</span></div>
            <table class="a-table">
              <thead><tr><th>作品</th><th>分类</th><th>评分</th><th>播放地址</th><th>操作</th></tr></thead>
              <tbody>
              <?php foreach (db()->query('SELECT * FROM movies ORDER BY id DESC LIMIT 200') as $m): ?>
                <tr>
                  <td><b><?= e($m['title']) ?></b><small><?= e($m['year']) ?> · <?= e($m['region']) ?> · <?= e($m['duration']) ?></small></td>
                  <td><span class="badge ok"><?= e($m['category']) ?></span></td>
                  <td class="rating"><?= e(number_format((float)$m['rating'], 1)) ?></td>
                  <td class="ellipsis"><?= $m['video_url'] ? '<a href="' . e($m['video_url']) . '" target="_blank">播放源</a>' : '<span class="muted">未设置</span>' ?></td>
                  <td class="ops">
                    <a href="/admin.php?page=movies&edit=<?= (int)$m['id'] ?>">编辑</a>
                    <form method="post" onsubmit="return confirm('确定删除该影视？')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="movie_delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button type="submit" class="danger">删除</button></form>
                  </td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </section>
          <section class="card form-card">
            <div class="card-head"><h2><?= $editMovie ? '编辑影视' : '新增影视' ?></h2><?php if ($editMovie): ?><a href="/admin.php?page=movies">取消</a><?php endif; ?></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="movie_save">
              <input type="hidden" name="id" value="<?= (int)($editMovie['id'] ?? 0) ?>">
              <label>标题<input name="title" value="<?= e($editMovie['title'] ?? '') ?>" required></label>
              <div class="form-row">
                <label>年份<input name="year" value="<?= e($editMovie['year'] ?? '') ?>"></label>
                <label>分类<input name="category" value="<?= e($editMovie['category'] ?? '电影') ?>"></label>
              </div>
              <div class="form-row">
                <label>地区<input name="region" value="<?= e($editMovie['region'] ?? '') ?>"></label>
                <label>评分<input type="number" step="0.1" min="0" max="10" name="rating" value="<?= e($editMovie['rating'] ?? '0') ?>"></label>
              </div>
              <label>时长/集数<input name="duration" value="<?= e($editMovie['duration'] ?? '') ?>"></label>
              <label>封面地址<input name="cover" value="<?= e($editMovie['cover'] ?? '') ?>" placeholder="留空使用渐变封面"></label>
              <label>播放地址<input name="video_url" value="<?= e($editMovie['video_url'] ?? '') ?>" placeholder="mp4 / m3u8 直链"></label>
              <label>简介<textarea name="description" rows="3"><?= e($editMovie['description'] ?? '') ?></textarea></label>
              <label>色调<select name="tone"><?php for ($i = 1; $i <= 12; $i++): ?><option value="p<?= $i ?>" <?= ($editMovie['tone'] ?? '') === 'p' . $i ? 'selected' : '' ?>>p<?= $i ?></option><?php endfor; ?></select></label>
              <button class="btn-primary" type="submit">保存影视</button>
            </form>
          </section>
        </div>

      <?php elseif ($page === 'sources'): ?>
        <div class="a-cols users-cols">
          <section class="card">
            <div class="card-head"><h2>采集接口</h2><span class="muted">支持苹果CMS、TMDB 与通用 JSON</span></div>
            <table class="a-table">
              <thead><tr><th>名称</th><th>适配器</th><th>接口地址</th><th>状态</th><th>操作</th></tr></thead>
              <tbody>
              <?php $sources = db()->query('SELECT * FROM sources ORDER BY id DESC')->fetchAll(); ?>
              <?php foreach ($sources as $s): ?>
                <tr>
                  <td><b><?= e($s['name']) ?></b><small>#<?= (int)$s['id'] ?></small></td>
                  <td><span class="badge warn"><?= e($s['adapter']) ?></span></td>
                  <td class="ellipsis"><?= e($s['api_url']) ?></td>
                  <td><span class="badge <?= (int)$s['enabled'] ? 'ok' : 'off' ?>"><?= (int)$s['enabled'] ? '启用' : '停用' ?></span></td>
                  <td class="ops">
                    <a href="/admin.php?page=sources&edit=<?= (int)$s['id'] ?>">编辑</a>
                    <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="source_test"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button type="submit">测试</button></form>
                    <form method="post" onsubmit="return confirm('确定删除该接口？')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="source_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button type="submit" class="danger">删除</button></form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$sources): ?><tr><td colspan="5" class="empty">还没有采集接口，请在右侧添加。</td></tr><?php endif; ?>
              </tbody>
            </table>
            <div class="collect-box">
              <h3>立即采集</h3>
              <form method="post" class="collect-form">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="do" value="collect">
                <select name="source_id" required>
                  <option value="">选择接口</option>
                  <?php foreach ($sources as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
                <input name="keyword" placeholder="关键词（可留空）">
                <input type="number" name="page" value="1" min="1" style="width:80px">
                <button class="btn-primary" type="submit">开始采集</button>
              </form>
              <p class="muted">接口地址支持 {kw}、{page} 占位符；苹果CMS会自动追加 wd / pg 参数。</p>
            </div>
          </section>
          <section class="card form-card">
            <div class="card-head"><h2><?= $editSource ? '编辑接口' : '新增接口' ?></h2><?php if ($editSource): ?><a href="/admin.php?page=sources">取消</a><?php endif; ?></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="source_save">
              <input type="hidden" name="id" value="<?= (int)($editSource['id'] ?? 0) ?>">
              <label>接口名称<input name="name" value="<?= e($editSource['name'] ?? '') ?>" required placeholder="例如：苹果CMS资源站"></label>
              <label>接口地址<input name="api_url" value="<?= e($editSource['api_url'] ?? '') ?>" required placeholder="https://api.example.com/api.php/provide/vod/?ac=detail"></label>
              <label>API Key（可选）<input name="api_key" value="<?= e($editSource['api_key'] ?? '') ?>"></label>
              <label>适配器<select name="adapter"><option value="apple" <?= ($editSource['adapter'] ?? '') === 'apple' ? 'selected' : '' ?>>苹果 CMS</option><option value="tmdb" <?= ($editSource['adapter'] ?? '') === 'tmdb' ? 'selected' : '' ?>>TMDB</option><option value="json" <?= ($editSource['adapter'] ?? '') === 'json' ? 'selected' : '' ?>>通用 JSON</option></select></label>
              <label class="check"><input type="checkbox" name="enabled" <?= (int)($editSource['enabled'] ?? 1) ? 'checked' : '' ?>> 启用接口</label>
              <button class="btn-primary" type="submit">保存接口</button>
            </form>
          </section>
        </div>

      <?php elseif ($page === 'posts'): ?>
        <section class="card">
          <div class="card-head"><h2>动态列表</h2><span class="muted">删除后会级联清理评论与点赞</span></div>
          <table class="a-table">
            <thead><tr><th>作者</th><th>内容</th><th>分类</th><th>互动</th><th>时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach (db()->query('SELECT p.*, u.nickname FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT 300') as $p): ?>
              <tr>
                <td><b><?= e($p['nickname']) ?></b></td>
                <td class="ellipsis"><?= e(mb_substr($p['content'], 0, 60)) ?></td>
                <td><span class="badge ok"><?= e($p['category']) ?></span></td>
                <td><span class="muted">赞 <?= (int)db()->query('SELECT COUNT(*) FROM likes WHERE post_id=' . (int)$p['id'])->fetchColumn() ?> · 评 <?= (int)db()->query('SELECT COUNT(*) FROM comments WHERE post_id=' . (int)$p['id'])->fetchColumn() ?></span></td>
                <td><?= e($p['created_at']) ?></td>
                <td class="ops"><form method="post" onsubmit="return confirm('确定删除该动态？')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="post_delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button type="submit" class="danger">删除</button></form></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </section>
        <section class="card" style="margin-top:18px">
          <div class="card-head"><h2>最新评论</h2></div>
          <table class="a-table">
            <thead><tr><th>用户</th><th>评论</th><th>时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach (db()->query('SELECT c.*, u.nickname FROM comments c JOIN users u ON u.id=c.user_id ORDER BY c.id DESC LIMIT 100') as $c): ?>
              <tr><td><b><?= e($c['nickname']) ?></b></td><td><?= e($c['content']) ?></td><td><?= e($c['created_at']) ?></td>
              <td class="ops"><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="comment_delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button type="submit" class="danger">删除</button></form></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </section>

      <?php elseif ($page === 'storage'): ?>
        <?php $cfg = Storage::storageConfig(); $driver = Storage::driver(); ?>
        <div class="a-cols users-cols">
          <section class="card form-card">
            <div class="card-head"><h2>存储驱动</h2><span class="badge ok">当前：<?= $driver === 's3' ? '对象存储' : '本地存储' ?></span></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="storage_save">
              <label>驱动<select name="storage_driver"><option value="local" <?= $driver === 'local' ? 'selected' : '' ?>>本地存储 /public/uploads</option><option value="s3" <?= $driver === 's3' ? 'selected' : '' ?>>S3 兼容对象存储</option></select></label>
              <label>Endpoint<input name="endpoint" value="<?= e($cfg['endpoint'] ?? '') ?>" placeholder="https://oss-cn-hangzhou.aliyuncs.com"></label>
              <label>Bucket<input name="bucket" value="<?= e($cfg['bucket'] ?? '') ?>" placeholder="xingyu-uploads"></label>
              <div class="form-row">
                <label>Region<input name="region" value="<?= e($cfg['region'] ?? 'us-east-1') ?>"></label>
                <label>公开访问域名<input name="public_base" value="<?= e($cfg['public_base'] ?? '') ?>" placeholder="https://cdn.example.com"></label>
              </div>
              <label>Access Key<input name="access_key" value="<?= e($cfg['access_key'] ?? '') ?>"></label>
              <label>Secret Key<input type="password" name="secret_key" value="<?= e($cfg['secret_key'] ?? '') ?>"></label>
              <label class="check"><input type="checkbox" name="path_style" <?= !empty($cfg['path_style']) ? 'checked' : '' ?>> 使用 Path Style（MinIO 常见）</label>
              <button class="btn-primary" type="submit">保存存储配置</button>
            </form>
          </section>
          <section class="card">
            <div class="card-head"><h2>存储测试</h2></div>
            <p class="muted" style="line-height:1.8">支持 AWS S3、MinIO、阿里云 OSS、腾讯云 COS、七牛 Kodo 等 S3 兼容接口。填写 Endpoint 与 Bucket 后点击测试，会写入一个测试文件并返回访问地址。</p>
            <form method="post" style="margin-top:16px"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="do" value="storage_test"><button class="btn-primary" type="submit">测试当前存储</button></form>
            <p class="muted" style="margin-top:14px">本地模式无需配置，文件会保存到 <code>/public/uploads</code>。</p>
          </section>
        </div>

      <?php elseif ($page === 'settings'): ?>
        <div class="a-cols users-cols">
          <section class="card form-card">
            <div class="card-head"><h2>站点设置</h2></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="settings_save">
              <label>站点名称<input name="site_name" value="<?= e(setting('site_name', '')) ?>"></label>
              <label>站点描述<input name="site_desc" value="<?= e(setting('site_desc', '')) ?>"></label>
              <div class="form-row">
                <label>上传大小限制（MB）<input type="number" name="max_upload_mb" value="<?= e(setting('max_upload_mb', '200')) ?>" min="1"></label>
                <div>
                  <label>开发模式</label>
                  <label class="check" style="margin-top:9px"><input type="checkbox" name="dev_mode" <?= setting('dev_mode', '1') === '1' ? 'checked' : '' ?>> 验证码直接返回（未配置 SMTP 时）</label>
                </div>
              </div>
              <label class="check"><input type="checkbox" name="registration_open" <?= setting('registration_open', '1') === '1' ? 'checked' : '' ?>> 开放邮箱注册</label>
              <h3 class="form-title">邮件服务 SMTP</h3>
              <div class="form-row">
                <label>SMTP 主机<input name="smtp_host" value="<?= e(setting('smtp_host', '')) ?>" placeholder="smtp.qq.com"></label>
                <label>端口<input name="smtp_port" value="<?= e(setting('smtp_port', '465')) ?>"></label>
              </div>
              <div class="form-row">
                <label>加密<select name="smtp_secure"><option value="ssl" <?= setting('smtp_secure', 'ssl') === 'ssl' ? 'selected' : '' ?>>SSL</option><option value="tls" <?= setting('smtp_secure', '') === 'tls' ? 'selected' : '' ?>>STARTTLS</option><option value="none" <?= setting('smtp_secure', '') === 'none' ? 'selected' : '' ?>>不加密</option></select></label>
                <label>发件邮箱<input name="smtp_from" value="<?= e(setting('smtp_from', '')) ?>"></label>
              </div>
              <div class="form-row">
                <label>SMTP 用户<input name="smtp_user" value="<?= e(setting('smtp_user', '')) ?>"></label>
                <label>SMTP 密码<input type="password" name="smtp_pass" value="<?= e(setting('smtp_pass', '')) ?>"></label>
              </div>
              <label>发件人名称<input name="smtp_from_name" value="<?= e(setting('smtp_from_name', '')) ?>"></label>
              <h3 class="form-title">语音通话 TURN</h3>
              <label>TURN / STUN 地址<input name="turn_url" value="<?= e(setting('turn_url', '')) ?>" placeholder="turn:turn.example.com:3478"></label>
              <div class="form-row">
                <label>TURN 用户名<input name="turn_username" value="<?= e(setting('turn_username', '')) ?>"></label>
                <label>TURN 密码<input name="turn_credential" value="<?= e(setting('turn_credential', '')) ?>"></label>
              </div>
              <button class="btn-primary" type="submit">保存系统设置</button>
            </form>
          </section>
          <section class="card">
            <div class="card-head"><h2>邮件测试</h2></div>
            <form method="post" class="a-form">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="do" value="mail_test">
              <label>接收邮箱<input type="email" name="test_email" placeholder="you@example.com" required></label>
              <button class="btn-primary" type="submit">发送测试邮件</button>
            </form>
            <p class="muted" style="margin-top:14px;line-height:1.8">未配置 SMTP 时，开发模式下注册验证码会直接显示在前台提示中，方便本地联调。</p>
          </section>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
<script>
  var btn = document.getElementById('aMenu');
  if (btn) btn.addEventListener('click', function () { document.body.classList.toggle('side-open'); });
</script>
</body>
</html>
