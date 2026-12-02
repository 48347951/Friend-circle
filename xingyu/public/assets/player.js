(function () {
  'use strict';
  var boot = window.PLAYER_BOOT || {};
  var mode = boot.mode || 'solo';           // solo | party
  var code = boot.code || '';
  var me = boot.user;
  var csrf = boot.csrf || '';
  var movie = boot.movie || null;
  var $ = function (id) { return document.getElementById(id); };

  /* ---------- 未登录（一起看需要登录） ---------- */
  if (mode === 'party' && !me) {
    $('loginGate').hidden = false;
    $('loginForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      var err = $('loginError');
      err.textContent = '';
      try {
        var res = await fetch('/api.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email: $('loginEmail').value.trim(), password: $('loginPassword').value })
        });
        var data = await res.json();
        if (!data.ok) { throw new Error(data.error || '登录失败'); }
        location.reload();
      } catch (ex) { err.textContent = ex.message; }
    });
    return;
  }

  /* ---------- 工具 ---------- */
  function toast(message) {
    var el = $('toast'); if (!el) return;
    el.textContent = message; el.classList.add('show');
    clearTimeout(el._t); el._t = setTimeout(function () { el.classList.remove('show'); }, 2200);
  }
  function initial(name) { return (name || '?').trim().slice(0, 1).toUpperCase(); }
  function fmtTime(s) {
    s = Math.max(0, Math.floor(isFinite(s) ? s : 0));
    var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), ss = s % 60;
    var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
    return (h > 0 ? h + ':' : '') + pad(m) + ':' + pad(ss);
  }
  function apiGet(action, params) {
    var q = new URLSearchParams(Object.assign({ action: action }, params || {}));
    return fetch('/api.php?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function apiPost(action, data) {
    return fetch('/api.php?action=' + encodeURIComponent(action), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(data || {})
    }).then(function (r) { return r.json(); });
  }

  /* ---------- 顶栏用户 ---------- */
  if (me) {
    var nu = $('navUser');
    if (nu) { nu.innerHTML = '<span class="u-av"></span><span></span>'; nu.querySelector('.u-av').textContent = initial(me.nickname); nu.querySelector('span:last-child').textContent = me.nickname; }
  }

  /* ---------- 源 / 选集 ---------- */
  var sources = (movie && Array.isArray(movie.play_sources) && movie.play_sources.length) ? movie.play_sources : [];
  if (!sources.length && movie && movie.video_url) {
    sources = [{ name: '默认线路', episodes: [{ name: '播放', url: movie.video_url }] }];
  }
  var curSrc = 0, curEp = 0;
  var hls = null;
  var player = $('player');

  function pickM3u8SourceIndex() {
    for (var i = 0; i < sources.length; i++) {
      if (sources[i].episodes.some(function (e) { return /\.m3u8(\?|$)/i.test(e.url); })) return i;
    }
    return 0;
  }

  function renderSources() {
    var tabs = $('sourceTabs'); var eps = $('episodeList');
    if (!tabs || !eps) return;
    tabs.innerHTML = ''; eps.innerHTML = '';
    if (!sources.length) { eps.innerHTML = '<div class="pl-noeps">该影视暂无可用播放地址</div>'; return; }
    sources.forEach(function (s, i) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'pl-src-tab' + (i === curSrc ? ' active' : '');
      b.textContent = s.name;
      b.addEventListener('click', function () { curSrc = i; curEp = 0; renderSources(); loadCurrent(); });
      tabs.appendChild(b);
    });
    var list = sources[curSrc] ? sources[curSrc].episodes : [];
    list.forEach(function (ep, i) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'pl-ep' + (i === curEp ? ' active' : '');
      b.textContent = ep.name;
      b.addEventListener('click', function () { curEp = i; renderSources(); loadCurrent(); });
      eps.appendChild(b);
    });
  }

  function currentEpisode() { return (sources[curSrc] && sources[curSrc].episodes[curEp]) ? sources[curSrc].episodes[curEp] : null; }

  function loadCurrent(autoplay) {
    var ep = currentEpisode();
    if (!ep) { toast('该影视暂无可用播放地址'); return; }
    if (hls) { try { hls.destroy(); } catch (e) {} hls = null; }
    $('playerWrap').classList.add('show-ctrl');
    showLoading(true);
    if (/\.m3u8(\?|$)/i.test(ep.url) && window.Hls && window.Hls.isSupported()) {
      player.removeAttribute('src'); player.load();
      hls = new window.Hls({ enableWorker: true });
      hls.loadSource(ep.url);
      hls.attachMedia(player);
      hls.on(window.Hls.Events.MANIFEST_PARSED, function () {
        showLoading(false);
        if (autoplay) { player.play().catch(function () {}); }
      });
      hls.on(window.Hls.Events.ERROR, function (_, data) {
        if (data.fatal) { showLoading(false); toast('视频加载失败：' + (data.type || '播放错误')); }
      });
    } else {
      player.src = ep.url;
      player.load();
      if (autoplay) { player.play().catch(function () {}); }
    }
    var tag = $('epTag'); if (tag) tag.textContent = ep.name;
  }

  /* ---------- 自定义控制条 ---------- */
  var controls = $('controls');
  var played = $('played'); var buffered = $('buffered'); var thumb = $('thumb');
  var progress = $('progress'); var timeEl = $('time');
  var playBtnCtrl = $('playBtnCtrl'); var bigPlay = $('bigPlay');
  var loading = $('loading');

  function showLoading(v) { if (loading) loading.classList.toggle('show', v); }

  function setIcon(btn, name) {
    var svg = btn.querySelector('svg'); if (!svg) return;
    svg.innerHTML = '<use href="#' + name + '"/>';
  }

  function updatePlayIcon() {
    var playing = !player.paused && !player.ended;
    setIcon(playBtnCtrl, playing ? 'pause' : 'play');
    setIcon(bigPlay, playing ? 'pause' : 'play');
    $('playerWrap').classList.toggle('paused', !playing);
  }

  function togglePlay() {
    if (player.paused) { player.play().catch(function (e) { toast('无法播放：' + (e.message || e.name)); }); }
    else { player.pause(); }
  }
  playBtnCtrl.addEventListener('click', togglePlay);
  bigPlay.addEventListener('click', togglePlay);
  player.addEventListener('click', function (e) { if (e.target === player) togglePlay(); });
  player.addEventListener('play', updatePlayIcon);
  player.addEventListener('pause', updatePlayIcon);
  player.addEventListener('ended', updatePlayIcon);
  player.addEventListener('waiting', function () { showLoading(true); });
  player.addEventListener('playing', function () { showLoading(false); });
  player.addEventListener('canplay', function () { showLoading(false); });
  player.addEventListener('error', function () { showLoading(false); });

  player.addEventListener('timeupdate', function () {
    var d = player.duration || 0, t = player.currentTime || 0;
    if (d > 0) {
      played.style.width = (t / d * 100) + '%';
      thumb.style.left = (t / d * 100) + '%';
    }
    timeEl.textContent = fmtTime(t) + ' / ' + fmtTime(d);
  });
  player.addEventListener('progress', function () {
    if (player.buffered.length && player.duration) {
      var end = player.buffered.end(player.buffered.length - 1);
      buffered.style.width = (end / player.duration * 100) + '%';
    }
  });

  // 进度条拖动
  function seekByEvent(e) {
    var rect = progress.getBoundingClientRect();
    var x = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
    var ratio = Math.min(1, Math.max(0, x / rect.width));
    if (player.duration) { player.currentTime = player.duration * ratio; }
  }
  var dragging = false;
  progress.addEventListener('mousedown', function (e) { dragging = true; seekByEvent(e); });
  document.addEventListener('mousemove', function (e) { if (dragging) seekByEvent(e); });
  document.addEventListener('mouseup', function () { dragging = false; });
  progress.addEventListener('touchstart', function (e) { seekByEvent(e); }, { passive: true });
  progress.addEventListener('touchmove', function (e) { seekByEvent(e); }, { passive: true });

  // 自动隐藏控制条
  var hideTimer = null;
  function keepControls() {
    $('playerWrap').classList.add('show-ctrl');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () {
      if (!player.paused) $('playerWrap').classList.remove('show-ctrl');
    }, 3000);
  }
  controls.addEventListener('mousemove', keepControls);
  $('playerWrap').addEventListener('mousemove', keepControls);
  $('playerWrap').addEventListener('mouseleave', function () { if (!player.paused) $('playerWrap').classList.remove('show-ctrl'); });

  // 音量
  var volBtn = $('volBtn'), vol = $('vol');
  function updateVolIcon() {
    var m = player.muted || player.volume === 0;
    setIcon(volBtn, m ? 'mute' : 'volume');
  }
  volBtn.addEventListener('click', function () { player.muted = !player.muted; updateVolIcon(); });
  vol.addEventListener('input', function () { player.volume = parseFloat(vol.value); player.muted = (player.volume === 0); updateVolIcon(); });
  player.addEventListener('volumechange', function () { vol.value = player.muted ? 0 : player.volume; updateVolIcon(); });

  // 倍速
  var speedBtn = $('speedBtn'), speedMenu = $('speedMenu'), speedLabel = $('speedLabel');
  speedBtn.addEventListener('click', function (e) { e.stopPropagation(); speedMenu.classList.toggle('open'); });
  document.addEventListener('click', function () { speedMenu.classList.remove('open'); });
  speedMenu.querySelectorAll('button').forEach(function (b) {
    b.addEventListener('click', function () {
      var s = parseFloat(b.dataset.speed);
      player.playbackRate = s;
      speedLabel.textContent = s + 'x';
      speedMenu.querySelectorAll('button').forEach(function (x) { x.classList.toggle('active', x === b); });
    });
  });

  // 全屏
  $('fsBtn').addEventListener('click', function () {
    var w = $('playerWrap');
    if (document.fullscreenElement) { document.exitFullscreen(); }
    else if (w.requestFullscreen) { w.requestFullscreen(); }
  });

  // 键盘
  document.addEventListener('keydown', function (e) {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
    if (e.code === 'Space') { e.preventDefault(); togglePlay(); }
    else if (e.code === 'ArrowLeft') { player.currentTime = Math.max(0, (player.currentTime || 0) - 5); }
    else if (e.code === 'ArrowRight') { player.currentTime = (player.currentTime || 0) + 5; }
    else if (e.code === 'ArrowUp') { player.volume = Math.min(1, player.volume + 0.1); }
    else if (e.code === 'ArrowDown') { player.volume = Math.max(0, player.volume - 0.1); }
    else if (e.code === 'KeyM') { player.muted = !player.muted; }
    else if (e.code === 'KeyF') { $('fsBtn').click(); }
  });

  /* ---------- 影视信息渲染 ---------- */
  if (movie) {
    $('mTitle').textContent = movie.title;
    $('mMeta').innerHTML = '';
    var parts = [];
    if (movie.year) parts.push('<span>' + movie.year + '</span>');
    if (movie.category) parts.push('<span>' + movie.category + '</span>');
    if (movie.region) parts.push('<span>' + movie.region + '</span>');
    if (movie.duration) parts.push('<span>' + movie.duration + '</span>');
    if (movie.rating) parts.push('<span class="rate">★ ' + (+movie.rating).toFixed(1) + '</span>');
    $('mMeta').innerHTML = parts.join(' · ');
    $('mDesc').textContent = movie.description || '暂无简介';
    var cv = $('mCover');
    if (cv) {
      if (movie.cover) {
        cv.innerHTML = '<img src="' + movie.cover + '" alt="" onerror="this.parentElement.innerHTML=\'<div class=\\\'ph\\\'>暂无封面</div>\'">';
      } else { cv.innerHTML = '<div class="ph">暂无封面</div>'; }
    }
  }

  /* ---------- 邀请一起看（solo 模式） ---------- */
  var togetherBtn = $('togetherBtn');
  if (togetherBtn) {
    togetherBtn.addEventListener('click', async function () {
      if (!me) { toast('请先登录'); location.href = '/#login'; return; }
      if (!movie) return;
      togetherBtn.disabled = true; togetherBtn.textContent = '创建中…';
      try {
        var res = await apiPost('create_party', { movie_id: movie.id });
        if (res.ok) { location.href = '/player.php?code=' + encodeURIComponent(res.party.code); }
        else { toast(res.error || '创建失败'); }
      } catch (e) { toast('创建失败'); }
      finally { togetherBtn.disabled = false; togetherBtn.textContent = '邀请一起看'; }
    });
  }
  var playBtn = $('playBtn');
  if (playBtn) playBtn.addEventListener('click', function () { loadCurrent(true); player.scrollIntoView({ behavior: 'smooth', block: 'start' }); });

  /* ---------- 复制邀请链接 ---------- */
  var copyBtn = $('copyBtn');
  if (copyBtn && code) {
    copyBtn.addEventListener('click', async function () {
      var url = location.origin + '/player.php?code=' + encodeURIComponent(code);
      try { await navigator.clipboard.writeText(url); toast('邀请链接已复制'); }
      catch (e) { window.prompt('复制邀请链接', url); }
    });
  }

  /* ============ 一起看模式 ============ */
  if (mode === 'party' && code) {
    var state = {
      isHost: false, hostId: 0, playing: false, position: 0, members: [],
      chatLast: 0, signalLast: 0, started: false, voice: false, ended: false, applying: false
    };
    var apiTimer = null, pollBusy = false, localStream = null;
    var peers = new Map(), pendingIce = new Map(), lastParty = null;
    var chatNearBottom = true;
    var chatList = $('chatList');
    if (chatList) chatList.addEventListener('scroll', function () {
      chatNearBottom = chatList.scrollHeight - chatList.scrollTop - chatList.clientHeight < 60;
    });

    function sendControl(action) {
      apiPost('party_control', { code: code, control: action, position: player.currentTime || 0 }).catch(function () {});
    }
    function withApply(fn) { state.applying = true; try { fn(); } catch (e) {} setTimeout(function () { state.applying = false; }, 700); }
    function applyPlayback(party, force) {
      if (!party || state.isHost) return;
      var pos = Number(party.position || 0);
      var drift = Math.abs((player.currentTime || 0) - pos);
      if (force || drift > 2.5) { try { player.currentTime = pos; } catch (e) {} }
      if (party.playing && player.paused) { withApply(function () { var p = player.play(); if (p && p.catch) p.catch(function () {}); }); }
      else if (!party.playing && !player.paused) { withApply(function () { player.pause(); }); }
    }

    player.addEventListener('play', function () { if (!state.isHost || state.applying) return; sendControl('play'); });
    player.addEventListener('pause', function () { if (!state.isHost || state.applying) return; sendControl('pause'); });
    var seekT = null;
    player.addEventListener('seeked', function () { if (!state.isHost || state.applying) return; clearTimeout(seekT); seekT = setTimeout(function () { sendControl('seek'); }, 260); });

    function renderMembers() {
      var wrap = $('memberList'); if (!wrap) return;
      wrap.innerHTML = '';
      state.members.forEach(function (m) {
        var row = document.createElement('div');
        row.className = 'pl-member' + (m.online ? '' : ' offline');
        row.innerHTML = '<span class="dot"></span><span class="u-av">' + initial(m.nickname) + '</span>'
          + '<span class="name">' + m.nickname + (m.id === me.id ? '（我）' : '') + '</span>';
        if (m.host) row.innerHTML += '<span class="tag">房主</span>';
        wrap.appendChild(row);
      });
      var c = $('memberCount'); if (c) c.textContent = state.members.length;
      var tag = $('hostTag'); if (tag) {
        if (state.isHost) tag.textContent = '你是房主 · 控制播放';
        else { var host = state.members.filter(function (x) { return x.host; })[0]; tag.textContent = '房主：' + (host ? host.nickname : '…') + ' · 进度自动同步'; }
      }
    }
    function renderChat(list) {
      if (!list.length || !chatList) return;
      list.forEach(function (msg) {
        var row = document.createElement('div');
        row.className = 'pl-chat-msg' + (msg.user.id === me.id ? ' mine' : '');
        row.innerHTML = '<span class="u-av">' + initial(msg.user.nickname) + '</span><div class="body">'
          + '<div class="who">' + msg.user.nickname + ' · ' + (msg.created_at || '').slice(11, 16) + '</div>'
          + '<div class="bubble">' + (msg.content || '') + '</div></div>';
        chatList.appendChild(row);
      });
      if (chatNearBottom) chatList.scrollTop = chatList.scrollHeight;
    }

    var chatForm = $('chatForm');
    if (chatForm) chatForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var input = $('chatInput'); var content = input.value.trim(); if (!content) return;
      input.value = '';
      var res = await apiPost('party_chat', { code: code, content: content });
      if (!res.ok) { toast(res.error || '发送失败'); input.value = content; return; }
      pollNow();
    });

    /* ---- 语音 ---- */
    var voiceBtn = $('voiceBtn'), muteBtn = $('muteBtn'), voiceState = $('voiceState');
    function startVoice() {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { toast('当前环境不支持麦克风'); return; }
      navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } }).then(function (stream) {
        localStream = stream; state.voice = true;
        voiceBtn.textContent = '关闭语音'; voiceBtn.classList.add('active');
        muteBtn.disabled = false; muteBtn.textContent = '静音';
        voiceState.textContent = state.members.length > 1 ? '语音已开启 · 正在连接' : '语音已开启 · 等待成员';
        state.members.forEach(function (m) { if (m.id !== me.id) createOffer(m.id); });
        renderMembers(); toast('语音已开启');
      }).catch(function (e) { toast('无法访问麦克风：' + (e.message || e.name)); });
    }
    function stopVoice() {
      state.voice = false;
      peers.forEach(function (pc) { try { pc.close(); } catch (e) {} });
      peers.clear(); pendingIce.clear();
      if (localStream) { localStream.getTracks().forEach(function (t) { t.stop(); }); localStream = null; }
      var ra = $('remoteAudios'); if (ra) ra.innerHTML = '';
      voiceBtn.textContent = '开启语音'; voiceBtn.classList.remove('active');
      muteBtn.disabled = true; voiceState.textContent = '语音未开启';
      renderMembers();
    }
    if (voiceBtn) voiceBtn.addEventListener('click', function () { if (state.voice) stopVoice(); else startVoice(); });
    if (muteBtn) muteBtn.addEventListener('click', function () {
      if (!localStream) return; var tr = localStream.getAudioTracks()[0]; if (!tr) return;
      tr.enabled = !tr.enabled; muteBtn.textContent = tr.enabled ? '静音' : '取消静音';
      voiceState.textContent = tr.enabled ? '语音已开启' : '麦克风已静音';
    });
    function ensurePeer(peerId) {
      if (peers.has(peerId)) return peers.get(peerId);
      var pc = new RTCPeerConnection({ iceServers: boot.ice || [] });
      peers.set(peerId, pc);
      if (localStream) localStream.getTracks().forEach(function (t) { pc.addTrack(t, localStream); });
      pc.onicecandidate = function (e) { if (e.candidate) sendSignal(peerId, { type: 'candidate', candidate: e.candidate }); };
      pc.ontrack = function (e) {
        var stream = e.streams && e.streams[0] ? e.streams[0] : new MediaStream([e.track]);
        var a = document.createElement('audio'); a.autoplay = true; a.srcObject = stream; a.dataset.peer = String(peerId);
        $('remoteAudios').appendChild(a); renderMembers();
      };
      pc.onconnectionstatechange = function () {
        if (pc.connectionState === 'connected') voiceState.textContent = '语音通话中';
        else if (pc.connectionState === 'failed') voiceState.textContent = '语音连接失败，可在后台配置 TURN';
        renderMembers();
      };
      return pc;
    }
    function createOffer(peerId) {
      var pc = ensurePeer(peerId);
      pc.createOffer().then(function (o) { return pc.setLocalDescription(o); }).then(function () {
        sendSignal(peerId, { type: 'offer', sdp: pc.localDescription });
      }).catch(function () { toast('语音连接初始化失败'); });
    }
    function sendSignal(peerId, payload) { apiPost('rtc_send', { code: code, to: peerId, payload: payload }).catch(function () {}); }
    function handleSignals(signals) {
      if (!signals.length || !state.voice) return;
      (function next(i) {
        if (i >= signals.length) return;
        var s = signals[i]; var p = s.payload || {}; if (!p.type) return next(i + 1);
        var done = function () { next(i + 1); };
        if (p.type === 'offer') {
          var pc = ensurePeer(s.from);
          var chain = Promise.resolve();
          if (pc.signalingState === 'have-local-offer') {
            if (me.id < s.from) chain = pc.setLocalDescription({ type: 'rollback' }); else { return next(i + 1); }
          }
          chain.then(function () { return pc.setRemoteDescription(p.sdp); }).then(function () { return pc.createAnswer(); })
            .then(function (a) { return pc.setLocalDescription(a); }).then(function () { sendSignal(s.from, { type: 'answer', sdp: pc.localDescription }); flushIce(s.from, pc); done(); })
            .catch(done);
        } else if (p.type === 'answer') {
          var pc2 = peers.get(s.from);
          if (pc2) pc2.setRemoteDescription(p.sdp).then(function () { flushIce(s.from, pc2); }).finally(done); else done();
        } else if (p.type === 'candidate') {
          var pc3 = ensurePeer(s.from);
          if (pc3.remoteDescription) pc3.addIceCandidate(p.candidate).catch(function () {}).finally(done);
          else { var arr = pendingIce.get(s.from) || []; arr.push(p.candidate); pendingIce.set(s.from, arr); done(); }
        } else done();
      })(0);
    }
    function flushIce(peerId, pc) {
      var arr = pendingIce.get(peerId) || []; pendingIce.delete(peerId);
      arr.forEach(function (c) { pc.addIceCandidate(c).catch(function () {}); });
    }
    function maybeCallNewMembers() {
      if (!state.voice) return;
      state.members.forEach(function (m) { if (m.id === me.id || peers.has(m.id)) return; if (me.id < m.id) createOffer(m.id); });
    }

    async function poll() {
      if (pollBusy || state.ended) return;
      pollBusy = true;
      try {
        var data = await apiGet('party_state', { code: code, after_chat: state.chatLast, after_signal: state.signalLast });
        if (!data.ok) throw new Error(data.error || '房间状态获取失败');
        if (data.party.status !== 'active') { state.ended = true; var cs = $('connState'); if (cs) cs.textContent = '房间已结束'; toast('房主已结束一起看'); return; }
        state.isHost = !!data.party.is_host; state.hostId = data.party.host_id;
        state.playing = !!data.party.playing; state.position = Number(data.party.position || 0);
        lastParty = data.party; state.members = data.members || [];
        state.chatLast = data.last_chat || state.chatLast; state.signalLast = data.last_signal || state.signalLast;
        renderMembers(); renderChat(data.chat || []); handleSignals(data.signals || []);
        if (cs) cs.textContent = '已连接';
        if (state.started) applyPlayback(lastParty, false);
        maybeCallNewMembers();
      } catch (ex) { if (cs) cs.textContent = '重连中…'; }
      finally { pollBusy = false; clearTimeout(apiTimer); apiTimer = setTimeout(poll, 1700); }
    }
    function pollNow() { clearTimeout(apiTimer); poll(); }

    poll();
    window.addEventListener('beforeunload', function () { if (state.voice) stopVoice(); });
  }

  /* ---------- 启动：加载第一集 ---------- */
  if (sources.length) {
    curSrc = pickM3u8SourceIndex();
    renderSources();
    loadCurrent(false);
  } else {
    renderSources();
    if ($('mDesc')) $('mDesc').textContent = (movie ? movie.description : '') || '该影视暂无可用播放地址';
  }
  updatePlayIcon();
  keepControls();
})();
