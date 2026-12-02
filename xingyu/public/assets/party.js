(function () {
  'use strict';

  var boot = window.PARTY_BOOT || {};
  var code = boot.code;
  var me = boot.user;
  var csrf = boot.csrf || '';
  var $ = function (id) { return document.getElementById(id); };

  if (!me) {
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
      } catch (ex) {
        err.textContent = ex.message;
      }
    });
    return;
  }

  var player = $('player');
  var state = {
    isHost: false,
    hostId: 0,
    hostName: '',
    playing: false,
    position: 0,
    members: [],
    chatLast: 0,
    signalLast: 0,
    started: false,
    voice: false,
    ended: false,
    applying: false
  };
  var apiTimer = null;
  var pollBusy = false;
  var localStream = null;
  var peers = new Map();
  var pendingIce = new Map();
  var lastParty = null;

  $('navUser').innerHTML = '<span class="p-avatar"></span><span class="name"></span>';
  $('navUser').querySelector('.p-avatar').textContent = initial(me.nickname);
  $('navUser').querySelector('.name').textContent = me.nickname;

  function initial(name) {
    return (name || '?').trim().slice(0, 1).toUpperCase();
  }

  function toast(message) {
    var el = $('toast');
    el.textContent = message;
    el.classList.add('show');
    clearTimeout(el._t);
    el._t = setTimeout(function () { el.classList.remove('show'); }, 2200);
  }

  function apiGet(action, params) {
    var q = new URLSearchParams(Object.assign({ action: action }, params || {}));
    return fetch('/api.php?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  function apiPost(action, data) {
    return fetch('/api.php?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(data || {})
    }).then(function (r) { return r.json(); });
  }

  /* ---------------- 播放同步 ---------------- */
  $('startBtn').addEventListener('click', function () {
    state.started = true;
    $('startOverlay').classList.add('hide');
    if (lastParty) applyPlayback(lastParty, true);
    if (!state.isHost) toast('已加入，进度会自动跟随房主');
  });

  player.addEventListener('play', function () {
    if (!state.isHost || state.applying) return;
    sendControl('play');
  });
  player.addEventListener('pause', function () {
    if (!state.isHost || state.applying) return;
    sendControl('pause');
  });
  var seekTimer = null;
  player.addEventListener('seeked', function () {
    if (!state.isHost || state.applying) return;
    clearTimeout(seekTimer);
    seekTimer = setTimeout(function () { sendControl('seek'); }, 260);
  });
  player.addEventListener('error', function () {
    if (boot.movie && boot.movie.video_url) toast('视频加载失败，请检查播放地址');
  });

  function sendControl(action) {
    apiPost('party_control', { code: code, control: action, position: player.currentTime || 0 }).catch(function () {});
  }

  function applyPlayback(party, force) {
    if (!party || state.isHost) return;
    var pos = Number(party.position || 0);
    var drift = Math.abs((player.currentTime || 0) - pos);
    if (force || drift > 2.5) {
      try { player.currentTime = pos; } catch (e) {}
      if (drift > 2.5) showSyncTip('已同步到房主进度');
    }
    if (party.playing && player.paused) {
      withApply(function () {
        var p = player.play();
        if (p && p.catch) { p.catch(function () {}); }
      });
    } else if (!party.playing && !player.paused) {
      withApply(function () { player.pause(); });
    }
  }

  function withApply(fn) {
    state.applying = true;
    try { fn(); } catch (e) {}
    setTimeout(function () { state.applying = false; }, 700);
  }

  function showSyncTip(text) {
    var tip = $('syncTip');
    tip.textContent = text;
    tip.classList.add('show');
    clearTimeout(tip._t);
    tip._t = setTimeout(function () { tip.classList.remove('show'); }, 1600);
  }

  /* ---------------- 轮询房间状态 ---------------- */
  async function poll() {
    if (pollBusy || state.ended) return;
    pollBusy = true;
    try {
      var data = await apiGet('party_state', {
        code: code,
        after_chat: state.chatLast,
        after_signal: state.signalLast
      });
      if (!data.ok) { throw new Error(data.error || '房间状态获取失败'); }
      if (data.party.status !== 'active') {
        state.ended = true;
        $('connState').textContent = '房间已结束';
        toast('房主已结束一起看');
        return;
      }
      state.isHost = !!data.party.is_host;
      state.hostId = data.party.host_id;
      state.playing = !!data.party.playing;
      state.position = Number(data.party.position || 0);
      lastParty = data.party;
      state.members = data.members || [];
      state.chatLast = data.last_chat || state.chatLast;
      state.signalLast = data.last_signal || state.signalLast;

      renderMembers();
      renderChat(data.chat || []);
      handleSignals(data.signals || []);
      updateHostTag();
      $('connState').textContent = '已连接';
      if (state.started) applyPlayback(lastParty, false);
      maybeCallNewMembers();
    } catch (ex) {
      $('connState').textContent = '重连中…';
    } finally {
      pollBusy = false;
      clearTimeout(apiTimer);
      apiTimer = setTimeout(poll, 1700);
    }
  }

  function updateHostTag() {
    var tag = $('hostTag');
    if (state.isHost) {
      tag.textContent = '你是房主 · 控制播放';
    } else {
      var host = state.members.filter(function (m) { return m.host; })[0];
      tag.textContent = '房主：' + (host ? host.nickname : '…') + ' · 进度自动同步';
    }
  }

  /* ---------------- 成员 ---------------- */
  function renderMembers() {
    var wrap = $('memberList');
    wrap.innerHTML = '';
    state.members.forEach(function (m) {
      var row = document.createElement('div');
      row.className = 'member' + (m.online ? '' : ' offline');
      var dot = document.createElement('span');
      dot.className = 'dot';
      var av = document.createElement('span');
      av.className = 'p-avatar';
      av.textContent = initial(m.nickname);
      var name = document.createElement('span');
      name.textContent = m.nickname + (m.id === me.id ? '（我）' : '');
      row.appendChild(dot);
      row.appendChild(av);
      row.appendChild(name);
      if (m.host) {
        var tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = '房主';
        row.appendChild(tag);
      } else if (state.voice && peers.has(m.id)) {
        var vt = document.createElement('span');
        vt.className = 'ttag';
        vt.textContent = '语音中';
        row.appendChild(vt);
      }
      wrap.appendChild(row);
    });
    $('memberCount').textContent = state.members.length;
  }

  /* ---------------- 聊天 ---------------- */
  var chatNearBottom = true;
  var chatList = $('chatList');
  chatList.addEventListener('scroll', function () {
    chatNearBottom = chatList.scrollHeight - chatList.scrollTop - chatList.clientHeight < 60;
  });

  function renderChat(list) {
    if (!list.length) return;
    list.forEach(function (msg) {
      var row = document.createElement('div');
      row.className = 'chat-msg' + (msg.user.id === me.id ? ' mine' : '');
      var av = document.createElement('span');
      av.className = 'p-avatar';
      av.textContent = initial(msg.user.nickname);
      var body = document.createElement('div');
      body.className = 'chat-body';
      var who = document.createElement('div');
      who.className = 'who';
      who.textContent = msg.user.nickname + ' · ' + (msg.created_at || '').slice(11, 16);
      var bubble = document.createElement('div');
      bubble.className = 'bubble';
      bubble.textContent = msg.content;
      body.appendChild(who);
      body.appendChild(bubble);
      row.appendChild(av);
      row.appendChild(body);
      chatList.appendChild(row);
    });
    if (chatNearBottom) chatList.scrollTop = chatList.scrollHeight;
  }

  $('chatForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    var input = $('chatInput');
    var content = input.value.trim();
    if (!content) return;
    input.value = '';
    var res = await apiPost('party_chat', { code: code, content: content });
    if (!res.ok) { toast(res.error || '发送失败'); input.value = content; return; }
    pollNow();
  });

  function pollNow() {
    clearTimeout(apiTimer);
    poll();
  }

  /* ---------------- 邀请 ---------------- */
  $('copyBtn').addEventListener('click', async function () {
    var url = location.origin + '/party.php?code=' + encodeURIComponent(code);
    try {
      await navigator.clipboard.writeText(url);
      toast('邀请链接已复制');
    } catch (e) {
      window.prompt('复制邀请链接', url);
    }
  });

  /* ---------------- 语音通话 ---------------- */
  var voiceBtn = $('voiceBtn');
  var muteBtn = $('muteBtn');
  var voiceState = $('voiceState');

  voiceBtn.addEventListener('click', function () {
    if (state.voice) { stopVoice(); } else { startVoice(); }
  });

  async function startVoice() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      toast('当前环境不支持麦克风');
      return;
    }
    try {
      localStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
    } catch (e) {
      toast('无法访问麦克风：' + (e.message || e.name));
      return;
    }
    state.voice = true;
    voiceBtn.textContent = '关闭语音';
    voiceBtn.classList.add('active');
    muteBtn.disabled = false;
    muteBtn.textContent = '静音';
    voiceState.textContent = state.members.length > 1 ? '语音已开启 · 正在连接' : '语音已开启 · 等待成员';
    state.members.forEach(function (m) {
      if (m.id !== me.id) createOffer(m.id);
    });
    renderMembers();
    toast('语音已开启');
  }

  function stopVoice() {
    state.voice = false;
    peers.forEach(function (pc) { try { pc.close(); } catch (e) {} });
    peers.clear();
    pendingIce.clear();
    if (localStream) {
      localStream.getTracks().forEach(function (t) { t.stop(); });
      localStream = null;
    }
    $('remoteAudios').innerHTML = '';
    voiceBtn.textContent = '🎙 开启语音';
    voiceBtn.classList.remove('active');
    muteBtn.disabled = true;
    voiceState.textContent = '语音未开启';
    renderMembers();
  }

  muteBtn.addEventListener('click', function () {
    if (!localStream) return;
    var track = localStream.getAudioTracks()[0];
    if (!track) return;
    track.enabled = !track.enabled;
    muteBtn.textContent = track.enabled ? '静音' : '取消静音';
    voiceState.textContent = track.enabled ? '语音已开启' : '麦克风已静音';
  });

  function ensurePeer(peerId) {
    if (peers.has(peerId)) return peers.get(peerId);
    var pc = new RTCPeerConnection({ iceServers: boot.ice || [] });
    peers.set(peerId, pc);
    if (localStream) {
      localStream.getTracks().forEach(function (track) { pc.addTrack(track, localStream); });
    }
    pc.onicecandidate = function (e) {
      if (e.candidate) sendSignal(peerId, { type: 'candidate', candidate: e.candidate });
    };
    pc.ontrack = function (e) {
      var stream = e.streams && e.streams[0] ? e.streams[0] : new MediaStream([e.track]);
      var audio = document.createElement('audio');
      audio.autoplay = true;
      audio.srcObject = stream;
      audio.dataset.peer = String(peerId);
      $('remoteAudios').appendChild(audio);
      renderMembers();
    };
    pc.onconnectionstatechange = function () {
      if (pc.connectionState === 'connected') {
        voiceState.textContent = '语音通话中';
      } else if (pc.connectionState === 'failed') {
        voiceState.textContent = '语音连接失败，可尝试配置 TURN';
      }
      renderMembers();
    };
    return pc;
  }

  async function createOffer(peerId) {
    var pc = ensurePeer(peerId);
    try {
      var offer = await pc.createOffer();
      await pc.setLocalDescription(offer);
      sendSignal(peerId, { type: 'offer', sdp: pc.localDescription });
    } catch (e) {
      toast('语音连接初始化失败');
    }
  }

  function sendSignal(peerId, payload) {
    apiPost('rtc_send', { code: code, to: peerId, payload: payload }).catch(function () {});
  }

  async function handleSignals(signals) {
    if (!signals.length || !state.voice) return;
    for (var i = 0; i < signals.length; i++) {
      var s = signals[i];
      var payload = s.payload || {};
      if (!payload.type) continue;
      try {
        if (payload.type === 'offer') {
          var pc = ensurePeer(s.from);
          if (pc.signalingState === 'have-local-offer') {
            if (me.id < s.from) {
              await pc.setLocalDescription({ type: 'rollback' });
            } else {
              continue;
            }
          }
          await pc.setRemoteDescription(payload.sdp);
          var answer = await pc.createAnswer();
          await pc.setLocalDescription(answer);
          sendSignal(s.from, { type: 'answer', sdp: pc.localDescription });
          flushIce(s.from, pc);
        } else if (payload.type === 'answer') {
          var pc2 = peers.get(s.from);
          if (pc2) { await pc2.setRemoteDescription(payload.sdp); flushIce(s.from, pc2); }
        } else if (payload.type === 'candidate') {
          var pc3 = ensurePeer(s.from);
          if (pc3.remoteDescription) {
            await pc3.addIceCandidate(payload.candidate);
          } else {
            var arr = pendingIce.get(s.from) || [];
            arr.push(payload.candidate);
            pendingIce.set(s.from, arr);
          }
        }
      } catch (e) {
        // 信令可能因连接重建而失效，忽略单条错误
      }
    }
  }

  function flushIce(peerId, pc) {
    var arr = pendingIce.get(peerId) || [];
    pendingIce.delete(peerId);
    arr.forEach(function (c) {
      pc.addIceCandidate(c).catch(function () {});
    });
  }

  function maybeCallNewMembers() {
    if (!state.voice) return;
    state.members.forEach(function (m) {
      if (m.id === me.id || peers.has(m.id)) return;
      if (me.id < m.id) createOffer(m.id);
    });
  }

  /* ---------------- 启动 ---------------- */
  if (!boot.movie || !boot.movie.video_url) {
    toast('该影视暂未配置播放地址');
  } else if (/\.m3u8(\?|$)/i.test(boot.movie.video_url) && window.Hls && window.Hls.isSupported()) {
    player.removeAttribute('src');
    player.load();
    var hls = new window.Hls();
    hls.loadSource(boot.movie.video_url);
    hls.attachMedia(player);
  }
  $('movieTitle').textContent = (boot.movie && boot.movie.title) || '一起看';
  if (boot.movie) {
    $('movieMeta').textContent = [boot.movie.year, boot.movie.category, boot.movie.duration].filter(Boolean).join(' · ');
  }
  poll();

  window.addEventListener('beforeunload', function () {
    if (state.voice) stopVoice();
  });
})();
