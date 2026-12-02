<?php
require_once __DIR__ . '/../app/bootstrap.php';
require_installed();
$bootUser = current_user();
$bootData = [
    'user' => $bootUser ? user_public($bootUser) : null,
    'csrf' => csrf_token(),
    'registrationOpen' => setting('registration_open', '1') === '1',
    'siteName' => setting('site_name', '星屿社区'),
    'openLogin' => isset($_GET['login']),
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(setting('site_name', '星屿社区'), ENT_QUOTES, 'UTF-8') ?>｜兴趣频道</title>
<style>
  :root{
    --bg:#f4f5f7;
    --sidebar-bg:#ffffff;
    --card:#ffffff;
    --card-border:#eceef2;
    --text:#191a1f;
    --sub:rgba(45,48,62,.56);
    --line:#eceef2;
    --accent:#5566f5;
    --accent-weak:#eef1ff;
    --blue:#5566f5;
    --radius:10px;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html{-webkit-text-size-adjust:100%}
  body{
    font-family:system-ui,-apple-system,"PingFang SC","Microsoft YaHei","Hiragino Sans GB","Segoe UI",sans-serif;
    background:var(--bg);color:var(--text);font-size:14px;
    -webkit-font-smoothing:antialiased;
  }
  button,input{font-family:inherit}
  svg{display:block}
  a{color:inherit;text-decoration:none}
  ::-webkit-scrollbar{width:8px;height:8px}
  ::-webkit-scrollbar-thumb{background:#d4d4d7;border-radius:99px}
  ::-webkit-scrollbar-thumb:hover{background:#c2c2c6}
  ::-webkit-scrollbar-track{background:transparent}

  .app{display:flex;align-items:flex-start;min-height:100vh}

  /* ---------------- 左侧栏 ---------------- */
  .sidebar{
    width:236px;flex-shrink:0;height:100vh;position:sticky;top:0;
    background:var(--sidebar-bg);border-right:1px solid var(--card-border);
    display:flex;flex-direction:column;padding:16px 12px 14px;overflow:hidden;
  }
  .sidebar-scroll{
    flex:1;min-height:0;overflow-y:auto;overflow-x:hidden;
    margin:0 -2px;padding:0 2px;scrollbar-width:thin;
  }
  .brand{
    display:flex;align-items:center;gap:10px;padding:6px 8px 18px;
    font-size:16.5px;font-weight:700;letter-spacing:.2px;color:var(--text);
  }
  .brand-mark{
    width:28px;height:28px;border-radius:9px;
    background:linear-gradient(135deg,#5b6cff,#8f6bff);
    display:grid;place-items:center;flex-shrink:0;
  }
  .brand-mark svg{width:15px;height:15px;color:#fff}
  .side-search{
    display:flex;align-items:center;gap:8px;height:36px;margin:0 4px 14px;
    padding:0 12px;border-radius:10px;background:#f3f4f7;border:1px solid transparent;
    color:#9a9ba3;font-size:13px;transition:.18s;
  }
  .side-search:focus-within{border-color:#dbe0f7;background:#fff;box-shadow:0 0 0 3px rgba(85,102,245,.10)}
  .side-search svg{width:15px;height:15px;flex-shrink:0;color:#9a9ca6}
  .side-search input{flex:1;min-width:0;border:none;outline:none;background:transparent;font-size:13px;color:var(--text)}
  .side-search input::placeholder{color:#9a9ba3}

  .theme-toggle{
    display:flex;align-items:center;gap:8px;width:calc(100% - 8px);
    margin:10px 4px 0;padding:9px 10px;border:none;border-radius:9px;
    background:#f5f6f8;color:#5f6068;font-size:12.5px;cursor:pointer;flex-shrink:0;
  }
  .theme-toggle:hover{background:#eff0f4}
  .tt-ico{width:16px;height:16px;flex-shrink:0}
  .tt-label{flex:1;text-align:left}
  .tt-switch{
    position:relative;width:34px;height:20px;border-radius:10px;background:#dfe1e7;
    flex-shrink:0;transition:background .2s;
  }
  .tt-knob{
    position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:50%;
    background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:transform .2s;
  }
  .tt-ico-sun{display:none}
  html[data-theme="dark"] .tt-ico-sun{display:block}
  html[data-theme="dark"] .tt-ico-moon{display:none}
  html[data-theme="dark"] .tt-switch{background:var(--accent)}
  html[data-theme="dark"] .tt-knob{transform:translateX(14px)}

  .sidebar-close{
    display:none;position:absolute;top:12px;right:10px;width:30px;height:30px;
    border:none;border-radius:50%;background:#f4f4f5;color:#555;
    place-items:center;cursor:pointer;z-index:2;
  }
  .sidebar-close svg{width:15px;height:15px}
  .drawer-mask{display:none}

  .nav-title{
    display:flex;align-items:center;justify-content:space-between;
    padding:10px 10px 6px;font-size:11px;letter-spacing:.4px;color:#9a9ba3;cursor:default;
  }
  .nav-title svg{width:12px;height:12px;color:#b6b7bf}
  .nav-group{margin-bottom:10px}
  .nav-item{
    display:flex;align-items:center;gap:10px;height:39px;padding:0 10px;
    border-radius:9px;color:#3c3d45;font-size:13.5px;cursor:pointer;
    margin-bottom:1px;transition:background .15s,color .15s;
  }
  .nav-item:hover{background:#f5f6f9}
  .nav-item.active{background:var(--accent-weak);font-weight:600;color:var(--accent)}
  .nav-item > svg{width:18px;height:18px;color:#7d7f8a;flex-shrink:0}
  .nav-item.active > svg{color:var(--accent)}
  .nav-avatar{
    width:24px;height:24px;border-radius:50%;background:#fff;flex-shrink:0;
    display:grid;place-items:center;box-shadow:inset 0 0 0 1px #e7e9f1;
  }
  .nav-avatar svg{width:19px;height:19px;color:var(--accent)}
  .collapse-btn{
    display:flex;align-items:center;justify-content:center;gap:4px;
    width:calc(100% - 8px);margin:8px 4px 0;height:30px;
    border:none;border-radius:15px;background:#f5f6f8;
    font-size:12px;color:#8a8b94;cursor:pointer;transition:.15s;
  }
  .collapse-btn svg{width:12px;height:12px;opacity:.75}
  .collapse-btn:hover{background:#eff0f4;color:var(--accent)}

  .login-card{
    position:relative;margin-top:10px;border-radius:12px;padding:14px 14px 12px;
    background:linear-gradient(160deg,#eef1ff 0%,#f2efff 55%,#e9f0ff 100%);
    border:1px solid rgba(85,102,245,.08);
    overflow:hidden;
  }
  .login-card h4{position:relative;z-index:1;font-size:13.5px;font-weight:600;margin-bottom:6px;color:#22232b}
  .login-card p{position:relative;z-index:1;font-size:11px;line-height:1.8;color:#7d7f8a;max-width:108px}
  .login-art{
    position:absolute;right:2px;top:20px;width:72px;height:72px;
    pointer-events:none;
  }
  .login-btn{
    position:relative;z-index:1;margin-top:10px;width:100%;height:34px;
    border:none;border-radius:17px;background:var(--accent);color:#fff;
    font-size:13px;font-weight:500;cursor:pointer;transition:background .15s;
  }
  .login-btn:hover{background:#4557e8}

  /* ---------------- 开屏 & 骨架 ---------------- */
  body.is-booting{overflow:hidden}
  .app{transition:opacity .5s ease}
  body.is-booting .app{opacity:0}

  .splash{
    position:fixed;inset:0;z-index:200;display:grid;place-items:center;
    background:radial-gradient(900px 520px at 50% 32%,#eef1ff 0%,var(--bg) 62%);
    transition:opacity .6s cubic-bezier(.4,0,.2,1),visibility .6s;
  }
  html[data-theme="dark"] .splash{
    background:radial-gradient(900px 520px at 50% 32%,#1c2140 0%,var(--bg) 62%);
  }
  .splash.is-hidden{opacity:0;visibility:hidden;pointer-events:none}
  .splash-inner{display:flex;flex-direction:column;align-items:center;padding-bottom:6vh}
  .splash-logo{position:relative;width:92px;height:92px;display:grid;place-items:center;margin-bottom:22px}
  .splash-ring{
    position:absolute;inset:0;border-radius:50%;
    border:1.5px solid rgba(85,102,245,.28);
    animation:ringPulse 1.9s cubic-bezier(.22,.61,.36,1) infinite;
  }
  .splash-ring::after{
    content:"";position:absolute;inset:0;border-radius:50%;
    border:1.5px solid rgba(85,102,245,.16);
    animation:ringPulse 1.9s cubic-bezier(.22,.61,.36,1) .7s infinite;
  }
  .splash-mark{
    width:60px;height:60px;border-radius:19px;
    background:linear-gradient(135deg,#5b6cff,#a78bfa);
    box-shadow:0 16px 34px rgba(85,102,245,.32);
    display:grid;place-items:center;
    animation:splashFloat 2.6s ease-in-out infinite;
  }
  .splash-mark svg{width:27px;height:27px;color:#fff}
  .splash-name{
    font-size:20px;font-weight:700;letter-spacing:3px;color:var(--text);
    animation:splashIn .7s cubic-bezier(.22,.61,.36,1) .06s both;
  }
  .splash-sub{
    margin-top:9px;font-size:12px;letter-spacing:1.6px;color:var(--sub);
    animation:splashIn .7s cubic-bezier(.22,.61,.36,1) .16s both;
  }
  .splash-track{
    position:relative;width:148px;height:3px;margin-top:28px;border-radius:99px;
    background:rgba(85,102,245,.14);overflow:hidden;
    animation:splashIn .7s cubic-bezier(.22,.61,.36,1) .26s both;
  }
  .splash-track span{
    position:absolute;top:0;left:0;width:42%;height:100%;border-radius:inherit;
    background:linear-gradient(90deg,#5b6cff,#a78bfa);
    animation:barLoad 1.15s cubic-bezier(.65,.05,.36,1) infinite;
  }

  .skeleton{
    position:fixed;inset:0;z-index:150;display:flex;background:var(--bg);
    transition:opacity .45s ease,visibility .45s;
  }
  .skeleton.is-hidden{opacity:0;visibility:hidden;pointer-events:none}
  .sk-side{
    width:236px;flex-shrink:0;padding:22px 16px;
    background:var(--sidebar-bg);border-right:1px solid var(--card-border);
  }
  .sk-brand{display:flex;align-items:center;gap:10px;margin-bottom:24px}
  .sk-logo{width:28px;height:28px;border-radius:9px}
  .sk-search{height:36px;border-radius:10px;margin-bottom:24px}
  .sk-main{flex:1;min-width:0;padding:22px 26px;overflow:hidden}
  .sk-inner{max-width:1010px;margin:0 auto}
  .sk-hero{height:262px;border-radius:16px}
  .sk-chips{display:flex;gap:8px;margin-top:18px}
  .sk-chip{width:64px;height:32px;border-radius:16px;flex-shrink:0}
  .sk-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px 12px}
  .sk-card{aspect-ratio:3/4;border-radius:10px}
  .sk-line{height:12px;border-radius:6px;margin-bottom:12px}
  .sk-gap{margin-top:28px}
  .skeleton .w20{width:20%}
  .skeleton .w35{width:35%}
  .skeleton .w55{width:55%}
  .skeleton .w60{width:60%}
  .skeleton .w65{width:65%}
  .skeleton .w70{width:70%}
  .skeleton .w72{width:72%}
  .skeleton .w75{width:75%}
  .skeleton .w80{width:80%}
  .sk-block,.sk-line,.sk-chip,.sk-card{position:relative;overflow:hidden;background:#e9ebf1}
  .sk-block::after,.sk-line::after,.sk-chip::after,.sk-card::after{
    content:"";position:absolute;inset:0;transform:translateX(-100%);
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.72),transparent);
    animation:shimmer 1.35s ease-in-out infinite;
  }
  html[data-theme="dark"] .sk-block,
  html[data-theme="dark"] .sk-line,
  html[data-theme="dark"] .sk-chip,
  html[data-theme="dark"] .sk-card{background:#24252b}
  html[data-theme="dark"] .sk-block::after,
  html[data-theme="dark"] .sk-line::after,
  html[data-theme="dark"] .sk-chip::after,
  html[data-theme="dark"] .sk-card::after{
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.07),transparent);
  }

  @keyframes splashIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
  @keyframes splashFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
  @keyframes ringPulse{0%{transform:scale(.82);opacity:.6}70%{transform:scale(1.22);opacity:0}100%{opacity:0}}
  @keyframes barLoad{0%{transform:translateX(-120%)}100%{transform:translateX(340%)}}
  @keyframes shimmer{100%{transform:translateX(100%)}}
  @keyframes pageIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}

  /* ---------------- 移动端顶栏 ---------------- */
  .mobile-bar{
    display:none;align-items:center;gap:10px;height:54px;padding:0 14px;
    background:var(--card);border-bottom:1px solid var(--card-border);position:sticky;top:0;z-index:30;
  }
  .mobile-bar .brand{padding:0;font-size:15.5px}
  .mobile-bar .brand-mark{width:26px;height:26px;border-radius:8px}
  .mobile-bar .spacer{margin-left:auto}
  .mobile-bar button{
    width:32px;height:32px;border:none;background:#f3f4f7;border-radius:50%;
    display:grid;place-items:center;color:#5c5e68;cursor:pointer;
  }
  .mobile-bar button svg{width:16px;height:16px}

  /* ---------------- 主区域 ---------------- */
  .main{flex:1;min-width:0;padding:22px 26px 64px}
  .content{max-width:1010px;margin:0 auto}

  /* 频道头图 */
  .banner{
    position:relative;height:104px;border-radius:12px;overflow:hidden;
    background:linear-gradient(112deg,#1f2650 0%,#3547b6 48%,#6d7df0 100%);
    box-shadow:0 8px 24px rgba(53,71,182,.18),inset 0 0 0 1px rgba(255,255,255,.08);
  }
  .banner-art{
    position:absolute;right:0;top:0;height:100%;width:380px;
    pointer-events:none;
  }
  .banner-shade{
    position:absolute;inset:0;
    background:linear-gradient(90deg,rgba(14,19,48,.38) 0%,rgba(14,19,48,.16) 46%,rgba(14,19,48,0) 72%);
  }
  .banner-inner{
    position:relative;z-index:2;height:100%;display:flex;align-items:center;
    gap:14px;padding:0 24px;
  }
  .guild-avatar{
    width:52px;height:52px;border-radius:12px;background:#fff;flex-shrink:0;
    display:grid;place-items:center;box-shadow:0 4px 12px rgba(9,14,40,.18);
  }
  .guild-avatar svg{width:30px;height:30px;color:var(--accent)}
  .guild-meta{min-width:0}
  .guild-name{
    display:flex;align-items:center;gap:7px;font-size:21px;font-weight:600;
    color:#fff;letter-spacing:.2px;white-space:nowrap;
  }
  .official{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:500;color:rgba(255,255,255,.82)}
  .official svg{width:12px;height:12px;color:#9fb0ff}
  .guild-members{
    display:flex;align-items:center;gap:4px;margin-top:5px;
    font-size:12px;font-weight:500;color:rgba(255,255,255,.76);
  }
  .guild-members svg{width:13px;height:13px;color:rgba(255,255,255,.76)}
  .join-pill{
    margin-left:6px;height:29px;padding:0 15px;border-radius:14.5px;border:none;
    background:rgba(255,255,255,.94);font-size:12px;font-weight:600;
    color:#2c3163;cursor:pointer;white-space:nowrap;transition:.15s;
  }
  .join-pill:hover{background:#fff}
  .join-pill.joined{background:rgba(255,255,255,.18);color:rgba(255,255,255,.86)}
  .share-btn{
    margin-left:auto;width:32px;height:32px;border-radius:50%;border:none;
    background:rgba(255,255,255,.16);display:grid;place-items:center;
    color:#fff;cursor:pointer;transition:.15s;flex-shrink:0;
  }
  .share-btn:hover{background:rgba(255,255,255,.28)}
  .share-btn svg{width:16px;height:16px}

  /* 两栏 */
  .columns{
    display:grid;grid-template-columns:minmax(0,1fr) 264px;gap:14px;
    margin-top:14px;align-items:start;
  }

  /* 左侧信息流 */
  .feed-col{
    background:var(--card);border-radius:12px;overflow:hidden;min-width:0;
    border:1px solid var(--card-border);box-shadow:0 1px 2px rgba(16,20,40,.03);
  }
  .publish{
    display:flex;align-items:center;gap:10px;height:47px;margin:14px 16px 10px;
    padding:0 12px;border:1px solid #f0f1f4;border-radius:10px;background:#f7f8fa;
  }
  .publish-avatar{
    width:26px;height:26px;border-radius:50%;background:#eef1ff;
    display:grid;place-items:center;flex-shrink:0;
  }
  .publish-avatar svg{width:19px;height:19px;color:var(--accent)}
  .publish-placeholder{font-size:13px;color:#9a9ba3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .publish-tools{margin-left:auto;display:flex;align-items:center;gap:14px;color:#a3a4ad;flex-shrink:0}
  .publish-tools svg{width:19px;height:19px;cursor:pointer;transition:color .15s}
  .publish-tools svg:hover{color:var(--accent)}

  .tabs{
    display:flex;align-items:center;gap:2px;padding:0 12px;
    border-bottom:1px solid #f0f1f4;overflow-x:auto;scrollbar-width:none;
  }
  .tabs::-webkit-scrollbar{display:none}
  .tab{
    position:relative;flex-shrink:0;padding:10px 12px 13px;font-size:14px;color:#666770;
    cursor:pointer;white-space:nowrap;transition:color .15s;user-select:none;
  }
  .tab:hover{color:#222}
  .tab.active{color:#1a1c1e;font-weight:600}
  .tab.active::after{
    content:"";position:absolute;left:12px;right:12px;bottom:-1px;height:2px;
    border-radius:2px;background:var(--accent);
  }

  .post{padding:17px 20px;border-bottom:1px solid #f3f4f6;animation:fade .45s cubic-bezier(.22,.61,.36,1) both}
  .post:last-child{border-bottom:none}
  @keyframes fade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
  .post-head{display:flex;align-items:center;gap:8px}
  .avatar{
    width:25px;height:25px;border-radius:50%;flex-shrink:0;
    display:grid;place-items:center;font-size:11px;font-weight:600;overflow:hidden;
    background:#e9edf6;color:#5b6b8c;
  }
  .avatar img{width:100%;height:100%;object-fit:cover}
  .av-pink{background:#fdeef0;color:#c26a7c}
  .av-green{background:#eef7f2;color:#5a9a7b}
  .av-orange{background:#fff5e8;color:#b5854a}
  .av-blue{background:#eaf4fb;color:#5a8fb8}
  .av-purple{background:#f1edfb;color:#7d6bb0}
  .post-meta{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--sub);min-width:0}
  .post-meta .name{color:#4a4b53;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .post-body{
    margin-top:10px;font-size:14px;line-height:1.72;color:#26272e;
    white-space:pre-line;word-break:break-word;
  }
  .post-media{margin-top:10px;display:flex;flex-wrap:wrap;gap:8px}
  .post-media .art{
    width:320px;max-width:100%;border-radius:10px;display:block;
    border:1px solid #eff0f3;background:#f7f8fa;
  }
  .chat-shot{
    width:320px;max-width:100%;background:#f7f8fa;border:1px solid #eff0f3;
    border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;gap:8px;
  }
  .chat-row{display:flex;align-items:center;gap:7px}
  .chat-dot{width:8px;height:8px;border-radius:50%;background:#dcdde2;flex-shrink:0}
  .chat-bubble{height:7px;border-radius:4px;background:#e3e4e8;flex-shrink:1}
  .chat-time{margin-left:auto;font-size:7px;color:#b9bac0;flex-shrink:0}
  .post-actions{display:flex;align-items:center;gap:26px;margin-top:12px;color:#8a8b93}
  .act{
    display:flex;align-items:center;gap:5px;padding:0;border:none;background:none;
    color:inherit;font-size:12px;cursor:pointer;transition:color .15s;
  }
  .act svg{width:18px;height:18px}
  .act:hover{color:#4a4b53}
  .act.liked{color:#ff5c7a}
  .act.liked svg{fill:rgba(255,92,122,.18);stroke:#ff5c7a}

  /* 右侧栏 */
  .right-col{display:flex;flex-direction:column;gap:14px;min-width:0}
  .panel{
    background:var(--card);border-radius:12px;padding:15px;
    border:1px solid var(--card-border);box-shadow:0 1px 2px rgba(16,20,40,.03);
  }
  .panel-title{font-size:14.5px;font-weight:600;color:#1a1c1e}
  .notice-item{
    padding:12px 0;border-top:1px solid #f2f3f5;font-size:13px;
    line-height:1.65;color:#4a4b53;cursor:pointer;
  }
  .notice-item:first-of-type{border-top:none;padding-top:10px}
  .notice-item:hover{color:#1a1c1e}
  .notice-tag{color:#8a8b94;font-size:12px}
  .notice-sep{color:#d5d6db;font-size:12px;margin:0 3px}
  .live-panel{min-height:200px;display:flex;flex-direction:column}
  .live-empty{
    flex:1;display:flex;align-items:center;justify-content:center;
    color:#b0b1b8;font-size:12px;padding:60px 0;
  }
  .qr-wrap{display:flex;flex-direction:column;align-items:center;gap:8px;padding:4px 0}
  .qr{width:84px;height:84px;background:#fff;padding:6px;border-radius:10px;box-shadow:0 0 0 1px #eef0f4}
  .qr svg{width:100%;height:100%}
  .qr-caption{font-size:12px;color:#8a8b94}

  /* ---------------- 手机底部导航 ---------------- */
  .bottom-nav{display:none}

  /* ---------------- 导航页面 ---------------- */
  .page{display:none}
  .page.active{display:block;animation:pageIn .4s cubic-bezier(.22,.61,.36,1) both}

  .chip-row{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:16px;scrollbar-width:none}
  .chip-row::-webkit-scrollbar{display:none}
  .chip{
    flex-shrink:0;height:32px;padding:0 15px;border-radius:16px;
    border:1px solid var(--card-border);background:var(--card);
    color:#666770;font-size:12.5px;cursor:pointer;transition:.15s;
  }
  .chip.active{background:var(--accent);border-color:var(--accent);color:#fff}
  .chip:not(.active):hover{border-color:#dbe0f7;color:var(--accent)}

  .guild-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
  .guild-card{
    background:var(--card);border:1px solid var(--card-border);border-radius:14px;padding:16px;
    box-shadow:0 1px 2px rgba(16,20,40,.03);
    transition:transform .3s cubic-bezier(.22,.61,.36,1),box-shadow .3s cubic-bezier(.22,.61,.36,1);
  }
  .guild-card:hover{transform:translateY(-2px);box-shadow:0 12px 26px rgba(30,40,80,.08)}
  .guild-card-top{display:flex;align-items:flex-start;justify-content:space-between}
  .guild-ico{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;color:#fff}
  .guild-ico svg{width:22px;height:22px}
  .g1{background:linear-gradient(135deg,#5b6cff,#8f6bff)}
  .g2{background:linear-gradient(135deg,#ff8a5c,#ff5c9a)}
  .g3{background:linear-gradient(135deg,#3fc7a5,#2f9de0)}
  .g4{background:linear-gradient(135deg,#f2b544,#ef7d4b)}
  .g5{background:linear-gradient(135deg,#6a8dff,#43c6f0)}
  .g6{background:linear-gradient(135deg,#b56bff,#7a5cff)}
  .mini-join{
    height:28px;padding:0 14px;border-radius:14px;border:1px solid var(--accent);
    background:transparent;color:var(--accent);font-size:12px;font-weight:500;
    cursor:pointer;transition:.15s;
  }
  .mini-join:hover{background:var(--accent-weak)}
  .mini-join.joined{background:var(--accent-weak);border-color:transparent}
  .guild-card h3{display:flex;align-items:center;gap:5px;margin-top:12px;font-size:15px;font-weight:600;color:var(--text)}
  .guild-card h3 svg{width:13px;height:13px;color:var(--accent)}
  .guild-card p{margin-top:5px;font-size:12.5px;line-height:1.6;color:var(--sub)}
  .guild-card-meta{display:flex;align-items:center;gap:4px;margin-top:12px;font-size:11.5px;color:#9a9ba3}
  .guild-card-meta svg{width:13px;height:13px}

  .compose-card{
    background:var(--card);border:1px solid var(--card-border);border-radius:14px;padding:18px;
    box-shadow:0 1px 2px rgba(16,20,40,.03);
  }
  .compose-top{display:flex;align-items:center;gap:10px}
  .compose-top .avatar{width:38px;height:38px;font-size:14px}
  .compose-user b{display:block;font-size:14px;color:var(--text)}
  .compose-user span{display:block;margin-top:2px;font-size:11.5px;color:var(--sub)}
  .compose-input{
    width:100%;min-height:150px;margin-top:16px;border:none;outline:none;resize:vertical;
    background:transparent;color:var(--text);font-size:15px;line-height:1.8;
  }
  .compose-input::placeholder{color:#a0a1a9}
  .compose-media{display:flex;gap:10px;margin-top:4px}
  .upload-tile{
    width:86px;height:86px;border-radius:12px;border:1.5px dashed #dfe1e8;background:#fafbfc;
    display:grid;place-items:center;color:#b4b6bf;cursor:pointer;transition:.15s;
  }
  .upload-tile:hover{border-color:var(--accent);color:var(--accent);background:var(--accent-weak)}
  .upload-tile svg{width:24px;height:24px}
  .compose-tools{display:flex;align-items:center;gap:14px;margin-top:16px;padding-top:14px;border-top:1px solid var(--card-border);color:#8a8b94}
  .compose-tools svg{width:19px;height:19px;cursor:pointer;transition:color .15s}
  .compose-tools svg:hover{color:var(--accent)}
  .compose-count{margin-left:auto;font-size:11.5px;color:#a0a1a9}
  .compose-foot{display:flex;align-items:center;gap:12px;margin-top:16px}
  .sync-line{display:flex;align-items:center;gap:7px;font-size:12.5px;color:var(--sub);cursor:pointer}
  .sync-line input{accent-color:var(--accent)}
  .primary-btn{
    margin-left:auto;height:36px;padding:0 22px;border:none;border-radius:18px;
    background:var(--accent);color:#fff;font-size:13px;font-weight:500;cursor:pointer;transition:.15s;
  }
  .primary-btn:hover{background:#4557e8}

  .msg-card{background:var(--card);border:1px solid var(--card-border);border-radius:14px;overflow:hidden;box-shadow:0 1px 2px rgba(16,20,40,.03)}
  .msg-tabs{display:flex;gap:4px;padding:7px 8px;border-bottom:1px solid var(--card-border)}
  .msg-tab{border:none;background:none;height:30px;padding:0 14px;border-radius:9px;font-size:12.5px;color:#7d7f8a;cursor:pointer;transition:.15s}
  .msg-tab:hover{color:var(--accent)}
  .msg-tab.active{background:var(--accent-weak);color:var(--accent);font-weight:600}
  .msg-item{display:flex;gap:12px;padding:15px 18px;border-bottom:1px solid #f3f4f6;cursor:pointer;transition:background .15s}
  .msg-item:last-child{border-bottom:none}
  .msg-item:hover{background:#fafbfc}
  .msg-ico{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:var(--accent-weak);color:var(--accent);flex-shrink:0}
  .msg-ico svg{width:19px;height:19px}
  .msg-ico.warm{background:#fff4e8;color:#e8973f}
  .msg-ico.pink{background:#fdeef2;color:#e06187}
  .msg-ico.green{background:#eaf7f1;color:#43a17c}
  .msg-body{flex:1;min-width:0}
  .msg-body b{display:flex;align-items:center;gap:6px;font-size:13.5px;color:var(--text)}
  .msg-dot{width:6px;height:6px;border-radius:50%;background:#ff5c7a;flex-shrink:0}
  .msg-body p{margin-top:4px;font-size:12px;color:var(--sub);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .msg-time{font-size:11px;color:#a0a1a9;flex-shrink:0}

  .profile-card{
    position:relative;border-radius:16px;overflow:hidden;padding:24px;color:#fff;
    background:linear-gradient(120deg,#242b5c 0%,#4a5bd0 55%,#7b6bf0 100%);
    box-shadow:0 12px 30px rgba(60,75,190,.22);
  }
  .profile-card::after{
    content:"";position:absolute;right:-40px;top:-60px;width:220px;height:220px;
    border-radius:50%;background:rgba(255,255,255,.08);pointer-events:none;
  }
  .profile-main{position:relative;z-index:1;display:flex;align-items:center;gap:14px}
  .profile-avatar{
    width:62px;height:62px;border-radius:50%;flex-shrink:0;
    background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.35);
    display:grid;place-items:center;font-size:22px;font-weight:600;
  }
  .profile-main h2{font-size:19px;font-weight:600}
  .profile-main p{margin-top:5px;font-size:11.5px;color:rgba(255,255,255,.7)}
  .ghost-btn{
    margin-left:auto;height:30px;padding:0 14px;border-radius:15px;flex-shrink:0;
    border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);
    color:#fff;font-size:12px;cursor:pointer;transition:.15s;
  }
  .ghost-btn:hover{background:rgba(255,255,255,.22)}
  .profile-stats{
    position:relative;z-index:1;display:flex;gap:30px;margin-top:20px;padding-top:16px;
    border-top:1px solid rgba(255,255,255,.14);
  }
  .profile-stats b{display:block;font-size:17px;font-weight:600}
  .profile-stats span{display:block;margin-top:3px;font-size:11px;color:rgba(255,255,255,.65)}

  .menu-card{margin-top:14px;background:var(--card);border:1px solid var(--card-border);border-radius:14px;overflow:hidden}
  .menu-row{
    display:flex;align-items:center;gap:12px;width:100%;padding:14px 18px;
    border:none;border-bottom:1px solid #f3f4f6;background:none;text-align:left;
    font-size:13.5px;color:var(--text);cursor:pointer;transition:background .15s;
  }
  .menu-row:last-child{border-bottom:none}
  .menu-row:hover{background:#fafbfc}
  .menu-ico{width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:var(--accent-weak);color:var(--accent);flex-shrink:0}
  .menu-ico svg{width:17px;height:17px}
  .menu-row .chev{margin-left:auto;width:16px;height:16px;color:#b4b5bd}
  .logout-btn{
    display:block;width:100%;margin-top:14px;height:42px;border:1px solid var(--card-border);
    border-radius:12px;background:var(--card);color:#e0556f;font-size:13.5px;cursor:pointer;transition:.15s;
  }
  .logout-btn:hover{background:#fff5f7}

  /* ---------------- 首页影视 ---------------- */
  .film-hero{
    position:relative;overflow:hidden;border-radius:16px;min-height:262px;
    background:linear-gradient(110deg,#0c1230 0%,#223a7a 52%,#6d4fb0 100%);
    display:flex;align-items:center;padding:30px;
  }
  .film-hero-art{position:absolute;inset:0;width:100%;height:100%}
  .film-hero::after{
    content:"";position:absolute;inset:0;
    background:linear-gradient(90deg,rgba(8,12,30,.82) 0%,rgba(8,12,30,.45) 42%,rgba(8,12,30,0) 72%);
  }
  .film-hero-body{position:relative;z-index:1;max-width:470px;color:#fff}
  .film-tag{
    display:inline-block;padding:4px 10px;border-radius:6px;
    background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.2);
    font-size:11px;letter-spacing:.5px;
  }
  .film-hero h2{margin-top:12px;font-size:28px;font-weight:700;letter-spacing:.5px}
  .film-meta{margin-top:8px;font-size:12px;color:rgba(255,255,255,.65)}
  .film-hero p{margin-top:12px;font-size:13px;line-height:1.8;color:rgba(255,255,255,.75)}
  .film-actions{display:flex;gap:10px;margin-top:20px}
  .film-play{
    display:flex;align-items:center;gap:6px;height:36px;padding:0 18px;border:none;
    border-radius:18px;background:#fff;color:#1d2447;font-size:13px;font-weight:600;cursor:pointer;
  }
  .film-play svg{width:15px;height:15px}
  .film-play:hover{background:#eef1ff}
  .film-detail{
    height:36px;padding:0 18px;border-radius:18px;border:1px solid rgba(255,255,255,.35);
    background:rgba(255,255,255,.1);color:#fff;font-size:13px;cursor:pointer;
  }
  .film-detail:hover{background:rgba(255,255,255,.2)}
  .film-score{position:absolute;z-index:1;top:22px;right:26px;font-size:26px;font-weight:700;color:#ffd76e}
  .film-cats{margin-top:18px}
  .film-sec-head{display:flex;align-items:center;justify-content:space-between;margin:14px 2px 12px}
  .film-sec-head h3{font-size:16px;font-weight:600;color:var(--text)}
  .film-more{display:flex;align-items:center;gap:2px;border:none;background:none;font-size:12px;color:var(--sub);cursor:pointer}
  .film-more svg{width:14px;height:14px}
  .film-more:hover{color:var(--accent)}
  .film-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px 12px}
  .film-card{cursor:pointer}
  .poster{position:relative;aspect-ratio:3/4;border-radius:10px;overflow:hidden;transition:transform .3s cubic-bezier(.22,.61,.36,1),box-shadow .3s cubic-bezier(.22,.61,.36,1)}
  .film-card:hover .poster{transform:translateY(-3px);box-shadow:0 10px 22px rgba(20,30,70,.18)}
  .poster-badge{position:absolute;top:7px;left:7px;padding:2px 6px;border-radius:5px;background:rgba(8,10,24,.55);color:#fff;font-size:10px}
  .poster-rate{position:absolute;right:7px;bottom:7px;padding:1px 6px;border-radius:5px;background:rgba(8,10,24,.55);font-size:11px;font-weight:600;color:#ffd76e}
  .poster-play{
    position:absolute;inset:0;display:grid;place-items:center;color:#fff;
    background:rgba(8,10,24,.28);opacity:0;transition:opacity .2s;
  }
  .poster-play svg{width:34px;height:34px;filter:drop-shadow(0 2px 6px rgba(0,0,0,.4))}
  .film-card:hover .poster-play{opacity:1}
  .film-card h4{margin-top:8px;font-size:13px;font-weight:500;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .film-card p{margin-top:3px;font-size:11px;color:var(--sub);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .p1{background:linear-gradient(160deg,#3548a0,#7d5cd6 60%,#c68bf0)}
  .p2{background:linear-gradient(160deg,#233047,#4c6b8a 60%,#9bb4c7)}
  .p3{background:linear-gradient(160deg,#e8806f,#e5a46f 60%,#f3d49b)}
  .p4{background:linear-gradient(160deg,#3d6f9e,#79a8c9 60%,#d5e8f2)}
  .p5{background:linear-gradient(160deg,#a34d3f,#d0894a 60%,#efc97f)}
  .p6{background:linear-gradient(160deg,#0f4c5c,#2f8f9d 60%,#8fd0c8)}
  .p7{background:linear-gradient(160deg,#6b3f8f,#a55fa8 60%,#e5a9c6)}
  .p8{background:linear-gradient(160deg,#e3a63d,#eac96a 60%,#f6e7b0)}
  .p9{background:linear-gradient(160deg,#263238,#4e655c 60%,#93a88f)}
  .p10{background:linear-gradient(160deg,#141d3d,#3b4a8f 60%,#8a9bd8)}
  .p11{background:linear-gradient(160deg,#7a4a2b,#b07a48 60%,#dcc398)}
  .p12{background:linear-gradient(160deg,#3c7a57,#7ab887 60%,#c9e6b8)}

  /* ---------------- 深色主题 ---------------- */
  html[data-theme="dark"]{
    --bg:#0f1012;
    --sidebar-bg:#141517;
    --card:#1b1c1f;
    --card-border:#27282d;
    --text:#e8e9ec;
    --sub:rgba(235,235,245,.55);
    --line:#27282d;
    --accent:#8b9bff;
    --accent-weak:rgba(97,114,255,.16);
    --blue:#8b9bff;
  }
  body,.sidebar,.feed-col,.panel,.mobile-bar{
    transition:background-color .25s,color .25s,border-color .25s;
  }
  html[data-theme="dark"] .sidebar{border-right-color:var(--line)}
  html[data-theme="dark"] .brand{color:var(--text)}
  html[data-theme="dark"] .theme-toggle{background:#202124;color:#b9bac1}
  html[data-theme="dark"] .theme-toggle:hover{background:#26272b}
  html[data-theme="dark"] .sidebar-close{background:#242529;color:#cfd0d5}
  html[data-theme="dark"] .side-search{background:#202124;border-color:transparent}
  html[data-theme="dark"] .side-search:focus-within{background:#1c1d21;border-color:#3a3d5e;box-shadow:0 0 0 3px rgba(139,155,255,.12)}
  html[data-theme="dark"] .side-search svg{color:#7c7d84}
  html[data-theme="dark"] .side-search input{color:var(--text)}
  html[data-theme="dark"] .side-search input::placeholder{color:#7c7d84}
  html[data-theme="dark"] .nav-title{color:#7c7d84}
  html[data-theme="dark"] .nav-title svg{color:#5c5d63}
  html[data-theme="dark"] .nav-item{color:#c7c8ce}
  html[data-theme="dark"] .nav-item:hover{background:#212226}
  html[data-theme="dark"] .nav-item.active{background:var(--accent-weak);color:var(--accent)}
  html[data-theme="dark"] .nav-item > svg{color:#96979e}
  html[data-theme="dark"] .nav-item.active > svg{color:var(--accent)}
  html[data-theme="dark"] .nav-avatar{background:#222327;box-shadow:inset 0 0 0 1px #2e2f34}
  html[data-theme="dark"] .collapse-btn{background:#202124;color:#8b8c93}
  html[data-theme="dark"] .collapse-btn:hover{background:#26272b;color:var(--accent)}
  html[data-theme="dark"] .login-card{background:linear-gradient(160deg,#20233b 0%,#1c2033 55%,#1a2238 100%);border-color:rgba(139,155,255,.12)}
  html[data-theme="dark"] .login-card h4{color:var(--text)}
  html[data-theme="dark"] .login-card p{color:#8b8c93}
  html[data-theme="dark"] .mobile-bar{background:var(--card);border-bottom-color:var(--line)}
  html[data-theme="dark"] .mobile-bar button{background:#242529;color:#d0d1d6}
  html[data-theme="dark"] .banner{
    background:linear-gradient(112deg,#181c38 0%,#2a3382 48%,#4b59c0 100%);
    box-shadow:0 8px 24px rgba(0,0,0,.32),inset 0 0 0 1px rgba(255,255,255,.06);
  }
  html[data-theme="dark"] .publish{background:#1f2024;border-color:#292a2f}
  html[data-theme="dark"] .publish-avatar{background:#262b36}
  html[data-theme="dark"] .publish-placeholder{color:#7c7d84}
  html[data-theme="dark"] .publish-tools{color:#8b8c93}
  html[data-theme="dark"] .publish-tools svg:hover{color:var(--accent)}
  html[data-theme="dark"] .tabs{border-bottom-color:var(--line)}
  html[data-theme="dark"] .tab{color:#9a9ba2}
  html[data-theme="dark"] .tab:hover{color:#e6e7ea}
  html[data-theme="dark"] .tab.active{color:#fff}
  html[data-theme="dark"] .post{border-bottom-color:var(--line)}
  html[data-theme="dark"] .post-meta .name{color:#d2d3d8}
  html[data-theme="dark"] .post-body{color:#dcdde1}
  html[data-theme="dark"] .avatar{background:#252a34;color:#9fb0c9}
  html[data-theme="dark"] .av-pink{background:#3a2529;color:#e6a4b1}
  html[data-theme="dark"] .av-green{background:#22332b;color:#93c7ae}
  html[data-theme="dark"] .av-orange{background:#3a2d1e;color:#d9b183}
  html[data-theme="dark"] .av-blue{background:#1f2f3b;color:#9ec4dd}
  html[data-theme="dark"] .av-purple{background:#2b2638;color:#b3a6dd}
  html[data-theme="dark"] .post-media .art{border-color:#2a2b30;background:#202124}
  html[data-theme="dark"] .chat-shot{background:#202124;border-color:#2a2b30}
  html[data-theme="dark"] .chat-dot{background:#3b3c42}
  html[data-theme="dark"] .chat-bubble{background:#35363c}
  html[data-theme="dark"] .chat-time{color:#6f7077}
  html[data-theme="dark"] .post-actions{color:#8b8c93}
  html[data-theme="dark"] .act:hover{color:#d7d8dc}
  html[data-theme="dark"] .panel-title{color:var(--text)}
  html[data-theme="dark"] .notice-item{color:#c7c8ce;border-top-color:var(--line)}
  html[data-theme="dark"] .notice-item:hover{color:#fff}
  html[data-theme="dark"] .notice-tag{color:#8b8c93}
  html[data-theme="dark"] .notice-sep{color:#4a4b51}
  html[data-theme="dark"] .live-empty{color:#6f7078}
  html[data-theme="dark"] .qr{box-shadow:0 0 0 1px #2b2c31}
  html[data-theme="dark"] .qr-caption{color:#8b8c93}
  html[data-theme="dark"] .bottom-nav{background:rgba(27,28,31,.95);border-top-color:var(--line)}
  html[data-theme="dark"] .bn-item{color:#8b8c93}
  html[data-theme="dark"] .bn-item.active{color:var(--accent)}
  html[data-theme="dark"] .chip{background:var(--card);color:#9a9ba2}
  html[data-theme="dark"] .chip.active{color:#fff}
  html[data-theme="dark"] .chip:not(.active):hover{border-color:#3a3d5e;color:var(--accent)}
  html[data-theme="dark"] .guild-card-meta{color:#8b8c93}
  html[data-theme="dark"] .upload-tile{background:#202124;border-color:#33343a;color:#6f7078}
  html[data-theme="dark"] .upload-tile:hover{background:#262a44;border-color:var(--accent);color:var(--accent)}
  html[data-theme="dark"] .compose-input::placeholder{color:#6f7078}
  html[data-theme="dark"] .msg-item{border-bottom-color:var(--line)}
  html[data-theme="dark"] .msg-item:hover{background:#202124}
  html[data-theme="dark"] .msg-ico.warm{background:#3a2d1e;color:#e0ae74}
  html[data-theme="dark"] .msg-ico.pink{background:#3a252e;color:#e88aa6}
  html[data-theme="dark"] .msg-ico.green{background:#22332b;color:#7fcaa8}
  html[data-theme="dark"] .menu-row{border-bottom-color:var(--line)}
  html[data-theme="dark"] .menu-row:hover{background:#202124}
  html[data-theme="dark"] .logout-btn:hover{background:#2a1c22}
  html[data-theme="dark"] ::-webkit-scrollbar-thumb{background:#3a3b40}
  html[data-theme="dark"] ::-webkit-scrollbar-thumb:hover{background:#4a4b51}

  /* ---------------- 响应式 ---------------- */
  @media (max-width:1080px){
    .columns{grid-template-columns:minmax(0,1fr)}
    .right-col{display:none}
  }
  @media (max-width:860px){
    .sidebar{
      display:flex;position:fixed;top:0;left:0;bottom:0;height:100%;
      width:272px;max-width:82vw;z-index:60;
      transform:translateX(-100%);transition:transform .25s ease;
      border-right:1px solid var(--line);box-shadow:0 10px 34px rgba(0,0,0,.22);
    }
    body.nav-open .sidebar{transform:translateX(0)}
    body.nav-open{overflow:hidden}
    .drawer-mask{
      display:block;position:fixed;inset:0;z-index:55;
      background:rgba(0,0,0,.42);opacity:0;pointer-events:none;
      transition:opacity .25s;
    }
    body.nav-open .drawer-mask{opacity:1;pointer-events:auto}
    .sidebar-close{display:grid}
    .mobile-bar{display:flex}
    .main{padding:12px 12px 92px}
    .bottom-nav{
      display:grid;grid-template-columns:repeat(5,1fr);align-items:end;
      position:fixed;left:0;right:0;bottom:0;z-index:40;
      height:58px;padding:6px 8px calc(6px + env(safe-area-inset-bottom));
      background:rgba(255,255,255,.95);
      -webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);
      border-top:1px solid var(--card-border);
    }
    .bn-item{
      display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;
      height:100%;border:none;background:none;color:#8a8b94;font-size:10.5px;
      cursor:pointer;padding:0;transition:color .15s;
    }
    .bn-item svg{width:21px;height:21px}
    .bn-item.active{color:var(--accent)}
    .bn-publish{
      justify-self:center;width:48px;height:48px;border-radius:16px;border:none;
      background:linear-gradient(135deg,#5b6cff,#8f6bff);color:#fff;
      display:grid;place-items:center;cursor:pointer;transform:translateY(-13px);
      box-shadow:0 8px 18px rgba(85,102,245,.35);
    }
    .bn-publish svg{width:22px;height:22px}
    .banner{height:94px}
    .banner-inner{padding:0 16px;gap:11px}
    .guild-avatar{width:46px;height:46px;border-radius:10px}
    .guild-avatar svg{width:26px;height:26px}
    .guild-name{font-size:18px;gap:5px}
    .guild-members{font-size:11px;margin-top:4px}
    .join-pill{height:27px;padding:0 12px;font-size:11.5px;margin-left:2px}
    .share-btn{width:28px;height:28px}
    .banner-art{width:330px}
    .publish{margin:12px 12px 8px;height:45px}
    .tabs{padding:0 8px}
    .tab{font-size:13.5px;padding:10px 10px 12px}
    .tab.active::after{left:10px;right:10px}
    .post{padding:14px 14px}
    .post-actions{gap:24px}
  }
  @media (max-width:520px){
    body{font-size:13px}
    .main{padding:10px 10px 92px}
    .banner{height:88px;border-radius:10px}
    .guild-avatar{width:42px;height:42px;border-radius:9px}
    .guild-avatar svg{width:24px;height:24px}
    .guild-name{font-size:17px}
    .official{font-size:10px}
    .official svg{width:10px;height:10px}
    .join-pill{padding:0 10px;height:25px}
    .share-btn{display:none}
    .banner-art{width:280px;opacity:.85}
    .publish-placeholder{font-size:12px}
    .publish-tools{gap:10px}
    .publish-tools svg{width:17px;height:17px}
    .publish-tools svg:nth-of-type(4){display:none}
    .tab{font-size:13.5px;padding:9px 9px 11px}
    .post{padding:13px 12px}
    .post-body{font-size:13.5px}
    .post-media .art,.chat-shot{width:100%;max-width:300px}
    .post-actions{gap:20px}
  }
  @media (max-width:380px){
    .join-pill{display:none}
    .guild-members{font-size:10.5px}
  }
  @media (max-width:560px){
    .guild-grid{grid-template-columns:1fr}
    .profile-card{padding:20px}
    .profile-stats{gap:22px}
    .compose-card{padding:15px}
    .msg-item{padding:14px 15px}
  }
  @media (max-width:1080px){
    .film-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
  }
  @media (max-width:640px){
    .film-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 10px}
    .film-hero{min-height:216px;padding:20px}
    .film-hero h2{font-size:23px}
    .film-hero p{display:none}
    .film-score{font-size:21px;top:16px;right:18px}
    .film-actions{margin-top:16px}
    .film-cats{margin-top:14px}
  }
  @media (max-width:360px){
    .film-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  }
  @media (max-width:1080px){
    .sk-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
  }
  @media (max-width:860px){
    .sk-side{display:none}
    .sk-main{padding:12px}
    .splash-name{font-size:18px;letter-spacing:2px}
  }
  @media (max-width:640px){
    .sk-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 10px}
    .sk-hero{height:216px}
  }
  @media (max-width:360px){
    .sk-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  }
  @media (prefers-reduced-motion: reduce){
    *,*::before,*::after{
      animation-duration:.001ms !important;
      animation-iteration-count:1 !important;
      transition-duration:.001ms !important;
    }
  }
</style>
<link rel="stylesheet" href="/assets/app.css">
<script>
  (function () {
    try {
      var t = localStorage.getItem('qq-theme');
      if (t !== 'dark' && t !== 'light') t = 'light';
      document.documentElement.setAttribute('data-theme', t);
    } catch (e) {
      document.documentElement.setAttribute('data-theme', 'light');
    }
  })();
</script>
</head>
<body class="is-booting">

<!-- 图标定义 -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-spark" viewBox="0 0 48 48">
    <path d="M24 4c3.4 9.6 10.4 16.6 20 20-9.6 3.4-16.6 10.4-20 20-3.4-9.6-10.4-16.6-20-20 9.6-3.4 16.6-10.4 20-20Z" fill="currentColor"/>
  </symbol>
  <symbol id="i-search" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>
  </symbol>
  <symbol id="i-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <path d="m6 9 6 6 6-6"/>
  </symbol>
  <symbol id="i-compass" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>
  </symbol>
  <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <path d="M6 9a6 6 0 1 1 12 0c0 4 1.4 5.4 2 6H4c.6-.6 2-2 2-6Z"/><path d="M10 20a2 2 0 0 0 4 0"/>
  </symbol>
  <symbol id="i-smile" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="12" r="9"/><path d="M8.5 14.5a4.5 4.5 0 0 0 7 0"/><path d="M9 9.5h.01M15 9.5h.01"/>
  </symbol>
  <symbol id="i-chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-5A8 8 0 1 1 21 12Z"/>
  </symbol>
  <symbol id="i-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <rect x="4" y="5" width="16" height="16" rx="3"/><path d="M8 3v4M16 3v4M4 10h16M9 14.5l2 2 4-4"/>
  </symbol>
  <symbol id="i-megaphone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <path d="M4 10v4a2 2 0 0 0 2 2h2l9 4V4L8 8H6a2 2 0 0 0-2 2Z"/><path d="M20 9v6"/>
  </symbol>
  <symbol id="i-share" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <path d="M14 5h5v5M19 5l-9 9"/><path d="M19 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4"/>
  </symbol>
  <symbol id="i-like" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
    <path d="M12 20s-7-4.6-7-9.5A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 7 3.5C19 15.4 12 20 12 20Z"/>
  </symbol>
  <symbol id="i-comment" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
    <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-5A8 8 0 1 1 21 12Z"/>
  </symbol>
  <symbol id="i-users" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
    <circle cx="9" cy="8" r="3.2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6M17.5 13.6a5.5 5.5 0 0 1 3 5.4"/>
  </symbol>
  <symbol id="i-emoji" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="12" r="9"/><path d="M8.5 14.5a4.5 4.5 0 0 0 7 0"/><path d="M9 9.5h.01M15 9.5h.01"/>
  </symbol>
  <symbol id="i-image" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <rect x="3.5" y="5" width="17" height="14" rx="2.5"/><circle cx="9" cy="10" r="1.6"/><path d="m5 17 5-5 4 4 2-2 3 3"/>
  </symbol>
  <symbol id="i-at" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="12" r="4"/><path d="M16 8v5a2.5 2.5 0 0 0 5 0v-1a9 9 0 1 0-3.5 7.1"/>
  </symbol>
  <symbol id="i-folder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <path d="M3.5 7a2 2 0 0 1 2-2h4l2 2.5h7a2 2 0 0 1 2 2V17a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2V7Z"/>
  </symbol>
  <symbol id="i-send" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="m21 3-9.5 9.5M21 3l-6 18-3.5-8.5L3 9l18-6Z"/>
  </symbol>
  <symbol id="i-lock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <rect x="5" y="10.5" width="14" height="9.5" rx="2.4"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/>
  </symbol>
  <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <path d="M4 7h16M4 12h16M4 17h16"/>
  </symbol>
  <symbol id="i-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
    <path d="m6 6 12 12M18 6 6 18"/>
  </symbol>
  <symbol id="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.2 5.2l1.4 1.4M17.4 17.4l1.4 1.4M18.8 5.2l-1.4 1.4M6.6 17.4l-1.4 1.4"/>
  </symbol>
  <symbol id="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/>
  </symbol>
  <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 10.5 12 4l8 6.5V20a1.4 1.4 0 0 1-1.4 1.4H15v-6H9v6H5.4A1.4 1.4 0 0 1 4 20Z"/>
  </symbol>
  <symbol id="i-plus" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
    <path d="M12 5v14M5 12h14"/>
  </symbol>
  <symbol id="i-user" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
    <circle cx="12" cy="8" r="3.4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>
  </symbol>
  <symbol id="i-play" viewBox="0 0 24 24" fill="currentColor">
    <path d="M8 5.5v13l11-6.5Z"/>
  </symbol>
  <symbol id="i-verified" viewBox="0 0 24 24" fill="currentColor">
    <path d="M12 2.5 15 4l3-.1 1.5 2.6 2.5 1.7-.7 3 .7 3-2.5 1.7L18 20.1l-3-.1-3 1.5-3-1.5-3 .1-1.5-2.6L2.2 15l.7-3-.7-3 2.5-1.7L6.2 4.3H9l3-1.8Z"/>
    <path d="m8.4 12.1 2.3 2.3 4.6-4.9" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  </symbol>
</svg>

<!-- 开屏加载 -->
<div class="splash" id="splash" aria-hidden="true">
  <div class="splash-inner">
    <div class="splash-logo">
      <span class="splash-ring"></span>
      <div class="splash-mark"><svg><use href="#i-spark"/></svg></div>
    </div>
    <div class="splash-name">星屿社区</div>
    <div class="splash-sub">连接每一座兴趣岛屿</div>
    <div class="splash-track"><span></span></div>
  </div>
</div>

<!-- 骨架屏 -->
<div class="skeleton" id="skeleton" aria-hidden="true">
  <aside class="sk-side">
    <div class="sk-brand"><span class="sk-block sk-logo"></span><span class="sk-line w60"></span></div>
    <div class="sk-block sk-search"></div>
    <div class="sk-line w35 sk-gap"></div>
    <div class="sk-line w75"></div>
    <div class="sk-line w65"></div>
    <div class="sk-line w70 sk-gap"></div>
    <div class="sk-line w80"></div>
    <div class="sk-line w60"></div>
    <div class="sk-line w72"></div>
    <div class="sk-line w55"></div>
  </aside>
  <div class="sk-main">
    <div class="sk-inner">
      <div class="sk-block sk-hero"></div>
      <div class="sk-chips">
        <span class="sk-chip"></span><span class="sk-chip"></span><span class="sk-chip"></span>
        <span class="sk-chip"></span><span class="sk-chip"></span><span class="sk-chip"></span>
      </div>
      <div class="sk-line w20 sk-gap"></div>
      <div class="sk-grid">
        <div class="sk-card"></div><div class="sk-card"></div><div class="sk-card"></div>
        <div class="sk-card"></div><div class="sk-card"></div><div class="sk-card"></div>
      </div>
      <div class="sk-line w20 sk-gap"></div>
      <div class="sk-grid">
        <div class="sk-card"></div><div class="sk-card"></div><div class="sk-card"></div>
        <div class="sk-card"></div><div class="sk-card"></div><div class="sk-card"></div>
      </div>
    </div>
  </div>
</div>

<header class="mobile-bar">
  <button id="menuBtn" aria-label="打开侧栏" aria-expanded="false"><svg><use href="#i-menu"/></svg></button>
  <div class="brand">
    <div class="brand-mark">
      <svg><use href="#i-spark"/></svg>
    </div>
    <span>星屿社区</span>
  </div>
  <span class="spacer"></span>
  <button aria-label="搜索"><svg><use href="#i-search"/></svg></button>
</header>

<div class="drawer-mask" id="drawerMask"></div>

<div class="app">
  <!-- 左侧栏 -->
  <aside class="sidebar" id="sidebar">
    <button class="sidebar-close" id="sidebarClose" aria-label="关闭侧栏"><svg><use href="#i-close"/></svg></button>
    <div class="brand">
      <div class="brand-mark">
        <svg><use href="#i-spark"/></svg>
      </div>
      <span>星屿社区</span>
    </div>

    <div class="side-search">
      <svg><use href="#i-search"/></svg>
      <input id="searchInput" type="text" placeholder="在全站搜索" aria-label="全站搜索">
    </div>

    <div class="sidebar-scroll">
    <div class="nav-group">
      <div class="nav-title"><span>浏览</span></div>
      <div class="nav-item active" data-page="home">
        <svg><use href="#i-play"/></svg>
        影视首页
      </div>
      <div class="nav-item" data-page="plaza">
        <svg><use href="#i-spark"/></svg>
        广场动态
      </div>
      <div class="nav-item" data-page="messages">
        <svg><use href="#i-bell"/></svg>
        私信消息
      </div>
    </div>
    <div class="nav-group">
      <div class="nav-title"><span>创作</span></div>
      <div class="nav-item" data-page="publish">
        <svg><use href="#i-plus"/></svg>
        发布动态
      </div>
    </div>
    </div>

    <button class="theme-toggle" id="themeToggle" type="button" role="switch" aria-checked="false">
      <svg class="tt-ico tt-ico-moon"><use href="#i-moon"/></svg>
      <svg class="tt-ico tt-ico-sun"><use href="#i-sun"/></svg>
      <span class="tt-label">深色模式</span>
      <span class="tt-switch"><span class="tt-knob"></span></span>
    </button>

    <div class="login-card">
      <h4>登录之后可以</h4>
      <p>查看你的频道动态<br>创建你的频道<br>参与互动交流</p>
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
      <button class="login-btn">登录</button>
    </div>
  </aside>

  <!-- 主区域 -->
  <main class="main">
    <!-- 首页：影视 -->
    <div class="content page active" id="page-home">
      <div class="film-hero">
        <svg class="film-hero-art" viewBox="0 0 500 260" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
          <circle cx="386" cy="64" r="40" fill="#f4d58d" opacity=".92"/>
          <circle cx="386" cy="64" r="58" fill="#f4d58d" opacity=".12"/>
          <g fill="#fff">
            <circle cx="300" cy="40" r="1.5" opacity=".8"/><circle cx="336" cy="96" r="1.2" opacity=".6"/>
            <circle cx="428" cy="120" r="1.4" opacity=".7"/><circle cx="452" cy="44" r="1.6" opacity=".6"/>
            <circle cx="262" cy="88" r="1.1" opacity=".55"/><circle cx="470" cy="150" r="1.2" opacity=".5"/>
          </g>
          <path d="M160 260 262 148l58 58 74-92 106 146Z" fill="#182246"/>
          <path d="M0 260 96 176l66 50 62-42 92 76Z" fill="#101834"/>
          <path d="M298 260l64-70 54 34 84-52v88Z" fill="#0c1229"/>
        </svg>
        <div class="film-hero-body">
          <span class="film-tag">今日推荐</span>
          <h2>星海漫游</h2>
          <div class="film-meta">2026 · 科幻 · 冒险 · 全 12 集</div>
          <p>一支临时组建的探险队穿越未知星域，在寻找失落文明的路上，重新理解彼此与故乡。</p>
          <div class="film-actions">
            <button class="film-play" type="button"><svg><use href="#i-play"/></svg>立即播放</button>
            <button class="film-detail" type="button">查看详情</button>
          </div>
        </div>
        <span class="film-score">9.6</span>
      </div>

      <div class="chip-row film-cats">
        <button class="chip active" type="button">精选</button>
        <button class="chip" type="button">电影</button>
        <button class="chip" type="button">剧集</button>
        <button class="chip" type="button">动漫</button>
        <button class="chip" type="button">综艺</button>
        <button class="chip" type="button">纪录片</button>
      </div>

      <section class="film-section">
        <div class="film-sec-head">
          <h3>正在热播</h3>
          <button class="film-more" type="button">更多<svg><use href="#i-chevron"/></svg></button>
        </div>
        <div class="film-grid">
          </div>
      </section>

      <section class="film-section">
        <div class="film-sec-head">
          <h3>高分电影</h3>
          <button class="film-more" type="button">更多<svg><use href="#i-chevron"/></svg></button>
        </div>
        <div class="film-grid">
          </div>
      </section>
    </div>

    <div class="content page" id="page-plaza">

      <!-- 频道头部 -->
      <header class="banner">
        <svg class="banner-art" viewBox="0 0 360 104" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
          <g fill="#fff">
            <circle cx="286" cy="18" r="54" opacity=".10"/>
            <circle cx="338" cy="82" r="40" opacity=".08"/>
            <circle cx="232" cy="92" r="26" opacity=".07"/>
          </g>
          <g stroke="#fff" fill="none" opacity=".18">
            <path d="M0 80c40-15 74-15 112 0s72 15 112 0 74-15 112 0 68 15 104 0" stroke-width="1.2"/>
            <path d="M0 92c40-15 74-15 112 0s72 15 112 0 74-15 112 0 68 15 104 0" stroke-width="1.2"/>
          </g>
          <g fill="#fff">
            <circle cx="252" cy="28" r="2" opacity=".7"/>
            <circle cx="278" cy="46" r="1.4" opacity=".55"/>
            <circle cx="314" cy="22" r="1.6" opacity=".6"/>
            <circle cx="336" cy="60" r="2.2" opacity=".5"/>
            <circle cx="226" cy="52" r="1.2" opacity=".5"/>
          </g>
          <g fill="#fff" opacity=".75">
            <path d="M292 56l2 5.4 5.4 2-5.4 2-2 5.4-2-5.4-5.4-2 5.4-2Z"/>
            <path d="M250 70l1.2 3.2 3.2 1.2-3.2 1.2-1.2 3.2-1.2-3.2-3.2-1.2 3.2-1.2Z" opacity=".7"/>
          </g>
        </svg>
        <div class="banner-shade"></div>
        <div class="banner-inner">
          <div class="guild-avatar"><svg><use href="#i-spark"/></svg></div>
          <div class="guild-meta">
            <div class="guild-name">
              星屿社区
              <span class="official"><svg><use href="#i-verified"/></svg>官方</span>
            </div>
            <div class="guild-members">
              <svg><use href="#i-users"/></svg>
              <b id="memberCount">35.28万</b> 成员
            </div>
          </div>
          <button class="join-pill" id="joinBtn">加入频道</button>
          <button class="share-btn" aria-label="分享"><svg><use href="#i-share"/></svg></button>
        </div>
      </header>

      <div class="columns">
        <!-- 信息流 -->
        <section class="feed-col">
          <div class="publish">
            <div class="publish-avatar"><svg><use href="#i-spark"/></svg></div>
            <div class="publish-placeholder">登录后加入频道即可发帖</div>
            <div class="publish-tools">
              <svg><use href="#i-emoji"/></svg>
              <svg><use href="#i-image"/></svg>
              <svg><use href="#i-at"/></svg>
              <svg><use href="#i-folder"/></svg>
              <svg><use href="#i-send"/></svg>
            </div>
          </div>

          <nav class="tabs" id="tabs">
            <div class="tab" data-filter="all">全部</div>
            <div class="tab active" data-filter="hot">热门</div>
            <div class="tab" data-filter="社区动态">社区动态</div>
            <div class="tab" data-filter="活动专区">活动专区</div>
            <div class="tab" data-filter="账号讨论区">账号讨论区</div>
            <div class="tab" data-filter="功能讨论区">功能讨论区</div>
            <div class="tab" data-filter="反诈讨论区">反诈讨论区</div>
          </nav>

          </section>

        <!-- 右侧栏 -->
        <aside class="right-col">
          <section class="panel">
            <div class="panel-title">公告</div>
            <div class="notice-item">
              <span class="notice-tag">公告</span><span class="notice-sep">|</span>星屿社区官方账号仅此一个，请以官方认证为准，谨防冒充。
            </div>
            <div class="notice-item">
              <span class="notice-tag">公告</span><span class="notice-sep">|</span>星屿社区频道规则
            </div>
          </section>

          <section class="panel live-panel">
            <div class="panel-title">直播</div>
            <div class="live-empty">暂无直播</div>
          </section>

          <div class="qr-wrap">
            <div class="qr"><svg id="qrSvg" viewBox="0 0 21 21"></svg></div>
            <div class="qr-caption">手机扫码分享</div>
          </div>
        </aside>
      </div>
    </div>

    <!-- 频道广场 -->
    <!-- 发布 -->
    <div class="content page" id="page-publish">
      <div class="compose-card">
        <div class="compose-top">
          <div class="avatar av-blue">屿</div>
          <div class="compose-user">
            <b>星屿用户</b>
            <span>公开 · 所有人可见</span>
          </div>
        </div>
        <textarea class="compose-input" placeholder="此刻有什么想分享的…" maxlength="500"></textarea>
        <div class="compose-media">
          <button class="upload-tile" type="button" aria-label="添加图片"><svg><use href="#i-image"/></svg></button>
          <button class="upload-tile" type="button" aria-label="添加图片"><svg><use href="#i-image"/></svg></button>
        </div>
        <div class="compose-tools">
          <svg><use href="#i-emoji"/></svg>
          <svg><use href="#i-image"/></svg>
          <svg><use href="#i-at"/></svg>
          <svg><use href="#i-folder"/></svg>
          <span class="compose-count">0/500</span>
        </div>
        <div class="compose-foot">
          <label class="sync-line"><input type="checkbox" checked>同步到频道</label>
          <button class="primary-btn" type="button">发布</button>
        </div>
      </div>
    </div>

    <!-- 消息 -->
    <div class="content page" id="page-messages">
      <div class="msg-card">
        <div class="msg-tabs">
          <button class="msg-tab active" type="button">全部</button>
          <button class="msg-tab" type="button">通知</button>
          <button class="msg-tab" type="button">私信</button>
          <button class="msg-tab" type="button">互动</button>
        </div>
        </div>
    </div>

    <!-- 我的 -->
    <div class="content page" id="page-me">
      <div class="profile-card">
        <div class="profile-main">
          <div class="profile-avatar">屿</div>
          <div>
            <h2>星屿用户</h2>
            <p>ID: 100086 · 加入 128 天</p>
          </div>
          <button class="ghost-btn" type="button">编辑资料</button>
        </div>
        <div class="profile-stats">
          <div><b>32</b><span>关注</span></div>
          <div><b>128</b><span>粉丝</span></div>
          <div><b>1.2k</b><span>获赞</span></div>
        </div>
      </div>
      <div class="menu-card">
        <button class="menu-row" type="button">
          <span class="menu-ico"><svg><use href="#i-chat"/></svg></span>我的动态
          <svg class="chev"><use href="#i-chevron"/></svg>
        </button>
        <button class="menu-row" type="button">
          <span class="menu-ico"><svg><use href="#i-folder"/></svg></span>我的收藏
          <svg class="chev"><use href="#i-chevron"/></svg>
        </button>
        <button class="menu-row" type="button">
          <span class="menu-ico"><svg><use href="#i-compass"/></svg></span>浏览历史
          <svg class="chev"><use href="#i-chevron"/></svg>
        </button>
        <button class="menu-row" type="button">
          <span class="menu-ico"><svg><use href="#i-smile"/></svg></span>帮助与反馈
          <svg class="chev"><use href="#i-chevron"/></svg>
        </button>
      </div>
      <button class="logout-btn" type="button">退出登录</button>
    </div>
  </main>
</div>

<nav class="bottom-nav" aria-label="底部导航">
  <button class="bn-item active" data-view="home" type="button">
    <svg><use href="#i-home"/></svg><span>首页</span>
  </button>
  <button class="bn-item" data-view="plaza" type="button">
    <svg><use href="#i-compass"/></svg><span>广场</span>
  </button>
  <button class="bn-publish" id="bnPublish" type="button" aria-label="发布动态">
    <svg><use href="#i-plus"/></svg>
  </button>
  <button class="bn-item" data-view="messages" type="button">
    <svg><use href="#i-bell"/></svg><span>消息</span>
  </button>
  <button class="bn-item" data-view="me" type="button">
    <svg><use href="#i-user"/></svg><span>我的</span>
  </button>
</nav>

<script>
  /* 黑白主题切换 */
  var root = document.documentElement;
  var themeToggle = document.getElementById('themeToggle');

  function isDark() { return root.getAttribute('data-theme') === 'dark'; }
  function syncTheme() {
    themeToggle.setAttribute('aria-checked', isDark() ? 'true' : 'false');
  }
  function setTheme(theme) {
    root.setAttribute('data-theme', theme);
    try { localStorage.setItem('qq-theme', theme); } catch (e) {}
    syncTheme();
  }
  function toggleTheme() { setTheme(isDark() ? 'light' : 'dark'); }
  themeToggle.addEventListener('click', toggleTheme);
  syncTheme();

  /* 开屏与骨架屏 */
  (function () {
    var splash = document.getElementById('splash');
    var skeleton = document.getElementById('skeleton');
    var booted = false;
    function finishBoot() {
      if (booted) return;
      booted = true;
      splash.classList.add('is-hidden');
      setTimeout(function () {
        skeleton.classList.add('is-hidden');
        document.body.classList.remove('is-booting');
      }, 760);
    }
    if (document.readyState === 'complete') {
      setTimeout(finishBoot, 650);
    } else {
      window.addEventListener('load', function () { setTimeout(finishBoot, 650); });
    }
    setTimeout(finishBoot, 2600);
  })();

  /* 移动端侧栏抽屉 */
  var menuBtn = document.getElementById('menuBtn');
  var sidebarClose = document.getElementById('sidebarClose');
  var drawerMask = document.getElementById('drawerMask');

  function setNav(open) {
    document.body.classList.toggle('nav-open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  menuBtn.addEventListener('click', function () {
    setNav(!document.body.classList.contains('nav-open'));
  });
  sidebarClose.addEventListener('click', function () { setNav(false); });
  drawerMask.addEventListener('click', function () { setNav(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setNav(false);
  });
  var wideQuery = window.matchMedia('(min-width: 861px)');
  if (wideQuery.addEventListener) {
    wideQuery.addEventListener('change', function (e) { if (e.matches) setNav(false); });
  }

  /* 页面切换 */
  function setBnActive(view) {
    document.querySelectorAll('.bn-item').forEach(function (i) {
      i.classList.toggle('active', i.getAttribute('data-view') === view);
    });
  }
  function showPage(name) {
    document.querySelectorAll('.page').forEach(function (p) {
      p.classList.toggle('active', p.id === 'page-' + name);
    });
    if (name !== 'publish') setBnActive(name);
    setNav(false);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  /* 手机底部导航 */
  var bnItems = document.querySelectorAll('.bn-item');
  bnItems.forEach(function (item) {
    item.addEventListener('click', function () {
      showPage(item.getAttribute('data-view'));
    });
  });
  var bnPublish = document.getElementById('bnPublish');
  bnPublish.addEventListener('click', function () {
    document.querySelectorAll('.bn-item').forEach(function (i) { i.classList.remove('active'); });
    showPage('publish');
  });

  /* 页面内交互 */
  document.querySelectorAll('.mini-join').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var joined = btn.classList.toggle('joined');
      btn.textContent = joined ? '已加入' : '加入';
    });
  });
  document.querySelectorAll('.chip-row .chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      chip.parentNode.querySelectorAll('.chip').forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
    });
  });
  document.querySelectorAll('.msg-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      tab.parentNode.querySelectorAll('.msg-tab').forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
    });
  });
  var composeInput = document.querySelector('.compose-input');
  var composeCount = document.querySelector('.compose-count');
  if (composeInput) {
    composeInput.addEventListener('input', function () {
      composeCount.textContent = composeInput.value.length + '/500';
    });
  }
  var publishBtn = document.querySelector('.primary-btn');
  if (publishBtn) {
    publishBtn.addEventListener('click', function () {
      publishBtn.textContent = '已发布';
      setTimeout(function () { publishBtn.textContent = '发布'; }, 1200);
    });
  }

  /* 左侧频道选中 */
  document.querySelectorAll('.nav-item').forEach(function (item) {
    item.addEventListener('click', function () {
      document.querySelectorAll('.nav-item').forEach(function (i) { i.classList.remove('active'); });
      item.classList.add('active');
      setNav(false);
      var target = item.getAttribute('data-page');
      if (target) showPage(target);
    });
  });

  /* 标签筛选 + 搜索过滤 */
  var tabs = Array.prototype.slice.call(document.querySelectorAll('.tab'));
  var posts = Array.prototype.slice.call(document.querySelectorAll('.post'));
  var keyword = document.getElementById('searchInput');
  var currentFilter = 'hot';

  function applyFilter() {
    var q = (keyword.value || '').trim().toLowerCase();
    posts.forEach(function (post) {
      var cat = post.getAttribute('data-cat') || '';
      var matchTab = currentFilter === 'all' || currentFilter === 'hot' || cat === currentFilter;
      var matchText = !q || post.textContent.toLowerCase().indexOf(q) > -1;
      post.style.display = (matchTab && matchText) ? '' : 'none';
    });
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      tabs.forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      currentFilter = tab.getAttribute('data-filter');
      applyFilter();
    });
  });
  keyword.addEventListener('input', applyFilter);

  /* 点赞 */
  document.querySelectorAll('.act.like').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cnt = btn.querySelector('.cnt');
      var liked = btn.classList.toggle('liked');
      cnt.textContent = parseInt(cnt.textContent, 10) + (liked ? 1 : -1);
    });
  });

  /* 加入频道 */
  var joinBtn = document.getElementById('joinBtn');
  var memberCount = document.getElementById('memberCount');
  joinBtn.addEventListener('click', function () {
    var joined = joinBtn.classList.toggle('joined');
    joinBtn.textContent = joined ? '已加入' : '加入频道';
    memberCount.textContent = joined ? '35.29万' : '35.28万';
  });

  /* 生成二维码图案 */
  (function () {
    var svg = document.getElementById('qrSvg');
    var N = 21;
    var finders = [[0, 0], [N - 7, 0], [0, N - 7]];
    var seed = 42;
    function rand() {
      seed = (seed * 1103515245 + 12345) & 0x7fffffff;
      return seed / 0x7fffffff;
    }
    function finderVal(x, y) {
      for (var i = 0; i < finders.length; i++) {
        var fx = finders[i][0], fy = finders[i][1];
        if (x >= fx && x < fx + 7 && y >= fy && y < fy + 7) {
          var dx = x - fx, dy = y - fy;
          var ring = dx === 0 || dy === 0 || dx === 6 || dy === 6;
          var core = dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4;
          return ring || core;
        }
      }
      return null;
    }
    var out = '';
    for (var y = 0; y < N; y++) {
      for (var x = 0; x < N; x++) {
        var f = finderVal(x, y);
        var on = f === null ? rand() > 0.52 : f;
        if (on) out += '<rect x="' + x + '" y="' + y + '" width="1" height="1" fill="#1a1c1e"/>';
      }
    }
    svg.innerHTML = out;
  })();
</script>
<script async src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script>window.APP_BOOT = <?= json_encode($bootData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="/assets/app.js"></script>
</body>
</html>
