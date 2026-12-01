<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<div class="archive-tip">
  当前位置：
  <b><?php $this->archiveTitle(array(
      'category' => _t('分类「%s」'),
      'search'   => _t('搜索「%s」'),
      'tag'      => _t('标签「%s」'),
      'author'   => _t('作者「%s」'),
      'date'     => _t('归档「%s」')
  ), '', ''); ?></b>
  ，共 <?php echo $this->getTotal(); ?> 篇文章
</div>

<!-- 分类标签 -->
<nav class="tabs">
  <a class="tab" href="<?php $this->options->siteUrl(); ?>">全部</a>
  <?php $this->widget('Widget_Metas_Category_List')->to($tabCats); ?>
  <?php $i = 0; while ($tabCats->next() && $i < 5): $i++; ?>
  <a class="tab<?php if ($this->is('category', $tabCats->mid)) echo ' active'; ?>" href="<?php $tabCats->permalink(); ?>"><?php $tabCats->name(); ?></a>
  <?php endwhile; ?>
</nav>

<?php if (!$this->have()): ?>
  <div class="empty">这里还没有内容。</div>
<?php endif; ?>

<?php while ($this->next()): ?>
<?php $postFields = $this->fields; $postVisibility = $postFields->visibility ?: 'public'; ?>
<?php if ($postVisibility === 'login' && !$this->user->hasLogin()) continue; ?>
<?php qqchannel_render_moment($this); ?>
<?php endwhile; ?>

<?php $this->pageNav('&laquo; 上一页', '下一页 &raquo;', 1, '…', array(
    'wrapTag' => 'nav', 'wrapClass' => 'page-nav', 'itemTag' => '', 'currentClass' => 'current'
)); ?>

<?php $this->need('footer.php'); ?>
