<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
        </section><!-- /.feed-col -->

        <?php $this->need('sidebar.php'); ?>
      </div><!-- /.columns -->

      <footer class="site-footer">
        <div>&copy; <?php echo date('Y'); ?> <?php $this->options->title(); ?> · Powered by <a href="https://typecho.org" target="_blank" rel="noopener">Typecho</a> · Theme QQChannel</div>
        <?php if ($this->options->footerText): ?>
        <div><?php echo $this->options->footerText; ?></div>
        <?php endif; ?>
      </footer>

    </div><!-- /.content -->
  </main>
</div><!-- /.app -->

<script>
(function () {
  // 移动端抽屉侧栏
  var menuBtn = document.getElementById('mobileMenuBtn');
  var sidebar = document.querySelector('.sidebar');
  var sidebarMask = document.getElementById('sidebarMask');
  var sidebarClose = document.getElementById('sidebarClose');
  function setDrawer(open) {
    if (!sidebar || !sidebarMask) return;
    sidebar.classList.toggle('is-open', open);
    sidebarMask.classList.toggle('show', open);
    document.body.classList.toggle('drawer-open', open);
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', function () { setDrawer(!sidebar.classList.contains('is-open')); });
  if (sidebarMask) sidebarMask.addEventListener('click', function () { setDrawer(false); });
  if (sidebarClose) sidebarClose.addEventListener('click', function () { setDrawer(false); });
  if (sidebar) sidebar.querySelectorAll('a').forEach(function (link) { link.addEventListener('click', function () { setDrawer(false); }); });
  window.addEventListener('resize', function () { if (window.innerWidth > 860) setDrawer(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setDrawer(false); });

  // 移动端搜索展开/收起
  var btn = document.getElementById('mobileSearchBtn');
  var box = document.getElementById('mobileSearch');
  if (btn && box) {
    btn.addEventListener('click', function () {
      box.classList.toggle('show');
      var input = box.querySelector('input');
      if (input && box.classList.contains('show')) input.focus();
    });
  }

  // 分享：复制当前页面链接
  var share = document.getElementById('shareBtn');
  if (share) {
    share.addEventListener('click', function () {
      var url = location.href;
      function done() {
        share.title = '链接已复制';
        setTimeout(function () { share.title = '复制本页链接'; }, 2000);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done).catch(done);
      } else {
        var t = document.createElement('textarea');
        t.value = url;
        document.body.appendChild(t);
        t.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(t);
        done();
      }
    });
  }
  // 朋友圈长文与评论展开
  document.querySelectorAll('.moment-text').forEach(function (text) {
    var toggle = document.querySelector('[data-text-toggle="' + text.id + '"]');
    if (!toggle) return;
    if (text.scrollHeight > text.clientHeight + 4) toggle.classList.add('show');
    toggle.addEventListener('click', function () {
      var collapsed = text.classList.toggle('is-collapsed');
      toggle.textContent = collapsed ? '全文' : '收起';
      toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    });
  });
  document.querySelectorAll('[data-comments-toggle]').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      var list = document.getElementById(toggle.getAttribute('data-comments-toggle'));
      var expanded = list.classList.toggle('is-expanded');
      toggle.textContent = expanded ? '收起评论' : '展开其余 ' + (Number(toggle.getAttribute('data-total')) - 3) + ' 条评论';
      toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
  });

  // 图片预览
  var lightbox = document.createElement('div');
  lightbox.className = 'qc-lightbox';
  lightbox.innerHTML = '<img alt="图片预览">';
  document.body.appendChild(lightbox);
  document.querySelectorAll('[data-lightbox]').forEach(function (button) {
    button.addEventListener('click', function () {
      lightbox.querySelector('img').src = button.getAttribute('data-lightbox');
      lightbox.classList.add('show');
      document.body.style.overflow = 'hidden';
    });
  });
  function closeLightbox() { lightbox.classList.remove('show'); document.body.style.overflow = ''; }
  lightbox.addEventListener('click', closeLightbox);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLightbox(); });

  // 富文本动态编辑器与图片 / 视频上传
  var feedForm = document.getElementById('feedForm');
  var feedMessage = document.getElementById('feedMessage');
  var editor = document.getElementById('feedEditor');
  var feedText = document.getElementById('feedText');
  var activeUploads = 0;
  var savedRange = null;
  function showFeedMessage(text) { if (feedMessage) feedMessage.textContent = text; }
  function syncEditor() { if (editor && feedText) feedText.value = editor.innerHTML; }
  function saveRange() {
    if (!editor || !window.getSelection) return;
    var selection = window.getSelection();
    if (selection.rangeCount && editor.contains(selection.anchorNode)) savedRange = selection.getRangeAt(0).cloneRange();
  }
  function focusEditor() {
    if (!editor) return;
    editor.focus();
    if (savedRange && window.getSelection) {
      var selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(savedRange);
    }
  }
  if (editor && feedForm) {
    document.execCommand('styleWithCSS', false, false);
    editor.addEventListener('input', function () { syncEditor(); saveRange(); });
    editor.addEventListener('keyup', saveRange);
    editor.addEventListener('mouseup', saveRange);
    editor.addEventListener('blur', saveRange);
    editor.addEventListener('paste', function (e) {
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, text);
      syncEditor();
    });
    feedForm.querySelectorAll('.editor-toolbar button').forEach(function (button) {
      button.addEventListener('mousedown', function (e) { e.preventDefault(); });
      button.addEventListener('click', function () {
        focusEditor();
        if (button.getAttribute('data-action') === 'link') {
          var url = prompt('请输入链接地址（https://…）');
          if (url && /^(https?:\/\/|mailto:)/i.test(url)) document.execCommand('createLink', false, url);
        } else {
          document.execCommand(button.getAttribute('data-command'), false, button.getAttribute('data-value') || null);
        }
        syncEditor();
        saveRange();
      });
    });
  }
  function insertMedia(url, kind) {
    focusEditor();
    var safeUrl = String(url).replace(/"/g, '&quot;');
    var html = kind === 'video'
      ? '<p><video controls playsinline preload="metadata" src="' + safeUrl + '"></video></p><p><br></p>'
      : '<p><img src="' + safeUrl + '" alt=""></p><p><br></p>';
    document.execCommand('insertHTML', false, html);
    syncEditor();
    saveRange();
  }
  function uploadOne(file, kind) {
    if (file.size > 50 * 1024 * 1024) { showFeedMessage(file.name + ' 超过 50MB'); return Promise.resolve(); }
    var data = new FormData();
    data.append('qqchannel_feed', 'upload');
    data.append('ajax', '1');
    data.append('_qc', feedForm.querySelector('[name=_qc]').value);
    data.append('file', file);
    activeUploads++;
    showFeedMessage('正在上传 ' + file.name + '…');
    return fetch(feedForm.action, {method: 'POST', body: data, credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r.ok) { showFeedMessage(r.message || '上传失败'); return; }
        insertMedia(r.url, kind);
        showFeedMessage('上传成功，已插入编辑区');
      })
      .catch(function () { showFeedMessage('网络错误，上传失败'); })
      .then(function () { activeUploads--; });
  }
  function bindMediaInput(id, kind) {
    var input = document.getElementById(id);
    if (!input || !feedForm) return;
    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(this.files || []);
      var chain = Promise.resolve();
      files.forEach(function (file) { chain = chain.then(function () { return uploadOne(file, kind); }); });
      this.value = '';
    });
  }
  bindMediaInput('feedImageInput', 'image');
  bindMediaInput('feedVideoInput', 'video');
  if (feedForm && editor) {
    feedForm.addEventListener('submit', function (e) {
      e.preventDefault();
      syncEditor();
      if (activeUploads) { showFeedMessage('请等待媒体上传完成'); return; }
      if (!editor.textContent.trim() && !editor.querySelector('img,video')) { showFeedMessage('请先填写动态内容'); editor.focus(); return; }
      var submit = feedForm.querySelector('.feed-submit');
      submit.disabled = true;
      showFeedMessage('正在发布…');
      var data = new FormData(feedForm);
      data.append('ajax', '1');
      fetch(feedForm.action, {method: 'POST', body: data, credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (r) {
          if (r.ok) { location.reload(); return; }
          showFeedMessage(r.message || '发布失败');
          submit.disabled = false;
        })
        .catch(function () { showFeedMessage('网络错误，发布失败'); submit.disabled = false; });
    });
  }
})();
</script>
<?php $this->footer(); ?>
</body>
</html>
