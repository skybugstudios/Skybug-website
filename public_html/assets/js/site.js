/* Skybug Films website behaviour. Content is rendered by the server; this file only adds motion. */
{
const calm=matchMedia('(prefers-reduced-motion:reduce)').matches;
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const two=n=>String(n).padStart(2,'0');
const clamp=(v,a=0,b=1)=>Math.max(a,Math.min(b,v));
const curPage=document.body.dataset.page;
let mx=innerWidth/2,my=innerHeight/2;
addEventListener('pointermove',e=>{mx=e.clientX;my=e.clientY},{passive:true});

/* ---------- old #links from the one-page website ---------- */
const oldLink=()=>{
  if(curPage!=='home')return false;
  const h=location.hash.slice(1);if(!h||document.getElementById(h))return false;
  if(h==='home'){history.replaceState(null,'','/');return false}
  const slugs=document.body.dataset.work.split(',');
  const to=h==='films'?'/work':['work','services','skybug-ai','about','contact'].includes(h)?'/'+h:h==='ai-showcase'?'/skybug-ai#ai-showcase':(slugs.includes(h)||h==='bts')?'/work#'+h:'';
  if(to)location.replace(to);return !!to;
};
oldLink();addEventListener('hashchange',oldLink);

/* ---------- a picture that fails to load shows the colours behind it ---------- */
const lost=i=>{if(i.closest('.wcard,.fl,.case,.shot,.bts'))i.style.visibility='hidden'};
document.addEventListener('error',e=>{if(e.target.tagName==='IMG')lost(e.target)},true);
$$('img').forEach(i=>{if(i.complete&&i.currentSrc&&!i.naturalWidth)lost(i)});

/* ---------- films play here, in a frame that fits their shape ---------- */
const NAMES={youtube:'YouTube',drive:'Google Drive'};
document.addEventListener('click',e=>{
  const a=e.target.closest('a[data-play]');
  if(!a||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||!window.HTMLDialogElement)return;
  e.preventDefault();
  const {play,kind,shape,title}=a.dataset,make=(t,p)=>Object.assign(document.createElement(t),p);
  const d=make('dialog',{className:'player'}),box=make('div',{className:'player-box'}),bar=make('div',{className:'player-bar'});
  d.setAttribute('aria-label',title||'Film');d.dataset.shape=shape;
  let v;
  if(kind==='file')v=make('video',{src:play,controls:true,autoplay:true,playsInline:true});
  else{v=make('iframe',{title:title||'Film',allow:'autoplay; encrypted-media; fullscreen; picture-in-picture',referrerPolicy:'strict-origin-when-cross-origin'});
    v.src=kind==='youtube'?play+'?autoplay=1&playsinline=1&rel=0':play}
  const close=make('button',{type:'button',className:'player-x',textContent:'×'});close.setAttribute('aria-label','Close');close.onclick=()=>d.close();
  bar.append(make('span',{textContent:title}));
  if(NAMES[kind])bar.append(make('a',{href:a.href,target:'_blank',rel:'noopener',textContent:'Open in '+NAMES[kind]}));
  box.append(v);d.append(close,box,bar);
  d.addEventListener('click',x=>{if(x.target===d)d.close()});
  d.addEventListener('close',()=>{d.remove();document.documentElement.classList.remove('playing');a.focus({preventScroll:true})});
  document.body.append(d);document.documentElement.classList.add('playing');d.showModal();
});

/* ---------- curtain between pages ---------- */
const curtain=$('#curtain');
const store={get(k){try{return sessionStorage.getItem(k)}catch{return null}},set(k,v){try{sessionStorage.setItem(k,v)}catch{}},del(k){try{sessionStorage.removeItem(k)}catch{}}};
if(store.get('curtain')){store.del('curtain');if(!calm){curtain.classList.add('out');curtain.addEventListener('animationend',()=>curtain.classList.remove('out'),{once:true})}}
addEventListener('pageshow',()=>curtain.classList.remove('cover'));
document.addEventListener('click',e=>{
  const a=e.target.closest('a[href]');
  if(!a||calm||e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target||a.origin!==location.origin||a.pathname===location.pathname)return;
  e.preventDefault();store.set('curtain','1');curtain.classList.add('cover');setTimeout(()=>{location.href=a.href},280);
});

/* ---------- hero: glowing liquid light (WebGL fragment shader, no library) ---------- */
(function fluid(){
  const cv=$('#fluid');if(!cv)return;const gl=cv.getContext('webgl',{antialias:false,premultipliedAlpha:false});
  if(!gl){cv.remove();return}
  const vs='attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
  const fs=`precision highp float;uniform vec2 r;uniform float t;uniform vec2 m;
  vec3 pal(float i){i=mod(i,4.);if(i<1.)return vec3(1.,.78,0.);if(i<2.)return vec3(1.,.47,.08);if(i<3.)return vec3(1.,.92,.55);return vec3(1.,.33,.07);}
  void main(){vec2 uv=(gl_FragCoord.xy-.5*r)/r.y;vec3 col=vec3(0.);float f=0.;
    for(int i=0;i<9;i++){float fi=float(i);
      vec2 c=vec2(sin(t*.17*(1.+fi*.13)+fi*1.7)*.75*r.x/r.y,cos(t*.21*(1.+fi*.09)+fi*2.3)*.42);
      float rad=.12+.05*sin(fi*3.1+t*.4);
      float d=length(uv-c);float g=rad*rad/(d*d+.0006);
      col+=pal(fi)*min(pow(g,1.5),1.4)*1.05;f+=g;}
    vec2 mm=(m-.5*r)/r.y;float dm=length(uv-mm);float gm=.018/(dm*dm+.0009);col+=vec3(1.,.7,.1)*min(pow(gm,1.2),1.6)*.8;f+=gm;
    col=1.-exp(-col*1.5);col*=1.-.25*length(uv*vec2(.6,1.));gl_FragColor=vec4(col,1.);}`;
  const sh=(type,src)=>{const s=gl.createShader(type);gl.shaderSource(s,src);gl.compileShader(s);return s};
  const pr=gl.createProgram();gl.attachShader(pr,sh(gl.VERTEX_SHADER,vs));gl.attachShader(pr,sh(gl.FRAGMENT_SHADER,fs));gl.linkProgram(pr);
  if(!gl.getProgramParameter(pr,gl.LINK_STATUS)){cv.remove();return}
  gl.useProgram(pr);
  const b=gl.createBuffer();gl.bindBuffer(gl.ARRAY_BUFFER,b);gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,3,-1,-1,3]),gl.STATIC_DRAW);
  const loc=gl.getAttribLocation(pr,'p');gl.enableVertexAttribArray(loc);gl.vertexAttribPointer(loc,2,gl.FLOAT,false,0,0);
  const ur=gl.getUniformLocation(pr,'r'),ut=gl.getUniformLocation(pr,'t'),um=gl.getUniformLocation(pr,'m');
  const hero=$('#hero');let vis=true,sm=[innerWidth/2,innerHeight/2];
  new IntersectionObserver(es=>{vis=es[0].isIntersecting}).observe(hero);
  const dpr=Math.min(devicePixelRatio,innerWidth<720?1:1.25)*.6;
  const size=()=>{cv.width=Math.round(cv.clientWidth*dpr);cv.height=Math.round(cv.clientHeight*dpr);gl.viewport(0,0,cv.width,cv.height)};
  const fro=new ResizeObserver(size);fro.observe(cv);size();
  const t0=performance.now();let drawn=false;
  (function loop(){requestAnimationFrame(loop);if(!vis||document.hidden)return;
    const r=cv.getBoundingClientRect();sm[0]+=(mx-sm[0])*.06;sm[1]+=(my-sm[1])*.06;
    gl.uniform2f(ur,cv.width,cv.height);gl.uniform1f(ut,calm?20:(performance.now()-t0)/1000);
    gl.uniform2f(um,(sm[0]-r.left)*dpr,(r.bottom-sm[1])*dpr);gl.drawArrays(gl.TRIANGLES,0,3);if(!drawn){drawn=true;hero.querySelector('.fallback').style.display='none'}})();
})();


