<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<aside class="right-col">

  <?php $notice = $this->options->notice ?: "欢迎来到我的频道~\n请友善交流，共同维护良好的社区氛围。"; ?>
  <section class="panel">
    <div class="panel-title">公告</div>
    <div class="notice-text"><?php echo nl2br((string)$notice); ?></div>
  </section>

  <?php $this->widget('Widget_Metas_Tag_Cloud', 'sort=count&ignoreZeroCount=1&desc=1&limit=20')->to($tags); ?>
  <?php if ($tags->have()): ?>
  <section class="panel">
    <div class="panel-title">热门标签</div>
    <div class="topics">
      <?php while ($tags->next()): ?>
      <a class="topic" href="<?php $tags->permalink(); ?>"># <?php $tags->name(); ?></a>
      <?php endwhile; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php $this->widget('Widget_Comments_Recent', 'pageSize=5')->to($recentComments); ?>
  <?php if ($recentComments->have()): ?>
  <section class="panel">
    <div class="panel-title">最新评论</div>
    <?php while ($recentComments->next()): ?>
    <div class="recent-comment">
      <img class="avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($recentComments->mail, 48), ENT_QUOTES, 'UTF-8'); ?>" alt="">
      <div class="rc-main">
        <div class="rc-name"><?php $recentComments->author(); ?></div>
        <a class="rc-text" href="<?php $recentComments->permalink(); ?>"><?php echo mb_substr(trim(strip_tags($recentComments->text)), 0, 26, 'utf-8'); ?></a>
      </div>
    </div>
    <?php endwhile; ?>
  </section>
  <?php endif; ?>

  <?php $this->widget('Widget_Stat')->to($siteStat); ?>
  <section class="panel">
    <div class="panel-title">站点信息</div>
    <div class="info-row"><span>文章总数</span><b><?php echo $siteStat->publishedPostsNum; ?> 篇</b></div>
    <div class="info-row"><span>评论总数</span><b><?php echo $siteStat->publishedCommentsNum; ?> 条</b></div>
    <div class="info-row"><span>分类数量</span><b><?php echo $siteStat->categoriesNum; ?> 个</b></div>
    <div class="info-row"><span>主题</span><b>QQChannel 1.3</b></div>
  </section>

</aside>
