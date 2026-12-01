<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<article class="post single">
  <div class="post-head">
    <img class="avatar" src="<?php echo qqchannel_avatar($this->author->mailHash, 48); ?>" alt="<?php $this->author(); ?>">
    <div class="post-meta">
      <a class="name" href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a>
      <span>·</span>
      <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d H:i'); ?></time>
      <span class="chip"><?php $this->category(' / '); ?></span>
    </div>
  </div>
  <h1 class="single-title"><?php $this->title(); ?></h1>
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
<?php $this->need('footer.php'); ?>