/* ---------- film formats glow ---------- */
const segs=$('#segs');
if(segs)segs.addEventListener('pointermove',e=>{const a=e.target.closest('.seg');if(!a)return;const r=a.getBoundingClientRect();a.style.setProperty('--x',(e.clientX-r.left)+'px');a.style.setProperty('--y',(e.clientY-r.top)+'px')});

/* ---------- case studies slider ---------- */
const ct=$('#ctrack'),cd=$('#cdots');
if(ct){
  const n=ct.children.length;
  const go=i=>{i=(i+n)%n;ct.scrollTo({left:i*ct.clientWidth,behavior:calm?'auto':'smooth'})};
  const idx=()=>Math.round(ct.scrollLeft/ct.clientWidth);
  ct.addEventListener('scroll',()=>{const k=idx();[...cd.children].forEach((d,i)=>d.setAttribute('aria-current',i===k))},{passive:true});
  cd.addEventListener('click',e=>{const b=e.target.closest('button');if(b)go([...cd.children].indexOf(b))});
  $('#cprev').addEventListener('click',()=>go(idx()-1));$('#cnext').addEventListener('click',()=>go(idx()+1));
  ct.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();go(idx()+1)}if(e.key==='ArrowLeft'){e.preventDefault();go(idx()-1)}});
}

