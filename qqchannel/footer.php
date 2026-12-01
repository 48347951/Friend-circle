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
  // 前台发布动态与图片 / 视频上传
  var feedForm = document.getElementById('feedForm');
  var feedMessage = document.getElementById('feedMessage');
  var feedFile = document.getElementById('feedFile');
  function showFeedMessage(text) { if (feedMessage) feedMessage.textContent = text; }
  function insertAtCursor(area, text) {
    var start = area.selectionStart || area.value.length;
    area.value = area.value.slice(0, start) + text + area.value.slice(area.selectionEnd || start);
    area.focus();
    area.selectionStart = area.selectionEnd = start + text.length;
  }
  if (feedFile && feedForm) {
    feedFile.addEventListener('change', function () {
      var file = this.files[0];
      if (!file) return;
      if (file.size > 50 * 1024 * 1024) { showFeedMessage('文件不能超过 50MB'); this.value = ''; return; }
      var data = new FormData();
      data.append('qqchannel_feed', 'upload');
      data.append('ajax', '1');
      data.append('_qc', feedForm.querySelector('[name=_qc]').value);
      data.append('file', file);
      showFeedMessage('正在上传…');
      fetch(feedForm.action, {method: 'POST', body: data, credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (r) {
          if (!r.ok) { showFeedMessage(r.message || '上传失败'); return; }
          var isVideo = /^video\//.test(file.type);
          var text = areaValue(isVideo, r.url, file.name);
          insertAtCursor(feedForm.querySelector('[name=text]'), text);
          var media = document.createElement(isVideo ? 'video' : 'img');
          media.src = r.url;
          if (isVideo) media.controls = true;
          document.getElementById('feedPreview').appendChild(media);
          showFeedMessage('上传成功，已插入正文');
        })
        .catch(function () { showFeedMessage('网络错误，上传失败'); });
      this.value = '';
    });
  }
  function areaValue(isVideo, url, name) {
    return isVideo ? '\n<video controls preload="metadata" src="' + url + '"></video>\n' : '\n![' + name + '](' + url + ')\n';
  }
  if (feedForm) {
    feedForm.addEventListener('submit', function (e) {
      e.preventDefault();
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
