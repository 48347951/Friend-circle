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
})();
</script>
<?php $this->footer(); ?>
</body>
</html>
