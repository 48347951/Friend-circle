<?php
/**
 * QQ频道风格 Typecho 主题 — 浅色三栏 / 频道信息流 / 响应式
 *
 * @package QQChannel
 * @author Kimi
 * @version 1.0.0
 * @link https://typecho.org
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<!-- 发帖条 -->
<div class="publish">
  <div class="publish-avatar"><svg><use href="#i-penguin"/></svg></div>
  <div class="publish-placeholder">
    <?php if ($this->user->hasLogin()): ?>
      <a href="<?php $this->options->adminUrl('write-post.php'); ?>">有什么新鲜事？写一篇新文章吧…</a>
    <?php else: ?>
      登录后即可参与评论和互动
    <?php endif; ?>
  </div>
  <div class="publish-tools">
    <a href="<?php $this->options->feedUrl(); ?>" title="RSS 订阅" target="_blank" rel="noopener"><svg><use href="#i-rss"/></svg></a>
    <?php if ($this->user->hasLogin()): ?>
      <a href="<?php $this->options->adminUrl('write-post.php'); ?>" title="写文章"><svg><use href="#i-edit"/></svg></a>
    <?php else: ?>
      <a href="<?php $this->options->loginUrl(); ?>" title="登录"><svg><use href="#i-users"/></svg></a>
    <?php endif; ?>
    <a href="#top" title="回到顶部"><svg><use href="#i-top"/></svg></a>
  </div>
</div>

<!-- 分类标签 -->
<nav class="tabs">
  <a class="tab<?php if ($this->is('index')) echo ' active'; ?>" href="<?php $this->options->siteUrl(); ?>">全部</a>
  <?php $this->widget('Widget_Metas_Category_List')->to($tabCats); ?>
  <?php $i = 0; while ($tabCats->next() && $i < 5): $i++; ?>
  <a class="tab<?php if ($this->is('category', $tabCats->mid)) echo ' active'; ?>" href="<?php $tabCats->permalink(); ?>"><?php $tabCats->name(); ?></a>
  <?php endwhile; ?>
</nav>

<?php if (!$this->have()): ?>
  <div class="empty">这里还没有内容，先去后台发布第一篇文章吧。</div>
<?php endif; ?>

<?php while ($this->next()): ?>
<article class="post">
  <div class="post-head">
    <img class="avatar" src="<?php echo qqchannel_avatar($this->author->mailHash, 48); ?>" alt="<?php $this->author(); ?>">
    <div class="post-meta">
      <a class="name" href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a>
      <span>·</span>
      <time datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d'); ?></time>
      <span class="chip"><?php $this->category(' / '); ?></span>
    </div>
  </div>
  <h2 class="post-title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h2>
  <div class="post-body"><?php $this->excerpt(140, '…'); ?></div>
  <?php if (!empty($this->fields->thumb)): ?>
  <div class="post-media"><img src="<?php echo htmlspecialchars($this->fields->thumb, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $this->title(); ?>" loading="lazy"></div>
  <?php endif; ?>
  <div class="post-actions">
    <a class="act" href="<?php $this->permalink(); ?>#comments" title="评论">
      <svg><use href="#i-comment"/></svg><span><?php $this->commentsNum('0', '1', '%d'); ?></span>
    </a>
    <a class="act" href="<?php $this->permalink(); ?>" title="阅读全文">
      <svg><use href="#i-read"/></svg><span>阅读全文</span>
    </a>
  </div>
</article>
<?php endwhile; ?>

<?php $this->pageNav('&laquo; 上一页', '下一页 &raquo;', 1, '…', array(
    'wrapTag' => 'nav', 'wrapClass' => 'page-nav', 'itemTag' => '', 'currentClass' => 'current'
)); ?>

<?php $this->need('footer.php'); ?>
