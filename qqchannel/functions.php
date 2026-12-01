<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 主题后台设置
 */
function themeConfig($form) {
    $notice = new Typecho_Widget_Helper_Form_Element_Textarea(
        'notice', NULL, "欢迎来到我的频道~\n请友善交流，共同维护良好的社区氛围。",
        _t('右侧公告内容'), _t('支持换行，显示在右侧「公告」面板')
    );
    $form->addInput($notice);

    $aboutTitle = new Typecho_Widget_Helper_Form_Element_Text(
        'aboutTitle', NULL, '登录之后可以',
        _t('左侧卡片标题'), _t('例如：登录之后可以 / 关于博主')
    );
    $form->addInput($aboutTitle);

    $aboutText = new Typecho_Widget_Helper_Form_Element_Textarea(
        'aboutText', NULL, "查看你的频道动态\n创建你的频道\n参与互动交流",
        _t('左侧卡片内容'), _t('每行一条')
    );
    $form->addInput($aboutText);

    $ownerName = new Typecho_Widget_Helper_Form_Element_Text(
        'ownerName', NULL, NULL,
        _t('博主名称'), _t('仅显示在侧栏博主信息卡片，留空使用站点名称')
    );
    $form->addInput($ownerName);

    $ownerBio = new Typecho_Widget_Helper_Form_Element_Textarea(
        'ownerBio', NULL, NULL,
        _t('博主简介'), _t('显示在博主信息卡片中，支持换行')
    );
    $form->addInput($ownerBio);

    $ownerAvatar = new Typecho_Widget_Helper_Form_Element_Text(
        'ownerAvatar', NULL, NULL,
        _t('自定义头像地址'), _t('可填写图片 URL；留空时根据博主邮箱自动获取头像')
    );
    $form->addInput($ownerAvatar);

    $ownerEmail = new Typecho_Widget_Helper_Form_Element_Text(
        'ownerEmail', NULL, NULL,
        _t('博主头像邮箱'), _t('支持 QQ 邮箱（自动调用 QQ 头像）和其他邮箱（Cravatar），留空使用站点管理员邮箱')
    );
    $form->addInput($ownerEmail);

    $rewardQr = new Typecho_Widget_Helper_Form_Element_Text(
        'rewardQr', NULL, NULL,
        _t('赞助二维码图片'), _t('填写微信或支付宝收款码图片 URL，显示在文章详情页的赞助面板')
    );
    $form->addInput($rewardQr);

    $rewardText = new Typecho_Widget_Helper_Form_Element_Text(
        'rewardText', NULL, '如果这篇文章对你有帮助，可以请我喝杯咖啡。',
        _t('赞助提示文字'), _t('显示在赞助二维码下方')
    );
    $form->addInput($rewardText);

    $footerText = new Typecho_Widget_Helper_Form_Element_Text(
        'footerText', NULL, NULL,
        _t('页脚附加文字'), _t('可填写备案号等，支持 HTML')
    );
    $form->addInput($footerText);

    echo '<style>
      .typecho-page-main [role="form"]{width:auto!important;max-width:860px;margin:0 auto;float:none!important}
      .qc-settings-heading{margin:4px 0 20px;padding:24px 26px;border-radius:14px;background:linear-gradient(135deg,#eef3ff,#f8f5ff);border:1px solid #e1e7f5;color:#27344d}
      .qc-settings-heading small{display:block;margin-bottom:7px;color:#2b64f5;font-weight:700;letter-spacing:1.5px}
      .qc-settings-heading h2{margin:0 0 7px;font-size:22px;font-weight:600}.qc-settings-heading p{margin:0;color:#778197;line-height:1.7}
      .typecho-page-main .typecho-option{margin:0 0 14px!important;padding:18px 20px!important;border:1px solid #e8eaf0!important;border-radius:12px;background:#fff;box-shadow:0 3px 14px rgba(31,45,71,.035)}
      .typecho-page-main .typecho-option:after{clear:both}.typecho-page-main .typecho-label{display:block;margin:0 0 9px;color:#27344d;font-size:14px;font-weight:600}
      .typecho-page-main .typecho-option input[type=text],.typecho-page-main .typecho-option input[type=password],.typecho-page-main .typecho-option textarea,.typecho-page-main .typecho-option select{box-sizing:border-box;width:100%;max-width:100%;padding:10px 12px;border:1px solid #dfe3eb;border-radius:8px;background:#fbfcfe;transition:border-color .2s,box-shadow .2s,background .2s}
      .typecho-page-main .typecho-option input:focus,.typecho-page-main .typecho-option textarea:focus{outline:none;border-color:#8baaf7;background:#fff;box-shadow:0 0 0 3px rgba(43,100,245,.1)}
      .typecho-page-main .typecho-option textarea{min-height:100px;line-height:1.7;resize:vertical}.typecho-page-main .description{margin-top:8px;color:#98a0af;line-height:1.6}
      .typecho-page-main .typecho-option-submit{padding:8px 0!important;border:0!important;background:transparent;box-shadow:none}.typecho-page-main .typecho-option-submit .btn.primary{padding:10px 24px;border:0;border-radius:9px;background:#2b64f5;box-shadow:0 5px 14px rgba(43,100,245,.2)}
      @media(max-width:640px){.qc-settings-heading{padding:18px}.typecho-page-main .typecho-option{padding:15px!important}}
    </style><div class="qc-settings-heading"><small>QQCHANNEL THEME</small><h2>朋友圈主题设置</h2><p>配置博主资料、头像邮箱和频道信息。QQ 邮箱会自动使用 QQ 头像，其他邮箱使用 Cravatar。</p></div>';
}

function themeFields($layout) {
    $thumb = new Typecho_Widget_Helper_Form_Element_Text(
        'thumb', NULL, NULL,
        _t('文章配图'), _t('填写图片地址，将在首页文章卡片中展示，例如 https://example.com/pic.jpg')
    );
    $layout->addItem($thumb);

    $visibility = new Typecho_Widget_Helper_Form_Element_Radio(
        'visibility', array('public' => _t('所有人可见'), 'login' => _t('登录后可见')),
        'public', _t('可见范围'), _t('登录后可见的动态不会向游客显示正文')
    );
    $layout->addItem($visibility);
}

function qqchannel_avatar($mailHash, $size = 48, $email = NULL) {
    if ($email) return qqchannel_email_avatar($email, $size);
    return 'https://cravatar.cn/avatar/' . $mailHash . '?s=' . $size . '&d=mm';
}

/** 邮箱头像：QQ 邮箱走 qlogo，其余邮箱走 Cravatar。 */
function qqchannel_email_avatar($email, $size = 48) {
    $email = strtolower(trim((string)$email));
    if (preg_match('/^([1-9][0-9]{4,11})@qq\.com$/', $email, $matches)) {
        $spec = $size > 100 ? 640 : 100;
        return 'https://q.qlogo.cn/headimg_dl?dst_uin=' . $matches[1] . '&spec=' . $spec . '&img_type=jpg';
    }
    return qqchannel_avatar(md5($email), $size);
}

function qqchannel_owner_avatar($options, $size = 96) {
    if (!empty($options->ownerAvatar)) return $options->ownerAvatar;
    return qqchannel_email_avatar($options->ownerEmail ?: $options->adminEmail, $size);
}

/** 提取正文中的媒体，剩余内容按朋友圈长文展示。 */
function qqchannel_moment_content($html, $thumb = NULL) {
    $media = array();
    $pattern = '/<img\b[^>]*>|<video\b[^>]*>[\s\S]*?<\/video>/i';
    if (preg_match_all($pattern, $html, $matches)) {
        foreach ($matches[0] as $tag) {
            $type = stripos($tag, '<video') === 0 ? 'video' : 'image';
            if (!preg_match('/\bsrc\s*=\s*([\'\"])(.*?)\1/i', $tag, $src)) continue;
            $media[] = array('type' => $type, 'src' => $src[2]);
        }
    }
    if (!$media && $thumb) $media[] = array('type' => 'image', 'src' => $thumb);
    $text = preg_replace($pattern, '', $html);
    $text = preg_replace('/<p>\s*(<br\s*\/?>)?\s*<\/p>/i', '', $text);
    return array(trim($text), $media);
}

function qqchannel_moment_comments($cid) {
    $db = Typecho_Db::get();
    return $db->fetchAll($db->select('coid', 'parent', 'author', 'text')
        ->from('table.comments')->where('cid = ? AND status = ?', $cid, 'approved')
        ->order('coid', Typecho_Db::SORT_ASC));
}

/** 首页与归档页共用的朋友圈动态卡片。 */
function qqchannel_render_moment($post) {
    $fields = $post->fields;
    $visibility = $fields->visibility ?: 'public';
    list($textHtml, $media) = qqchannel_moment_content($post->content, $fields->thumb);
    $title = trim(html_entity_decode($post->title, ENT_QUOTES, 'UTF-8'));
    $showTitle = $title !== '';
    $comments = qqchannel_moment_comments($post->cid);
    $commentNames = array();
    foreach ($comments as $comment) $commentNames[$comment['coid']] = $comment['author'];
    $mediaTotal = count($media);
    $media = array_slice($media, 0, 9);
    $mediaClass = $mediaTotal === 1 ? 'count-1' : ($mediaTotal === 2 || $mediaTotal === 4 ? 'count-2' : 'count-3');
    ?>
    <article class="post moment" id="moment-<?php echo $post->cid; ?>">
      <img class="avatar moment-avatar" src="<?php echo htmlspecialchars(qqchannel_email_avatar($post->author->mail, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php $post->author(); ?>">
      <div class="moment-main">
        <div class="moment-author-row">
          <a class="moment-author" href="<?php $post->author->permalink(); ?>"><?php $post->author(); ?></a>
          <?php if ($visibility === 'login'): ?><span class="post-visibility">登录可见</span><?php endif; ?>
        </div>
        <?php if ($showTitle): ?><h2 class="post-title"><a href="<?php $post->permalink(); ?>"><?php $post->title(); ?></a></h2><?php endif; ?>
        <?php if ($textHtml): ?>
        <div class="moment-text is-collapsed" id="moment-text-<?php echo $post->cid; ?>"><?php echo $textHtml; ?></div>
        <button class="moment-text-toggle" type="button" data-text-toggle="moment-text-<?php echo $post->cid; ?>" aria-expanded="false">全文</button>
        <?php endif; ?>
        <?php if ($media): ?>
        <div class="moment-media <?php echo $mediaClass; ?>">
          <?php foreach ($media as $index => $item): ?>
            <?php if ($item['type'] === 'video'): ?>
            <div class="moment-media-item moment-video"><video controls playsinline preload="metadata" src="<?php echo htmlspecialchars($item['src'], ENT_QUOTES, 'UTF-8'); ?>"></video></div>
            <?php else: ?>
            <button class="moment-media-item moment-image" type="button" data-lightbox="<?php echo htmlspecialchars($item['src'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="查看图片">
              <img src="<?php echo htmlspecialchars($item['src'], ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy">
              <?php if ($index === 8 && $mediaTotal > 9): ?><span class="media-more">+<?php echo $mediaTotal - 9; ?></span><?php endif; ?>
            </button>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="moment-meta">
          <time datetime="<?php $post->date('c'); ?>"><?php $post->date('Y-m-d H:i'); ?></time>
          <span class="moment-category"><?php $post->category(' / '); ?></span>
          <a class="moment-comment-link" href="<?php $post->permalink(); ?>#respond"><svg><use href="#i-comment"/></svg>评论 <span><?php echo count($comments); ?></span></a>
          <a class="moment-read-more" href="<?php $post->permalink(); ?>"><svg><use href="#i-read"/></svg>阅读全文</a>
        </div>
        <?php if ($comments): ?>
        <div class="moment-comments-wrap">
          <ol class="moment-comments" id="moment-comments-<?php echo $post->cid; ?>">
            <?php foreach ($comments as $comment): ?>
            <li><span class="comment-name"><?php echo htmlspecialchars($comment['author'], ENT_QUOTES, 'UTF-8'); ?></span><?php if ($comment['parent'] && isset($commentNames[$comment['parent']])): ?> 回复 <span class="comment-name"><?php echo htmlspecialchars($commentNames[$comment['parent']], ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>：<span class="comment-text"><?php echo nl2br(htmlspecialchars(trim(strip_tags($comment['text'])), ENT_QUOTES, 'UTF-8')); ?></span></li>
            <?php endforeach; ?>
          </ol>
          <?php if (count($comments) > 3): ?><button class="moment-comments-toggle" type="button" data-comments-toggle="moment-comments-<?php echo $post->cid; ?>" data-total="<?php echo count($comments); ?>" aria-expanded="false">展开其余 <?php echo count($comments) - 3; ?> 条评论</button><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </article>
    <?php
}

function qqchannel_feed_token() {
    $token = Typecho_Cookie::get('qc_feed_token');
    if (empty($token)) {
        $token = md5(uniqid(mt_rand(), true));
        Typecho_Cookie::set('qc_feed_token', $token, time() + 86400);
    }
    return $token;
}

function qqchannel_feed_response($archive, $ok, $message, $url = NULL) {
    if ($archive->request->get('ajax')) {
        $archive->response->setStatus($ok ? 200 : 403);
        $archive->response->setContentType('application/json');
        echo json_encode(array('ok' => $ok, 'message' => $message, 'url' => $url), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($ok) {
        $archive->response->redirect($url ? $url : Typecho_Widget::widget('Widget_Options')->siteUrl);
    }
    throw new Typecho_Widget_Exception($message, 403);
}

function qqchannel_feed_upload($archive) {
    $options = Typecho_Widget::widget('Widget_Options');
    if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
        qqchannel_feed_response($archive, false, '请选择要上传的文件');
    }
    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 50 * 1024 * 1024) {
        qqchannel_feed_response($archive, false, '上传失败或文件超过 50MB');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = array('jpg','jpeg','png','gif','webp','mp4','webm','mov','m4v');
    if (!in_array($ext, $allowed)) {
        qqchannel_feed_response($archive, false, '仅支持 jpg、png、gif、webp、mp4、webm、mov 文件');
    }
    $uploadDir = defined('__TYPECHO_UPLOAD_DIR__') ? __TYPECHO_UPLOAD_DIR__ : '/usr/uploads';
    $uploadRoot = defined('__TYPECHO_UPLOAD_ROOT_DIR__') ? __TYPECHO_UPLOAD_ROOT_DIR__ : __TYPECHO_ROOT_DIR__;
    $relative = trim($uploadDir, '/') . '/' . date('Y/m', $options->time);
    $dir = rtrim($uploadRoot, '/') . '/' . $relative;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        qqchannel_feed_response($archive, false, '上传目录不可写');
    }
    $name = date('dHis', $options->time) . substr(md5(uniqid(mt_rand(), true)), 0, 10) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        qqchannel_feed_response($archive, false, '保存文件失败，请检查 uploads 目录权限');
    }
    $url = Typecho_Common::url($relative . '/' . $name, $options->siteUrl);
    qqchannel_feed_response($archive, true, '上传成功', $url);
}

function qqchannel_feed_publish($archive) {
    $request = $archive->request;
    $options = Typecho_Widget::widget('Widget_Options');
    $user = Typecho_Widget::widget('Widget_User');
    $text = trim($request->get('text', ''));
    $text = Typecho_Common::removeXSS($text);
    $text = strip_tags($text, '<p><br><div><span><b><strong><i><em><u><s><strike><blockquote><ul><ol><li><a><img><video><source><h2><h3><code><pre>');
    if ($text === '' || (trim(strip_tags($text)) === '' && !preg_match('/<(img|video)\b/i', $text))) {
        qqchannel_feed_response($archive, false, '动态内容不能为空');
    }
    $title = trim($request->get('title', ''));
    $db = Typecho_Db::get();
    $now = $options->time - 1;
    $cid = $db->query($db->insert('table.contents')->rows(array(
        'title' => $title === '' ? NULL : htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), 'slug' => NULL, 'created' => $now, 'modified' => $now,
        'text' => '<!--markdown-->' . $text, 'order' => 0, 'authorId' => $user->uid, 'template' => NULL,
        'type' => 'post', 'status' => 'publish', 'password' => NULL, 'commentsNum' => 0,
        'allowComment' => '1', 'allowPing' => '0', 'allowFeed' => '1', 'parent' => 0
    )));
    $mid = intval($request->get('category'));
    if ($mid > 0) {
        $db->query($db->insert('table.relationships')->rows(array('cid' => $cid, 'mid' => $mid)));
    }
    $visibility = $request->get('visibility') === 'login' ? 'login' : 'public';
    $db->query($db->insert('table.fields')->rows(array(
        'cid' => $cid, 'name' => 'visibility', 'type' => 'str',
        'str_value' => $visibility, 'int_value' => 0, 'float_value' => 0
    )));
    qqchannel_feed_response($archive, true, '发布成功', $options->siteUrl . '?published=' . $cid);
}

/**
 * 借鉴 Joe 的后台撰写界面，保留 Typecho 原生 Markdown、预览和附件上传。
 */
class QQChannel_Admin_Editor {
    public static function render($content = NULL) {
        static $rendered = false;
        if ($rendered) return;
        $rendered = true;
        ?>
<style id="qc-admin-editor-style">
  .typecho-post-area .title input.title{height:52px;padding:0 16px;border:1px solid #dfe3eb;border-radius:10px;background:#fff;font-size:20px;font-weight:600;box-shadow:0 3px 14px rgba(31,45,71,.04);transition:border-color .2s,box-shadow .2s}
  .typecho-post-area .title input.title:focus{border-color:#8baaf7;box-shadow:0 0 0 3px rgba(43,100,245,.09);outline:none}
  .typecho-post-area .url-slug{margin:10px 0 14px;color:#8b95a5}
  .qc-editor-wrap{margin:14px 0 18px;overflow:hidden;border:1px solid #363c47;border-radius:12px;background:#282c34;box-shadow:0 8px 24px rgba(20,25,35,.12)}
  .qc-editor-wrap .editor{box-sizing:border-box;display:flex;align-items:center;flex-wrap:wrap;gap:8px;min-height:48px;margin:0;padding:8px 10px;border-bottom:1px solid #363c47;background:#21252b}
  .qc-editor-wrap #wmd-button-row{order:1;display:flex;align-items:center;flex:1;flex-wrap:wrap;gap:3px;height:auto;min-height:28px;margin:0;padding:0}
  .qc-editor-wrap #wmd-button-row li{box-sizing:border-box;margin:0;padding:5px;border-radius:5px;transition:background .18s}
  .qc-editor-wrap #wmd-button-row li:hover{background:#353b45}
  .qc-editor-wrap #wmd-button-row li span{filter:invert(72%);opacity:.82;transition:filter .18s,opacity .18s}
  .qc-editor-wrap #wmd-button-row li:hover span{filter:invert(100%);opacity:1}
  .qc-editor-wrap #wmd-button-row li.wmd-spacer{width:1px;height:22px;margin:0 5px;padding:0;background:#3d434e}
  .qc-editor-wrap .wmd-edittab{order:2;display:flex;align-items:center;gap:4px;float:none;margin:0 0 0 auto;font-size:12px}
  .qc-editor-wrap .wmd-edittab a{height:28px;margin:0;padding:0 11px;border-radius:5px;color:#9da5b4;line-height:28px;transition:background .18s,color .18s}
  .qc-editor-wrap .wmd-edittab a:hover{background:#303640;color:#d8dee9;text-decoration:none}
  .qc-editor-wrap .wmd-edittab a.active{background:#3a4150;color:#f0f3f8}
  .qc-editor-body #wmd-editarea{margin:0}
  .qc-editor-body #text{box-sizing:border-box;display:block;width:100%;min-height:430px;margin:0;padding:22px 24px;border:0;border-radius:0;outline:none;background:#282c34;color:#abb2bf;caret-color:#61afef;font:15px/1.85 Consolas,Monaco,"Ubuntu Mono",monospace;letter-spacing:.01em;resize:vertical;box-shadow:none}
  .qc-editor-body #text:focus{border:0;outline:none;background:#282c34;color:#d7dce5;box-shadow:none}
  .qc-editor-body #text::placeholder{color:#636d83}
  .qc-editor-body #wmd-preview{box-sizing:border-box;min-height:430px;margin:0;padding:24px 28px;border:0;border-radius:0;background:#fff;color:#566070;font:15px/1.85 system-ui,-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;overflow-wrap:anywhere}
  .qc-editor-body #wmd-preview.wmd-hidetab{display:none}
  .qc-editor-body #wmd-preview h1,.qc-editor-body #wmd-preview h2,.qc-editor-body #wmd-preview h3{margin:0 0 16px;color:#252b36;line-height:1.45}
  .qc-editor-body #wmd-preview h2{padding-left:12px;border-left:4px solid #409eff}
  .qc-editor-body #wmd-preview p{margin:0 0 15px}
  .qc-editor-body #wmd-preview img,.qc-editor-body #wmd-preview video{max-width:100%;max-height:520px;border-radius:8px}
  .qc-editor-body #wmd-preview code{padding:2px 5px;border-radius:4px;background:#eef1f5;color:#c7254e;font-size:13px}
  .qc-editor-body #wmd-preview pre{padding:16px;border-radius:8px;background:#21252b;overflow:auto}
  .qc-editor-body #wmd-preview pre code{padding:0;background:transparent;color:#abb2bf}
  .qc-editor-body #wmd-preview blockquote{margin:0 0 15px;padding:10px 16px;border-left:4px solid #409eff;border-radius:0 6px 6px 0;background:#eef6ff;color:#66788e}
  .qc-editor-body #wmd-preview th{background:#f2f4f7}.qc-editor-body #wmd-preview th,.qc-editor-body #wmd-preview td{border-color:#e0e4ea}
  .qc-editor-status{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:7px 14px;border-top:1px solid #363c47;background:#21252b;color:#7f8898;font-size:10px;letter-spacing:.7px}
  .qc-editor-status .qc-editor-count{letter-spacing:0}
  .fullscreen .qc-editor-wrap{position:static;border:0;border-radius:0;box-shadow:none}
  .fullscreen .qc-editor-wrap .editor{border-color:#363c47;background:#21252b}
  .fullscreen .qc-editor-body #text{background:#282c34;color:#d7dce5}
  .fullscreen .qc-editor-status,.preview .qc-editor-status{display:none}
  @media(max-width:767px){
    .typecho-post-area .title input.title{height:46px;font-size:18px}
    .qc-editor-wrap{margin-top:10px;border-radius:9px}
    .qc-editor-wrap .editor{align-items:flex-start}
    .qc-editor-wrap .wmd-edittab{order:1;width:100%;margin:0}
    .qc-editor-wrap #wmd-button-row{order:2;flex-basis:100%}
    .qc-editor-body #text{min-height:360px;padding:16px;font-size:14px}
    .qc-editor-body #wmd-preview{min-height:360px;padding:18px;font-size:14px}
  }
</style>
<script>
jQuery(function ($) {
  function enhanceEditor() {
    var $bar = $('#wmd-button-bar'), $text = $('#text');
    if (!$bar.length || !$text.length || $bar.data('qcEnhanced')) return;
    $bar.data('qcEnhanced', true);
    var $area = $text.parent(), $preview = $('#wmd-preview');
    var $wrap = $('<div class="qc-editor-wrap" />').insertBefore($bar);
    $wrap.append($bar);
    var $body = $('<div class="qc-editor-body" />').appendTo($wrap);
    $body.append($area);
    if ($preview.length) $body.append($preview);
    var $count = $('<span class="qc-editor-count" />');
    $wrap.append($('<div class="qc-editor-status" />').append('<span>MARKDOWN · QQCHANNEL</span>').append($count));
    function updateCount() {
      var length = ($text.val() || '').replace(/\s/g, '').length;
      $count.text('已输入 ' + length + ' 字');
    }
    $text.on('input propertychange', updateCount);
    updateCount();
  }
  enhanceEditor();
  $('.typecho-post-area').on('click', '.message.notice .yes', function () { setTimeout(enhanceEditor, 0); });
});
</script>
        <?php
    }
}

Typecho_Plugin::factory('admin/write-post.php')->bottom = array('QQChannel_Admin_Editor', 'render');
Typecho_Plugin::factory('admin/write-page.php')->bottom = array('QQChannel_Admin_Editor', 'render');

function themeInit($archive) {
    $request = $archive->request;
    if (!$request->isPost()) return;
    $action = $request->get('qqchannel_feed');
    if (!in_array($action, array('publish', 'upload'))) return;
    $user = Typecho_Widget::widget('Widget_User');
    if (!$user->hasLogin()) qqchannel_feed_response($archive, false, '请先登录');
    $token = Typecho_Cookie::get('qc_feed_token');
    if (!$token || !hash_equals($token, $request->get('_qc', ''))) {
        qqchannel_feed_response($archive, false, '安全校验失败，请刷新页面重试');
    }
    if ($action === 'upload') qqchannel_feed_upload($archive);
    qqchannel_feed_publish($archive);
}
