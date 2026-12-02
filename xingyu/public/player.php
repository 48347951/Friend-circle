<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_installed();

function player_serialize_movie(array $m): array
{
    $sources = [];
    if (!empty($m['play_sources'])) {
        $decoded = json_decode((string)$m['play_sources'], true);
        if (is_array($decoded)) { $sources = $decoded; }
    }
    if (!$sources && !empty($m['video_url'])) {
        $sources = [['name' => '默认线路', 'episodes' => [['name' => '播放', 'url' => $m['video_url']]]]];
    }
    return [
        'id' => (int)$m['id'], 'title' => $m['title'], 'year' => $m['year'], 'category' => $m['category'],
        'region' => $m['region'], 'rating' => (float)$m['rating'], 'description' => $m['description'],
        'cover' => $m['cover'] ?: '', 'video_url' => $m['video_url'] ?: '', 'play_sources' => $sources,
        'duration' => $m['duration'], 'tone' => $m['tone'] ?: 'p1',
    ];
}

$code = isset($_GET['code']) ? strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)$_GET['code'])) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mode = 'solo';
$party = null;
$movie = null;

if ($code !== '') {
    $mode = 'party';
    $stmt = db()->prepare('SELECT * FROM watch_parties WHERE code = ? AND status = ?');
    $stmt->execute([$code, 'active']);
    $party = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($party) {
        $id = (int)$party['movie_id'];
    }
}
if ($id > 0) {
    $m = db()->prepare('SELECT * FROM movies WHERE id = ?');
    $m->execute([$id]);
    $row = $m->fetch(PDO::FETCH_ASSOC);
    if ($row) { $movie = player_serialize_movie($row); }
}
if (!$movie) {
    header('Location: /');
    exit;
}

$user = current_user();
if ($mode === 'party' && !$user) {
    // 未登录显示登录门，仍需 boot 基础数据
}
$iceRaw = (string)setting('rtc_ice_servers', '');
$ice = $iceRaw !== '' ? (json_decode($iceRaw, true) ?: []) : [];

