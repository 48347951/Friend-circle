<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
require_installed();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: /'); exit; }
$csrf = csrf_token();
?><!doctype html>
<html lang="zh-CN" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>动态详情 · 星屿社区</title>
<script>
(function(){try{var t=localStorage.getItem('xy-theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);}catch(e){}})();
</script>
<style>
:root{--bg:#f4f5fa;--card:#fff;--text:#1c2030;--sub:#7b8194;--line:#ececf2;--accent:#5b6cff;--accent2:#8b5cf6;--like:#ff5a7a;--radius:16px;--shadow:0 6px 24px rgba(28,32,48,.07)}
[data-theme="dark"]{--bg:#0c0e16;--card:#151826;--text:#eef0f6;--sub:#8a90a6;--line:#232738;--shadow:0 6px 24px rgba(0,0,0,.4)}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:system-ui,-apple-system,"PingFang SC","Microsoft YaHei","Segoe UI",sans-serif;background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;font-size:14px}
a{color:inherit;text-decoration:none}
button{font-family:inherit;cursor:pointer}
.topbar{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:14px;height:58px;padding:0 18px;background:color-mix(in srgb,var(--card) 88%,transparent);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:9px;font-weight:700}
.brand-mark{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:linear-gradient(135deg,#5b6cff,#a78bfa);color:#fff;box-shadow:0 6px 18px rgba(91,108,255,.4)}
.brand-mark svg{width:16px;height:16px}
.back{display:inline-flex;align-items:center;gap:5px;height:34px;padding:0 13px;border-radius:9px;background:var(--card);border:1px solid var(--line);font-size:13px;transition:.15s}
.back:hover{border-color:var(--accent);color:var(--accent)}
.spacer{flex:1}
.theme-btn{width:36px;height:36px;border-radius:10px;border:1px solid var(--line);background:var(--card);display:grid;place-items:center;color:var(--sub)}
.theme-btn:hover{color:var(--accent)}
.u-av{width:32px;height:32px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#5b6cff,#a78bfa);color:#fff;font-weight:600;font-size:12px;flex-shrink:0}
.wrap{max-width:760px;margin:0 auto;padding:22px 16px 80px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px}
.post-head{display:flex;gap:12px;align-items:center;margin-bottom:14px}
.post-head .meta{flex:1;min-width:0}
.post-head .name{font-weight:600;font-size:15px}
.post-head .sub{font-size:11.5px;color:var(--sub);margin-top:2px}
.post-content{font-size:15px;line-height:1.85;white-space:pre-wrap;word-break:break-word;margin-bottom:14px}
.post-content .ct-tag{display:inline-block;padding:2px 9px;border-radius:99px;background:rgba(91,108,255,.12);color:var(--accent);font-size:11px;margin-right:8px;vertical-align:middle}
.media{display:grid;gap:8px;margin-bottom:14px}
.media.grid1{grid-template-columns:1fr}
.media.grid2{grid-template-columns:1fr 1fr}
.media.grid3{grid-template-columns:1fr 1fr 1fr}
.media.mix{grid-template-columns:1.4fr 1fr;grid-template-rows:1fr 1fr}
.media.mix .m:first-child{grid-row:span 2}
.m{position:relative;border-radius:12px;overflow:hidden;background:#000;cursor:zoom-in;aspect-ratio:1/1}
.m img,.m video{width:100%;height:100%;object-fit:cover;display:block}
.m .play-badge{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:rgba(0,0,0,.5);color:#fff;backdrop-filter:blur(3px)}
.m .play-badge svg{width:20px;height:20px;margin-left:2px}
.post-actions{display:flex;gap:18px;padding-top:12px;border-top:1px solid var(--line);color:var(--sub)}
.act{display:inline-flex;align-items:center;gap:6px;background:none;border:none;color:var(--sub);font-size:13px;transition:.15s}
.act:hover{color:var(--accent)}
.act.liked{color:var(--like)}
.act svg{width:18px;height:18px}
.section-title{font-size:15px;font-weight:600;margin:22px 0 12px;display:flex;align-items:center;gap:8px}
.section-title .cnt{font-size:12px;color:var(--sub);font-weight:400}
.comment-form{display:flex;gap:10px;margin-bottom:18px}
.comment-form input{flex:1;min-width:0;height:42px;padding:0 14px;border:1px solid var(--line);border-radius:12px;background:var(--card);color:var(--text);font-size:13px;outline:none}
.comment-form input:focus{border-color:var(--accent)}
.comment-form button{height:42px;padding:0 18px;border:none;border-radius:12px;background:var(--accent);color:#fff;font-size:13px;font-weight:600}
.comment{display:flex;gap:11px;padding:14px 0;border-bottom:1px solid var(--line)}
.comment:last-child{border-bottom:none}
.comment .body{flex:1;min-width:0}
.comment .c-head{display:flex;align-items:baseline;gap:8px;margin-bottom:4px}
.comment .c-name{font-size:13px;font-weight:600}
.comment .c-time{font-size:11px;color:var(--sub)}
.comment .c-text{font-size:13.5px;line-height:1.7;word-break:break-word}
.empty{text-align:center;color:var(--sub);padding:40px 0;font-size:13px}
.skeleton{background:linear-gradient(90deg,var(--line) 25%,color-mix(in srgb,var(--line) 60%,transparent) 37%,var(--line) 63%);background-size:400% 100%;animation:sk 1.4s ease infinite;border-radius:8px}
@keyframes sk{0%{background-position:100% 50%}100%{background-position:0 50%}}
/* 灯箱 */
.lb{position:fixed;inset:0;z-index:90;background:rgba(0,0,0,.94);display:none;align-items:center;justify-content:center;padding:20px}
.lb.show{display:flex}
.lb img,.lb video{max-width:94vw;max-height:88vh;border-radius:8px;object-fit:contain}
.lb .lb-close{position:absolute;top:18px;right:18px;width:40px;height:40px;border-radius:50%;border:none;background:rgba(255,255,255,.12);color:#fff;display:grid;place-items:center;font-size:20px}
.lb .lb-nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:none;background:rgba(255,255,255,.12);color:#fff;display:grid;place-items:center;font-size:22px}
.lb .lb-prev{left:18px}.lb .lb-next{right:18px}
.lb .lb-cap{position:absolute;bottom:22px;left:50%;transform:translateX(-50%);color:#ccc;font-size:12.5px;background:rgba(0,0,0,.5);padding:6px 14px;border-radius:99px}
.toast{position:fixed;left:50%;bottom:28px;transform:translate(-50%,14px);z-index:95;background:#1c2030;color:#fff;padding:10px 18px;border-radius:10px;font-size:13px;opacity:0;transition:.25s;pointer-events:none}
.toast.show{opacity:1;transform:translate(-50%,0)}
@media (max-width:640px){.wrap{padding:14px 12px 70px}.post-content{font-size:14.5px}.media.mix{grid-template-columns:1fr 1fr;grid-template-rows:auto auto}.media.mix .m:first-child{grid-row:auto}}
</style>
</head>
<body>
<header class="topbar">
  <a class="back" href="/">‹ 返回</a>
  <div class="brand"><span class="brand-mark"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/></svg></span>星屿社区</div>
  <div class="spacer"></div>
  <button class="theme-btn" id="themeBtn" type="button" aria-label="切换主题">
    <svg width="17" height="17" viewBox="0 0 24 24"><path fill="currentColor" d="M12 3a9 9 0 109 9c0-.5 0-.9-.1-1.3A7 7 0 0112.3 3 9 9 0 0012 3z"/></svg>
  </button>
</header>

<main class="wrap" id="wrap">
  <div class="card">
    <div style="display:flex;gap:12px;align-items:center"><div class="skeleton" style="width:44px;height:44px;border-radius:50%"></div><div style="flex:1"><div class="skeleton" style="width:120px;height:14px;margin-bottom:8px"></div><div class="skeleton" style="width:80px;height:11px"></div></div></div>
    <div style="margin-top:16px"><div class="skeleton" style="width:90%;height:14px;margin-bottom:8px"></div><div class="skeleton" style="width:70%;height:14px;margin-bottom:8px"></div><div class="skeleton" style="width:40%;height:14px"></div></div>
  </div>
</main>

<div class="lb" id="lightbox">
  <button class="lb-close" id="lbClose">×</button>
  <button class="lb-nav lb-prev" id="lbPrev">‹</button>
  <button class="lb-nav lb-next" id="lbNext">›</button>
  <div id="lbStage"></div>
  <div class="lb-cap" id="lbCap"></div>
</div>
<div class="toast" id="toast"></div>

<script>
(function(){
  'use strict';
  var POST_ID=<?= $id ?>;
  var CSRF='<?= $csrf ?>';
  var $=function(id){return document.getElementById(id)};
  var wrap=$('wrap');
  var curUser=null, post=null;

  function toast(m){var t=$('toast');t.textContent=m;t.classList.add('show');clearTimeout(t._t);t._t=setTimeout(function(){t.classList.remove('show')},2200)}
  function api(action,data){
    var url='/api.php?action='+encodeURIComponent(action);
    var opt={credentials:'same-origin'};
    if(data){opt.method='POST';opt.headers={'Content-Type':'application/json','X-CSRF-Token':CSRF};opt.body=JSON.stringify(data)}
    return fetch(url,opt).then(function(r){return r.json()});
  }
  function initial(n){return (n||'?').trim().slice(0,1).toUpperCase()}
  function mediaUrl(p){return p&&p.startsWith('http')?p:(p?'/'+p.replace(/^\/+/,''):'')}
  function fmtTime(s){return s?s.replace('T',' ').slice(0,16):''}

  $('themeBtn').addEventListener('click',function(){
    var cur=document.documentElement.getAttribute('data-theme');
    var next=cur==='dark'?'light':'dark';
    document.documentElement.setAttribute('data-theme',next);
    try{localStorage.setItem('xy-theme',next)}catch(e){}
  });

  function renderMedia(media){
    if(!media||!media.length)return '';
    var imgs=media.filter(function(m){return m.type==='image'});
    var vids=media.filter(function(m){return m.type==='video'});
    var n=media.length;
    var cls='grid'+Math.min(3,n);
    if(vids.length&&imgs.length)cls='mix';
    var html='<div class="media '+cls+'">';
    media.forEach(function(m,i){
      var url=mediaUrl(m.path);
      if(m.type==='image'){
        html+='<div class="m" data-i="'+i+'"><img src="'+url+'" alt="" loading="lazy"></div>';
      }else{
        html+='<div class="m" data-i="'+i+'"><video src="'+url+'" muted playsinline preload="metadata"></video><span class="play-badge"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M8 5v14l11-7z"/></svg></span></div>';
      }
    });
    html+='</div>';
    return html;
  }

  function render(){
    if(!post)return;
    var media=post.media||[];
    var html='<div class="card"><div class="post-head">';
    html+='<div class="u-av">'+initial(post.user.nickname)+'</div>';
    html+='<div class="meta"><div class="name">'+post.user.nickname+'</div>';
    html+='<div class="sub">'+(post.category||'社区动态')+' · '+fmtTime(post.created_at)+'</div></div></div>';
    html+='<div class="post-content">'+(post.category?('<span class="ct-tag">'+post.category+'</span>'):'')+escapeHtml(post.content||'')+'</div>';
    html+=renderMedia(media);
    html+='<div class="post-actions">';
    html+='<button class="act'+(post.liked?' liked':'')+'" id="likeBtn"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6a5.5 5.5 0 019.5 6c-2.5 4.5-9.5 9-9.5 9z"/></svg><span>'+(post.likes||0)+'</span> 赞</button>';
    html+='<span class="act"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg><span>'+(post.comments||0)+'</span> 评论</span>';
    html+='</div></div>';
    html+='<div class="section-title">全部评论 <span class="cnt" id="cCnt">0</span></div>';
    html+='<div class="comment-form" id="cFormWrap"><input id="cInput" placeholder="写下你的评论…" autocomplete="off"><button id="cSend" type="button">发送</button></div>';
    html+='<div id="cList"></div>';
    wrap.innerHTML=html;
    bindMedia();
    bindLike();
    bindComment();
    loadComments();
  }
  function escapeHtml(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML}

  function bindMedia(){
    var media=post.media||[];
    wrap.querySelectorAll('.m').forEach(function(el){
      el.addEventListener('click',function(){openLightbox(media,+el.dataset.i)});
    });
  }
  function bindLike(){
    $('likeBtn').addEventListener('click',function(){
      if(!curUser){toast('请先登录');return}
      api('like_post',{post_id:POST_ID}).then(function(d){
        if(d.ok){post.liked=!!d.liked;post.likes=+d.likes;render()}
        else toast(d.error||'操作失败');
      });
    });
  }
  function bindComment(){
    $('cSend').addEventListener('click',sendComment);
    $('cInput').addEventListener('keydown',function(e){if(e.key==='Enter')sendComment()});
  }
  function sendComment(){
    var inp=$('cInput'),v=inp.value.trim();
    if(!v)return;
    if(!curUser){toast('请先登录');return}
    api('add_comment',{post_id:POST_ID,content:v}).then(function(d){
      if(d.ok){inp.value='';loadComments()}else toast(d.error||'发送失败');
    });
  }
  function loadComments(){
    api('comments',{post_id:POST_ID}).then(function(d){
      var list=(d.ok&&d.comments)?d.comments:[];
      $('cCnt').textContent=list.length;
      var box=$('cList');
      if(!list.length){box.innerHTML='<div class="empty">还没有评论，来说点什么吧～</div>';return}
      box.innerHTML=list.map(function(c){
        return '<div class="comment"><div class="u-av">'+initial(c.user.nickname)+'</div><div class="body"><div class="c-head"><span class="c-name">'+c.user.nickname+'</span><span class="c-time">'+fmtTime(c.created_at)+'</span></div><div class="c-text">'+escapeHtml(c.content)+'</div></div></div>';
      }).join('');
    });
  }

  /* 灯箱 */
  var lbIdx=0,lbList=[];
  function openLightbox(list,idx){
    lbList=list||[];lbIdx=idx||0;renderLightbox();$('lightbox').classList.add('show');document.body.style.overflow='hidden';
  }
  function closeLightbox(){$('lightbox').classList.remove('show');document.body.style.overflow='';var st=$('lbStage');if(st){st.querySelectorAll('video').forEach(function(v){try{v.pause()}catch(e){}});st.innerHTML=''}}
  function renderLightbox(){
    var st=$('lbStage'),m=lbList[lbIdx];if(!m)return;
    st.innerHTML='';
    var url=mediaUrl(m.path);
    if(m.type==='image'){st.innerHTML='<img src="'+url+'" alt="">'}
    else{st.innerHTML='<video src="'+url+'" controls autoplay playsinline></video>'}
    $('lbCap').textContent=(lbIdx+1)+' / '+lbList.length;
    $('lbPrev').style.display=lbList.length>1?'grid':'none';
    $('lbNext').style.display=lbList.length>1?'grid':'none';
  }
  $('lbClose').addEventListener('click',closeLightbox);
  $('lbPrev').addEventListener('click',function(){lbIdx=(lbIdx-1+lbList.length)%lbList.length;renderLightbox()});
  $('lbNext').addEventListener('click',function(){lbIdx=(lbIdx+1)%lbList.length;renderLightbox()});
  $('lightbox').addEventListener('click',function(e){if(e.target.id==='lightbox')closeLightbox()});
  document.addEventListener('keydown',function(e){
    if(!$('lightbox').classList.contains('show'))return;
    if(e.key==='Escape')closeLightbox();
    else if(e.key==='ArrowLeft')$('lbPrev').click();
    else if(e.key==='ArrowRight')$('lbNext').click();
  });

  /* 加载 */
  Promise.all([api('me'),api('post',{id:POST_ID})]).then(function(res){
    var me=res[0],pd=res[1];
    if(me.ok)curUser=me.user;
    if(pd.ok){post=pd.post;render()}
    else{wrap.innerHTML='<div class="card" style="text-align:center;padding:50px"><div style="font-size:15px;margin-bottom:8px">动态不存在或已被删除</div><a class="back" href="/" style="display:inline-flex">返回广场</a></div>'}
  }).catch(function(){wrap.innerHTML='<div class="card empty">加载失败，请稍后重试</div>'});
})();
</script>
</body>
</html>