/* ---------- showreel ---------- */
const reelBox=$('#reelBox');
if(reelBox){
  const {reel,reelKind}=reelBox.dataset;
  /* Drive has no silent looping player, so its films only open when pressed. */
  if(reel&&reelKind!=='drive'&&!calm)new IntersectionObserver((es,o)=>{if(!es.some(e=>e.isIntersecting))return;o.disconnect();
    const file=reelKind==='file',fr=document.createElement(file?'video':'iframe');fr.className='yt';fr.tabIndex=-1;
    fr.addEventListener(file?'playing':'load',()=>fr.classList.add('on'));
    if(file){Object.assign(fr,{muted:true,loop:true,autoplay:true,playsInline:true,src:reel});fr.setAttribute('aria-hidden','true')}
    else{fr.title='Showreel';fr.allow='autoplay; encrypted-media';fr.referrerPolicy='strict-origin-when-cross-origin';
      fr.src=`${reel}?autoplay=1&mute=1&loop=1&playlist=${reel.split('/').pop()}&controls=0&playsinline=1&rel=0`}
    $('#shots').after(fr);
  },{rootMargin:'400px'}).observe(reelBox);
  const gc=$('#grain'),gx=gc.getContext('2d'),gd=gx.createImageData(160,160);let onScreen=false;
  new IntersectionObserver(es=>{onScreen=es[es.length-1].isIntersecting}).observe(reelBox);
  const noise=()=>{for(let i=0;i<gd.data.length;i+=4){const n=Math.random()*255;gd.data[i]=gd.data[i+1]=gd.data[i+2]=n;gd.data[i+3]=255}gx.putImageData(gd,0,0)};
  noise();
  const tc=$('#tc'),trk=$('#trk'),t0=performance.now();
  if(!calm){setInterval(()=>{if(onScreen)noise()},90);
  setInterval(()=>{if(!onScreen)return;const s=(performance.now()-t0)/1000;tc.textContent=`${two(Math.floor(s/60)%60)}:${two(Math.floor(s)%60)}:${two(Math.floor(s*24)%24)}`;trk.style.width=((s%90)/90*100)+'%'},50)}
}

