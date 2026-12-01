<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="<?php $this->options->charset(); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<script>
(function(){try{var t=localStorage.getItem('qqchannel-theme');if(t!=='dark'&&t!=='light')t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){document.documentElement.setAttribute('data-theme','light');}})();
</script>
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
    color-scheme:light;
    --bg:#f2f2f2;--sidebar-bg:#f7f7f8;--card:#fff;
    --text:#1a1c1e;--sub:rgba(60,60,67,.56);--line:#ececec;
    --blue:#2b64f5;--radius:8px;
  }
  html[data-theme="dark"]{
    color-scheme:dark;
    --bg:#111318;--sidebar-bg:#17191f;--card:#1d2027;
    --text:#e8eaf0;--sub:#9aa1af;--line:#2c3039;--blue:#78a2ff;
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
  .feed-form{padding:0 16px 16px;animation:qcComposerIn .18s ease}
  .feed-form[hidden]{display:none}
  @keyframes qcComposerIn{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:none}}
  .feed-form .feed-title,.feed-form select{border:1px solid #e5e5e8;border-radius:8px;background:#fff;padding:9px 11px;font-size:13px;outline:none}
  .feed-form .feed-title{width:100%;margin-bottom:8px;transition:border-color .15s,box-shadow .15s}
  .feed-form .feed-title:focus,.feed-form select:focus{border-color:#9bb8f7;box-shadow:0 0 0 3px rgba(43,100,245,.08)}
  .feed-form-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px}
  .feed-options{display:flex;gap:8px;flex:1;min-width:220px}
  .feed-options select{flex:1;min-width:0;margin:0}
  .feed-actions{display:flex;align-items:center;gap:8px;margin-left:auto}
  .feed-cancel{height:36px;padding:0 15px;border:1px solid #e3e6ec;border-radius:18px;background:#fff;color:#777;font-size:13px;cursor:pointer}
  .feed-cancel:hover{background:#f5f6f8}
  .feed-submit{height:36px;padding:0 20px;border:none;border-radius:18px;background:var(--blue);color:#fff;font-size:13px;cursor:pointer;transition:.15s}
  .feed-submit:hover{background:#1f56e0}.feed-submit:disabled{opacity:.55;cursor:wait}
  .editor-shell{overflow:hidden;border:1px solid #e3e6ec;border-radius:10px;background:#fff;transition:border-color .15s,box-shadow .15s}
  .editor-shell:focus-within{border-color:#9bb8f7;box-shadow:0 0 0 3px rgba(43,100,245,.08)}
  .editor-toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:3px;padding:6px;border-bottom:1px solid #eceef2;background:#f8f9fb}
  .editor-toolbar button,.editor-upload{display:inline-flex;align-items:center;justify-content:center;min-width:29px;height:29px;padding:0 7px;border:none;border-radius:5px;background:transparent;color:#5f6673;font-size:12px;cursor:pointer;transition:.15s}
  .editor-toolbar button:hover,.editor-upload:hover{background:#e9eef8;color:#2b64f5}
  .editor-toolbar b{font-size:14px}.editor-toolbar i,.editor-toolbar u,.editor-toolbar s{font-size:14px}
  .editor-separator{width:1px;height:18px;margin:0 3px;background:#dfe3e9}.editor-spacer{flex:1}
  .editor-upload{position:relative;overflow:hidden;background:#edf2fc;color:#466598}.editor-upload input{position:absolute;inset:0;opacity:0;cursor:pointer}
  .rich-editor{min-height:122px;max-height:420px;overflow-y:auto;padding:13px 14px;font-size:14px;line-height:1.75;color:#272a30;outline:none;word-break:break-word}
  .rich-editor:empty::before{content:attr(data-placeholder);color:#a2a7b1;pointer-events:none}
  .rich-editor p{margin:0 0 8px}.rich-editor ul,.rich-editor ol{margin:6px 0 8px 22px}
  .rich-editor blockquote{margin:8px 0;padding:8px 12px;border-left:3px solid #9bb8f7;background:#f5f7fb;color:#616875}
  .rich-editor a{color:#2b64f5}.rich-editor img{display:block;max-width:220px;max-height:180px;margin:7px 0;border-radius:7px;object-fit:cover}
  .rich-editor video{display:block;max-width:100%;width:320px;max-height:220px;margin:7px 0;border-radius:7px;background:#111}
  .editor-media-preview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:10px}
  .editor-media-preview[hidden]{display:none}
  .attachment-preview{position:relative;aspect-ratio:1;overflow:hidden;border:1px solid #e8eaf0;border-radius:8px;background:#f3f4f6}
  .attachment-preview img,.attachment-preview video{width:100%;height:100%;object-fit:cover;display:block}
  .attachment-preview .attachment-kind{position:absolute;left:5px;bottom:5px;padding:2px 6px;border-radius:4px;background:rgba(0,0,0,.58);color:#fff;font-size:10px}
  .attachment-remove{position:absolute;top:5px;right:5px;width:22px;height:22px;border:0;border-radius:50%;background:rgba(0,0,0,.62);color:#fff;font-size:16px;line-height:1;cursor:pointer}
  .attachment-remove:hover{background:#e24b4b}
  .feed-message{font-size:12px;color:#777;width:100%}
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
  .nav-title > svg{width:12px;height:12px;color:#b0b0b4}
  .theme-toggle{display:inline-flex;align-items:center;justify-content:center;width:28px;height:26px;padding:0;border:0;border-radius:7px;background:transparent;color:#858b96;cursor:pointer;transition:background .15s,color .15s}
  .theme-toggle:hover{background:#e9ebef;color:var(--blue)}
  .theme-toggle svg{width:16px;height:16px}
  .theme-toggle .theme-icon-moon{display:none}
  html[data-theme="dark"] .theme-toggle .theme-icon-sun{display:none}
  html[data-theme="dark"] .theme-toggle .theme-icon-moon{display:block}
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
  button.publish-placeholder{flex:1;min-width:0;text-align:left;border:0;background:transparent;padding:0;cursor:pointer}
  .is-compose-ready{cursor:pointer}.is-compose-ready:focus-within,.is-compose-ready:hover{border-color:#c9d7f5;background:#f7f9fd}
  .is-compose-ready .publish-avatar{color:#2b64f5}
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

  /* 朋友圈动态卡片 */
  .post{padding:16px 20px;border-bottom:1px solid #f4f4f5}
  .post:last-child{border-bottom:none}
  .post-head{display:flex;align-items:center;gap:8px}
  .avatar{width:24px;height:24px;border-radius:50%;flex-shrink:0;overflow:hidden;background:#e9edf6;display:block;object-fit:cover}
  .post-meta{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--sub);min-width:0;flex-wrap:wrap}
  .post-meta .name{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .post-meta a.name:hover{color:var(--blue)}
  .chip{font-size:11px;color:#8a8a8e;background:#f5f5f6;border:1px solid #eee;padding:1px 8px;border-radius:99px;white-space:nowrap}
  .post-title{margin:6px 0;font-size:16px;font-weight:600;line-height:1.5}
  .post-title a:hover{color:#576b95}
  .moment{display:flex;align-items:flex-start;gap:12px;padding:18px 20px}
  .moment-avatar{width:44px;height:44px;border-radius:6px;margin-top:1px}
  .moment-main{flex:1;min-width:0}
  .moment-author-row{display:flex;align-items:center;gap:6px;min-height:22px}
  .moment-author{font-size:15px;font-weight:600;color:#576b95}
  .moment-author:hover{color:#3d527d}
  .moment-author-row .post-visibility{margin-left:0}
  .moment-text{position:relative;font-size:15px;line-height:1.75;color:#202124;word-break:break-word;overflow-wrap:anywhere;overflow:hidden;transition:max-height .2s ease}
  .moment-text.is-collapsed{max-height:calc(1.75em * 6)}
  .moment-text:not(.is-collapsed){max-height:none;overflow:visible}
  .moment-text.is-collapsed::after{content:"";position:absolute;left:0;right:0;bottom:0;height:1.75em;background:linear-gradient(transparent,var(--card) 82%);pointer-events:none}
  .moment-text p{margin:0 0 8px}.moment-text p:last-child{margin-bottom:0}
  .moment-text a{color:#576b95}.moment-text img,.moment-text video{max-width:100%}
  .moment-text ul,.moment-text ol{margin:6px 0 8px 22px}
  .moment-text blockquote{margin:8px 0;padding:8px 12px;border-left:3px solid #c9d2e3;background:#f6f7f9;color:#555}
  .moment-text pre{padding:10px;background:#f6f7f9;border-radius:5px;overflow:auto}
  .moment-text-toggle,.moment-comments-toggle{border:none;background:none;padding:3px 0;color:#576b95;font-size:13px;cursor:pointer}
  .moment-text-toggle{display:none;align-items:center;gap:5px;height:26px;margin-top:4px;padding:3px 9px 3px 0;border-radius:5px;font-weight:500;line-height:20px;position:relative;z-index:1}.moment-text-toggle.show{display:inline-flex}
  .moment-text-toggle::after{content:"";width:6px;height:6px;border-right:1.5px solid currentColor;border-bottom:1.5px solid currentColor;transform:rotate(45deg) translateY(-2px);transition:transform .15s}
  .moment-text-toggle[aria-expanded="true"]::after{transform:rotate(225deg) translateY(-1px)}
  .moment-media{display:grid;gap:4px;margin-top:9px;max-width:336px}
  .moment-media.count-2{grid-template-columns:repeat(2,minmax(0,1fr));max-width:300px}
  .moment-media.count-3{grid-template-columns:repeat(3,minmax(0,1fr))}
  .moment-media.count-1{display:block;max-width:320px}
  .moment-media-item{position:relative;display:block;width:100%;aspect-ratio:1;overflow:hidden;border:none;border-radius:5px;background:#ececee;padding:0}
  .moment-image{cursor:zoom-in}.moment-image img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .2s}
  .moment-image:hover img{transform:scale(1.025)}
  .moment-video video{display:block;width:100%;height:100%;object-fit:cover;background:#111}
  .moment-media.count-1 .moment-media-item{aspect-ratio:auto;max-height:360px}
  .moment-media.count-1 .moment-image img{height:auto;max-height:360px}
  .moment-media.count-1 .moment-video{aspect-ratio:16/9}
  .media-more{position:absolute;inset:0;display:grid;place-items:center;background:rgba(0,0,0,.48);color:#fff;font-size:22px}
  .moment-meta{display:flex;align-items:center;gap:9px;margin-top:10px;font-size:12px;color:#9a9aa0}
  .moment-category{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.moment-category a:hover{color:#576b95}
  .moment-comment-link{display:inline-flex;align-items:center;gap:4px;margin-left:auto;color:#576b95;white-space:nowrap}
  .moment-comment-link svg{width:15px;height:15px}
  .moment-read-more{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:5px;background:#f2f5fa;color:#576b95;font-size:12px;white-space:nowrap}
  .moment-read-more:hover{background:#e7edf8}.moment-read-more svg{width:13px;height:13px}
  .moment-comments-wrap{position:relative;margin-top:9px;padding:7px 10px 8px;border-radius:5px;background:#f5f6f7}
  .moment-comments-wrap::before{content:"";position:absolute;top:-5px;left:12px;width:10px;height:10px;background:#f5f6f7;transform:rotate(45deg)}
  .moment-comments{position:relative;list-style:none;font-size:13px;line-height:1.65;color:#333;word-break:break-word}
  .moment-comments li{padding:2px 0}.moment-comments:not(.is-expanded) li:nth-child(n+4){display:none}
  .comment-name{color:#576b95;font-weight:500}.comment-text{color:#3f4145}
  .moment-comments-toggle{position:relative;font-size:12px;margin-top:4px}
  .qc-lightbox{position:fixed;inset:0;z-index:100;display:none;align-items:center;justify-content:center;padding:24px;background:rgba(0,0,0,.88);cursor:zoom-out}
  .qc-lightbox.show{display:flex}.qc-lightbox img{max-width:100%;max-height:100%;object-fit:contain;border-radius:3px}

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
  .single{padding:26px 28px}
  .single-header{padding-bottom:18px;border-bottom:1px solid #f0f1f3}
  .single-title{margin:0 0 15px;font-size:24px;font-weight:700;line-height:1.45;letter-spacing:-.02em}
  .single-avatar{width:36px;height:36px}
  .single .post-meta{font-size:13px}.single .post-meta .name{color:#576b95;font-weight:600}
  .post-content{margin-top:22px;font-size:16px;line-height:1.9;color:#2d3035;word-break:break-word;overflow-wrap:anywhere}
  .post-content p{margin:0 0 14px}
  .post-content h2,.post-content h3,.post-content h4{margin:24px 0 12px;line-height:1.5;font-weight:600}
  .post-content h2{font-size:19px}.post-content h3{font-size:17px}.post-content h4{font-size:15px}
  .post-content ul,.post-content ol{margin:0 0 14px 22px}
  .post-content blockquote{
    margin:0 0 14px;padding:10px 14px;border-left:3px solid var(--blue);
    background:#f5f8ff;border-radius:0 8px 8px 0;color:#555;font-size:14px;
  }
  .post-content blockquote p{margin:0}
  .post-content img{display:block;width:auto;max-width:100%;max-height:520px;object-fit:contain;border-radius:10px;margin:14px auto;box-shadow:0 2px 12px rgba(20,30,50,.06)}
  .post-content video{display:block;width:min(100%,640px);height:auto;max-height:420px;aspect-ratio:16/9;object-fit:contain;border-radius:10px;margin:16px auto;background:#111}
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
  .single-actions{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:24px;padding-top:18px;border-top:1px solid #f0f1f3}
  .single-action{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-width:104px;height:40px;padding:0 17px;border:1px solid #e5e9f0;border-radius:20px;background:#f8f9fb;color:#657086;font-size:13px;cursor:pointer;transition:background .15s,border-color .15s,color .15s,transform .15s}
  .single-action:hover{border-color:#ccd9f2;background:#f1f5fc;color:#41648f;transform:translateY(-1px)}
  .single-action svg{width:17px;height:17px;flex-shrink:0}
  #postShareBtn{color:#576b95}.single-action.reward-toggle:hover,.single-action.reward-toggle.is-active{color:#d15f72;border-color:#f0ccd3;background:#fff5f7}
  .reward-panel{display:flex;flex-direction:column;align-items:center;max-width:340px;margin:18px auto 0;padding:24px;border:1px solid #ece8ef;border-radius:14px;background:linear-gradient(145deg,#fffafd,#f7f9ff);text-align:center;animation:qcComposerIn .2s ease}
  .reward-panel[hidden]{display:none}
  .reward-panel strong{font-size:16px;color:#343945}
  .reward-panel img{width:190px;height:190px;margin:16px 0 12px;padding:8px;border:1px solid #eee;border-radius:12px;background:#fff;object-fit:contain}
  .reward-panel p{font-size:13px;line-height:1.8;color:#858b98}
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

  html[data-theme="dark"] ::-webkit-scrollbar-thumb{background:#444a56}
  html[data-theme="dark"] .sidebar{border-color:#2a2d34}
  html[data-theme="dark"] .brand,html[data-theme="dark"] .owner-chip strong{color:#eef0f4}
  html[data-theme="dark"] .owner-chip small,html[data-theme="dark"] .nav-title,html[data-theme="dark"] .login-card .logout-link{color:#9299a7}
  html[data-theme="dark"] .owner-chip img{background:#252931}
  html[data-theme="dark"] .side-search,html[data-theme="dark"] .publish,html[data-theme="dark"] .editor-shell{background:#22262e;border-color:#343943}
  html[data-theme="dark"] .side-search:focus-within{border-color:#526781}
  html[data-theme="dark"] .nav-item{color:#d0d4dc}
  html[data-theme="dark"] .nav-item:hover,html[data-theme="dark"] .theme-toggle:hover{background:#272b33}
  html[data-theme="dark"] .nav-item.active{background:#262a32;color:#f2f4f8;box-shadow:none}
  html[data-theme="dark"] .nav-item > svg{color:#a1a8b5}
  html[data-theme="dark"] .login-card{background:linear-gradient(160deg,#30242d,#222738 55%,#1b2a3e)}
  html[data-theme="dark"] .login-card p{color:#a1a7b3}
  html[data-theme="dark"] .mobile-bar,html[data-theme="dark"] .mobile-search{background:var(--card);border-color:#2d3139}
  html[data-theme="dark"] .mobile-bar button{background:#272b33;color:#c3c9d3}
  html[data-theme="dark"] .mobile-search input{background:#242830;border-color:#383e49;color:var(--text)}
  html[data-theme="dark"] .feed-form .feed-title,html[data-theme="dark"] .feed-form select{background:#242830;border-color:#383e49;color:var(--text)}
  html[data-theme="dark"] .feed-cancel{background:#242830;border-color:#3a404b;color:#b0b7c3}
  html[data-theme="dark"] .feed-cancel:hover{background:#2d323b}
  html[data-theme="dark"] .editor-toolbar{background:#191c22;border-color:#30353e}
  html[data-theme="dark"] .editor-toolbar button,html[data-theme="dark"] .editor-upload{color:#aab2c1}
  html[data-theme="dark"] .editor-toolbar button:hover,html[data-theme="dark"] .editor-upload:hover{background:#2b3447;color:#9dbaff}
  html[data-theme="dark"] .editor-separator{background:#3a404b}
  html[data-theme="dark"] .editor-upload{background:#273248;color:#a8bde6}
  html[data-theme="dark"] .rich-editor{color:#e2e5ec}
  html[data-theme="dark"] .rich-editor:empty::before{color:#747d8c}
  html[data-theme="dark"] .rich-editor blockquote{background:#252b36;color:#abb4c3}
  html[data-theme="dark"] .attachment-preview{background:#272b33;border-color:#383e49}
  html[data-theme="dark"] .feed-message,html[data-theme="dark"] .feed-locked{color:#a4abb7}
  html[data-theme="dark"] .publish:hover{background:#252b36;border-color:#465872}
  html[data-theme="dark"] .publish-tools,html[data-theme="dark"] .publish-placeholder{color:#8e96a4}
  html[data-theme="dark"] .tabs{border-color:#292d34}
  html[data-theme="dark"] .tab{color:#a4abb7}html[data-theme="dark"] .tab:hover,html[data-theme="dark"] .tab.active{color:#edf0f5}
  html[data-theme="dark"] .post,html[data-theme="dark"] .single-header,html[data-theme="dark"] .single-actions,html[data-theme="dark"] .post-nav,html[data-theme="dark"] .comments{border-color:#2b3038}
  html[data-theme="dark"] .chip{background:#282c34;border-color:#353a44;color:#a5acb8}
  html[data-theme="dark"] .moment-author,html[data-theme="dark"] .moment-text a,html[data-theme="dark"] .moment-text-toggle,html[data-theme="dark"] .moment-comment-link,html[data-theme="dark"] .single .post-meta .name{color:#9aadd4}
  html[data-theme="dark"] .moment-text,html[data-theme="dark"] .post-content{color:#dde1e8}
  html[data-theme="dark"] .moment-text blockquote,html[data-theme="dark"] .moment-text pre{background:#252a32;color:#aeb6c3}
  html[data-theme="dark"] .moment-read-more{background:#283142;color:#a6b8da}
  html[data-theme="dark"] .moment-read-more:hover{background:#313d52}
  html[data-theme="dark"] .moment-comments-wrap,html[data-theme="dark"] .moment-comments-wrap::before{background:#242830}
  html[data-theme="dark"] .moment-comments,html[data-theme="dark"] .comment-text{color:#d2d6dd}
  html[data-theme="dark"] .moment-comments-toggle,html[data-theme="dark"] .comment-name{color:#9aadd4}
  html[data-theme="dark"] .page-nav a,html[data-theme="dark"] .page-nav span{background:#242830;border-color:#343943;color:#abb2bf}
  html[data-theme="dark"] .page-nav .current{background:var(--blue);border-color:var(--blue);color:#111}
  html[data-theme="dark"] .page-nav span{background:transparent;border:0}
  html[data-theme="dark"] .post-content blockquote{background:#222c3c;color:#b2bdce}
  html[data-theme="dark"] .post-content pre{background:#171a20;border-color:#30353e}
  html[data-theme="dark"] .post-content :not(pre)>code{background:#2b3039;color:#f09aad}
  html[data-theme="dark"] .post-content th,html[data-theme="dark"] .post-content td{border-color:#343943}
  html[data-theme="dark"] .post-content th{background:#252930}
  html[data-theme="dark"] .post-content hr,html[data-theme="dark"] .post-tags{border-color:#30343c}
  html[data-theme="dark"] .post-tags a,html[data-theme="dark"] .topic{background:#252b35;border-color:#343d4b;color:#a4b4cf}
  html[data-theme="dark"] .single-action{background:#242830;border-color:#363c47;color:#b2bac7}
  html[data-theme="dark"] .single-action:hover{background:#2b3443;border-color:#4a5b75;color:#b7c9e9}
  html[data-theme="dark"] #postShareBtn{color:#a8bcdf}
  html[data-theme="dark"] .single-action.reward-toggle:hover,html[data-theme="dark"] .single-action.reward-toggle.is-active{background:#38282e;border-color:#64404a;color:#f0a2b2}
  html[data-theme="dark"] .reward-panel{background:linear-gradient(145deg,#272229,#202633);border-color:#393844}
  html[data-theme="dark"] .reward-panel strong{color:#e6e8ee}html[data-theme="dark"] .reward-panel p{color:#a6adba}
  html[data-theme="dark"] .post-nav a,html[data-theme="dark"] .comment-author,html[data-theme="dark"] .comment-content{color:#d0d5dd}
  html[data-theme="dark"] .comment-list>li,html[data-theme="dark"] .recent-comment{border-color:#2b3038}
  html[data-theme="dark"] .comment-owner{background:#253249}
  html[data-theme="dark"] .comment-children{border-color:#343943}
  html[data-theme="dark"] .respond{background:#22262e;border-color:#30353e}
  html[data-theme="dark"] .respond input[type=text],html[data-theme="dark"] .respond input[type=email],html[data-theme="dark"] .respond input[type=url],html[data-theme="dark"] .respond textarea{background:#1c2027;border-color:#393f4a;color:#e0e4eb}
  html[data-theme="dark"] .panel-title,html[data-theme="dark"] .notice-text{color:#e1e5ec}
  html[data-theme="dark"] .notice-text{color:#b7bdc8}
  html[data-theme="dark"] .recent-comment .rc-name{color:#b5bdc9}
  html[data-theme="dark"] .site-footer,html[data-theme="dark"] .site-footer a{color:#858e9d}

  .sidebar-mask,.sidebar-close{display:none}
  body.drawer-open{overflow:hidden}

  /* 响应式 */
  @media (max-width:1080px){
    .columns{grid-template-columns:minmax(0,1fr)}
    .right-col{display:none}
  }
  @media (max-width:860px){
    .sidebar{display:flex;position:fixed;left:0;top:0;bottom:0;z-index:70;width:min(80vw,280px);height:100dvh;transform:translateX(-105%);transition:transform .25s ease;box-shadow:8px 0 30px rgba(0,0,0,.12)}
    .sidebar.is-open{transform:translateX(0)}
    .sidebar-mask{display:block;position:fixed;inset:0;z-index:65;background:rgba(0,0,0,.42);opacity:0;pointer-events:none;transition:opacity .25s}
    .sidebar-mask.show{opacity:1;pointer-events:auto}
    .sidebar-close{display:block;margin-left:auto;border:none;background:transparent;color:#777;font-size:26px;line-height:1;cursor:pointer;padding:4px}
    .mobile-bar{display:flex}
    .mobile-bar .brand{min-width:0}.mobile-bar .brand a{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .main{padding:12px 12px 40px}
    .publish{margin:12px 12px 6px;height:44px}
    .tabs{padding:0 8px}
    .tab{font-size:14px;padding:10px 10px 12px}
    .post{padding:14px}
    .moment{gap:10px;padding:15px 14px}
    .moment-avatar{width:40px;height:40px}
    .single{padding:20px 18px}
    .single-title{font-size:21px}
    .post-content{font-size:15px;line-height:1.85}
    .post-content img{max-height:400px;border-radius:8px}
    .post-content video{max-height:340px;border-radius:8px}
    .single-actions{gap:9px}.single-action{min-width:96px;height:38px;padding:0 14px}
    .comments{padding:14px}
    .respond .fields{grid-template-columns:1fr}
    .post-nav{padding:14px}
    .comment-children{margin-left:20px}
    .feed-form{padding:0 12px 12px}
    .editor-toolbar{flex-wrap:nowrap;overflow-x:auto}.editor-toolbar button,.editor-upload{flex-shrink:0}
    .rich-editor{min-height:110px}
  }
  @media (max-width:520px){
    body{font-size:13px}
    .main{padding:10px 10px 36px}
    .publish-placeholder{font-size:12px}
    .publish-tools{gap:10px}
    .publish-tools svg{width:17px;height:17px}
    .tab{font-size:13.5px;padding:9px 9px 11px}
    .post{padding:13px 12px}
    .moment{gap:9px;padding:14px 12px}
    .moment-avatar{width:38px;height:38px}
    .moment-author{font-size:14px}.moment-text{font-size:14px}
    .moment-media{max-width:300px}.moment-media.count-2{max-width:260px}
    .moment-category{display:none}
    .post-title{font-size:15px}
    .feed-options{flex-basis:100%;min-width:0}
    .feed-actions{width:100%;margin-left:0}.feed-actions button{flex:1;min-width:0;padding-left:12px;padding-right:12px}
    .editor-media-preview{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
    .single{padding:18px 14px}.single-title{font-size:20px}
    .post-content{font-size:15px}.post-content img{max-height:320px;margin:12px auto}
    .post-content video{width:100%;max-height:260px;margin:12px auto}
    .single-actions{justify-content:stretch}.single-action{flex:1;min-width:0;padding:0 11px;font-size:12px}
    .reward-panel{padding:20px 16px}.reward-panel img{width:170px;height:170px}
    .post-nav{flex-direction:column}.post-nav .next{text-align:left}
  }
  @media (max-width:380px){
    .moment-meta{gap:6px}.moment-read-more{padding:3px 6px;font-size:11px}
  }
</style>
</head>
<body id="top">

<svg width="0" height="0" style="position:absolute" aria-hidden="true">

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
  <symbol id="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
    <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>
  </symbol>
  <symbol id="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/>
  </symbol>
</svg>

<header class="mobile-bar">
  <button id="mobileMenuBtn" aria-label="打开侧栏" aria-expanded="false" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  <div class="brand">
    <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
  </div>
  <span class="spacer"></span>
  <button class="theme-toggle" data-theme-toggle type="button" aria-label="切换深色主题" title="切换深浅主题"><svg class="theme-icon theme-icon-sun"><use href="#i-sun"/></svg><svg class="theme-icon theme-icon-moon"><use href="#i-moon"/></svg></button>
  <button id="mobileSearchBtn" aria-label="搜索" type="button"><svg><use href="#i-search"/></svg></button>
</header>
<div class="mobile-search" id="mobileSearch">
  <form method="get" action="<?php $this->options->siteUrl(); ?>">
    <input type="text" name="s" placeholder="搜索文章…" value="<?php echo htmlspecialchars((string)$this->request->filter('html')->s, ENT_QUOTES, 'UTF-8'); ?>">
    <button type="submit">搜索</button>
  </form>
</div>

<div class="app">
  <div class="sidebar-mask" id="sidebarMask"></div>
  <!-- 左侧栏 -->
  <aside class="sidebar">
    <div class="brand">
      <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
      <button class="sidebar-close" id="sidebarClose" type="button" aria-label="关闭侧栏">×</button>
    </div>

    <form class="side-search" method="get" action="<?php $this->options->siteUrl(); ?>" role="search">
      <svg><use href="#i-search"/></svg>
      <input type="text" name="s" placeholder="全站搜索" aria-label="全站搜索" value="<?php echo htmlspecialchars((string)$this->request->filter('html')->s, ENT_QUOTES, 'UTF-8'); ?>">
    </form>

    <div class="nav-group">
      <div class="nav-title"><span>主页导航</span><button class="theme-toggle" data-theme-toggle type="button" aria-label="切换深色主题" title="切换深浅主题"><svg class="theme-icon theme-icon-sun"><use href="#i-sun"/></svg><svg class="theme-icon theme-icon-moon"><use href="#i-moon"/></svg></button></div>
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



      <div class="columns">
        <section class="feed-col">
          <div class="publish<?php if ($this->user->hasLogin()) echo ' is-compose-ready'; ?>">
            <span class="publish-avatar"><svg><use href="#i-edit"/></svg></span>
            <?php if ($this->user->hasLogin()): ?>
            <button class="publish-placeholder" id="publishTrigger" type="button" aria-expanded="false" aria-controls="feedForm">分享你的新鲜事…</button>
            <?php else: ?>
            <span class="publish-placeholder"><a href="<?php $this->options->loginUrl(); ?>">登录</a> 后即可发布动态和参与评论</span>
            <?php endif; ?>
            <?php if ($this->user->pass('editor', true)): ?>
            <span class="publish-tools"><a href="<?php $this->options->adminUrl('write-post.php'); ?>" title="后台撰写文章"><svg><use href="#i-edit"/></svg></a></span>
            <?php endif; ?>
          </div>
          <?php if ($this->user->hasLogin()): ?>
          <form class="feed-form" id="feedForm" method="post" action="<?php $this->options->siteUrl(); ?>" enctype="multipart/form-data" hidden>
            <input type="hidden" name="qqchannel_feed" value="publish">
            <input type="hidden" name="_qc" value="<?php echo qqchannel_feed_token(); ?>">
            <input class="feed-title" type="text" name="title" placeholder="标题（可选）" maxlength="120">
            <div class="editor-shell">
              <div class="editor-toolbar" role="toolbar" aria-label="富文本工具栏">
                <button type="button" data-command="bold" title="加粗"><b>B</b></button>
                <button type="button" data-command="italic" title="斜体"><i>I</i></button>
                <button type="button" data-command="underline" title="下划线"><u>U</u></button>
                <button type="button" data-command="strikeThrough" title="删除线"><s>S</s></button>
                <span class="editor-separator"></span>
                <button type="button" data-command="insertUnorderedList" title="无序列表">• 列表</button>
                <button type="button" data-command="insertOrderedList" title="有序列表">1. 列表</button>
                <button type="button" data-command="formatBlock" data-value="blockquote" title="引用">引用</button>
                <button type="button" data-action="link" title="插入链接">链接</button>
                <button type="button" data-command="removeFormat" title="清除格式">清除</button>
                <span class="editor-spacer"></span>
                <label class="editor-upload" title="上传图片">图片<input type="file" id="feedImageInput" accept="image/jpeg,image/png,image/gif,image/webp" multiple></label>
                <label class="editor-upload" title="上传视频">视频<input type="file" id="feedVideoInput" accept="video/mp4,video/webm,video/quicktime"></label>
              </div>
              <div class="rich-editor" id="feedEditor" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="分享此刻的想法…"></div>
              <textarea name="text" id="feedText" hidden></textarea>
            </div>
            <div class="editor-media-preview" id="editorMediaPreview" hidden></div>
            <div class="feed-form-row">
              <div class="feed-options">
                <select name="category" aria-label="选择分类">
                  <option value="0">选择分类</option>
                  <?php $this->widget('Widget_Metas_Category_List')->to($feedCats); ?>
                  <?php while ($feedCats->next()): ?><option value="<?php $feedCats->mid(); ?>"><?php $feedCats->name(); ?></option><?php endwhile; ?>
                </select>
                <select name="visibility" aria-label="可见范围">
                  <option value="public">所有人可见</option>
                  <option value="login">登录后可见</option>
                </select>
              </div>
              <div class="feed-actions"><button class="feed-cancel" id="feedCancel" type="button">收起</button><button class="feed-submit" type="submit">发布动态</button></div>
              <span class="feed-message" id="feedMessage"></span>
            </div>
          </form>
          <?php endif; ?>
