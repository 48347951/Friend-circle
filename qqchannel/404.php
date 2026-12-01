<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="empty">
  <p style="font-size:44px;font-weight:700;color:#d5d5d9;margin-bottom:12px">404</p>
  <p>这个页面走丢了，去首页逛逛吧。</p>
  <p style="margin-top:16px"><a href="<?php $this->options->siteUrl(); ?>" style="color:var(--blue)">返回首页 &rarr;</a></p>
</div>

<?php $this->need('footer.php'); ?>
