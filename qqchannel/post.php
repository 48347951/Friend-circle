<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<article class="post single">
  <header class="single-header">
    <?php if ($this->title): ?><h1 class="single-title"><?php $this->title(); ?></h1><?php endif; ?>
    <div class="post-head">
      <img class="avatar single-avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($this->author->mail, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->author(); ?>">
      <div class="post-meta">
        <a class="name" href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a>
        <span>·</span>
        <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d H:i'); ?></time>
        <span class="chip"><?php $this->category(' / '); ?></span>
      </div>
    </div>
  </header>
  <?php $postFields = $this->fields; $postVisibility = $postFields->visibility ?: 'public'; ?>
  <?php if ($postVisibility === 'login' && !$this->user->hasLogin()): ?>
  <div class="feed-locked">这条动态仅登录后可见，请先 <a href="<?php $this->options->loginUrl(); ?>">登录</a> 再查看正文和评论。</div>
</article>
  <?php else: ?>
  <div class="post-content"><?php $this->content(); ?></div>
  <div class="single-actions">
    <button class="single-action" id="postShareBtn" type="button" data-url="<?php echo htmlspecialchars($this->permalink, ENT_QUOTES, 'UTF-8'); ?>"><svg><use href="#i-share"/></svg><span>分享</span></button>
    <a class="single-action" href="#respond"><svg><use href="#i-comment"/></svg><span>评论 <?php $this->commentsNum('0', '1', '%d'); ?></span></a>
    <?php if ($this->options->rewardQr): ?>
    <button class="single-action reward-toggle" id="rewardToggle" type="button" aria-expanded="false" aria-controls="rewardPanel"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/></svg><span>赞助</span></button>
    <?php endif; ?>
  </div>
  <?php if ($this->options->rewardQr): ?>
  <div class="reward-panel" id="rewardPanel" hidden>
    <strong>感谢你的支持</strong>
    <img src="<?php echo htmlspecialchars($this->options->rewardQr, ENT_QUOTES, 'UTF-8'); ?>" alt="赞助二维码">
    <p><?php echo htmlspecialchars((string)($this->options->rewardText ?: '如果这篇文章对你有帮助，可以请我喝杯咖啡。'), ENT_QUOTES, 'UTF-8'); ?></p>
  </div>
  <?php endif; ?>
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
