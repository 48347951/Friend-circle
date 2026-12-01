<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
if (!function_exists('threadedComments')):
function threadedComments($comments, $options) {
    $isOwner = $comments->authorId && $comments->authorId == $comments->ownerId;
    ?>
    <li id="li-<?php $comments->theId(); ?>" class="comment-body">
      <div id="<?php $comments->theId(); ?>" class="comment-item">
        <img class="avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($comments->mail, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="">
        <div class="comment-main">
          <div class="comment-meta">
            <span class="comment-author"><?php $comments->author(); ?></span>
            <?php if ($isOwner): ?><span class="comment-owner">博主</span><?php endif; ?>
            <time datetime="<?php $comments->date('c'); ?>"><?php $comments->date('Y-m-d H:i'); ?></time>
            <?php if ('waiting' == $comments->status): ?><span class="comment-await">待审核</span><?php endif; ?>
            <span class="comment-reply"><?php $comments->reply(); ?></span>
          </div>
          <div class="comment-content"><?php $comments->content(); ?></div>
        </div>
      </div>
      <?php if ($comments->children): ?>
      <div class="comment-children"><?php $comments->threadedComments($options); ?></div>
      <?php endif; ?>
    </li>
    <?php
}
endif;
?>

<section id="comments" class="comments">
  <?php $this->comments()->to($comments); ?>

  <?php if ($comments->have()): ?>
    <h3><?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?></h3>
    <?php $comments->listComments(); ?>
    <?php $comments->pageNav('&laquo;', '&raquo;', 1, '…', array(
        'wrapTag' => 'nav', 'wrapClass' => 'page-nav', 'itemTag' => '', 'currentClass' => 'current'
    )); ?>
  <?php else: ?>
    <h3>评论</h3>
    <p style="padding:14px 0;font-size:13px;color:#9a9aa0">还没有评论，来说两句吧。</p>
  <?php endif; ?>

  <?php if ($this->allow('comment')): ?>
  <div id="<?php $this->respondId(); ?>" class="respond">
    <h3>发表评论</h3>
    <div class="cancel-comment-reply"><?php $comments->cancelReply(); ?></div>
    <form method="post" action="<?php $this->commentUrl(); ?>" id="comment-form" role="form">
      <?php if ($this->user->hasLogin()): ?>
        <p class="login-tip">当前登录：<a href="<?php $this->options->profileUrl(); ?>"><?php $this->user->screenName(); ?></a> · <a href="<?php $this->options->logoutUrl(); ?>">退出</a></p>
      <?php else: ?>
        <div class="fields">
          <input type="text" name="author" placeholder="昵称 *" value="<?php $this->remember('author'); ?>" required>
          <input type="email" name="mail" placeholder="邮箱<?php if ($this->options->commentsRequireMail): ?> *<?php endif; ?>" value="<?php $this->remember('mail'); ?>" <?php if ($this->options->commentsRequireMail): ?>required<?php endif; ?>>
          <input type="url" name="url" placeholder="网站（选填）" value="<?php $this->remember('url'); ?>">
        </div>
      <?php endif; ?>
      <textarea name="text" rows="5" placeholder="友善交流，理性发言…" required><?php $this->remember('text'); ?></textarea>
      <button type="submit" class="submit">提交评论</button>
    </form>
  </div>
  <?php else: ?>
    <p style="margin-top:14px;font-size:13px;color:#9a9aa0">本文评论已关闭。</p>
  <?php endif; ?>
</section>
