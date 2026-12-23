(function(){
var LG=document.documentElement.lang.slice(0,2),TX={en:{on:'Turn the music back on',off:'Turn the music off',open:'Menu',close:'Close',stop:'Stop the slideshow',go:'Start the slideshow',nocv:'Please attach your CV before sending.',type:'Your CV must be a PDF or a recent Word file (.docx).',big:'Your CV is over 5 MB. Please send a lighter version.',send:'Sending…',ok:'Thank you, your message has been sent.',ko:'Your message was not sent. Check the form, or write to us at ',m_tel:'Please check your phone number.',m_lien:'Please remove the links and try again.',m_fichier:'We cannot accept this file. Save your CV as a simple PDF and try again.'},
zh:{on:'重新播放音乐',off:'关闭音乐',open:'菜单',close:'关闭',stop:'暂停播放',go:'开始播放',nocv:'请先附上您的简历。',type:'简历须为 PDF 或 Word 格式。',big:'简历超过 5 MB，请发送较小的文件。',send:'正在发送…',ok:'谢谢，您的信息已发送。',ko:'发送失败。请检查表单，或来信联系我们：',m_tel:'请检查您的电话号码。',m_lien:'请删除链接后重试。',m_fichier:'无法接受此文件。请将简历另存为普通 PDF 后重试。'}}[LG];
function tx(k,fr){return TX?TX[k]:fr}
var d=document,calm=matchMedia('(prefers-reduced-motion:reduce)').matches;d.documentElement.classList.add('js');
var $=function(s){return d.querySelector(s)},$$=function(s){return [].slice.call(d.querySelectorAll(s))};
function store(k,v){try{if(v===undefined)return sessionStorage.getItem(k);sessionStorage.setItem(k,v)}catch(e){return null}}

/* Actualiser ramène en haut de la page */
var nt=(performance.getEntriesByType&&performance.getEntriesByType('navigation')[0]||{}).type;
if(nt==='reload'||location.hash==='#signature'){try{history.scrollRestoration='manual'}catch(e){}if(location.hash)history.replaceState(null,'',location.pathname+location.search);
var up=function(){scrollTo({top:0,left:0,behavior:'instant'})};up();addEventListener('load',function(){up();setTimeout(up,60)})}
addEventListener('pagehide',function(){try{history.scrollRestoration='auto'}catch(e){}});

/* Musique : douce, démarre au premier geste si le navigateur refuse l'automatique */
var b=d.createElement('button');b.className='snd';b.type='button';
b.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5z"/><path class="on" d="M15.5 9a4.2 4.2 0 0 1 0 6M18 6.5a8 8 0 0 1 0 11"/><path class="off" d="M16 9.5l5 5M21 9.5l-5 5"/></svg>';
d.body.appendChild(b);
var a=new Audio('/assets/ambiance.mp3');a.loop=true;a.volume=.2;a.preload='none';
var mute=store('muet')==='1',at=parseFloat(store('temps'))||0,ev=['pointerdown','keydown','touchend','wheel','scroll'];
function draw(){b.setAttribute('aria-pressed',mute);b.setAttribute('aria-label',mute?tx('on','Remettre la musique'):tx('off','Couper la musique'));b.title=b.getAttribute('aria-label')}
function un(){ev.forEach(function(e){removeEventListener(e,go,true)})}
function go(e){if(e&&e.target&&b.contains(e.target))return;if(mute||!a.paused)return;var p=a.play();if(p)p.then(function(){un();if(mute)a.pause()},function(){})}
a.addEventListener('loadedmetadata',function(){if(at&&at<a.duration)a.currentTime=at;at=0});
b.addEventListener('click',function(){mute=a.paused?false:true;store('muet',mute?'1':'0');draw();if(mute){a.pause()}else{a.play().catch(function(){})}un()});
addEventListener('pagehide',function(){if(a.currentTime)store('temps',a.currentTime)});
d.addEventListener('visibilitychange',function(){if(d.hidden)a.pause();else if(!mute)go()});
draw();if(!mute){ev.forEach(function(e){addEventListener(e,go,{capture:true,passive:true})});go()}

/* Ouverture */
var f=$$('.open .film img'),n=0;
if(f.length&&!calm){f.forEach(function(x){x.loading='eager'});
setInterval(function(){if(d.hidden||scrollY>innerHeight)return;var o=f[n],m=(n+1)%f.length,x=f[m];if(!x.complete||!x.naturalWidth)return;
(x.decode?x.decode():Promise.resolve()).catch(function(){}).then(function(){x.classList.add('next');n=m;
setTimeout(function(){x.style.opacity=1;o.classList.remove('on','next');o.style.opacity='';x.style.zIndex=1;o.style.zIndex=''},2700)})},7000)}
var nav=$('nav.top.over'),top=$('.totop');
/* L'emblème de l'ouverture glisse vers le coin en bas à droite pendant le défilement */
var emb=$('.open h1 img'),A=null;
function cale(){A=null;if(!emb||!top||calm)return;var r=emb.parentNode.getBoundingClientRect(),ew=emb.offsetWidth,ex=r.left+emb.offsetLeft-(emb.offsetParent===emb.parentNode?0:r.left-emb.parentNode.offsetLeft)+ew/2,ey=r.top+scrollY+emb.offsetTop-(emb.offsetParent===emb.parentNode?0:emb.parentNode.offsetTop)+emb.offsetHeight/2,w=top.offsetWidth,cs=getComputedStyle(top);
A={x:ex-(d.documentElement.clientWidth-parseFloat(cs.right)-w/2),y:ey-(innerHeight-parseFloat(cs.bottom)-w/2),k:ew/w};top.classList.add('vol');emb.style.visibility='hidden';glisse()}
function glisse(){if(!A)return;var p=Math.min(1,Math.max(0,scrollY/(innerHeight*.9))),e=p*p*(3-2*p),q=1-e;
top.style.transform=p<1?'translate3d('+A.x*q+'px,'+A.y*q+'px,0) scale('+(1+(A.k-1)*q)+')':'none';top.style.filter=q>.01?'brightness('+(1+.35*q)+')':'';top.classList.toggle('pose',p>=1)}
if(emb&&top&&!calm){cale();addEventListener('resize',cale);addEventListener('load',cale);addEventListener('scroll',glisse,{passive:true});if(d.fonts)d.fonts.ready.then(cale)}
function sc(){var y=scrollY;if(nav)nav.classList.toggle('solid',y>innerHeight-80);if(top)top.classList.toggle('on',y>innerHeight)}
addEventListener('scroll',sc,{passive:true});sc();

/* Menu */
var bg=$('.burger'),nv=$('nav.top');
if(bg){function menu(o){nv.classList.toggle('ouvert',o);d.body.classList.toggle('fixe',o);bg.setAttribute('aria-expanded',o);bg.querySelector('span').textContent=o?tx('close','Fermer'):tx('open','Menu')}
bg.addEventListener('click',function(){menu(!nv.classList.contains('ouvert'))});
$('.menu').addEventListener('click',function(e){if(e.target.closest('a'))menu(false)});
addEventListener('keydown',function(e){if(e.key==='Escape'&&nv.classList.contains('ouvert')){menu(false);bg.focus()}});
matchMedia('(min-width:1021px)').addEventListener('change',function(){menu(false)})}

var ex=$('.explore');if(ex)ex.addEventListener('click',function(e){e.preventDefault();$('#signature').scrollIntoView({behavior:calm?'auto':'smooth'})});

/* Réalisations : trois copies pour glisser sans fin des deux côtés ; le doigt a toujours la priorité */
var r=$('.reel');
if(r){var items=[].slice.call(r.children);[1,2].forEach(function(){items.forEach(function(x){var c=x.cloneNode(true);c.setAttribute('aria-hidden','true');c.tabIndex=-1;r.appendChild(c)})});
var run=!calm,hover=false,focus=false,finger=false,user=false,idle=0,pos=0,last=0,btn=$('#reel-btn');
function width(){return r.children[items.length].offsetLeft-r.children[0].offsetLeft}
function recale(){var w=width();pos=r.scrollLeft;if(w<1)return;while(pos>=2*w)pos-=w;while(pos<w)pos+=w;if(Math.abs(pos-r.scrollLeft)>1)r.scrollLeft=pos}
function rest(){clearTimeout(idle);idle=setTimeout(function(){if(finger)return rest();recale();user=false},900)}
function take(){user=true;rest()}
function lab(){btn.textContent=run?tx('stop','Arrêter le défilé'):tx('go','Lancer le défilé')}lab();
btn.addEventListener('click',function(){run=!run;recale();lab()});
r.addEventListener('touchstart',function(){finger=true;take()},{passive:true});
['touchend','touchcancel'].forEach(function(e){r.addEventListener(e,function(x){finger=x.touches.length>0;take()},{passive:true})});
r.addEventListener('wheel',function(e){if(Math.abs(e.deltaX)>Math.abs(e.deltaY)||e.shiftKey)take()},{passive:true});
r.addEventListener('scroll',function(){if(user||hover||focus||!run)take()},{passive:true});
r.addEventListener('pointerenter',function(e){if(e.pointerType==='mouse')hover=true});
r.addEventListener('pointerleave',function(e){if(e.pointerType==='mouse'){hover=false;if(!user)pos=r.scrollLeft}});
r.addEventListener('focusin',function(e){focus=e.target.matches(':focus-visible')});
r.addEventListener('focusout',function(){focus=false;if(!user)pos=r.scrollLeft});
recale();addEventListener('load',function(){if(!user)recale()});
requestAnimationFrame(function step(t){var dt=Math.min(50,t-last);last=t;if(run&&!user&&!hover&&!focus){var w=width();pos+=dt*.045;if(pos>=2*w)pos-=w;r.scrollLeft=pos}requestAnimationFrame(step)})}

/* Métiers */
var tb=$$('.trades [role=tab]'),pn=$$('.trades .txt article'),core=$('.trades .core img'),turn=0,cur=0;
function pick(i,foc){turn+=(i-cur)*360/tb.length;cur=i;tb.forEach(function(x,j){x.setAttribute('aria-selected',j===i);x.tabIndex=j===i?0:-1});pn.forEach(function(x,j){x.classList.toggle('on',j===i)});core.style.transform='rotate('+turn+'deg)';if(foc)tb[i].focus()}
tb.forEach(function(x,i){x.addEventListener('click',function(){pick(i)});x.addEventListener('keydown',function(e){var k={ArrowDown:1,ArrowRight:1,ArrowUp:-1,ArrowLeft:-1}[e.key];if(k){e.preventDefault();pick((i+k+tb.length)%tb.length,true)}})});
if(tb.length)pick(0);

/* Formulaires */
var dz=$('.drop');
if(dz){var inp=dz.querySelector('input'),nm=dz.querySelector('span'),t0=nm.textContent;
function show(){nm.textContent=inp.files[0]?inp.files[0].name:t0}
inp.addEventListener('change',show);
['dragenter','dragover'].forEach(function(e){dz.addEventListener(e,function(x){x.preventDefault();dz.classList.add('over')})});
['dragleave','drop'].forEach(function(e){dz.addEventListener(e,function(x){x.preventDefault();dz.classList.remove('over')})});
dz.addEventListener('drop',function(x){if(x.dataTransfer.files.length){inp.files=x.dataTransfer.files;show()}})}
var jt=null,jd=0;function jeton(){if(!jt||Date.now()-jd>36e5){jd=Date.now();jt=fetch('/envoi.php?jeton=1',{cache:'no-store'}).then(function(x){return x.json()}).then(function(j){return j.ok?j.message:''}).catch(function(){jt=null;return ''})}return jt}
$$('form[action="/envoi.php"]').forEach(function(fm){fm.addEventListener('focusin',jeton);fm.addEventListener('submit',function(e){e.preventDefault();
var st=fm.querySelector('.state'),bt=fm.querySelector('button'),cv=fm.querySelector('input[type=file]'),mail=fm.dataset.mail;
function say(m,bad){st.textContent=m;st.classList.toggle('bad',!!bad)}
if(cv){var z=cv.files[0];if(!z)return say(tx('nocv','Ajoutez votre CV avant d\u2019envoyer.'),1);if(!/\.(pdf|docx)$/i.test(z.name))return say(tx('type','Le CV doit être en PDF ou en Word récent (.docx).'),1);if(z.size>5e6)return say(tx('big','Le CV dépasse 5 Mo. Envoyez une version plus légère.'),1)}
bt.disabled=true;say(tx('send','Envoi en cours…'));
jeton().then(function(k){return new Promise(function(ok){setTimeout(function(){ok(k)},Math.max(0,4500-(Date.now()-jd)))})}).then(function(k){var fd=new FormData(fm);fd.append('jeton',k);return fetch(fm.action,{method:'POST',body:fd,headers:{Accept:'application/json'}})}).then(function(x){return x.json()}).then(function(j){if(!j.ok)throw j;say(tx('ok',j.message));fm.reset();if(dz&&fm.contains(dz))show()}).catch(function(j){say(TX?(j&&TX['m_'+j.motif]||TX.ko+mail):(j&&j.message)||('L\u2019envoi n\u2019est pas parti. Écrivez-nous à '+mail+'.'),1)}).then(function(){bt.disabled=false})})});
})();
