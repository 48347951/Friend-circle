<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="<?php $this->options->charset(); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title><?php $this->archiveTitle(array(
    'category' => _t('分类 %s 下的文章'),
    'search'   => _t('包含关键字 %s 的文章'),
    'tag'      => _t('标签 %s 下的文章'),
    'author'   => _t('%s 发布的文章')
), '', ' - '); ?><?php $this->options->title(); ?></title>
<?php
$headerRule = NULL;
if ($this->is('single')) {
    $headerFields = $this->fields;
    if ($headerFields->visibility === 'login' && !$this->user->hasLogin()) $headerRule = 'description=';
}
$this->header($headerRule);
?>
<style>
  :root{
    --bg:#f2f2f2;--sidebar-bg:#f7f7f8;--card:#fff;
    --text:#1a1c1e;--sub:rgba(60,60,67,.56);--line:#ececec;
    --blue:#2b64f5;--radius:8px;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  body{
    font-family:system-ui,-apple-system,"PingFang SC","Microsoft YaHei","Hiragino Sans GB","Segoe UI",sans-serif;
    background:var(--bg);color:var(--text);font-size:14px;-webkit-font-smoothing:antialiased;
  }
  button,input,textarea{font-family:inherit}
  svg{display:block}
  a{color:inherit;text-decoration:none}
  img{max-width:100%}
  ::-webkit-scrollbar{width:8px;height:8px}
  ::-webkit-scrollbar-thumb{background:#d4d4d7;border-radius:99px}
  ::-webkit-scrollbar-track{background:transparent}
  .app{display:flex;align-items:flex-start;min-height:100vh}

  /* 左侧栏 */
  .sidebar{
    width:232px;flex-shrink:0;height:100vh;position:sticky;top:0;
    background:var(--sidebar-bg);border-right:1px solid #efeff0;
    display:flex;flex-direction:column;padding:16px 12px 14px;overflow-y:auto;
  }
  .brand{display:flex;align-items:center;gap:9px;padding:4px 8px 16px;font-size:17px;font-weight:700;color:#111}
  .brand a{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .brand-mark{width:26px;height:26px;border-radius:50%;background:#121212;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
  .brand-mark svg{width:15px;height:15px;color:#fff}
  .brand-mark img{width:100%;height:100%;object-fit:cover}
  .owner-chip{position:relative;z-index:1;display:flex;align-items:center;gap:9px;margin-bottom:12px}
  .owner-chip img{width:42px;height:42px;border-radius:50%;object-fit:cover;flex-shrink:0;background:#fff}
  .owner-chip strong{display:block;font-size:14px;color:#29292e}
  .owner-chip small{display:block;margin-top:3px;font-size:11px;color:#85858c;line-height:1.5;max-width:150px}
  .feed-form{padding:0 16px 14px}
  .feed-form input[type=text],.feed-form textarea,.feed-form select{
    width:100%;border:1px solid #e5e5e8;border-radius:8px;background:#fff;
    padding:9px 11px;font-size:13px;outline:none;margin-bottom:8px;
  }
  .feed-form textarea{min-height:88px;resize:vertical;line-height:1.7}
  .feed-form input:focus,.feed-form textarea:focus{border-color:#b9cffb}
  .feed-form-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
  .feed-form-row select{flex:1;min-width:120px;margin:0}
  .feed-submit{height:34px;padding:0 18px;border:none;border-radius:17px;background:var(--blue);color:#fff;font-size:13px;cursor:pointer}
  .feed-upload{position:relative;overflow:hidden;display:inline-flex;align-items:center;height:34px;padding:0 12px;border-radius:17px;background:#f0f2f5;color:#555;font-size:12px;cursor:pointer}
  .feed-upload input{position:absolute;inset:0;opacity:0;cursor:pointer}
  .feed-preview{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}
  .feed-preview img,.feed-preview video{width:110px;height:82px;object-fit:cover;border-radius:8px;background:#eee}
  .feed-message{font-size:12px;color:#777;width:100%}
  .post-visibility{display:inline-flex;align-items:center;height:20px;padding:0 7px;border-radius:5px;background:#fff6df;color:#9a6a16;font-size:11px;margin-left:6px}
  .feed-locked{padding:22px 20px;color:#777;font-size:13px}
  .feed-locked a{color:var(--blue)}
  .side-search{
    display:flex;align-items:center;gap:8px;height:34px;margin:0 4px 18px;
    padding:0 12px;border-radius:17px;background:#fff;border:1px solid #ebebec;
  }
  .side-search:focus-within{border-color:#d5d5d8;box-shadow:0 1px 4px rgba(0,0,0,.05)}
  .side-search svg{width:15px;height:15px;flex-shrink:0;color:#aaaab0}
  .side-search input{flex:1;min-width:0;border:none;outline:none;background:transparent;font-size:13px;color:var(--text)}
  .side-search input::placeholder{color:#9a9aa0}
  .nav-title{display:flex;align-items:center;justify-content:space-between;padding:8px 10px 6px;font-size:12px;color:#8a8a8e}
  .nav-title svg{width:12px;height:12px;color:#b0b0b4}
  .nav-group{margin-bottom:6px}
  .nav-item{
    display:flex;align-items:center;gap:10px;height:40px;padding:0 10px;
    border-radius:8px;color:#333;font-size:14px;margin-bottom:2px;transition:background .15s;
  }
  .nav-item:hover{background:#ececed}
  .nav-item.active{background:#fff;font-weight:600;color:#1a1c1e;box-shadow:0 1px 3px rgba(0,0,0,.06)}
  .nav-item > svg{width:18px;height:18px;color:#5f5f66;flex-shrink:0}
  .nav-item .badge{margin-left:auto;font-size:11px;color:#9a9aa0}
  .login-card{
    position:relative;margin-top:auto;border-radius:12px;padding:14px 14px 12px;
    background:linear-gradient(160deg,#fdf0f4 0%,#f2f4fd 55%,#e9f1ff 100%);overflow:hidden;
  }
  .login-card h4{position:relative;z-index:1;font-size:14px;font-weight:600;margin-bottom:6px;max-width:150px}
  .login-card p{position:relative;z-index:1;font-size:11px;line-height:1.8;color:#8a8a8e;max-width:108px}
  .login-art{position:absolute;right:2px;top:20px;width:72px;height:72px;pointer-events:none}
  .login-btn{
    position:relative;z-index:1;display:block;text-align:center;margin-top:10px;
    height:34px;line-height:34px;border-radius:17px;background:var(--blue);
    color:#fff;font-size:13px;cursor:pointer;border:none;width:100%;transition:background .15s;
  }
  .login-btn:hover{background:#1f56e0}
  .login-card .logout-link{display:block;text-align:center;font-size:11px;color:#9a9aa0;margin-top:8px}
  .login-card .logout-link:hover{color:var(--blue)}

  /* 移动端顶栏 */
  .mobile-bar{
    display:none;align-items:center;gap:10px;height:52px;padding:0 14px;
    background:#fff;border-bottom:1px solid #eee;position:sticky;top:0;z-index:30;
  }
  .mobile-bar .brand{padding:0;font-size:16px}
  .mobile-bar .brand-mark{width:24px;height:24px}
  .mobile-bar .spacer{margin-left:auto}
  .mobile-bar button{
    width:32px;height:32px;border:none;background:#f4f4f5;border-radius:50%;
    display:grid;place-items:center;color:#555;cursor:pointer;
  }
  .mobile-bar button svg{width:16px;height:16px}
  .mobile-search{display:none;padding:10px 14px;background:#fff;border-bottom:1px solid #eee}
  .mobile-search.show{display:block}
  .mobile-search form{display:flex;gap:8px}
  .mobile-search input{
    flex:1;height:36px;border:1px solid #e5e5e8;border-radius:8px;
    padding:0 12px;font-size:13px;outline:none;background:#fafafa;
  }
  .mobile-search button{height:36px;padding:0 16px;border:none;border-radius:8px;background:var(--blue);color:#fff;font-size:13px;cursor:pointer}

  /* 主区域 */
  .main{flex:1;min-width:0;padding:20px 24px 60px}
  .content{max-width:1000px;margin:0 auto}

  /* 频道横幅 */
  .banner{
    position:relative;height:92px;border-radius:var(--radius);overflow:hidden;
    background:linear-gradient(100deg,#d9c8bc,#e9d9cd 55%,#d3b9a8);
  }
  .banner-art{position:absolute;right:0;top:0;height:100%;width:320px;pointer-events:none}
  .banner-shade{
    position:absolute;inset:0;
    background:linear-gradient(90deg,rgba(214,195,181,.99) 0%,rgba(214,195,181,.94) 30%,rgba(214,195,181,.45) 58%,rgba(214,195,181,.05) 82%,rgba(214,195,181,0) 100%);
  }
  .banner-inner{position:relative;z-index:2;height:100%;display:flex;align-items:center;gap:12px;padding:0 20px}
  .guild-avatar{
    width:48px;height:48px;border-radius:8px;background:#fff;flex-shrink:0;
    display:grid;place-items:center;box-shadow:0 1px 4px rgba(0,0,0,.14);
  }
  .guild-avatar svg{width:38px;height:38px}
  .guild-meta{min-width:0}
  .guild-name{display:flex;align-items:center;gap:7px;font-size:20px;font-weight:600;color:#1a1c1e;white-space:nowrap}
  .official{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:500;color:#3a3a3e}
  .official svg{width:12px;height:12px;color:var(--blue)}
  .guild-members{display:flex;align-items:center;gap:4px;margin-top:5px;font-size:12px;color:#4c4c52;font-weight:500}
  .guild-members svg{width:13px;height:13px;flex-shrink:0}
  .guild-members .slogan{max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:400}
  .guild-members .sep{opacity:.45;margin:0 2px}
  .join-pill{
    margin-left:6px;display:inline-flex;align-items:center;height:28px;padding:0 14px;
    border-radius:14px;border:none;background:rgba(255,255,255,.62);font-size:12px;
    font-weight:600;color:#1a1c1e;cursor:pointer;white-space:nowrap;transition:.15s;
  }
  .join-pill:hover{background:#fff}
  .share-btn{
    margin-left:auto;width:32px;height:32px;border-radius:50%;border:none;
    background:rgba(255,255,255,.55);display:grid;place-items:center;color:#222;cursor:pointer;transition:.15s;flex-shrink:0;
  }
  .share-btn:hover{background:#fff}
  .share-btn svg{width:16px;height:16px}

  /* 两栏 */
  .columns{display:grid;grid-template-columns:minmax(0,1fr) 264px;gap:12px;margin-top:12px;align-items:start}
  .feed-col{background:var(--card);border-radius:var(--radius);overflow:hidden;min-width:0}

  /* 发帖条 */
  .publish{
    display:flex;align-items:center;gap:10px;height:48px;margin:14px 16px 8px;
    padding:0 12px;border:1px solid #ededee;border-radius:10px;background:#fafafa;
  }
  .publish-avatar{width:26px;height:26px;border-radius:50%;background:#eef2fb;display:grid;place-items:center;flex-shrink:0;overflow:hidden}
  .publish-avatar svg{width:22px;height:22px}
  .publish-avatar img{width:100%;height:100%;object-fit:cover}
  .publish-placeholder{font-size:13px;color:#9a9aa0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .publish-placeholder a:hover{color:var(--blue)}
  .publish-tools{margin-left:auto;display:flex;align-items:center;gap:14px;color:#a3a3a8;flex-shrink:0}
  .publish-tools a{color:inherit;cursor:pointer;transition:color .15s}
  .publish-tools a:hover{color:#555}
  .publish-tools svg{width:19px;height:19px}

  /* 标签页 */
  .tabs{display:flex;align-items:center;gap:2px;padding:0 12px;border-bottom:1px solid #f3f3f4;overflow-x:auto;scrollbar-width:none}
  .tabs::-webkit-scrollbar{display:none}
  .tab{flex-shrink:0;padding:10px 12px 12px;font-size:15px;color:#5f5f66;white-space:nowrap;transition:color .15s}
  .tab:hover{color:#222}
  .tab.active{color:#1a1c1e;font-weight:600}

  /* 文章卡片 */
  .post{padding:16px 20px;border-bottom:1px solid #f4f4f5}
  .post:last-child{border-bottom:none}
  .post-head{display:flex;align-items:center;gap:8px}
  .avatar{width:24px;height:24px;border-radius:50%;flex-shrink:0;overflow:hidden;background:#e9edf6;display:block}
  .avatar img{width:100%;height:100%;object-fit:cover;display:block}
  .post-meta{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--sub);min-width:0;flex-wrap:wrap}
  .post-meta .name{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .post-meta a.name:hover{color:var(--blue)}
  .chip{
    font-size:11px;color:#8a8a8e;background:#f5f5f6;border:1px solid #eee;
    padding:1px 8px;border-radius:99px;white-space:nowrap;
  }
  .chip a:hover{color:var(--blue)}
  .post-title{margin:10px 0 6px;font-size:16px;font-weight:600;line-height:1.5}
  .post-title a:hover{color:var(--blue)}
  .post-body{font-size:14px;line-height:1.72;color:#444;word-break:break-word}
  .post-media{margin-top:10px}
  .post-media img{width:320px;max-width:100%;border-radius:8px;display:block;border:1px solid #f0f0f1}
  .post-actions{display:flex;align-items:center;gap:26px;margin-top:12px;color:#8e8e93}
  .act{display:flex;align-items:center;gap:5px;color:inherit;font-size:12px;transition:color .15s}
  .act svg{width:18px;height:18px}
  a.act:hover{color:var(--blue)}

  /* 分页 */
  .page-nav{display:flex;align-items:center;justify-content:center;gap:8px;padding:16px;flex-wrap:wrap}
  .page-nav a,.page-nav span{
    min-width:30px;height:30px;padding:0 10px;display:inline-flex;align-items:center;justify-content:center;
    border-radius:8px;font-size:13px;color:#5f5f66;background:#f7f7f8;border:1px solid #eee;
  }
  .page-nav a:hover{border-color:#cfdcf8;color:var(--blue)}
  .page-nav .current{background:var(--blue);border-color:var(--blue);color:#fff}
  .page-nav span{border:none;background:transparent}
  .archive-tip{padding:16px 20px 4px;font-size:13px;color:var(--sub)}
  .archive-tip b{color:var(--blue);font-weight:600}
  .empty{padding:60px 20px;text-align:center;color:#9a9aa0;font-size:13px}

  /* 文章正文 */
  .single{padding:20px 22px}
  .single-title{margin:12px 0 4px;font-size:22px;font-weight:700;line-height:1.5}
  .post-content{margin-top:14px;font-size:15px;line-height:1.85;color:#333;word-break:break-word}
  .post-content p{margin:0 0 14px}
  .post-content h2,.post-content h3,.post-content h4{margin:24px 0 12px;line-height:1.5;font-weight:600}
  .post-content h2{font-size:19px}.post-content h3{font-size:17px}.post-content h4{font-size:15px}
  .post-content ul,.post-content ol{margin:0 0 14px 22px}
  .post-content blockquote{
    margin:0 0 14px;padding:10px 14px;border-left:3px solid var(--blue);
    background:#f5f8ff;border-radius:0 8px 8px 0;color:#555;font-size:14px;
  }
  .post-content blockquote p{margin:0}
  .post-content img{border-radius:8px;margin:6px 0}
  .post-content video{max-width:100%;border-radius:8px;margin:6px 0;background:#111}
  .post-content a{color:var(--blue);border-bottom:1px solid rgba(43,100,245,.25)}
  .post-content a:hover{border-bottom-color:var(--blue)}
  .post-content pre{
    background:#f6f7f9;border:1px solid #eee;border-radius:8px;
    padding:14px;overflow-x:auto;font-size:13px;line-height:1.7;margin:0 0 14px;
  }
  .post-content code{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:.92em}
  .post-content :not(pre) > code{background:#f2f3f5;padding:2px 6px;border-radius:5px;color:#c7254e}
  .post-content table{width:100%;border-collapse:collapse;margin:0 0 14px;font-size:13px}
  .post-content th,.post-content td{border:1px solid #eee;padding:8px 10px;text-align:left}
  .post-content th{background:#fafafa}
  .post-content hr{border:none;border-top:1px solid #eee;margin:22px 0}
  .post-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px;padding-top:14px;border-top:1px solid #f2f2f3}
  .post-tags a{
    font-size:12px;color:#7a8aa5;background:#f5f7fb;border:1px solid #e9edf5;
    padding:4px 12px;border-radius:99px;transition:.15s;
  }
  .post-tags a:hover{color:var(--blue);border-color:#cfdcf8}
  .post-nav{display:flex;gap:12px;padding:16px 22px;border-top:1px solid #f4f4f5;font-size:13px}
  .post-nav > div{flex:1;min-width:0;color:#9a9aa0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .post-nav a{color:#5f5f66}
  .post-nav a:hover{color:var(--blue)}
  .post-nav .next{text-align:right}

  /* 评论区 */
  .comments{padding:18px 22px 22px;border-top:1px solid #f4f4f5}
  .comments > h3{font-size:15px;font-weight:600;margin-bottom:6px}
  .comment-list{list-style:none}
  .comment-list > li{padding:14px 0;border-bottom:1px solid #f6f6f7}
  .comment-item{display:flex;gap:10px}
  .comment-item .avatar{width:32px;height:32px}
  .comment-main{flex:1;min-width:0}
  .comment-meta{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--sub);flex-wrap:wrap}
  .comment-author{font-size:13px;font-weight:600;color:#333}
  .comment-owner{font-size:10px;color:var(--blue);background:#eef3ff;border-radius:4px;padding:1px 5px}
  .comment-reply{margin-left:auto}
  .comment-reply a{color:#9a9aa0;font-size:12px}
  .comment-reply a:hover{color:var(--blue)}
  .comment-content{margin-top:6px;font-size:14px;line-height:1.75;color:#333;word-break:break-word}
  .comment-content p{margin:0 0 8px}
  .comment-children{margin:12px 0 0 42px;padding-left:12px;border-left:2px solid #f0f0f2;list-style:none}
  .comment-children li{padding:10px 0}
  .comment-await{font-size:12px;color:#e6a23c;margin-left:6px}
  .respond{margin-top:18px;background:#fafafb;border:1px solid #f0f0f2;border-radius:10px;padding:16px}
  .respond h3{font-size:14px;font-weight:600;margin-bottom:12px}
  .respond .cancel-comment-reply{margin-bottom:10px;font-size:12px}
  .respond .cancel-comment-reply a{color:var(--blue)}
  .respond input[type=text],.respond input[type=email],.respond input[type=url]{
    width:100%;height:36px;border:1px solid #e5e5e8;border-radius:8px;background:#fff;
    padding:0 12px;font-size:13px;outline:none;margin-bottom:10px;transition:border-color .15s;
  }
  .respond textarea{
    width:100%;min-height:110px;border:1px solid #e5e5e8;border-radius:8px;background:#fff;
    padding:10px 12px;font-size:13px;line-height:1.7;outline:none;resize:vertical;transition:border-color .15s;
  }
  .respond input:focus,.respond textarea:focus{border-color:#b9cffb}
  .respond .fields{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}
  .respond .submit{
    margin-top:12px;height:36px;padding:0 24px;border:none;border-radius:18px;
    background:var(--blue);color:#fff;font-size:13px;cursor:pointer;transition:background .15s;
  }
  .respond .submit:hover{background:#1f56e0}
  .respond .login-tip{font-size:13px;color:var(--sub)}
  .respond .login-tip a{color:var(--blue)}

  /* 右侧栏 */
  .right-col{display:flex;flex-direction:column;gap:12px;min-width:0}
  .panel{background:var(--card);border-radius:var(--radius);padding:14px}
  .panel-title{font-size:15px;font-weight:600;color:#1a1c1e;margin-bottom:8px}
  .notice-text{font-size:13px;line-height:1.8;color:#4c4c52;word-break:break-word}
  .topics{display:flex;flex-wrap:wrap;gap:8px}
  .topic{
    font-size:12px;color:#7a8aa5;background:#f7f8fa;border:1px solid #eef0f4;
    border-radius:99px;padding:5px 11px;transition:.15s;
  }
  .topic:hover{color:var(--blue);border-color:#cfdcf8;background:#f2f6ff}
  .recent-comment{display:flex;gap:8px;padding:10px 0;border-top:1px solid #f4f4f5}
  .recent-comment:first-of-type{border-top:none;padding-top:2px}
  .recent-comment .avatar{width:22px;height:22px}
  .recent-comment .rc-main{flex:1;min-width:0}
  .recent-comment .rc-name{font-size:12px;color:#5f5f66;font-weight:500}
  .recent-comment .rc-text{
    display:block;margin-top:3px;font-size:12px;color:#9a9aa0;line-height:1.6;
    overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
  }
  .recent-comment a.rc-text:hover{color:var(--blue)}
  .info-row{display:flex;justify-content:space-between;gap:12px;font-size:12.5px;color:var(--sub);padding:6px 0}
  .info-row b{color:var(--text);font-weight:500;text-align:right}
  .site-footer{padding:26px 0 6px;text-align:center;font-size:12px;color:#a0a0a6;line-height:1.9}
  .site-footer a{color:#8a8a8e}
  .site-footer a:hover{color:var(--blue)}

  /* 响应式 */
  @media (max-width:1080px){
    .columns{grid-template-columns:minmax(0,1fr)}
    .right-col{display:none}
  }
  @media (max-width:860px){
    .sidebar{display:none}
    .mobile-bar{display:flex}
    .main{padding:12px 12px 40px}
    .banner{height:84px}
    .banner-inner{padding:0 14px;gap:10px}
    .guild-avatar{width:42px;height:42px;border-radius:7px}
    .guild-avatar svg{width:34px;height:34px}
    .guild-name{font-size:17px;gap:5px}
    .guild-members{font-size:11px;margin-top:4px}
    .guild-members .slogan{max-width:120px}
    .join-pill{height:26px;padding:0 11px;font-size:11.5px;margin-left:2px}
    .share-btn{width:28px;height:28px}
    .banner-art{width:286px}
    .publish{margin:12px 12px 6px;height:44px}
    .tabs{padding:0 8px}
    .tab{font-size:14px;padding:10px 10px 12px}
    .post{padding:14px}
    .single{padding:16px 14px}
    .single-title{font-size:19px}
    .post-content{font-size:14px}
    .comments{padding:14px}
    .respond .fields{grid-template-columns:1fr}
    .post-nav{padding:14px}
    .comment-children{margin-left:20px}
  }
  @media (max-width:520px){
    body{font-size:13px}
    .main{padding:10px 10px 36px}
    .banner{height:78px;border-radius:7px}
    .guild-avatar{width:38px;height:38px;border-radius:6px}
    .guild-avatar svg{width:31px;height:31px}
    .guild-name{font-size:16px}
    .official{font-size:10px}
    .official svg{width:10px;height:10px}
    .join-pill{padding:0 10px;height:25px}
    .share-btn{display:none}
    .banner-art{width:236px;opacity:.92}
    .publish-placeholder{font-size:12px}
    .publish-tools{gap:10px}
    .publish-tools svg{width:17px;height:17px}
    .tab{font-size:13.5px;padding:9px 9px 11px}
    .post{padding:13px 12px}
    .post-title{font-size:15px}
    .post-body{font-size:13.5px}
    .post-actions{gap:20px}
  }
  @media (max-width:380px){
    .join-pill{display:none}
    .guild-members .slogan{display:none}
  }
</style>
</head>
<body id="top">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-penguin" viewBox="0 0 64 64">
    <ellipse cx="32" cy="59" rx="14" ry="2.6" fill="#e8ecf3"/>
    <ellipse cx="32" cy="35" rx="19" ry="23" fill="#17191f"/>
    <ellipse cx="32" cy="45" rx="12" ry="13" fill="#fff"/>
    <ellipse cx="32" cy="26" rx="14.5" ry="11.5" fill="#fff"/>
    <circle cx="26.5" cy="26" r="2.4" fill="#17191f"/>
    <circle cx="37.5" cy="26" r="2.4" fill="#17191f"/>
    <circle cx="27.3" cy="25.2" r=".8" fill="#fff"/>
    <circle cx="38.3" cy="25.2" r=".8" fill="#fff"/>
    <path d="M28.8 30.4q3.2-1.8 6.4 0-1.2 3.8-3.2 3.8t-3.2-3.8Z" fill="#f5a623"/>
    <path d="M20.5 37.5q11.5 5.2 23 0l1.2 4.6q-12.7 5.8-25.4 0l1.2-4.6Z" fill="#2b64f5"/>
    <path d="M43.5 40.2l4.2 9.2-3.8 1.6-3.3-9.2Z" fill="#2b64f5"/>
    <path d="M18.8 50.5q-4 2.4-2.4 5.4 3 .9 5-2.7Z" fill="#f5a623"/>
    <path d="M45.2 50.5q4 2.4 2.4 5.4-3 .9-5-2.7Z" fill="#f5a623"/>
  </symbol>
  <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>
  </symbol>
  <symbol id="i-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <path d="m6 9 6 6 6-6"/>
  </symbol>
  <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="m4 11 8-7 8 7v8a2 2 0 0 1-2 2h-4v-6h-4v6H6a2 2 0 0 1-2-2Z"/>
  </symbol>
  <symbol id="i-folder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <path d="M3.5 7a2 2 0 0 1 2-2h4l2 2.5h7a2 2 0 0 1 2 2V17a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2V7Z"/>
  </symbol>
  <symbol id="i-share" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <path d="M14 5h5v5M19 5l-9 9"/><path d="M19 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4"/>
  </symbol>
  <symbol id="i-comment" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
    <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-5A8 8 0 1 1 21 12Z"/>
  </symbol>
  <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
    <circle cx="9" cy="8" r="3.2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M17.5 13.6a5.5 5.5 0 0 1 3 5.4"/>
  </symbol>
  <symbol id="i-verified" viewBox="0 0 24 24" fill="currentColor">
    <path d="M12 2.5 15 4l3-.1 1.5 2.6 2.5 1.7-.7 3 .7 3-2.5 1.7L18 20.1l-3-.1-3 1.5-3-1.5-3 .1-1.5-2.6L2.2 15l.7-3-.7-3 2.5-1.7L6.2 4.3H9l3-1.8Z"/>
    <path d="m8.4 12.1 2.3 2.3 4.6-4.9" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  </symbol>
  <symbol id="i-rss" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
    <circle cx="6" cy="18" r="1.6" fill="currentColor" stroke="none"/>
    <path d="M4 11a9 9 0 0 1 9 9M4 5a15 15 0 0 1 15 15"/>
  </symbol>
  <symbol id="i-edit" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
  </symbol>
  <symbol id="i-top" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 19V5m-6 6 6-6 6 6"/>
  </symbol>
  <symbol id="i-read" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5Z"/><path d="M4 20.5V5.5M20 18v3H6.5"/>
  </symbol>
</svg>

<header class="mobile-bar">
  <div class="brand">
    <div class="brand-mark">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8" fill="#fff"/><circle cx="12" cy="12" r="3.4" fill="#111"/></svg>
    </div>
    <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
  </div>
  <span class="spacer"></span>
  <button id="mobileSearchBtn" aria-label="搜索" type="button"><svg><use href="#i-search"/></svg></button>
</header>
<div class="mobile-search" id="mobileSearch">
  <form method="get" action="<?php $this->options->siteUrl(); ?>">
    <input type="text" name="s" placeholder="搜索文章…" value="<?php echo htmlspecialchars((string)$this->request->filter('html')->s, ENT_QUOTES, 'UTF-8'); ?>">
    <button type="submit">搜索</button>
  </form>
</div>

<div class="app">
  <!-- 左侧栏 -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-mark"><img src="<?php echo htmlspecialchars(qqchannel_owner_avatar($this->options, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="博主头像"></div>
      <a href="<?php $this->options->siteUrl(); ?>"><?php echo htmlspecialchars((string)($this->options->ownerName ?: $this->options->title), ENT_QUOTES, 'UTF-8'); ?></a>
    </div>

    <form class="side-search" method="get" action="<?php $this->options->siteUrl(); ?>" role="search">
      <svg><use href="#i-search"/></svg>
      <input type="text" name="s" placeholder="全站搜索" aria-label="全站搜索" value="<?php echo htmlspecialchars((string)$this->request->filter('html')->s, ENT_QUOTES, 'UTF-8'); ?>">
    </form>

    <div class="nav-group">
      <div class="nav-title"><span>主页导航</span><svg><use href="#i-chevron"/></svg></div>
      <a class="nav-item<?php if ($this->is('index')) echo ' active'; ?>" href="<?php $this->options->siteUrl(); ?>">
        <svg><use href="#i-home"/></svg>全部文章
      </a>
    </div>

    <div class="nav-group">
      <div class="nav-title"><span>频道分类</span><svg><use href="#i-chevron"/></svg></div>
      <?php $this->widget('Widget_Metas_Category_List')->to($navCats); ?>
      <?php while ($navCats->next()): ?>
      <a class="nav-item<?php if ($this->is('category', $navCats->mid)) echo ' active'; ?>" href="<?php $navCats->permalink(); ?>">
        <svg><use href="#i-folder"/></svg>
        <span><?php $navCats->name(); ?></span>
        <span class="badge"><?php $navCats->count(); ?></span>
      </a>
      <?php endwhile; ?>
    </div>

    <div class="login-card">
      <svg class="login-art" viewBox="0 0 80 80" aria-hidden="true">
        <defs>
          <linearGradient id="boxGrad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#7fa8ff"/><stop offset="1" stop-color="#3b6df0"/>
          </linearGradient>
          <linearGradient id="lidGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#b3cbff"/><stop offset="1" stop-color="#6d95f6"/>
          </linearGradient>
        </defs>
        <ellipse cx="40" cy="70" rx="23" ry="3.5" fill="#cbb7d6" opacity=".35"/>
        <path d="M18 46h44l-5 21H23Z" fill="url(#boxGrad)"/>
        <path d="M18 46h44v5H18Z" fill="#2f5cd8" opacity=".45"/>
        <path d="M22 44 50 30l14 7-28 13Z" fill="url(#lidGrad)"/>
        <path d="M50 30l6-6 12 5-4 8Z" fill="#c6d9ff"/>
        <path d="M24 44q-5-9 2-12 6-2 8 6" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
        <circle cx="57" cy="22" r="2" fill="#ffd76e"/>
        <path d="M63 32l1.5 4 4 1.5-4 1.5-1.5 4-1.5-4-4-1.5 4-1.5Z" fill="#ffd76e"/>
        <path d="M27 18l1.2 3 3 1.2-3 1.2-1.2 3-1.2-3-3-1.2 3-1.2Z" fill="#fff"/>
        <path d="M67 12c2 0 3 1 3 3 0 3-3 5-3 5s-3-2-3-5c0-2 1-3 3-3Z" fill="#ff9db5" opacity=".9"/>
      </svg>
      <div class="owner-chip">
        <img src="<?php echo htmlspecialchars(qqchannel_owner_avatar($this->options, 96), ENT_QUOTES, 'UTF-8'); ?>" alt="博主头像">
        <div><strong><?php echo htmlspecialchars((string)($this->options->ownerName ?: $this->options->title), ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars((string)($this->options->ownerBio ?: $this->options->description), ENT_QUOTES, 'UTF-8'); ?></small></div>
      </div>
      <?php if ($this->user->hasLogin()): ?>
        <h4>欢迎回来</h4>
        <p><?php $this->user->screenName(); ?><br>今天也别忘了记录生活</p>
        <a class="login-btn" href="<?php $this->options->adminUrl(); ?>">进入后台</a>
        <a class="logout-link" href="<?php $this->options->logoutUrl(); ?>">退出登录</a>
      <?php else: ?>
        <?php
          $aboutTitle = $this->options->aboutTitle ?: '登录之后可以';
          $aboutText = $this->options->aboutText ?: "查看你的频道动态\n创建你的频道\n参与互动交流";
        ?>
        <h4><?php echo htmlspecialchars((string)$aboutTitle, ENT_QUOTES, 'UTF-8'); ?></h4>
        <p><?php echo nl2br(htmlspecialchars((string)$aboutText, ENT_QUOTES, 'UTF-8')); ?></p>
        <a class="login-btn" href="<?php $this->options->loginUrl(); ?>">登录</a>
      <?php endif; ?>
    </div>
  </aside>

  <!-- 主区域 -->
  <main class="main">
    <div class="content">

      <!-- 站点横幅 -->
      <header class="banner">
        <svg class="banner-art" viewBox="0 0 320 92" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
          <defs>
            <linearGradient id="teaGrad" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#c98f61"/><stop offset="1" stop-color="#9a6238"/>
            </linearGradient>
          </defs>
          <g fill="#fff">
            <circle cx="28" cy="22" r="14" opacity=".16"/><circle cx="64" cy="66" r="9" opacity=".12"/>
            <circle cx="104" cy="14" r="6" opacity=".18"/><circle cx="150" cy="70" r="5" opacity=".13"/>
            <circle cx="268" cy="18" r="11" opacity=".15"/><circle cx="298" cy="58" r="7" opacity=".12"/>
            <circle cx="232" cy="8" r="5" opacity=".2"/>
          </g>
          <rect x="0" y="78" width="320" height="14" fill="#b99b83" opacity=".28"/>
          <ellipse cx="128" cy="77" rx="15" ry="3.6" fill="#b99b83" opacity=".25"/>
          <ellipse cx="129" cy="67" rx="13" ry="9" fill="#f6c945"/>
          <circle cx="121" cy="56.5" r="8.6" fill="#f9d45e"/>
          <path d="M114.5 56q-5.5-1-6.5 2.4 4.4 2.2 6.5 0Z" fill="#f19a3e"/>
          <circle cx="122.5" cy="54" r="1.3" fill="#3a2a14"/>
          <ellipse cx="198" cy="81" rx="27" ry="4.4" fill="#b0927b" opacity=".3"/>
          <ellipse cx="174" cy="58" rx="6.5" ry="12" fill="#2e2f36" transform="rotate(22 174 58)"/>
          <ellipse cx="220" cy="57" rx="6" ry="11" fill="#2e2f36" transform="rotate(-22 220 57)"/>
          <ellipse cx="198" cy="54" rx="27" ry="27" fill="#33343b"/>
          <ellipse cx="198" cy="61" rx="17" ry="16" fill="#f7f1e8"/>
          <ellipse cx="189" cy="81" rx="6.4" ry="3" fill="#f5a623"/>
          <ellipse cx="207" cy="81" rx="6.4" ry="3" fill="#f5a623"/>
          <ellipse cx="198" cy="34" rx="15" ry="11" fill="#fffaf2"/>
          <circle cx="192" cy="34" r="1.8" fill="#2b2c32"/><circle cx="204" cy="34" r="1.8" fill="#2b2c32"/>
          <circle cx="192.6" cy="33.4" r=".6" fill="#fff"/><circle cx="204.6" cy="33.4" r=".6" fill="#fff"/>
          <path d="M195 38.5q3-1.4 6 0-1 3.4-3 3.4t-3-3.4Z" fill="#f5a623"/>
          <circle cx="187" cy="39.5" r="2.6" fill="#f3b8b8" opacity=".75"/>
          <circle cx="209" cy="39.5" r="2.6" fill="#f3b8b8" opacity=".75"/>
          <path d="M180.5 44q17.5 5.6 35 0l1.3 4.6q-18.8 6.2-37.6 0Z" fill="#4f7df3"/>
          <path d="M182.5 47.5l-4.5 10.5 4.8 1.7 3.6-10.2Z" fill="#4f7df3"/>
          <rect x="222" y="47" width="20" height="4" rx="2" fill="#efe2d0"/>
          <path d="M223 51h20l-2.8 25.5q-7.2 2.6-14.4 0Z" fill="#f8efdf"/>
          <path d="M225.4 62h15.2l-2.2 13.6q-5.4 2-10.8 0Z" fill="url(#teaGrad)"/>
          <circle cx="229" cy="71" r="1.7" fill="#7a4e2c"/><circle cx="233" cy="74" r="1.6" fill="#7a4e2c"/>
          <circle cx="235.5" cy="68.5" r="1.4" fill="#7a4e2c"/>
          <path d="M233 47l5-11" stroke="#e8894a" stroke-width="3" stroke-linecap="round"/>
          <g fill="#fff">
            <path d="M158 18l1.6 4.4 4.4 1.6-4.4 1.6-1.6 4.4-1.6-4.4-4.4-1.6 4.4-1.6Z" opacity=".8"/>
            <path d="M250 12l1.3 3.5 3.5 1.3-3.5 1.3-1.3 3.5-1.3-3.5-3.5-1.3 3.5-1.3Z" opacity=".75"/>
          </g>
        </svg>
        <div class="banner-shade"></div>
        <div class="banner-inner">
          <div class="guild-avatar"><svg><use href="#i-penguin"/></svg></div>
          <div class="guild-meta">
            <div class="guild-name">
              <?php $this->options->title(); ?>
              <span class="official"><svg><use href="#i-verified"/></svg>博主</span>
            </div>
            <div class="guild-members">
              <svg><use href="#i-users"/></svg>
              <?php $this->widget('Widget_Stat')->to($stat); ?>
              <b><?php echo $stat->publishedPostsNum; ?></b>&nbsp;篇文章
              <span class="sep">·</span>
              <span class="slogan"><?php echo htmlspecialchars((string)($this->options->bannerSlogan ?: $this->options->description), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          </div>
          <a class="join-pill" href="<?php $this->options->feedUrl(); ?>" target="_blank" rel="noopener">订阅 RSS</a>
          <button class="share-btn" id="shareBtn" type="button" title="复制本页链接" aria-label="分享"><svg><use href="#i-share"/></svg></button>
        </div>
      </header>

      <div class="columns">
        <section class="feed-col">
          <div class="publish">
            <span class="publish-avatar">
              <img src="<?php echo htmlspecialchars(qqchannel_owner_avatar($this->options, 64), ENT_QUOTES, 'UTF-8'); ?>" alt="">
            </span>
            <span class="publish-placeholder"><?php if ($this->user->hasLogin()): ?>分享你的新鲜事…<?php else: ?><a href="<?php $this->options->loginUrl(); ?>">登录</a> 后即可发布动态和参与评论<?php endif; ?></span>
            <?php if ($this->user->pass('editor', true)): ?>
            <span class="publish-tools"><a href="<?php $this->options->adminUrl('write-post.php'); ?>" title="后台撰写文章"><svg><use href="#i-edit"/></svg></a></span>
            <?php endif; ?>
          </div>
          <?php if ($this->user->hasLogin()): ?>
          <form class="feed-form" id="feedForm" method="post" action="<?php $this->options->siteUrl(); ?>" enctype="multipart/form-data">
            <input type="hidden" name="qqchannel_feed" value="publish">
            <input type="hidden" name="_qc" value="<?php echo qqchannel_feed_token(); ?>">
            <input type="text" name="title" placeholder="标题（留空自动截取正文）" maxlength="120">
            <textarea name="text" placeholder="说点什么… 支持 Markdown，图片和视频上传后会自动插入" required></textarea>
            <div class="feed-preview" id="feedPreview"></div>
            <div class="feed-form-row">
              <select name="category" aria-label="选择分类">
                <option value="0">选择分类</option>
                <?php $this->widget('Widget_Metas_Category_List')->to($feedCats); ?>
                <?php while ($feedCats->next()): ?><option value="<?php $feedCats->mid(); ?>"><?php $feedCats->name(); ?></option><?php endwhile; ?>
              </select>
              <select name="visibility" aria-label="可见范围">
                <option value="public">所有人可见</option>
                <option value="login">登录后可见</option>
              </select>
              <label class="feed-upload">图片 / 视频<input type="file" id="feedFile" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime"></label>
              <button class="feed-submit" type="submit">发布动态</button>
              <span class="feed-message" id="feedMessage"></span>
            </div>
          </form>
          <?php endif; ?>
