<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<article class="post single">
  <div class="post-head">
    <img class="avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($this->author->mail, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->author(); ?>">
    <div class="post-meta">
      <span class="name"><?php $this->author(); ?></span>
      <span>·</span>
      <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d'); ?></time>
      <span class="chip">独立页面</span>
    </div>
  </div>
  <h1 class="single-title"><?php $this->title(); ?></h1>
  <div class="post-content"><?php $this->content(); ?></div>
</article>

<?php $this->need('comments.php'); ?>
<?php $this->need('footer.php'); ?>
