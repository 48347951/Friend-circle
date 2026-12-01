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

    $footerText = new Typecho_Widget_Helper_Form_Element_Text(
        'footerText', NULL, NULL,
        _t('页脚附加文字'), _t('可填写备案号等，支持 HTML')
    );
    $form->addInput($footerText);
}

/**
 * 文章自定义字段：缩略图
 */
function themeFields($layout) {
    $thumb = new Typecho_Widget_Helper_Form_Element_Text(
        'thumb', NULL, NULL,
        _t('文章配图'), _t('填写图片地址，将在首页文章卡片中展示，例如 https://example.com/pic.jpg')
    );
    $layout->addItem($thumb);
}

/**
 * 头像地址（国内可访问的 Cravatar）
 */
function qqchannel_avatar($mailHash, $size = 48) {
    return 'https://cravatar.cn/avatar/' . $mailHash . '?s=' . $size . '&d=mm';
}
