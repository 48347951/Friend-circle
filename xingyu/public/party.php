<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_installed();

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
$stmt = db()->prepare('SELECT * FROM watch_parties WHERE code = ?');
$stmt->execute([$code]);
$party = $stmt->fetch();

if (!$party) {
    http_response_code(404);
    echo '<!doctype html><meta charset="utf-8"><title>房间不存在</title><body style="background:#0a0d18;color:#fff;font-family:system-ui;display:grid;place-items:center;height:100vh;margin:0"><div style="text-align:center"><h1>房间不存在或已结束</h1><p><a style="color:#8b9bff" href="/">返回星屿社区</a></p></div></body>';
    exit;
}

$movieStmt = db()->prepare('SELECT * FROM movies WHERE id = ?');
$movieStmt->execute([(int)$party['movie_id']]);
$movie = $movieStmt->fetch();

$user = current_user();
$boot = [
    'user' => $user ? user_public($user) : null,
    'csrf' => csrf_token(),
    'code' => $code,
    'movie' => $movie ? [
        'id' => (int)$movie['id'],
        'title' => $movie['title'],
        'year' => $movie['year'],
        'category' => $movie['category'],
        'rating' => (float)$movie['rating'],
        'duration' => $movie['duration'],
        'description' => $movie['description'],
        'video_url' => $movie['video_url'],
        'tone' => $movie['tone'],
    ] : null,
    'ice' => array_values(array_filter([
        ['urls' => 'stun:stun.l.google.com:19302'],
        setting('turn_url', '') ? [
            'urls' => setting('turn_url', ''),
            'username' => setting('turn_username', ''),
            'credential' => setting('turn_credential', ''),
        ] : null,
    ])),
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>一起看 · <?= htmlspecialchars($movie['title'] ?? '星屿社区', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="/assets/party.css">
</head>
<body>
<header class="p-nav">
  <a class="p-brand" href="/"><span>✦</span> 星屿社区</a>
  <div class="p-room">房间 <b id="roomCode"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></b></div>
  <button class="p-copy" id="copyBtn" type="button">复制邀请链接</button>
  <div class="p-user" id="navUser"></div>
</header>

<main class="p-main">
  <section class="p-stage">
    <div class="p-video-wrap">
      <video id="player" controls playsinline preload="metadata" src="<?= htmlspecialchars($movie['video_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></video>
      <div class="p-start" id="startOverlay">
        <button type="button" id="startBtn">点击加入播放</button>
        <p>播放进度由房主控制，戴上耳机一起看</p>
      </div>
      <div class="p-sync" id="syncTip"></div>
    </div>
    <div class="p-meta">
      <div>
        <h1 id="movieTitle"><?= htmlspecialchars($movie['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <p id="movieMeta"><?= htmlspecialchars(trim(($movie['year'] ?? '') . ' · ' . ($movie['category'] ?? '') . ' · ' . ($movie['duration'] ?? '')), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="p-host" id="hostTag">连接中…</div>
    </div>
    <div class="p-voice">
      <button id="voiceBtn" type="button" class="voice-btn">🎙 开启语音</button>
      <button id="muteBtn" type="button" class="mute-btn" disabled>静音</button>
      <span class="voice-state" id="voiceState">语音未开启</span>
      <div id="remoteAudios" class="remote-audios"></div>
    </div>
  </section>

  <aside class="p-side">
    <div class="p-members">
      <div class="p-side-head"><h2>房间成员</h2><span id="memberCount">1</span></div>
      <div class="member-list" id="memberList"></div>
    </div>
    <div class="p-chat">
      <div class="p-side-head"><h2>一起聊</h2><span id="connState">已连接</span></div>
      <div class="chat-list" id="chatList"></div>
      <form class="chat-form" id="chatForm">
        <input id="chatInput" maxlength="500" placeholder="说点什么…" autocomplete="off">
        <button type="submit">发送</button>
      </form>
    </div>
  </aside>
</main>

<div class="p-toast" id="toast"></div>

<div class="p-login" id="loginGate" hidden>
  <div class="p-login-card">
    <h2>登录后一起看</h2>
    <p>使用邮箱登录，即可加入房间、语音和聊天。</p>
    <form id="loginForm">
      <label>邮箱<input type="email" id="loginEmail" required placeholder="you@example.com"></label>
      <label>密码<input type="password" id="loginPassword" required placeholder="至少 8 位"></label>
      <div class="p-login-error" id="loginError"></div>
      <button type="submit">登录并加入</button>
    </form>
    <a href="/index.php?login=1">还没有账号？去注册</a>
  </div>
</div>

<script async src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script>window.PARTY_BOOT = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="/assets/party.js"></script>
</body>
</html>
