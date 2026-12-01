<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 主题后台设置
 */
function themeConfig($form) {
    $bannerSlogan = new Typecho_Widget_Helper_Form_Element_Text(
        'bannerSlogan', NULL, NULL,
        _t('横幅副标题'), _t('显示在站点名称下方，留空则使用站点描述')
    );
    $form->addInput($bannerSlogan);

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
        _t('博主名称'), _t('显示在左上角和博主信息卡片，留空使用站点名称')
    );
    $form->addInput($ownerName);

    $ownerBio = new Typecho_Widget_Helper_Form_Element_Textarea(
        'ownerBio', NULL, NULL,
        _t('博主简介'), _t('显示在博主信息卡片中，支持换行')
    );
    $form->addInput($ownerBio);

    $ownerAvatar = new Typecho_Widget_Helper_Form_Element_Text(
        'ownerAvatar', NULL, NULL,
        _t('博主头像地址'), _t('可填写图片 URL，或使用后台主题设置页面的头像上传工具')
    );
    $form->addInput($ownerAvatar);

    $footerText = new Typecho_Widget_Helper_Form_Element_Text(
        'footerText', NULL, NULL,
        _t('页脚附加文字'), _t('可填写备案号等，支持 HTML')
    );
    $form->addInput($footerText);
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

function qqchannel_avatar($mailHash, $size = 48) {
    return 'https://cravatar.cn/avatar/' . $mailHash . '?s=' . $size . '&d=mm';
}

function qqchannel_owner_avatar($options, $size = 96) {
    if (!empty($options->ownerAvatar)) return $options->ownerAvatar;
    return qqchannel_avatar(md5(strtolower(trim($options->adminEmail))), $size);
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
    if ($text === '') qqchannel_feed_response($archive, false, '动态内容不能为空');
    $title = trim($request->get('title', ''));
    if ($title === '') $title = Typecho_Common::subStr(strip_tags($text), 0, 30, '...');
    $db = Typecho_Db::get();
    $now = $options->time;
    $cid = $db->query($db->insert('table.contents')->rows(array(
        'title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), 'slug' => NULL, 'created' => $now, 'modified' => $now,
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
    qqchannel_feed_response($archive, true, '发布成功', $options->siteUrl);
}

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