$csrf = csrf_token();
$boot = [
    'mode' => $mode,
    'code' => $code,
    'movie' => $movie,
    'user' => $user ? ['id' => (int)$user['id'], 'nickname' => $user['nickname'], 'avatar' => $user['avatar'] ?? ''] : null,
    'csrf' => $csrf,
    'ice' => $ice,
];
$title = htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="zh-CN" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= $title ?> · 星屿播放器</title>
<link rel="stylesheet" href="/assets/player.css">
<link rel="preconnect" href="https://cdn.jsdelivr.net">
<script async src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
</head>
<body>
<!-- 图标 -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="play" viewBox="0 0 24 24"><path fill="currentColor" d="M8 5v14l11-7z"/></symbol>
  <symbol id="pause" viewBox="0 0 24 24"><path fill="currentColor" d="M6 5h4v14H6zM14 5h4v14h-4z"/></symbol>
  <symbol id="volume" viewBox="0 0 24 24"><path fill="currentColor" d="M3 10v4h4l5 5V5L7 10H3zm13.5 2a4.5 4.5 0 00-2.5-4v8a4.5 4.5 0 002.5-4z"/></symbol>
  <symbol id="mute" viewBox="0 0 24 24"><path fill="currentColor" d="M3 10v4h4l5 5V5L7 10H3zm13.5 2a4.5 4.5 0 00-2.5-4v8a4.5 4.5 0 002.5-4z"/><path fill="currentColor" d="M19 5l-1.5 1.5L19 8l1.5-1.5L22 5l-1.5-1.5L19 2zm0 14l-1.5-1.5L19 14l1.5 1.5L22 17l-1.5 1.5L19 19z" opacity="0"/></symbol>
  <symbol id="mute2" viewBox="0 0 24 24"><path fill="currentColor" d="M3 10v4h4l5 5V5L7 10H3zm16-3l-1.4 1.4L20.2 12l-2.6 2.6L19 16l4-4z"/></symbol>
  <symbol id="fullscreen" viewBox="0 0 24 24"><path fill="currentColor" d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/></symbol>
  <symbol id="settings" viewBox="0 0 24 24"><path fill="currentColor" d="M12 8a4 4 0 100 8 4 4 0 000-8zm7.4 4a7.7 7.7 0 00-.1-1.4l2-1.5-2-3.4-2.4 1a7.8 7.8 0 00-2.4-1.4L14.4 3h-4l-.1 2.7a7.8 7.8 0 00-2.4 1.4l-2.4-1-2 3.4 2 1.5a7.7 7.7 0 000 2.8l-2 1.5 2 3.4 2.4-1a7.8 7.8 0 002.4 1.4L10.4 21h4l.1-2.7a7.8 7.8 0 002.4-1.4l2.4 1 2-3.4-2-1.5c.1-.5.1-1 0-1.4z"/></symbol>
  <symbol id="back" viewBox="0 0 24 24"><path fill="currentColor" d="M15.4 7.4L14 6l-6 6 6 6 1.4-1.4L10.8 12z"/></symbol>
  <symbol id="copy" viewBox="0 0 24 24"><path fill="currentColor" d="M16 1H4a2 2 0 00-2 2v14h2V3h12V1zm3 4H8a2 2 0 00-2 2v14a2 2 0 002 2h11a2 2 0 002-2V7a2 2 0 00-2-2zm0 16H8V7h11v14z"/></symbol>
  <symbol id="users" viewBox="0 0 24 24"><path fill="currentColor" d="M16 11c1.7 0 3-1.3 3-3s-1.3-3-3-3-3 1.3-3 3 1.3 3 3 3zm-8 0c1.7 0 3-1.3 3-3S9.7 5 8 5 5 6.3 5 8s1.3 3 3 3zm0 2c-2.3 0-7 1.2-7 3.5V19h14v-2.5c0-2.3-4.7-3.5-7-3.5zm8 0c-.3 0-.7 0-1.1.1 1.2.8 2.1 2 2.1 3.4V19h6v-2.5c0-2.3-3.1-3.5-7-3.5z"/></symbol>
  <symbol id="chat" viewBox="0 0 24 24"><path fill="currentColor" d="M20 2H4a2 2 0 00-2 2v18l4-4h14a2 2 0 002-2V4a2 2 0 00-2-2z"/></symbol>
  <symbol id="mic" viewBox="0 0 24 24"><path fill="currentColor" d="M12 14a3 3 0 003-3V5a3 3 0 00-6 0v6a3 3 0 003 3zm5-3a5 5 0 01-10 0H5a7 7 0 006 6.9V21h2v-3.1A7 7 0 0019 11z"/></symbol>
  <symbol id="play2" viewBox="0 0 24 24"><path fill="currentColor" d="M8 5v14l11-7z"/></symbol>
  <symbol id="star" viewBox="0 0 24 24"><path fill="currentColor" d="M12 17.3l-6.2 3.7 1.6-7L2 9.2l7.1-.6L12 2l2.9 6.6 7.1.6-5.4 4.8 1.6 7z"/></symbol>
</svg>

<header class="pl-topbar">
  <a class="pl-back" href="/"><svg width="16" height="16"><use href="#back"/></svg>返回</a>
  <div class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/></svg></span><span>星屿播放器</span></div>
  <div class="spacer"></div>
  <?php if ($mode === 'party'): ?>
  <span class="pl-room">房间 <b><?= htmlspecialchars($code) ?></b></span>
  <button class="pl-copy" id="copyBtn" type="button"><svg width="14" height="14"><use href="#copy"/></svg>复制邀请</button>
  <?php else: ?>
  <span class="pl-room" id="epTag"></span>
  <?php endif; ?>
  <div class="pl-user" id="navUser"></div>
</header>