/* ---------- team cards ---------- */
const tm=$('#team');
if(tm){
  tm.addEventListener('pointermove',e=>{const m=e.target.closest('.mem');if(!m||calm)return;const c=m.querySelector('.card'),r=c.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;c.style.setProperty('--x',x*100+'%');c.style.setProperty('--y',y*100+'%');c.style.setProperty('--ry',((x-.5)*14).toFixed(2)+'deg');c.style.setProperty('--rx',((.5-y)*10).toFixed(2)+'deg')});
  tm.addEventListener('pointerout',e=>{const m=e.target.closest('.mem');if(!m||m.contains(e.relatedTarget))return;const c=m.querySelector('.card');c.style.setProperty('--rx','0deg');c.style.setProperty('--ry','0deg')});
}

/* ---------- WhatsApp brief ---------- */
const form=$('#brief');
if(form){
  const pills=$('#pills'),bud=$('#budget'),send=$('#send'),base=send.href;
  const upd=()=>{
    const on=el=>[...el.querySelectorAll('[aria-pressed=true]')].map(b=>b.textContent);
    const v=id=>document.getElementById(id).value.trim();
    const L=[form.dataset.greeting];
    if(v('nm'))L.push('Name: '+v('nm'));if(v('co'))L.push('Brand: '+v('co'));
    if(on(pills).length)L.push('Need: '+on(pills).join(', '));if(on(bud).length)L.push('Stage: '+on(bud)[0]);
    if(v('msg'))L.push('Notes: '+v('msg'));
    send.href=base+'?text='+encodeURIComponent(L.join('\n'));
  };
  pills.addEventListener('click',e=>{const b=e.target.closest('.chip');if(!b)return;b.setAttribute('aria-pressed',b.getAttribute('aria-pressed')!=='true');upd()});
  bud.addEventListener('click',e=>{const b=e.target.closest('.chip');if(!b)return;bud.querySelectorAll('.chip').forEach(p=>p.setAttribute('aria-pressed',p===b));upd()});
  form.addEventListener('input',upd);form.addEventListener('submit',e=>e.preventDefault());upd();
}

/* ---------- reveal and counters ---------- */
const count=b=>{
  const n=+b.dataset.n,s=b.dataset.s;if(calm||!n)return;
  const t1=performance.now();const step=()=>{const k=Math.min(1,(performance.now()-t1)/1600),v=Math.round(n*(1-Math.pow(1-k,3)));b.textContent=v+s;if(k<1)requestAnimationFrame(step)};step();
};
const rio=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;e.target.classList.add('in');rio.unobserve(e.target);if(e.target.classList.contains('num'))count(e.target.querySelector('b'))}),{threshold:.15,rootMargin:'0px 0px -40px 0px'});
$$('main h2,.phead h1,.lede,.lab,.stat,.slist li,.wcard,.svc,.steps li,.belief,.mem,.seg,.ailist>div,.why>div,.brief,.info,details,.deliv,.bts figure,.logos div,blockquote').forEach((el,i)=>{
  if(el.closest('.reel')||el.closest('.hero'))return;
  el.classList.add('rv');el.style.transitionDelay=((i%3)*80)+'ms';rio.observe(el);
});

/* ---------- scroll effects ---------- */
const nav=$('#nav'),prog=$('#prog'),pin=$('#reel'),title=$('#reelTitle'),floats=$$('#flset .fl');
function tick(){
  const y=scrollY,vh=innerHeight,H=document.documentElement.scrollHeight-vh;
  prog.style.transform=`scaleX(${H>0?y/H:0})`;nav.classList.toggle('solid',y>40);
  if(!calm&&pin){
    const r=pin.getBoundingClientRect(),p=clamp(-r.top/(r.height-vh));
    const ins=(1-clamp(p/.5))*14,rad=(1-clamp(p/.5))*12;
    reelBox.style.clipPath=`inset(${ins}% ${ins*1.5}% ${ins}% ${ins*1.5}% round ${rad}px)`;
    title.style.setProperty('--o',(1-clamp(p/.35)).toFixed(2));
    if(innerWidth>820)floats.forEach(el=>{const h=el.offsetHeight,k=(floatTop(el)+h/2-vh/2)/vh;el.style.transform=`translateY(${-k*160*(+el.dataset.s)}px)`});
  }
  requestAnimationFrame(tick);
}
/* position without the transform, so the drift never feeds back into itself */
function floatTop(el){return el.offsetParent.getBoundingClientRect().top+el.offsetTop}
requestAnimationFrame(tick);

