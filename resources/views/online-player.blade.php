<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TV Wall Online</title>
<style>

*{box-sizing:border-box}
html,body{
 margin:0;padding:0;width:100vw;height:100vh;
 overflow:hidden;background:#000;color:#fff;
 font-family:"Segoe UI",Arial,sans-serif;
}
#bg-video{
 position:fixed;right:0;bottom:0;min-width:100%;min-height:100%;
 width:auto;height:auto;z-index:0;object-fit:cover;pointer-events:none;
}
#player{
 position:absolute;top:0;left:0;right:0;bottom:45px;
 display:flex;justify-content:center;align-items:center;
 transition:opacity .5s ease-in-out;opacity:1;z-index:1;
}
#player.fade{opacity:0}
#player img,#player video{
 max-width:100%;max-height:100%;width:auto;height:auto;
 object-fit:contain;filter:drop-shadow(0 0 10px rgba(0,0,0,.5));
}
#player iframe{
 width:min(100%,calc((100vh - 45px)*16/9));
 height:auto;
 aspect-ratio:16/9;
 max-height:calc(100vh - 45px);
 border:0;
 display:block;
}
#footer{
 position:absolute;bottom:0;left:0;height:45px;width:100%;
 background:transparent;display:flex;align-items:center;
 z-index:9999;overflow:hidden;box-shadow:0 -8px 15px rgba(0,0,0,.2);
}
#date-time{
 z-index:20;position:relative;transform:skewX(-30deg);
 background:linear-gradient(180deg,#F9AF2D 0%,#F2E313 100%);
 height:100%;display:flex;align-items:center;justify-content:flex-start;
 gap:0;padding:0 20px 0 40px;margin-left:-20px;
 border-right:5px solid #fff;outline:5px solid #F2E313;
 box-shadow:4px 4px 0 #000;font-weight:800;font-size:20px;
 white-space:nowrap;text-shadow:2px 2px 4px rgba(255,255,255,.8);
}
#date-time span{
 transform:skewX(30deg);display:inline-block;
 font-family:"Segoe UI",Arial,sans-serif;color:#061e5c!important;
 font-weight:800;font-style:normal;margin:0!important;padding:0!important;
 text-shadow:2px 2px 4px rgba(255,255,255,.8);
}
#day{margin-right:-10px!important}
#date{margin-right:0!important}
.marquee-wrapper{
 z-index:10;transform:skewX(-30deg);
 background:linear-gradient(180deg,#2b52b9 0%,#0077d4 100%);
 flex-grow:1;height:100%;display:flex;align-items:center;
 overflow:hidden;margin-left:15px;width:105%;margin-right:-20px;
 box-shadow:inset 10px 0 20px rgba(0,0,0,.2);
 position:relative;
}
.marquee-content{
 transform:skewX(30deg);display:inline-block;position:absolute;
 left:100%;white-space:nowrap;will-change:left;
 font-family:"Segoe UI",Arial,sans-serif;font-size:20px;
 font-weight:700;font-style:normal;color:#fff;
 text-shadow:2px 2px 5px rgba(0,0,0,.8);line-height:45px;
 -webkit-transform-style:preserve-3d;transform-style:preserve-3d;
}
@keyframes marquee-animation{
 0%{left:100%;transform:skewX(30deg)}
 100%{left:calc(-1 * var(--text-width));transform:skewX(30deg)}
}
#status{display:none}
.message{
 font-size:24px;color:white;background:rgba(0,0,0,.6);
 padding:20px;border-radius:10px;text-align:center;
}

</style>
</head>
<body>
<video autoplay muted loop playsinline id="bg-video">
 <source src="/logo/player1.mp4" type="video/mp4">
</video>
<div id="status">TV WALL ONLINE</div>
<div id="player"><div class="message">Menghubungkan ke server...</div></div>
<div id="footer">
 <div id="date-time">
  <span id="day"></span>
  <span id="date"></span>
  <span id="time"></span>
 </div>
 <div class="marquee-wrapper">
  <div id="running" class="marquee-content">Loading Text...</div>
 </div>
</div>
</div>
<script>
const API='/api/display/';
let token=localStorage.getItem('tvwall_display_token');
let activeGroup=null, media=[], index=0, timer=null, currentYoutube=null;

if(!token){
 token=prompt('Masukkan API Token untuk Display ini:');
 if(token){localStorage.setItem('tvwall_display_token',token.trim());token=token.trim();}
}
const headers={'Authorization':'Bearer '+token,'Accept':'application/json','Content-Type':'application/json'};
const player=document.getElementById('player');

function message(s){player.innerHTML='<div class="message">'+s+'</div>';}
function updateClock(){
 const n=new Date();
 const days=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
 const months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 document.getElementById('day').textContent=days[n.getDay()]+', ';
 document.getElementById('date').textContent=n.getDate()+' '+months[n.getMonth()]+' '+n.getFullYear()+', ';
 document.getElementById('time').textContent=n.toLocaleTimeString('id-ID',{hour12:false});
}
setInterval(updateClock,1000);
updateClock();
setInterval(updateClock,1000);updateClock();

function youtubeId(url){
 const m=String(url||'').match(/(?:v=|youtu\.be\/|\/live\/|\/embed\/)([a-zA-Z0-9_-]{11})/);
 return m?m[1]:String(url||'');
}
function updateTexts(texts){
 const container=document.getElementById('running');
 const fullString=(texts||[]).map(t=>t.deskripsi).filter(Boolean).join('   |   ')
  || 'Selamat Datang di BINUS University @Bekasi';

 if(container.textContent.trim()===fullString.trim())return;

 container.textContent=fullString;
 container.style.animation='none';

 requestAnimationFrame(()=>{
  const textWidth=container.scrollWidth;
  const wrapperWidth=document.querySelector('.marquee-wrapper').clientWidth;
  const distance=wrapperWidth+textWidth;
  const duration=distance/60;

  container.style.setProperty('--text-width',textWidth+'px');
  container.style.left='100%';
  void container.offsetWidth;
  container.style.animation=`marquee-animation ${duration}s linear infinite`;
 });
}
function play(){
 clearTimeout(timer);
 if(!media.length){message('Tidak ada jadwal tayang.');return;}
 if(index>=media.length)index=0;
 const item=media[index],type=item.type,path=String(item.path||'');
 player.classList.add('fade');
 setTimeout(()=>{
  player.innerHTML='';
  if(type==='images'){
   const img=document.createElement('img');
   img.src='/'+path.replace(/^\/+/,'');
   img.onerror=next;
   player.appendChild(img);
   timer=setTimeout(next,Math.max(1000,Number(item.duration)||10000));
  }else if(type==='video'){
   const video=document.createElement('video');
   video.src='/'+path.replace(/^\/+/,'');
   video.autoplay=true;video.controls=false;video.loop=false;
   video.onended=next;video.onerror=next;
   player.appendChild(video);
   video.play().catch(()=>{message('Video siap. Periksa izin autoplay browser.');});
  }else if(type==='youtube'){
   const id=youtubeId(path);
   const iframe=document.createElement('iframe');
   iframe.allow='autoplay; encrypted-media; picture-in-picture';
   iframe.allowFullscreen=true;
   iframe.src='https://www.youtube.com/embed/'+encodeURIComponent(id)+'?autoplay=1&mute=0&controls=0&enablejsapi=1';
   player.appendChild(iframe);
   timer=setTimeout(next,6*60*60*1000);
  }else{next();}
  player.classList.remove('fade');
 },500);
}
function next(){index++;play();}

async function loadManifest(){
 const r=await fetch(API+'manifest',{method:'POST',headers});
 if(!r.ok)throw new Error('Manifest gagal: HTTP '+r.status);
 const j=await r.json();
 const group=j.groups.find(g=>Number(g.group_id)===Number(j.active_group_id));
 if(!group){activeGroup=j.active_group_id;media=[];index=0;updateTexts([]);message('Belum ada Group aktif atau Group tidak tersedia.');return;}
 const newMedia=group.media||[];
 const changed=Number(j.active_group_id)!==Number(activeGroup)||JSON.stringify(newMedia)!==JSON.stringify(media);
 activeGroup=j.active_group_id;
 updateTexts(group.texts||[]);
 if(changed){media=newMedia;index=0;play();}
 document.getElementById('status').textContent=(j.display.display_name||j.display.display_code)+' | '+group.group_name;
}

async function checkActiveGroup(){
 const r=await fetch(API+'active-group',{headers});
 if(!r.ok)throw new Error('Autentikasi gagal: HTTP '+r.status);
 const j=await r.json();
 if(Number(j.active_group_id)!==Number(activeGroup))await loadManifest();
}
async function heartbeat(){
 await fetch(API+'heartbeat',{method:'POST',headers,body:JSON.stringify({hostname:location.hostname,agent_version:'online-player-1.0'})});
}
async function start(){
 if(!token){message('Token belum dimasukkan. Refresh halaman untuk mencoba lagi.');return;}
 try{
  await loadManifest();
  await heartbeat();
  setInterval(()=>checkActiveGroup().catch(e=>console.error(e)),5000);
  setInterval(()=>loadManifest().catch(e=>console.error(e)),60000);
  setInterval(()=>heartbeat().catch(e=>console.error(e)),30000);
 }catch(e){message('Gagal terhubung: '+e.message);console.error(e);}
}
start();
</script>
</body>
</html>