<div class="pl-wrap">
  <div class="pl-layout">
    <!-- 左：播放器 + 信息 -->
    <div class="pl-left">
      <div class="pl-player paused show-ctrl" id="playerWrap">
        <video id="player" playsinline preload="metadata"></video>
        <div class="pl-loading" id="loading"><div class="spinner"></div></div>
        <button class="pl-bigplay" id="bigPlay" type="button" aria-label="播放"><span class="ring"><svg viewBox="0 0 24 24"><use href="#play"/></svg></span></button>
        <div class="pl-controls" id="controls">
          <div class="pl-progress" id="progress">
            <div class="pl-buffered" id="buffered"></div>
            <div class="pl-played" id="played"></div>
            <div class="pl-thumb" id="thumb"></div>
          </div>
          <div class="pl-bar">
            <button class="pl-btn" id="playBtnCtrl" type="button" aria-label="播放/暂停"><svg viewBox="0 0 24 24"><use href="#play"/></svg></button>
            <span class="pl-time" id="time">00:00 / 00:00</span>
            <div class="pl-spacer"></div>
            <div class="pl-vol">
              <button class="pl-btn" id="volBtn" type="button" aria-label="音量"><svg viewBox="0 0 24 24"><use href="#volume"/></svg></button>
              <input type="range" id="vol" min="0" max="1" step="0.05" value="1">
            </div>
            <div class="pl-menu-wrap">
              <button class="pl-btn" id="speedBtn" type="button"><svg width="17" height="17" viewBox="0 0 24 24"><use href="#settings"/></svg><span id="speedLabel">1x</span></button>
              <div class="pl-menu" id="speedMenu">
                <button data-speed="0.5">0.5x</button>
                <button data-speed="0.75">0.75x</button>
                <button data-speed="1" class="active">1x</button>
                <button data-speed="1.25">1.25x</button>
                <button data-speed="1.5">1.5x</button>
                <button data-speed="2">2x</button>
              </div>
            </div>
            <button class="pl-btn" id="fsBtn" type="button" aria-label="全屏"><svg viewBox="0 0 24 24"><use href="#fullscreen"/></svg></button>
          </div>
        </div>
      </div>

      <div class="pl-sourcebar">
        <h4>播放线路 / 选集</h4>
        <div class="pl-src-tabs" id="sourceTabs"></div>
        <div class="pl-episodes" id="episodeList"></div>
      </div>

      <div class="pl-info">
        <div class="pl-cover" id="mCover"></div>
        <div class="pl-meta">
          <h1 id="mTitle"></h1>
          <div class="m-sub" id="mMeta"></div>
          <div class="desc" id="mDesc"></div>
          <div class="pl-actions">
            <button class="pl-act primary" id="playBtn" type="button"><svg width="16" height="16" viewBox="0 0 24 24"><use href="#play2"/></svg>立即播放</button>
            <?php if ($mode === 'solo'): ?>
            <button class="pl-act ghost" id="togetherBtn" type="button">邀请一起看</button>
            <?php else: ?>
            <button class="pl-act ghost" id="copyBtn2" type="button" onclick="document.getElementById('copyBtn').click()">复制邀请</button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- 右：一起看侧栏 -->
    <?php if ($mode === 'party'): ?>
    <aside class="pl-side">
      <div class="pl-panel">
        <div class="pl-host-tag" id="hostTag">加载房间…</div>
        <div class="pl-panel-head"><h3>在看成员</h3><span id="memberCount">0</span></div>
        <div class="pl-members" id="memberList"></div>
      </div>
      <div class="pl-panel pl-chat">
        <div class="pl-panel-head"><h3>房间聊天</h3><span id="connState">连接中…</span></div>
        <div class="pl-chat-list" id="chatList"></div>
        <form class="pl-chat-form" id="chatForm">
          <input id="chatInput" placeholder="说点什么…" autocomplete="off">
          <button type="submit">发送</button>
        </form>
      </div>
      <div class="pl-panel">
        <div class="pl-voice">
          <button id="voiceBtn" type="button">开启语音</button>
          <button id="muteBtn" type="button" disabled>静音</button>
          <span class="v-state" id="voiceState">语音未开启</span>
        </div>
      </div>
      <div id="remoteAudios" hidden></div>
    </aside>
    <?php endif; ?>
  </div>
</div>

<div class="pl-toast" id="toast"></div>

<?php if ($mode === 'party' && !$user): ?>
<div class="pl-login" id="loginGate" hidden>
  <div class="pl-login-card">
    <h2>登录后加入一起看</h2>
    <p>一起看房间需要登录才能加入和聊天。</p>
    <form id="loginForm">
      <label>邮箱<input id="loginEmail" type="email" required autocomplete="email"></label>
      <label>密码<input id="loginPassword" type="password" required autocomplete="current-password"></label>
      <div class="pl-login-error" id="loginError"></div>
      <button type="submit">登录并加入</button>
    </form>
    <a href="/#register">没有账号？去注册</a>
  </div>
</div>
<?php endif; ?>

<script>
window.PLAYER_BOOT = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="/assets/player.js"></script>
</body>
</html>