/* ---------- 3D props for inner pages, loaded after the page is ready ---------- */
const lowData=navigator.connection&&navigator.connection.saveData;
function load3D(){if(lowData||!$('.st3d'))return;const sc=document.createElement('script');sc.src=document.body.dataset.three;sc.onload=()=>{try{init3D()}catch(e){}};document.body.appendChild(sc)}
if(document.readyState==='complete')setTimeout(load3D,400);else addEventListener('load',()=>setTimeout(load3D,400));
function init3D(){
  const T=THREE,small=innerWidth<720;
  const cv=document.createElement('canvas');
  const R=new T.WebGLRenderer({canvas:cv,antialias:true,alpha:true,powerPreference:'low-power'});
  R.setPixelRatio(Math.min(devicePixelRatio,small?1.25:1.75));
  const S=new T.Scene(),C=new T.PerspectiveCamera(32,1,.1,50);C.position.set(0,0,10);
  S.add(new T.AmbientLight(0xffffff,.35));
  const key=new T.DirectionalLight(0xffffff,1);key.position.set(4,6,7);S.add(key);
  const warm=new T.DirectionalLight(0xff9f1c,1.4);warm.position.set(-6,-2,3);S.add(warm);
  const ember=new T.PointLight(0xffc800,1.2,20);ember.position.set(3,-2,5);S.add(ember);
  const seg=small?40:64;
  const chrome=new T.MeshStandardMaterial({color:0xd8d8d8,metalness:.95,roughness:.2});
  const charM=new T.MeshStandardMaterial({color:0x2a2a2a,metalness:.55,roughness:.35});
  const matte=new T.MeshStandardMaterial({color:0x161616,metalness:.2,roughness:.6});
  const yel=new T.MeshStandardMaterial({color:0xffc800,metalness:.3,roughness:.3,emissive:0x664400,emissiveIntensity:.4});
  const glass=new T.MeshStandardMaterial({color:0x0b0d12,metalness:.95,roughness:.05});
  const groups={};const mk=n=>{const g=new T.Group();S.add(g);groups[n]=g;return g};
  function reel3(r){const g=new T.Group();
    const d=new T.Mesh(new T.CylinderGeometry(r,r,.12,seg),chrome);d.rotation.x=Math.PI/2;g.add(d);
    g.add(new T.Mesh(new T.TorusGeometry(r,.08,12,seg),chrome));
    const hub=new T.Mesh(new T.CylinderGeometry(r*.17,r*.17,.32,32),yel);hub.rotation.x=Math.PI/2;g.add(hub);
    for(let i=0;i<5;i++){const a=i/5*Math.PI*2,h=new T.Mesh(new T.CylinderGeometry(r*.24,r*.24,.16,32),matte);h.rotation.x=Math.PI/2;h.position.set(Math.cos(a)*r*.56,Math.sin(a)*r*.56,0);g.add(h)}
    return g}
  /* work: cinema camera */
  const cam=new T.Group(),camReels=[];
  cam.add(new T.Mesh(new T.BoxGeometry(2.4,1.5,1.05),charM));
  const lens=new T.Mesh(new T.CylinderGeometry(.5,.58,1.2,seg),charM);lens.rotation.z=Math.PI/2;lens.position.x=1.8;cam.add(lens);
  const ring=new T.Mesh(new T.TorusGeometry(.52,.06,12,seg),yel);ring.rotation.y=Math.PI/2;ring.position.x=2.41;cam.add(ring);
  const gl2=new T.Mesh(new T.CircleGeometry(.47,seg),glass);gl2.rotation.y=Math.PI/2;gl2.position.x=2.42;cam.add(gl2);
  [-.5,.62].forEach(x=>{const r=reel3(.58);r.position.set(x,1.38,0);cam.add(r);camReels.push(r)});
  cam.scale.setScalar(1.15);cam.position.x=-.5;mk('work').add(cam);
  /* services: clapperboard */
  const stc=document.createElement('canvas');stc.width=256;stc.height=32;const sx=stc.getContext('2d');
  sx.fillStyle='#ffc800';sx.fillRect(0,0,256,32);sx.fillStyle='#1d1d1d';for(let i=-1;i<9;i++){sx.beginPath();sx.moveTo(i*32,32);sx.lineTo(i*32+16,32);sx.lineTo(i*32+32,0);sx.lineTo(i*32+16,0);sx.fill()}
  const sl=document.createElement('canvas');sl.width=256;sl.height=192;const c2=sl.getContext('2d');
  c2.fillStyle='#1d1d1d';c2.fillRect(0,0,256,192);c2.strokeStyle='rgba(255,255,255,.45)';c2.lineWidth=2;
  [[0,64,256,64],[0,128,256,128],[128,64,128,192]].forEach(([a,b,c,d])=>{c2.beginPath();c2.moveTo(a,b);c2.lineTo(c,d);c2.stroke()});
  c2.fillStyle='#ffc800';c2.font='600 38px Arial';c2.fillText('SKYBUG',18,46);c2.fillStyle='#f4f2ec';c2.font='600 19px Arial';c2.fillText('SCENE 01',14,104);c2.fillText('TAKE 1',142,104);c2.fillText('ROLL A',14,166);c2.fillText('2026',142,166);
  const clap=new T.Group();
  clap.add(new T.Mesh(new T.BoxGeometry(2.8,2.1,.14),[matte,matte,matte,matte,new T.MeshStandardMaterial({map:new T.CanvasTexture(sl),roughness:.6}),matte]));
  const stM=new T.MeshStandardMaterial({map:new T.CanvasTexture(stc),roughness:.45});
  const bar=new T.Mesh(new T.BoxGeometry(2.8,.36,.16),stM);bar.position.y=1.24;clap.add(bar);
  const hinge=new T.Group();hinge.position.set(-1.4,1.44,0);const arm=new T.Mesh(new T.BoxGeometry(2.8,.36,.16),stM);arm.position.set(1.4,.18,0);hinge.add(arm);clap.add(hinge);
  clap.rotation.set(-.05,-.45,.05);clap.position.y=-.25;mk('services').add(clap);
  /* about: lens */
  const lensG=new T.Group();
  [[.95,.95,1.1,charM,0],[1.02,1.02,.18,yel,.45],[.9,.9,.9,matte,-.85],[1.06,1.06,.12,chrome,.62],[.8,.8,.5,charM,-1.5]].forEach(([a,b,h,m,yy])=>{const c=new T.Mesh(new T.CylinderGeometry(a,b,h,seg),m);c.position.y=yy;lensG.add(c)});
  for(let i=0;i<36;i++){const t=new T.Mesh(new T.BoxGeometry(.05,.5,.06),matte);const a=i/36*Math.PI*2;t.position.set(Math.cos(a)*.98,-.85,Math.sin(a)*.98);t.rotation.y=-a;lensG.add(t)}
  const front=new T.Mesh(new T.CircleGeometry(.82,seg),glass);front.rotation.x=-Math.PI/2;front.position.y=.69;lensG.add(front);
  lensG.rotation.set(1.05,0,.35);mk('about').add(lensG);
  /* contact: play */
  const shp=new T.Shape();shp.moveTo(-.9,-1.05);shp.lineTo(1.2,0);shp.lineTo(-.9,1.05);shp.lineTo(-.9,-1.05);
  const play=new T.Mesh(new T.ExtrudeGeometry(shp,{depth:.5,bevelEnabled:true,bevelThickness:.14,bevelSize:.14,bevelSegments:4}),yel);play.geometry.center();play.scale.setScalar(1.25);mk('contact').add(play);
  const lr=reel3(1.6);mk('lost').add(lr);
  /* skybug.ai: wire icosahedron around a glowing core, orbit rings */
  const aiG=mk('skybug-ai');
  const ico=new T.Mesh(new T.IcosahedronGeometry(1.7,1),new T.MeshBasicMaterial({color:0xffc800,wireframe:true,transparent:true,opacity:.55}));aiG.add(ico);
  const core=new T.Mesh(new T.IcosahedronGeometry(.95,3),new T.MeshStandardMaterial({color:0xff9f1c,emissive:0xff6a00,emissiveIntensity:.7,metalness:.4,roughness:.25,flatShading:true}));aiG.add(core);
  const orb=[];[[2.3,.02,1.1],[2.6,.015,-.6]].forEach(([r,t,rx])=>{const o=new T.Mesh(new T.TorusGeometry(r,t,8,96),new T.MeshBasicMaterial({color:0xffe08a,transparent:true,opacity:.5}));o.rotation.x=rx;aiG.add(o);orb.push(o)});
  const dots=new T.Group();for(let i=0;i<14;i++){const d=new T.Mesh(new T.SphereGeometry(.05,8,8),yel);const a=i/14*Math.PI*2;d.position.set(Math.cos(a)*2.3,Math.sin(a)*2.3*Math.cos(1.1),Math.sin(a)*2.3*Math.sin(1.1));dots.add(d)}aiG.add(dots);
  let slot=null,visible=false,page='';
  const io=new IntersectionObserver(es=>{visible=es[0].isIntersecting});
  const size=()=>{if(!slot)return;const w=slot.clientWidth,h=slot.clientHeight;if(!w||!h)return;R.setSize(w,h,false);C.aspect=w/h;C.position.z=w/h<1.2?10.5:9;C.updateProjectionMatrix()};
  const ro=new ResizeObserver(size);
  window.__mount3D=p=>{page=p;const s2=document.querySelector(`.st3d[data-slot="${p}"]`);Object.entries(groups).forEach(([k,g])=>g.visible=k===p);
    if(slot){ro.unobserve(slot);io.unobserve(slot)}slot=s2;if(!s2)return;s2.appendChild(cv);ro.observe(s2);io.observe(s2);size();requestAnimationFrame(()=>cv.classList.add('on'))};
  window.__mount3D(curPage);
  const clock=new T.Clock();
  (function loop(){requestAnimationFrame(loop);if(document.hidden||!visible||!slot)return;
    const t=clock.getElapsedTime(),k=calm?.15:1,nx=mx/innerWidth-.5,ny=my/innerHeight-.5,sy=Math.min(1,scrollY/innerHeight);
    const g=groups[page];if(!g)return;
    g.rotation.y=Math.sin(t*.3*k)*.35+nx*.35+sy*.6;g.rotation.x=Math.sin(t*.23*k)*.08+ny*.18;g.position.y=Math.sin(t*.8*k)*.1-sy*.6;
    if(page==='work')camReels.forEach(r=>r.rotation.z-=.012*k);
    if(page==='lost')lr.rotation.z-=.006*k;
    if(page==='services')hinge.rotation.z=calm?.25:Math.max(0,Math.sin(t*1.3))*.42;
    if(page==='about')lensG.rotation.y+=.004*k;
    if(page==='skybug-ai'){ico.rotation.y+=.004*k;ico.rotation.x+=.002*k;core.rotation.y-=.006*k;orb[0].rotation.z+=.005*k;orb[1].rotation.z-=.004*k;dots.rotation.y+=.006*k;}
    R.render(S,C)})();
}
}
