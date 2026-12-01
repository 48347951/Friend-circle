<?php
/**
 * QQ频道风格 Typecho 主题 — 朋友圈信息流 / 富文本动态 / 响应式
 *
 * @package QQChannel
 * @author Kimi
 * @version 1.2.0
 * @link https://typecho.org
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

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
<?php $postFields = $this->fields; $postVisibility = $postFields->visibility ?: 'public'; ?>
<?php if ($postVisibility === 'login' && !$this->user->hasLogin()) continue; ?>
<?php qqchannel_render_moment($this); ?>
<?php endwhile; ?>

<?php $this->pageNav('&laquo; 上一页', '下一页 &raquo;', 1, '…', array(
    'wrapTag' => 'nav', 'wrapClass' => 'page-nav', 'itemTag' => '', 'currentClass' => 'current'
)); ?>

<?php $this->need('footer.php'); ?>
