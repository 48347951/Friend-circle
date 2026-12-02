(function () {
  'use strict';

  var boot = window.APP_BOOT || {};
  var S = {
    user: boot.user || null,
    csrf: boot.csrf || '',
    movies: [],
    hero: null,
    posts: [],
    postTab: 'hot',
    conversations: [],
    activeConv: null,
    msgLast: 0,
    msgTimer: null,
    composerFiles: []
  };

  var $ = function (id) { return document.getElementById(id); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var EMOJIS = ['😂','🤣','😭','😍','🥰','😎','🤔','😅','🙄','😴','🤯','😡','👍','❤️','🔥','🎉','🍉','🌹','💔','✨','🙏','💪','👀','🐶','🤡','💩','🥺','😘','🤝','👏','🎬','🍿','☕','🌙','⭐','💯'];
  var AVATAR_COLORS = ['av-blue','av-pink','av-green','av-orange','av-purple'];

  /* ---------------- 基础工具 ---------------- */
  function h(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) node.className = cls;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function apiGet(action, params) {
    var q = new URLSearchParams(Object.assign({ action: action }, params || {}));
    return fetch('/api.php?' + q.toString(), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  function apiPost(action, data) {
    return fetch('/api.php?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': S.csrf },
      body: JSON.stringify(data || {})
    }).then(function (r) { return r.json(); });
  }

  function apiForm(action, formData) {
    return fetch('/api.php?action=' + encodeURIComponent(action), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': S.csrf },
      body: formData
    }).then(function (r) { return r.json(); });
  }

  function toast(message) {
    var el = document.createElement('div');
    el.className = 'xy-toast';
    el.textContent = message;
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('show'); });
    setTimeout(function () {
      el.classList.remove('show');
      setTimeout(function () { el.remove(); }, 300);
    }, 2400);
  }

  function parseServer(s) {
    if (!s) return null;
    var d = new Date(String(s).replace(' ', 'T') + '+08:00');
    return isNaN(d.getTime()) ? null : d;
  }
  function timeAgo(s) {
    var d = parseServer(s);
    if (!d) return s || '';
    var diff = Math.floor((Date.now() - d.getTime()) / 1000);
    if (diff < 60) return '刚刚';
    if (diff < 3600) return Math.floor(diff / 60) + ' 分钟前';
    if (diff < 86400) return Math.floor(diff / 3600) + ' 小时前';
    if (diff < 86400 * 7) return Math.floor(diff / 86400) + ' 天前';
    return (d.getMonth() + 1) + '-' + d.getDate();
  }
  function clock(s) {
    var d = parseServer(s);
    if (!d) return '';
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }
  function initial(name) { return (name || '?').trim().slice(0, 1).toUpperCase(); }
  function avatarClass(id) { return AVATAR_COLORS[Math.abs(Number(id) || 0) % AVATAR_COLORS.length]; }

  function avatarNode(user, cls) {
    var node = document.createElement('div');
    node.className = (cls || 'avatar') + ' ' + avatarClass(user.id);
    if (user.avatar) {
      var img = document.createElement('img');
      img.src = user.avatar;
      img.alt = '';
      img.style.width = '100%';
      img.style.height = '100%';
      img.style.objectFit = 'cover';
      img.style.borderRadius = '50%';
      node.appendChild(img);
    } else {
      node.textContent = initial(user.nickname);
    }
    return node;
  }

  /* ---------------- 弹窗 ---------------- */
  var modal = null;
  function closeModal() {
    if (!modal) return;
    modal.mask.classList.remove('open');
    var m = modal;
    modal = null;
    document.body.classList.remove('xy-lock');
    setTimeout(function () { m.mask.remove(); }, 220);
  }
  function openModal(opts) {
    closeModal();
    var mask = h('div', 'xy-mask');
    var box = h('div', 'xy-modal' + (opts.wide ? ' wide' : ''));
    var head = h('div', 'xy-modal-head');
    head.appendChild(h('h3', '', opts.title || ''));
    var close = h('button', 'xy-close', '×');
    close.type = 'button';
    close.addEventListener('click', closeModal);
    head.appendChild(close);
    var body = h('div', 'xy-modal-body');
    if (typeof opts.body === 'string') body.innerHTML = opts.body;
    else if (opts.body) body.appendChild(opts.body);
    box.appendChild(head);
    box.appendChild(body);
    if (opts.footer) {
      var foot = h('div', 'xy-modal-foot');
      foot.appendChild(opts.footer);
      box.appendChild(foot);
    }
    mask.appendChild(box);
    mask.addEventListener('click', function (e) { if (e.target === mask) closeModal(); });
    document.body.appendChild(mask);
    requestAnimationFrame(function () { mask.classList.add('open'); document.body.classList.add('xy-lock'); });
    modal = { mask: mask, box: box, body: body };
    return modal;
  }
  /* ---------------- 灯箱（图片/视频查看） ---------------- */
  var lightbox = null;
  function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.remove('show');
    var lb = lightbox; lightbox = null;
    document.body.style.overflow = '';
    setTimeout(function () { lb.remove(); }, 240);
  }
  function openLightbox(media, idx) {
    if (!media || !media.length) return;
    var list = media.filter(function (m) { return m && (m.type === 'image' || m.type === 'video'); });
    if (!list.length) return;
    closeLightbox();
    var i = Math.max(0, Math.min(list.length - 1, idx || 0));
    var mask = h('div', 'xy-lightbox');
    mask.innerHTML =
      '<button class="lb-close" type="button" aria-label="关闭">×</button>' +
      '<button class="lb-nav lb-prev" type="button" aria-label="上一个">‹</button>' +
      '<button class="lb-nav lb-next" type="button" aria-label="下一个">›</button>' +
      '<div class="lb-stage"></div>' +
      '<div class="lb-cap"></div>';
    function show() {
      var st = mask.querySelector('.lb-stage');
      st.innerHTML = '';
      var m = list[i];
      if (m.type === 'image') {
        st.innerHTML = '<img src="' + m.path + '" alt="">';
      } else {
        st.innerHTML = '<video src="' + m.path + '" controls autoplay playsinline></video>';
      }
      mask.querySelector('.lb-cap').textContent = (i + 1) + ' / ' + list.length;
      mask.querySelector('.lb-prev').style.display = list.length > 1 ? 'grid' : 'none';
      mask.querySelector('.lb-next').style.display = list.length > 1 ? 'grid' : 'none';
    }
    mask.querySelector('.lb-close').addEventListener('click', closeLightbox);
    mask.querySelector('.lb-prev').addEventListener('click', function () { i = (i - 1 + list.length) % list.length; show(); });
    mask.querySelector('.lb-next').addEventListener('click', function () { i = (i + 1) % list.length; show(); });
    mask.addEventListener('click', function (e) { if (e.target === mask) closeLightbox(); });
    document.body.appendChild(mask);
    lightbox = mask;
    document.body.style.overflow = 'hidden';
    show();
    requestAnimationFrame(function () { mask.classList.add('show'); });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { closeLightbox(); closeModal(); }
    if (lightbox) {
      if (e.key === 'ArrowLeft') { var p = lightbox.querySelector('.lb-prev'); if (p) p.click(); }
      else if (e.key === 'ArrowRight') { var n = lightbox.querySelector('.lb-next'); if (n) n.click(); }
    }
  });

  /* ---------------- 认证 ---------------- */
  function openAuth(mode) {
    if (S.user) { showPage('me'); return; }
    var body = h('div');
    body.innerHTML =
      '<div class="xy-auth-tabs">' +
        '<button type="button" data-auth="login" class="active">登录</button>' +
        '<button type="button" data-auth="register">注册</button>' +
      '</div>' +
      '<div class="xy-auth-note" id="authNote" hidden></div>' +
      '<form id="loginForm">' +
        '<label class="xy-field">邮箱<input type="email" name="email" required placeholder="you@example.com"></label>' +
        '<label class="xy-field">密码<input type="password" name="password" required placeholder="请输入密码"></label>' +
        '<button class="xy-btn primary block" type="submit">登录</button>' +
        '<div class="xy-auth-foot">还没有账号？<a data-switch="register">立即注册</a></div>' +
      '</form>' +
      '<form id="registerForm" hidden>' +
        '<label class="xy-field">昵称<input name="nickname" maxlength="20" placeholder="怎么称呼你"></label>' +
        '<label class="xy-field">邮箱<input type="email" name="email" required placeholder="you@example.com"></label>' +
        '<label class="xy-field">验证码<div class="xy-code-row"><input name="code" maxlength="6" required placeholder="6 位验证码"><button type="button" id="sendCodeBtn">获取验证码</button></div></label>' +
        '<label class="xy-field">密码<input type="password" name="password" required minlength="8" placeholder="至少 8 位"></label>' +
        '<button class="xy-btn primary block" type="submit">注册并登录</button>' +
        '<div class="xy-auth-foot">已有账号？<a data-switch="login">直接登录</a></div>' +
      '</form>';
    var bodyEl = body;
    var m = openModal({ title: '星屿社区', body: bodyEl });
    var loginForm = bodyEl.querySelector('#loginForm');
    var registerForm = bodyEl.querySelector('#registerForm');
    var note = bodyEl.querySelector('#authNote');
    var tabs = $$('.xy-auth-tabs button', bodyEl);

    function switchMode(next) {
      tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.auth === next); });
      loginForm.hidden = next !== 'login';
      registerForm.hidden = next !== 'register';
      note.hidden = true;
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        if (t.dataset.auth === 'register' && !boot.registrationOpen) {
          toast('当前未开放注册');
          return;
        }
        switchMode(t.dataset.auth);
      });
    });
    $$('[data-switch]', bodyEl).forEach(function (a) {
      a.addEventListener('click', function () {
        if (a.dataset.switch === 'register' && !boot.registrationOpen) {
          toast('当前未开放注册');
          return;
        }
        switchMode(a.dataset.switch);
      });
    });
    if (mode === 'register') switchMode('register');

    var cooldown = 0;
    var sendBtn = bodyEl.querySelector('#sendCodeBtn');
    sendBtn.addEventListener('click', async function () {
      if (sendBtn.disabled) return;
      var email = registerForm.querySelector('[name=email]').value.trim();
      if (!email) { toast('请先填写邮箱'); return; }
      sendBtn.disabled = true;
      sendBtn.textContent = '发送中…';
      try {
        var res = await apiPost('send_code', { email: email, purpose: 'register' });
        if (!res.ok) throw new Error(res.error || '发送失败');
        note.hidden = false;
        if (res.debug_code) {
          note.textContent = '开发模式验证码：' + res.debug_code + '（已自动填入）';
          registerForm.querySelector('[name=code]').value = res.debug_code;
          toast('验证码已生成');
        } else {
          note.textContent = '验证码已发送，请查收邮箱';
          toast('验证码已发送');
        }
        cooldown = 60;
        var timer = setInterval(function () {
          cooldown--;
          sendBtn.textContent = cooldown + ' 秒后重发';
          if (cooldown <= 0) {
            clearInterval(timer);
            sendBtn.disabled = false;
            sendBtn.textContent = '获取验证码';
          }
        }, 1000);
      } catch (ex) {
        toast(ex.message);
        sendBtn.disabled = false;
        sendBtn.textContent = '获取验证码';
      }
    });

    loginForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var btn = loginForm.querySelector('button[type=submit]');
      btn.disabled = true;
      btn.textContent = '登录中…';
      try {
        var res = await apiPost('login', {
          email: loginForm.querySelector('[name=email]').value.trim(),
          password: loginForm.querySelector('[name=password]').value
        });
        if (!res.ok) throw new Error(res.error || '登录失败');
        location.reload();
      } catch (ex) {
        toast(ex.message);
        btn.disabled = false;
        btn.textContent = '登录';
      }
    });

    registerForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      var btn = registerForm.querySelector('button[type=submit]');
      btn.disabled = true;
      btn.textContent = '注册中…';
      try {
        var res = await apiPost('register', {
          nickname: registerForm.querySelector('[name=nickname]').value.trim(),
          email: registerForm.querySelector('[name=email]').value.trim(),
          code: registerForm.querySelector('[name=code]').value.trim(),
          password: registerForm.querySelector('[name=password]').value
        });
        if (!res.ok) throw new Error(res.error || '注册失败');
        location.reload();
      } catch (ex) {
        toast(ex.message);
        btn.disabled = false;
        btn.textContent = '注册并登录';
      }
    });
    return m;
  }

  function logout() {
    apiPost('logout', {}).finally(function () { location.href = '/'; });
  }

  function renderAuthCard() {
    var card = document.querySelector('.login-card');
    if (!card) return;
    if (!S.user) {
      var btn = card.querySelector('.login-btn');
      if (btn) btn.addEventListener('click', function () { openAuth('login'); });
      return;
    }
    card.classList.add('user-card');
    card.innerHTML = '';
    var top = h('div', 'uc-top');
    var av = h('div', 'uc-avatar');
    if (S.user.avatar) {
      var img = document.createElement('img');
      img.src = S.user.avatar;
      img.alt = '';
      av.appendChild(img);
    } else {
      av.textContent = initial(S.user.nickname);
    }
    var meta = h('div', 'uc-meta');
    meta.appendChild(h('b', '', S.user.nickname));
    meta.appendChild(h('span', '', S.user.email));
    top.appendChild(av);
    top.appendChild(meta);
    var actions = h('div', 'uc-actions');
    var mine = h('button', '', '个人中心');
    mine.type = 'button';
    mine.addEventListener('click', function () { showPage('me'); });
    var out = h('button', '', '退出');
    out.type = 'button';
    out.addEventListener('click', logout);
    actions.appendChild(mine);
    if (S.user.role === 'admin') {
      var admin = h('a', '', '后台');
      admin.href = '/admin.php';
      actions.appendChild(admin);
    }
    actions.appendChild(out);
    card.appendChild(top);
    card.appendChild(actions);
  }

  /* ---------------- 影视 ---------------- */
  async function loadMovies(category) {
    try {
      var res = await apiGet('movies', { per: 24, category: category || '' });
      if (!res.ok || !res.movies || !res.movies.length) return;
      S.movies = res.movies;
      renderMovieGrids();
      updateHero();
    } catch (e) {}
  }

  function posterNode(movie, index) {
    var poster = h('div', 'poster ' + (movie.tone || 'p1'));
    if (movie.cover) {
      poster.style.backgroundImage = 'url("' + movie.cover.replace(/"/g, '%22') + '")';
      poster.style.backgroundSize = 'cover';
      poster.style.backgroundPosition = 'center';
    }
    var badge = h('span', 'poster-badge', index === 0 ? '今日推荐' : (index < 3 ? '热播' : '精选'));
    var rate = h('span', 'poster-rate', movie.rating ? Number(movie.rating).toFixed(1) : '');
    var play = h('span', 'poster-play');
    play.innerHTML = '<svg><use href="#i-play"/></svg>';
    poster.appendChild(badge);
    if (movie.rating) poster.appendChild(rate);
    poster.appendChild(play);
    return poster;
  }

  function movieCard(movie, index) {
    var card = h('article', 'film-card');
    card.dataset.id = movie.id;
    card.appendChild(posterNode(movie, index));
    card.appendChild(h('h4', '', movie.title));
    card.appendChild(h('p', '', [movie.year, movie.category, movie.duration].filter(Boolean).join(' · ')));
    card.addEventListener('click', function () { openMovie(movie.id); });
    return card;
  }

  function renderMovieGrids() {
    var grids = $$('#page-home .film-grid');
    if (!grids.length) return;
    grids[0].innerHTML = '';
    if (grids[1]) grids[1].innerHTML = '';
    if (!S.movies.length) {
      grids[0].innerHTML = '<div class="dm-empty" style="grid-column:1/-1">暂无影视内容，前往后台「采集接口」拉取资源</div>';
      if (grids[1]) { var s0 = grids[1].closest('.film-section'); if (s0) s0.style.display = 'none'; }
      return;
    }
    S.movies.slice(0, 6).forEach(function (m, i) { grids[0].appendChild(movieCard(m, i)); });
    if (grids[1]) {
      S.movies.slice(6, 12).forEach(function (m, i) { grids[1].appendChild(movieCard(m, i + 6)); });
      var section = grids[1].closest('.film-section');
      if (section) section.style.display = S.movies.length > 6 ? '' : 'none';
    }
  }

  function updateHero() {
    var hero = document.querySelector('#page-home .film-hero');
    var movie = S.movies[0];
    if (!movie) {
      S.hero = null;
      if (hero) {
        var t = hero.querySelector('h2'); if (t) t.textContent = '欢迎来到星屿社区';
        var d = hero.querySelector('p'); if (d) d.textContent = '还没有影视内容，前往后台「采集接口」一键拉取海量资源，开启一起看。';
        var sc = hero.querySelector('.film-score'); if (sc) sc.textContent = '';
        var meta = hero.querySelector('.film-meta'); if (meta) meta.textContent = '影视 · 一起看';
      }
      return;
    }
    S.hero = movie;
    if (!hero) return;
    var title = hero.querySelector('h2');
    var meta = hero.querySelector('.film-meta');
    var desc = hero.querySelector('p');
    var score = hero.querySelector('.film-score');
    var play = hero.querySelector('.film-play');
    var detail = hero.querySelector('.film-detail');
    if (title) title.textContent = movie.title;
    if (meta) meta.textContent = [movie.year, movie.category, movie.region].filter(Boolean).join(' · ');
    if (desc) desc.textContent = movie.description || '';
    if (score) score.textContent = movie.rating ? Number(movie.rating).toFixed(1) : '';
    if (play && !play.dataset.heroBound) {
      play.dataset.heroBound = '1';
      play.addEventListener('click', function () { if (S.hero) openMovie(S.hero.id); });
    }
    if (detail && !detail.dataset.heroBound) {
      detail.dataset.heroBound = '1';
      detail.addEventListener('click', function () { if (S.hero) openMovie(S.hero.id); });
    }
  }

  function attachVideo(video, url) {
    if (/\.m3u8(\?|$)/i.test(url) && window.Hls && window.Hls.isSupported()) {
      var hls = new window.Hls();
      hls.loadSource(url);
      hls.attachMedia(video);
    } else {
      video.src = url;
    }
  }

  function openMovie(id) {
    location.href = '/player.php?id=' + encodeURIComponent(id);
  }

  function bindFilmChips() {
    $$('.film-cats .chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        $$('.film-cats .chip').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        loadMovies(chip.textContent.trim() === '精选' ? '' : chip.textContent.trim());
      });
    });
  }

  /* ---------------- 动态 ---------------- */
  async function loadPosts(tab, userId) {
    try {
      var params = { per: 20 };
      if (tab && tab !== 'hot') params.tab = tab;
      else params.tab = 'hot';
      if (userId) params.user_id = userId;
      var res = await apiGet('posts', params);
      if (!res.ok) return;
      S.posts = res.posts || [];
      S.postTab = tab || 'hot';
      renderPosts();
    } catch (e) {}
  }

  function isEmojiOnly(text) {
    if (!text) return false;
    try {
      return /^[\p{Emoji_Presentation}\p{Extended_Pictographic}\s\u200d\ufe0f]+$/u.test(text);
    } catch (e) {
      return false;
    }
  }

  function renderPosts() {
    var feed = document.querySelector('.feed-col');
    if (!feed) return;
    $$('.post', feed).forEach(function (p) { p.remove(); });
    S.posts.forEach(function (post) { feed.appendChild(renderPost(post)); });
    if (!S.posts.length) {
      var empty = h('div', 'dm-empty', '还没有动态，来发布第一条吧');
      empty.classList.add('post');
      feed.appendChild(empty);
    }
    filterPosts();
  }

  function renderPost(post) {
    var art = h('article', 'post');
    art.dataset.cat = post.category;
    art.dataset.id = post.id;
    var head = h('div', 'post-head');
    head.appendChild(avatarNode(post.user, 'avatar'));
    var meta = h('div', 'post-meta');
    meta.appendChild(h('span', 'name', post.user.nickname));
    meta.appendChild(h('span', '', '·'));
    meta.appendChild(h('span', '', timeAgo(post.created_at)));
    if (post.privacy === 'private') meta.appendChild(h('span', '', '· 仅自己可见'));
    head.appendChild(meta);
    if (post.is_owner) {
      var del = h('button', 'post-del', '删除');
      del.type = 'button';
      del.addEventListener('click', async function () {
        if (!confirm('确定删除这条动态？')) return;
        var r = await apiPost('delete_post', { id: post.id });
        if (r.ok) { art.remove(); toast('已删除'); } else { toast(r.error || '删除失败'); }
      });
      head.appendChild(del);
    }
    art.appendChild(head);
    var bodyText = h('div', 'post-body' + (isEmojiOnly(post.content) ? ' emoji-only' : ''), post.content);
    if (post.content) art.appendChild(bodyText);
    if (post.media && post.media.length) {
      var mediaWrap = h('div', 'post-media');
      var images = post.media.filter(function (m) { return m.type === 'image'; });
      var videos = post.media.filter(function (m) { return m.type === 'video'; });
      if (images.length) {
        var grid = h('div', 'post-image-grid' + (images.length === 1 ? ' single' : ''));
        images.forEach(function (m) {
          var img = document.createElement('img');
          img.src = m.path;
          img.alt = '动态图片';
          img.loading = 'lazy';
          img.addEventListener('click', function (e) {
            e.stopPropagation();
            openLightbox(post.media, post.media.indexOf(m));
          });
          grid.appendChild(img);
        });
        mediaWrap.appendChild(grid);
      }
      videos.forEach(function (m) {
        var video = document.createElement('video');
        video.className = 'post-video';
        video.controls = true;
        video.preload = 'metadata';
        video.src = m.path;
        video.addEventListener('click', function (e) { e.stopPropagation(); });
        mediaWrap.appendChild(video);
      });
      art.appendChild(mediaWrap);
    }
    art.addEventListener('click', function (e) {
      if (e.target.closest('button') || e.target.closest('video') || e.target.closest('.post-image-grid')) return;
      location.href = '/post.php?id=' + post.id;
    });
    var acts = h('div', 'post-actions');
    var like = h('button', 'act like' + (post.liked ? ' liked' : ''));
    like.type = 'button';
    like.innerHTML = '<svg><use href="#i-like"/></svg><span class="cnt">' + post.likes + '</span>';
    like.addEventListener('click', async function () {
      if (!S.user) { openAuth('login'); return; }
      var r = await apiPost('like_post', { id: post.id });
      if (r.ok) {
        like.classList.toggle('liked', r.liked);
        like.querySelector('.cnt').textContent = r.likes;
      } else {
        toast(r.error || '操作失败');
      }
    });
    var comment = h('button', 'act');
    comment.type = 'button';
    comment.innerHTML = '<svg><use href="#i-comment"/></svg><span>' + post.comments + '</span>';
    comment.addEventListener('click', function (e) { e.stopPropagation(); location.href = '/post.php?id=' + post.id; });
    var share = h('button', 'act');
    share.type = 'button';
    share.innerHTML = '<svg><use href="#i-share"/></svg><span>分享</span>';
    share.addEventListener('click', function () {
      var url = location.origin + '/post.php?id=' + post.id;
      if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function () { toast('链接已复制'); }).catch(function () { toast(url); });
      } else {
        toast(url);
      }
    });
    acts.appendChild(like);
    acts.appendChild(comment);
    acts.appendChild(share);
    art.appendChild(acts);
    return art;
  }

  function filterPosts() {
    var q = ($('searchInput') && $('searchInput').value || '').trim().toLowerCase();
    $$('.feed-col > .post').forEach(function (post) {
      if (!post.dataset.id) return;
      var match = !q || post.textContent.toLowerCase().indexOf(q) > -1;
      post.style.display = match ? '' : 'none';
    });
  }

  async function openComments(post) {
    var body = h('div');
    var list = h('div');
    var form = h('form');
    form.className = 'xy-field';
    form.style.marginTop = '12px';
    form.innerHTML = '<textarea name="content" rows="2" maxlength="500" placeholder="说点什么…"></textarea><div style="display:flex;justify-content:flex-end;margin-top:8px"><button class="xy-btn primary" type="submit">发表评论</button></div>';
    body.appendChild(list);
    body.appendChild(form);
    openModal({ title: '评论 · ' + post.comments, body: body });

    async function refresh() {
      var res = await apiGet('comments', { post_id: post.id });
      list.innerHTML = '';
      if (!res.ok || !res.comments.length) {
        list.appendChild(h('div', 'comment-empty', '还没有评论，来抢沙发'));
        return;
      }
      res.comments.forEach(function (c) {
        var row = h('div', 'comment-item');
        row.appendChild(avatarNode(c.user, 'avatar'));
        var main = h('div');
        main.appendChild(h('b', '', c.user.nickname));
        main.appendChild(h('p', '', c.content));
        row.appendChild(main);
        list.appendChild(row);
      });
    }
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (!S.user) { openAuth('login'); return; }
      var ta = form.querySelector('textarea');
      var content = ta.value.trim();
      if (!content) return;
      var r = await apiPost('add_comment', { post_id: post.id, content: content });
      if (!r.ok) { toast(r.error || '评论失败'); return; }
      ta.value = '';
      await refresh();
      post.comments += 1;
      var btn = document.querySelector('.post[data-id="' + post.id + '"] .act:nth-child(2) span');
      if (btn) btn.textContent = post.comments;
      toast('评论已发布');
    });
    refresh();
  }

  /* ---------------- 发布页 ---------------- */
  function initComposer() {
    var page = $('page-publish');
    if (!page) return;
    var card = page.querySelector('.compose-card');
    var input = page.querySelector('.compose-input');
    var count = page.querySelector('.compose-count');
    var publishBtn = page.querySelector('.primary-btn');
    var media = page.querySelector('.compose-media');
    var tools = page.querySelector('.compose-tools');
    var foot = page.querySelector('.compose-foot');
    if (!card || !input || !publishBtn) return;

    var fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/*,video/*';
    fileInput.multiple = true;
    fileInput.hidden = true;
    card.appendChild(fileInput);

    var previews = h('div', 'compose-previews');
    media.parentNode.insertBefore(previews, media);

    var emojiPanel = h('div', 'emoji-panel');
    var emojiHead = h('div', 'head');
    emojiHead.appendChild(h('b', '', '抖音同款表情'));
    var emojiGrid = h('div', 'emoji-grid');
    EMOJIS.forEach(function (emoji) {
      var btn = h('button', '', emoji);
      btn.type = 'button';
      btn.addEventListener('click', function () {
        var start = input.selectionStart || input.value.length;
        var end = input.selectionEnd || input.value.length;
        input.value = input.value.slice(0, start) + emoji + input.value.slice(end);
        input.selectionStart = input.selectionEnd = start + emoji.length;
        input.focus();
        updateCount();
      });
      emojiGrid.appendChild(btn);
    });
    emojiHead.appendChild(h('button', 'xy-close', '×')).addEventListener('click', function () { emojiPanel.classList.remove('open'); });
    emojiPanel.appendChild(emojiHead);
    emojiPanel.appendChild(emojiGrid);
    card.insertBefore(emojiPanel, foot);

    var categorySelect = document.createElement('select');
    categorySelect.style.cssText = 'height:34px;border:1px solid var(--card-border);border-radius:9px;background:var(--card);color:var(--text);padding:0 8px;font-size:12px';
    ['社区动态', '活动专区', '账号讨论区', '功能讨论区', '反诈讨论区'].forEach(function (c) {
      var o = document.createElement('option');
      o.value = c;
      o.textContent = c;
      categorySelect.appendChild(o);
    });
    var privacySelect = document.createElement('select');
    privacySelect.style.cssText = categorySelect.style.cssText;
    [['public', '公开'], ['private', '仅自己']].forEach(function (p) {
      var o = document.createElement('option');
      o.value = p[0];
      o.textContent = p[1];
      privacySelect.appendChild(o);
    });
    var syncLine = foot.querySelector('.sync-line');
    if (syncLine) {
      foot.insertBefore(categorySelect, syncLine);
      foot.insertBefore(privacySelect, syncLine);
    } else {
      foot.insertBefore(categorySelect, publishBtn);
      foot.insertBefore(privacySelect, publishBtn);
    }

    function updateCount() {
      if (count) count.textContent = input.value.length + '/500';
    }
    input.addEventListener('input', updateCount);
    updateCount();

    function renderFiles() {
      previews.innerHTML = '';
      S.composerFiles.forEach(function (file, index) {
        var pv = h('div', 'pv');
        var url = URL.createObjectURL(file);
        if (file.type.indexOf('video/') === 0) {
          var v = document.createElement('video');
          v.src = url;
          v.muted = true;
          pv.appendChild(v);
        } else {
          var img = document.createElement('img');
          img.src = url;
          pv.appendChild(img);
        }
        var rm = h('button', '', '×');
        rm.type = 'button';
        rm.addEventListener('click', function () {
          S.composerFiles.splice(index, 1);
          renderFiles();
        });
        pv.appendChild(rm);
        previews.appendChild(pv);
      });
      $$('.upload-tile', page).forEach(function (t) { t.classList.toggle('selected', S.composerFiles.length > 0); });
    }

    $$('.upload-tile', page).forEach(function (tile) {
      tile.addEventListener('click', function () { fileInput.click(); });
    });
    fileInput.addEventListener('change', function () {
      var files = Array.prototype.slice.call(fileInput.files || []);
      files.forEach(function (f) {
        if (S.composerFiles.length >= 9) return;
        if (f.type.indexOf('image/') !== 0 && f.type.indexOf('video/') !== 0) return;
        S.composerFiles.push(f);
      });
      fileInput.value = '';
      renderFiles();
    });

    var emojiTool = tools ? tools.querySelector('svg') : null;
    if (emojiTool) emojiTool.addEventListener('click', function () { emojiPanel.classList.toggle('open'); });
    var imageTool = tools ? tools.querySelectorAll('svg')[1] : null;
    if (imageTool) imageTool.addEventListener('click', function () { fileInput.click(); });

    publishBtn.addEventListener('click', async function () {
      if (!S.user) { openAuth('login'); return; }
      var content = input.value.trim();
      if (!content && !S.composerFiles.length) { toast('写点内容或选择图片/视频'); return; }
      publishBtn.disabled = true;
      publishBtn.textContent = '发布中…';
      try {
        var fd = new FormData();
        fd.append('content', content);
        fd.append('category', categorySelect.value);
        fd.append('privacy', privacySelect.value);
        S.composerFiles.forEach(function (f) { fd.append('files[]', f); });
        var res = await apiForm('create_post', fd);
        if (!res.ok) throw new Error(res.error || '发布失败');
        input.value = '';
        S.composerFiles = [];
        renderFiles();
        updateCount();
        toast('发布成功');
        await loadPosts('all');
        showPage('plaza');
      } catch (ex) {
        toast(ex.message);
      } finally {
        publishBtn.disabled = false;
        publishBtn.textContent = '发布';
      }
    });

    updateCount();
  }

  /* ---------------- 私信 ---------------- */
  async function loadConversations() {
    var page = $('page-messages');
    if (!page) return;
    if (!S.user) {
      page.innerHTML = '<div class="dm-wrap"><div class="dm-empty" style="grid-column:1/-1">登录后查看私信<br><button class="xy-btn primary" type="button" id="dmLogin">去登录</button></div></div>';
      var b = $('dmLogin');
      if (b) b.addEventListener('click', function () { openAuth('login'); });
      return;
    }
    var res = await apiGet('conversations');
    if (!res.ok) { toast(res.error || '加载失败'); return; }
    S.conversations = res.conversations || [];
    renderConversations();
  }

  function renderConversations() {
    var page = $('page-messages');
    if (!page) return;
    page.innerHTML = '';
    var wrap = h('div', 'dm-wrap');
    wrap.id = 'dmWrap';
    var list = h('div', 'dm-list');
    var head = h('div', 'dm-list-head');
    head.appendChild(h('h3', '', '私信'));
    var newBtn = h('button', 'dm-new', '发起私信');
    newBtn.type = 'button';
    newBtn.addEventListener('click', openUserSearch);
    head.appendChild(newBtn);
    list.appendChild(head);
    if (!S.conversations.length) {
      list.appendChild(h('div', 'dm-empty', '还没有私信<br>点击右上角发起聊天'));
    } else {
      S.conversations.forEach(function (c) {
        var item = h('div', 'dm-item' + (S.activeConv && S.activeConv.id === c.id ? ' active' : ''));
        item.dataset.cid = c.id;
        var av = h('div', 'dm-avatar');
        if (c.user.avatar) {
          var img = document.createElement('img');
          img.src = c.user.avatar;
          av.appendChild(img);
        } else {
          av.textContent = initial(c.user.nickname);
        }
        var main = h('div', 'dm-main');
        var top = h('div', 'top');
        top.appendChild(h('b', '', c.user.nickname));
        top.appendChild(h('time', '', c.last_at ? clock(c.last_at) : ''));
        main.appendChild(top);
        main.appendChild(h('p', '', c.last_content || '还没有消息'));
        item.appendChild(av);
        item.appendChild(main);
        if (c.unread) item.appendChild(h('span', 'dm-unread', c.unread > 99 ? '99+' : String(c.unread)));
        item.addEventListener('click', function () { openConversation(c.id, c.user); });
        list.appendChild(item);
      });
    }
    var thread = h('div', 'dm-thread');
    thread.id = 'dmThread';
    wrap.appendChild(list);
    wrap.appendChild(thread);
    page.appendChild(wrap);
    if (S.activeConv) openConversation(S.activeConv.id, S.activeConv.user, true);
  }

  async function openConversation(cid, user, silent) {
    S.msgLast = 0;
    S.activeConv = { id: cid, user: user };
    var wrap = $('dmWrap');
    var thread = $('dmThread');
    if (!wrap || !thread) return;
    if (!silent) wrap.classList.add('thread-open');
    thread.innerHTML = '';
    var head = h('div', 'dm-thread-head');
    var back = h('button', 'dm-back', '‹');
    back.type = 'button';
    back.addEventListener('click', function () {
      wrap.classList.remove('thread-open');
      stopDmPoll();
      loadConversations();
    });
    head.appendChild(back);
    head.appendChild(h('b', '', user.nickname));
    var allow = h('span', '', Number(user.allow_dm) === 1 ? '可私信' : '对方已关闭私信');
    head.appendChild(allow);
    var msgs = h('div', 'dm-messages');
    msgs.id = 'dmMessages';
    var form = h('form', 'dm-form');
    form.innerHTML = '<input maxlength="1000" placeholder="发消息…" autocomplete="off"><button type="submit">发送</button>';
    thread.appendChild(head);
    thread.appendChild(msgs);
    thread.appendChild(form);

    var input = form.querySelector('input');
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      var content = input.value.trim();
      if (!content) return;
      input.value = '';
      var r = await apiPost('send_message', { conversation_id: cid, content: content });
      if (!r.ok) { toast(r.error || '发送失败'); input.value = content; return; }
      await fetchNewMessages(false);
      loadConversationsPreview();
    });

    await fetchNewMessages(true);
    startDmPoll();
  }

  async function fetchNewMessages(initial) {
    if (!S.activeConv) return;
    var res = await apiGet('messages', { conversation_id: S.activeConv.id, after_id: S.msgLast || 0 });
    if (!res.ok) { toast(res.error || '加载失败'); return; }
    var box = $('dmMessages');
    if (!box) return;
    if (initial) box.innerHTML = '';
    (res.messages || []).forEach(function (msg) {
      var row = h('div', 'dm-msg' + (msg.mine ? ' mine' : ''));
      row.appendChild(avatarNode(msg.user, 'dm-avatar'));
      var wrap = h('div');
      var bubble = h('div', 'bubble');
      if (msg.type === 'image') {
        var img = document.createElement('img');
        img.src = msg.content;
        img.style.maxWidth = '220px';
        img.style.borderRadius = '8px';
        bubble.appendChild(img);
      } else {
        bubble.textContent = msg.content;
      }
      wrap.appendChild(bubble);
      wrap.appendChild(h('time', '', clock(msg.created_at)));
      row.appendChild(wrap);
      box.appendChild(row);
      S.msgLast = Math.max(S.msgLast || 0, msg.id);
    });
    box.scrollTop = box.scrollHeight;
    if (!initial) loadConversationsPreview();
  }

  function loadConversationsPreview() {
    if (!S.activeConv) return;
    apiGet('conversations').then(function (res) {
      if (!res.ok) return;
      S.conversations = res.conversations || [];
      var c = S.conversations.filter(function (x) { return x.id === S.activeConv.id; })[0];
      if (!c) return;
      var item = document.querySelector('.dm-item[data-cid="' + c.id + '"]');
      if (!item) return;
      var p = item.querySelector('.dm-main p');
      var t = item.querySelector('time');
      if (p) p.textContent = c.last_content || '还没有消息';
      if (t && c.last_at) t.textContent = clock(c.last_at);
      var unread = item.querySelector('.dm-unread');
      if (unread) unread.remove();
    });
  }

  function startDmPoll() {
    stopDmPoll();
    S.msgTimer = setInterval(function () {
      var page = $('page-messages');
      if (!page || !page.classList.contains('active') || !S.activeConv) return;
      fetchNewMessages(false);
    }, 2500);
  }
  function stopDmPoll() {
    if (S.msgTimer) { clearInterval(S.msgTimer); S.msgTimer = null; }
  }

  function openUserSearch() {
    var body = h('div');
    body.innerHTML = '<label class="xy-field">搜索用户<input id="dmSearch" placeholder="输入昵称或邮箱" autocomplete="off"></label><div id="dmResults"></div>';
    openModal({ title: '发起私信', body: body });
    var input = body.querySelector('#dmSearch');
    var results = body.querySelector('#dmResults');
    var timer = null;
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (!q) { results.innerHTML = ''; return; }
      timer = setTimeout(async function () {
        var res = await apiGet('search_users', { q: q });
        results.innerHTML = '';
        if (!res.ok || !res.users.length) {
          results.appendChild(h('div', 'comment-empty', '没有找到用户'));
          return;
        }
        res.users.forEach(function (u) {
          var row = h('div', 'dm-user-result');
          var av = h('div', 'dm-avatar');
          av.textContent = initial(u.nickname);
          var info = h('div');
          info.appendChild(h('b', '', u.nickname));
          info.appendChild(h('small', '', u.email + (Number(u.allow_dm) ? '' : ' · 已关闭私信')));
          row.appendChild(av);
          row.appendChild(info);
          row.addEventListener('click', async function () {
            var r = await apiPost('start_conversation', { user_id: u.id });
            if (!r.ok) { toast(r.error || '无法发起私信'); return; }
            closeModal();
            await loadConversations();
            openConversation(r.conversation_id, r.user);
          });
          results.appendChild(row);
        });
      }, 250);
    });
    setTimeout(function () { input.focus(); }, 200);
  }

  /* ---------------- 个人中心 ---------------- */
  async function loadProfile() {
    var page = $('page-me');
    if (!page) return;
    if (!S.user) {
      page.innerHTML = '<div class="profile-guest"><h3>登录你的星屿账号</h3><p>登录后可以发布动态、私信好友，并邀请一起看电影。</p><button class="xy-btn primary" type="button" id="profileLogin">邮箱登录 / 注册</button></div>';
      var b = $('profileLogin');
      if (b) b.addEventListener('click', function () { openAuth('login'); });
      return;
    }
    var res = await apiGet('me');
    if (!res.ok || !res.user) return;
    S.user = res.user;
    var stats = res.stats || { posts: 0, fans: 0, likes: 0 };
    page.innerHTML = '';
    var card = h('div', 'profile-card');
    var main = h('div', 'profile-main');
    var av = h('div', 'profile-avatar');
    if (S.user.avatar) {
      var img = document.createElement('img');
      img.src = S.user.avatar;
      img.style.width = '100%';
      img.style.height = '100%';
      img.style.objectFit = 'cover';
      img.style.borderRadius = '50%';
      av.appendChild(img);
    } else {
      av.textContent = initial(S.user.nickname);
    }
    var info = h('div');
    info.appendChild(h('h2', '', S.user.nickname));
    info.appendChild(h('p', '', 'ID: ' + S.user.id + ' · ' + (S.user.bio || '这个人还没有写简介')));
    var edit = h('button', 'ghost-btn', '编辑资料');
    edit.type = 'button';
    edit.addEventListener('click', openProfileEdit);
    main.appendChild(av);
    main.appendChild(info);
    main.appendChild(edit);
    card.appendChild(main);
    var statsRow = h('div', 'profile-stats');
    [['动态', stats.posts], ['获赞', stats.likes], ['粉丝', stats.fans]].forEach(function (item) {
      var d = h('div');
      d.appendChild(h('b', '', String(item[1])));
      d.appendChild(h('span', '', item[0]));
      statsRow.appendChild(d);
    });
    card.appendChild(statsRow);
    page.appendChild(card);

    var menu = h('div', 'menu-card');
    var menuRows = [
      ['我的动态', function () { loadPosts('all', S.user.id); showPage('plaza'); }],
      ['我的收藏', function () { toast('收藏功能即将上线'); }],
      ['浏览历史', function () { toast('浏览历史功能即将上线'); }],
    ];
    menuRows.forEach(function (row) {
      var btn = h('button', 'menu-row', row[0]);
      btn.type = 'button';
      btn.innerHTML = '<span class="menu-ico"><svg><use href="#i-folder"/></svg></span>' + row[0] + '<svg class="chev"><use href="#i-chevron"/></svg>';
      btn.addEventListener('click', row[1]);
      menu.appendChild(btn);
    });
    var privacyRow = h('div', 'profile-edit-row');
    var pInfo = h('div');
    pInfo.appendChild(document.createTextNode('允许陌生人私信'));
    pInfo.appendChild(h('small', '', '关闭后其他人将无法向你发起新私信'));
    var switchBtn = h('button', 'xy-switch' + (Number(S.user.allow_dm) === 1 ? ' on' : ''));
    switchBtn.type = 'button';
    switchBtn.setAttribute('aria-label', '允许陌生人私信');
    switchBtn.addEventListener('click', async function () {
      var next = switchBtn.classList.contains('on') ? 0 : 1;
      switchBtn.disabled = true;
      var r = await apiPost('update_profile', {
        nickname: S.user.nickname,
        bio: S.user.bio || '',
        allow_dm: next
      });
      switchBtn.disabled = false;
      if (!r.ok) { toast(r.error || '设置失败'); return; }
      S.user.allow_dm = next;
      switchBtn.classList.toggle('on', next === 1);
      toast(next ? '已允许陌生人私信' : '已关闭陌生人私信');
    });
    privacyRow.appendChild(pInfo);
    privacyRow.appendChild(switchBtn);
    menu.appendChild(privacyRow);
    page.appendChild(menu);

    var logoutBtn = h('button', 'logout-btn', '退出登录');
    logoutBtn.type = 'button';
    logoutBtn.addEventListener('click', logout);
    page.appendChild(logoutBtn);
  }

  function openProfileEdit() {
    var body = h('div');
    body.innerHTML =
      '<label class="xy-field">昵称<input id="pfNickname" maxlength="20" value="' + String(S.user.nickname).replace(/"/g, '&quot;') + '"></label>' +
      '<label class="xy-field">简介<textarea id="pfBio" rows="3" maxlength="200">' + String(S.user.bio || '').replace(/</g, '&lt;') + '</textarea></label>' +
      '<label class="xy-field">头像<input type="file" id="pfAvatar" accept="image/*"></label>';
    var foot = h('div');
    var save = h('button', 'xy-btn primary', '保存');
    save.type = 'button';
    foot.appendChild(save);
    openModal({ title: '编辑资料', body: body, footer: foot });
    save.addEventListener('click', async function () {
      save.disabled = true;
      save.textContent = '保存中…';
      try {
        var fd = new FormData();
        fd.append('nickname', body.querySelector('#pfNickname').value.trim());
        fd.append('bio', body.querySelector('#pfBio').value.trim());
        fd.append('allow_dm', String(Number(S.user.allow_dm)));
        var avatarFile = body.querySelector('#pfAvatar').files[0];
        if (avatarFile) fd.append('avatar', avatarFile);
        var res = await apiForm('update_profile', fd);
        if (!res.ok) throw new Error(res.error || '保存失败');
        toast('资料已更新');
        setTimeout(function () { location.reload(); }, 500);
      } catch (ex) {
        toast(ex.message);
        save.disabled = false;
        save.textContent = '保存';
      }
    });
  }

  /* ---------------- 页面钩子 ---------------- */
  function bindPublishEntry() {
    var bar = document.querySelector('.publish');
    if (bar) {
      bar.addEventListener('click', function () {
        if (!S.user) { openAuth('login'); return; }
        showPage('publish');
      });
    }
    var ph = document.querySelector('.publish-placeholder');
    if (ph) ph.textContent = S.user ? '分享你的此刻，支持图片、视频和表情' : '登录后加入频道即可发帖';
  }

  function wrapShowPage() {
    if (typeof window.showPage !== 'function') return;
    var original = window.showPage;
    window.showPage = function (name) {
      if (name === 'publish' && !S.user) { openAuth('login'); return; }
      original(name);
      if (name === 'messages') loadConversations();
      if (name === 'me') loadProfile();
      if (name !== 'messages') stopDmPoll();
    };
  }

  /* ---------------- 初始化 ---------------- */
  function init() {
    renderAuthCard();
    bindFilmChips();
    bindPublishEntry();
    initComposer();
    wrapShowPage();
    loadMovies('');
    loadPosts('hot');

    $$('#tabs .tab').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var f = tab.getAttribute('data-filter');
        loadPosts(f === 'hot' ? 'hot' : f);
      });
    });
    var search = $('searchInput');
    if (search) search.addEventListener('input', filterPosts);

    if (boot.openLogin && !S.user) {
      setTimeout(function () { openAuth('login'); }, 1600);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
