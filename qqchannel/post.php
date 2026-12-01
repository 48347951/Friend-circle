<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<article class="post single">
  <div class="post-head">
    <img class="avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($this->author->mail, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->author(); ?>">
    <div class="post-meta">
      <a class="name" href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a>
      <span>·</span>
      <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d H:i'); ?></time>
      <span class="chip"><?php $this->category(' / '); ?></span>
    </div>
  </div>
  <h1 class="single-title"><?php $this->title(); ?></h1>
  <?php $postFields = $this->fields; $postVisibility = $postFields->visibility ?: 'public'; ?>
  <?php if ($postVisibility === 'login' && !$this->user->hasLogin()): ?>
  <div class="feed-locked">这条动态仅登录后可见，请先 <a href="<?php $this->options->loginUrl(); ?>">登录</a> 再查看正文和评论。</div>
  <?php else: ?>
  <div class="post-content"><?php $this->content(); ?></div>
  <?php if ($this->tags): ?>
  <div class="post-tags">
    <?php foreach ($this->tags as $tag): ?>
    <a href="<?php echo $tag['permalink']; ?>"># <?php echo $tag['name']; ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</article>

<nav class="post-nav">
  <div>上一篇：<?php $this->thePrev('%s', '没有了'); ?></div>
  <div class="next">下一篇：<?php $this->theNext('%s', '没有了'); ?></div>
</nav>

<?php $this->need('comments.php'); ?>
<?php endif; ?>
<?php $this->need('footer.php'); ?>
