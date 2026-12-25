/* Snowlight native article image viewer; no runtime dependencies or preload. */
(function () {
  'use strict';
  window.__slCdnRan = window.__slCdnRan || {};
  if (window.__slCdnRan['snowlight-image-viewer']) return;
  window.__slCdnRan['snowlight-image-viewer'] = 1;
  if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) return;
  var root=document.querySelector('.entry-content');
  if(!root)return;
  var config=window.snowlightImageViewerI18n||{};
  function text(k,f){return typeof config[k]==='string'?config[k]:f;}
  var excluded='yukicat-slider, picture-compare, [data-no-lightbox], [data-no-image-viewer], .no-lightbox, .sl-facepack, .sl-fp-composer, .wp-smiley, .emoji, .avatar, .wp-block-cover, .wp-block-media-text__media, .wp-block-embed, .wp-block-video, [data-wp-interactive="core/image"], .lightbox-trigger';
  var marker=/(?:^|[\s_-])(?:before[-_ ]?after|image[-_ ]?(?:compare|comparison)|comparison|compare|slider|carousel|swiper|splide|twentytwenty|juxtapose|beer-slider|cocoen|slick)(?:$|[\s_-])/i;
  var state={items:[],index:0,zoom:1,fit:1,origin:null,ready:false,closing:false,dir:0,token:0,statusTimer:0,enterTimer:0,closeTimer:0,closeHandler:null,pointers:new Map()}, ui=null, marked=new WeakMap();
  var reducedMotionMQ=window.matchMedia?window.matchMedia('(prefers-reduced-motion: reduce)'):null;
  function reducedMotion(){return Boolean(reducedMotionMQ&&reducedMotionMQ.matches);}
  function formatInfo(img){return img.naturalWidth+' × '+img.naturalHeight+' · '+(img.naturalWidth*img.naturalHeight/1000000).toFixed(2)+' MP';}
  function clearEnterClasses(){
    if(state.enterTimer){clearTimeout(state.enterTimer);state.enterTimer=0;}
    if(ui)ui.img.classList.remove('is-enter-open','is-enter-next','is-enter-prev');
  }
  function clearCloseAnim(){
    if(state.closeTimer){clearTimeout(state.closeTimer);state.closeTimer=0;}
    if(ui&&state.closeHandler){ui.d.removeEventListener('animationend',state.closeHandler);ui.d.removeEventListener('animationcancel',state.closeHandler);state.closeHandler=null;}
    state.closing=false;
    if(ui)ui.d.classList.remove('is-closing');
  }
  function closeViewer(){
    if(!ui||!ui.d.open)return;
    if(reducedMotion()){clearCloseAnim();ui.d.close();return;}
    if(state.closing)return;
    state.closing=true;
    ui.d.classList.add('is-closing');
    function done(){
      clearCloseAnim();
      if(ui&&ui.d.open)ui.d.close();
    }
    state.closeHandler=function(e){if(e.target===ui.d&&e.animationName==='sl-iv-out')done();};
    ui.d.addEventListener('animationend',state.closeHandler);
    ui.d.addEventListener('animationcancel',state.closeHandler);
    state.closeTimer=setTimeout(done,180);
  }
  function markImageReady(token){
    if(!ui||!ui.d.open||token!==state.token||state.ready)return;
    if(state.statusTimer){clearTimeout(state.statusTimer);state.statusTimer=0;}
    if(!ui.img.naturalWidth){ui.img.classList.remove('is-loading');ui.status.hidden=false;ui.status.textContent=text('error','图片加载失败，可尝试打开原图。');return;}
    state.ready=true;ui.status.hidden=true;ui.info.textContent=formatInfo(ui.img);layout();
    ui.img.classList.remove('is-loading');
    clearEnterClasses();
    if(!reducedMotion()){
      var cls=state.dir>0?'is-enter-next':(state.dir<0?'is-enter-prev':'is-enter-open');
      ui.img.classList.add(cls);
      state.enterTimer=setTimeout(clearEnterClasses,220);
    }
  }
  function url(raw){if(typeof raw!=='string'||!raw.trim())return '';try{var u=new URL(raw,document.baseURI);return /^https?:$/.test(u.protocol)&&!u.username&&!u.password?u.href:'';}catch(e){return '';}}
  function imageLink(a){var u=url(a&&a.getAttribute('href'));if(!u)return '';try{return /\.(?:png|jpe?g|gif|webp|avif|bmp|tiff?)(?:$)/i.test(new URL(u).pathname)?u:'';}catch(e){return '';}}
  function allowed(img,visible){
    if(!(img instanceof HTMLImageElement)||!root.contains(img)||img.closest(excluded)||img.closest('button,[role="button"]:not([data-sl-image-viewer]),[contenteditable="true"],[hidden],[aria-hidden="true"]'))return false;
    var figure=img.closest('figure');if(figure&&figure.querySelector('.lightbox-trigger'))return false;
    var a=img.closest('a');if(a&&!imageLink(a))return false;
    for(var n=img.parentElement;n&&n!==root;n=n.parentElement){
      if(n.tagName.includes('-')||marker.test((n.className||'')+' '+(n.id||''))||n.hasAttribute('data-slider')||n.hasAttribute('data-compare'))return false;
    }
    var cls=String(img.className||'');if(/(?:emoji|smiley|avatar|icon|facepack|sticker)/i.test(cls))return false;
    var w=Number(img.getAttribute('width')),h=Number(img.getAttribute('height'));
    if((w>0&&w<72)||(h>0&&h<56))return false;
    if(img.complete&&img.naturalWidth>0&&img.naturalWidth<72&&!img.hasAttribute('data-src')&&!img.hasAttribute('data-srcset'))return false;
    if(visible && (!img.getClientRects().length||getComputedStyle(img).visibility==='hidden'))return false;
    return !!source(img);
  }
  function source(img){
    var linked=imageLink(img.closest('a')),full=url(img.getAttribute('data-sl-full')||img.getAttribute('data-full-url')||img.getAttribute('data-full-src'));
    if(linked)return linked;if(full)return full;
    var set=img.getAttribute('srcset')||img.getAttribute('data-srcset')||'',best='',size=0;
    if(set&&!set.startsWith('data:')){var re=/(\S+)\s+(\d+)w(?:\s*,|$)/g,m;while((m=re.exec(set))){if(Number(m[2])>size){var u=url(m[1]);if(u){best=u;size=Number(m[2]);}}}}
    return best||url(img.getAttribute('data-src'))||url(img.currentSrc||img.getAttribute('src'));
  }
  function gallery(clicked){
    var items=[],seen=new Set(),chosen=source(clicked);
    root.querySelectorAll('img').forEach(function(img){
      if(!allowed(img,true))return;
      var src=source(img);if(!src||seen.has(src))return;seen.add(src);
      var fig=img.closest('figure,.wp-caption,.gallery-item'), cap=fig&&fig.querySelector('figcaption,.wp-caption-text,.gallery-caption');
      items.push({src:src,alt:img.alt||'',caption:cap?cap.textContent.trim().slice(0,500):'',element:img});
    });
    var index=items.findIndex(function(x){return x.src===chosen;});
    return {items:items,index:index};
  }
  function make(tag,cls,txt){var n=document.createElement(tag);if(cls)n.className=cls;if(txt)n.textContent=txt;return n;}
  function button(label,mark,fn){var b=make('button','sl-iv-btn',mark);b.type='button';b.setAttribute('aria-label',label);b.title=label;b.addEventListener('click',fn);return b;}
  function init(){
    if(ui)return;
    var d=make('dialog','sl-image-dialog');d.setAttribute('aria-label',text('viewer','图片查看器'));
    var top=make('header','sl-iv-top'), counter=make('span','sl-iv-counter'), info=make('span','sl-iv-info');
    counter.setAttribute('aria-live','polite');var identity=make('div','sl-iv-identity');identity.append(counter,info);
    var close=button(text('close','关闭'),'✕',function(){closeViewer();});top.append(identity,close);
    var stage=make('div','sl-iv-stage'),canvas=make('div','sl-iv-canvas'),img=make('img','sl-iv-img'),status=make('div','sl-iv-status');
    status.setAttribute('role','status');img.draggable=false;img.decoding='async';img.alt='';canvas.append(img);stage.append(canvas,status);
    var controls=make('div','sl-iv-controls');
    var prev=button(text('prev','上一张'),'‹',function(){move(-1);});
    var next=button(text('next','下一张'),'›',function(){move(1);});
    var minus=button(text('minus','缩小'),'−',function(){zoomTo(state.zoom/1.25);});
    var plus=button(text('plus','放大'),'+',function(){zoomTo(state.zoom*1.25);});
    var reset=button(text('fit','适应窗口'),'100%',function(){zoomTo(1);});
    var original=make('a','sl-iv-btn sl-iv-original',text('original','原图'));original.target='_blank';original.rel='noopener noreferrer';original.setAttribute('aria-label',text('original','原图'));
    var left=make('div','sl-iv-group'),right=make('div','sl-iv-group');left.append(prev,next);right.append(minus,reset,plus,original);controls.append(left,right);
    var caption=make('p','sl-iv-caption');caption.hidden=true;
    var foot=make('footer','sl-iv-bottom');foot.append(caption,controls);d.append(top,stage,foot);document.body.append(d);
    ui={d:d,top:top,stage:stage,canvas:canvas,img:img,status:status,counter:counter,info:info,caption:caption,prev:prev,next:next,reset:reset,plus:plus,minus:minus,close:close,original:original};
    img.addEventListener('load',function(){markImageReady(state.token);});
    img.addEventListener('error',function(){if(!d.open)return;if(state.statusTimer){clearTimeout(state.statusTimer);state.statusTimer=0;}state.ready=false;img.classList.remove('is-loading');clearEnterClasses();status.hidden=false;status.textContent=text('error','图片加载失败，可尝试打开原图。');info.textContent='';});
    img.addEventListener('animationend',function(e){if(e.target===img)clearEnterClasses();});
    d.addEventListener('cancel',function(e){if(!reducedMotion()&&!state.closing){e.preventDefault();closeViewer();}});
    d.addEventListener('close',function(){clearCloseAnim();clearEnterClasses();if(state.statusTimer){clearTimeout(state.statusTimer);state.statusTimer=0;}document.documentElement.classList.remove('sl-iv-open');state.pointers.clear();img.classList.remove('is-loading');img.removeAttribute('src');state.ready=false;var el=state.origin;state.origin=null;state.items=[];if(el&&el.isConnected){try{el.focus({preventScroll:true});}catch(e){}}});
    d.addEventListener('keydown',function(e){
      if(e.altKey||e.ctrlKey||e.metaKey)return;
      if(state.zoom>1.01&&/^Arrow/.test(e.key)){e.preventDefault();var step=60;if(e.key==='ArrowLeft')stage.scrollLeft-=step;else if(e.key==='ArrowRight')stage.scrollLeft+=step;else if(e.key==='ArrowUp')stage.scrollTop-=step;else stage.scrollTop+=step;return;}
      if(e.key==='ArrowLeft'||e.key==='PageUp'){e.preventDefault();move(-1);}else if(e.key==='ArrowRight'||e.key==='PageDown'){e.preventDefault();move(1);}
      else if(e.key==='+'||e.key==='='){e.preventDefault();zoomTo(state.zoom*1.25);}else if(e.key==='-'){e.preventDefault();zoomTo(state.zoom/1.25);}else if(e.key==='0'){e.preventDefault();zoomTo(1);}
    });
    stage.addEventListener('wheel',function(e){if(!state.ready||!e.deltaY)return;if(state.zoom>1.01&&!e.ctrlKey)return;e.preventDefault();zoomTo(state.zoom*(e.deltaY<0?1.12:1/1.12));},{passive:false});
    stage.addEventListener('dblclick',function(e){if(!state.ready)return;e.preventDefault();zoomTo(state.zoom>1.02?1:2);});
    var gesture=null;
    function distance(){var p=Array.from(state.pointers.values());return p.length<2?0:Math.hypot(p[0].x-p[1].x,p[0].y-p[1].y);}
    stage.addEventListener('pointerdown',function(e){
      if(e.pointerType==='mouse'&&e.button!==0)return;
      state.pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
      if(state.pointers.size===1)gesture={x:e.clientX,y:e.clientY,sx:stage.scrollLeft,sy:stage.scrollTop,pinch:false,target:e.target,zoom:state.zoom};
      else if(state.pointers.size===2&&gesture){gesture.pinch=true;gesture.distance=distance();gesture.zoom=state.zoom;}
      try{stage.setPointerCapture(e.pointerId);}catch(err){}
    });
    stage.addEventListener('pointermove',function(e){
      if(!state.pointers.has(e.pointerId)||!gesture)return;
      state.pointers.set(e.pointerId,{x:e.clientX,y:e.clientY});
      if(gesture.pinch&&state.pointers.size===2&&gesture.distance>0){zoomTo(gesture.zoom*distance()/gesture.distance);}
      else if(!gesture.pinch&&state.zoom>1.01){stage.scrollLeft=gesture.sx-(e.clientX-gesture.x);stage.scrollTop=gesture.sy-(e.clientY-gesture.y);}
    });
    function endGesture(e){
      if(!state.pointers.has(e.pointerId))return;
      state.pointers.delete(e.pointerId);
      if(state.pointers.size)return;
      if(gesture&&!gesture.pinch&&e.type==='pointerup'){
        var dx=e.clientX-gesture.x,dy=e.clientY-gesture.y;
        if(state.zoom<=1.01&&e.pointerType!=='mouse'&&Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.25)move(dx>0?-1:1);
        else if(Math.abs(dx)<7&&Math.abs(dy)<7&&gesture.target!==img&&state.zoom<=1.01&&e.pointerType==='mouse')closeViewer();
      }
      gesture=null;
    }
    stage.addEventListener('pointerup',endGesture);stage.addEventListener('pointercancel',endGesture);stage.addEventListener('lostpointercapture',endGesture);
    window.addEventListener('resize',function(){if(d.open&&state.ready)layout();});
  }
  function layout(){
    if(!ui||!ui.d.open||!state.ready||!ui.img.naturalWidth)return;
    var w=ui.stage.clientWidth,h=ui.stage.clientHeight;if(w<20||h<20)return;
    var fit=Math.min(w/ui.img.naturalWidth,h/ui.img.naturalHeight,1);state.fit=fit;
    var iw=Math.max(1,Math.round(ui.img.naturalWidth*fit*state.zoom)),ih=Math.max(1,Math.round(ui.img.naturalHeight*fit*state.zoom));
    var oldW=ui.canvas.offsetWidth||w,oldH=ui.canvas.offsetHeight||h,cx=(ui.stage.scrollLeft+w/2)/oldW,cy=(ui.stage.scrollTop+h/2)/oldH;
    ui.img.style.width=iw+'px';ui.img.style.height=ih+'px';
    ui.canvas.style.width=Math.max(w,iw)+'px';ui.canvas.style.height=Math.max(h,ih)+'px';
    ui.stage.scrollLeft=Math.max(0,cx*ui.canvas.offsetWidth-w/2);ui.stage.scrollTop=Math.max(0,cy*ui.canvas.offsetHeight-h/2);
    ui.stage.classList.toggle('is-zoomed',state.zoom>1.01);
    var focused=document.activeElement;ui.reset.textContent=Math.round(state.zoom*fit*100)+'%';ui.minus.disabled=state.zoom<=1.01;ui.plus.disabled=state.zoom>=maxZoom()-.001;
    if(focused&&focused.disabled&&ui.d.contains(focused))ui.reset.focus({preventScroll:true});
  }
  function maxZoom(){return Math.max(4,1/(state.fit||1));}
  function zoomTo(value){if(!state.ready||state.closing)return;state.zoom=Math.max(1,Math.min(maxZoom(),value));layout();}
  function show(index,dir){
    var item=state.items[index];if(!item)return;
    var focused=document.activeElement;state.index=index;state.dir=dir||0;state.token+=1;state.zoom=1;state.fit=1;state.ready=false;
    var token=state.token;
    if(state.statusTimer){clearTimeout(state.statusTimer);state.statusTimer=0;}
    clearEnterClasses();
    ui.img.style.width='';ui.img.style.height='';ui.canvas.style.width='';ui.canvas.style.height='';ui.stage.scrollLeft=0;ui.stage.scrollTop=0;ui.stage.classList.remove('is-zoomed');
    ui.reset.textContent='100%';ui.minus.disabled=true;ui.plus.disabled=true;ui.counter.textContent=(index+1)+' / '+state.items.length;
    ui.info.textContent='';ui.caption.textContent=item.caption||item.alt;ui.caption.hidden=!ui.caption.textContent;
    ui.prev.disabled=index===0;ui.next.disabled=index===state.items.length-1;if(focused&&focused.disabled&&ui.d.contains(focused))ui.close.focus({preventScroll:true});ui.original.href=item.src;
    ui.status.hidden=true;ui.img.classList.add('is-loading');ui.img.alt=item.alt;ui.img.src=item.src;
    if(ui.img.complete&&ui.img.naturalWidth){
      requestAnimationFrame(function(){markImageReady(token);});
    }else{
      state.statusTimer=setTimeout(function(){
        state.statusTimer=0;
        if(ui&&ui.d.open&&token===state.token&&!state.ready){ui.status.textContent=text('loading','正在加载…');ui.status.hidden=false;}
      },120);
    }
  }
  function move(dir){if(!state.closing&&state.index+dir>=0&&state.index+dir<state.items.length)show(state.index+dir,dir);}
  function open(img){var g=gallery(img);if(g.index<0)return false;init();if(state.closing){clearCloseAnim();if(ui.d.open)ui.d.close();}state.items=g.items;state.origin=img.closest('a')||img;document.documentElement.classList.add('sl-iv-open');ui.d.showModal();show(g.index,0);ui.close.focus({preventScroll:true});return true;}
  function mark(img){
    if(allowed(img,false)){
      if(marked.has(img))return;
      var attrs={};['tabindex','role','aria-label','data-sl-image-viewer'].forEach(function(k){attrs[k]=img.getAttribute(k);});marked.set(img,attrs);
      img.dataset.slImageViewer='1';if(!img.closest('a')){img.tabIndex=0;img.setAttribute('role','button');img.setAttribute('aria-label',text('open','查看大图')+(img.alt?'：'+img.alt:''));}
    }else if(marked.has(img)){
      var old=marked.get(img);Object.keys(old).forEach(function(k){if(old[k]===null)img.removeAttribute(k);else img.setAttribute(k,old[k]);});marked.delete(img);
    }
  }
  root.querySelectorAll('img').forEach(function(img){mark(img);if(!img.complete)img.addEventListener('load',function(){mark(img);},{once:true});});
  root.addEventListener('click',function(e){if(e.defaultPrevented||e.button!==0||e.altKey||e.ctrlKey||e.metaKey||e.shiftKey)return;var t=e.target,a=t.closest&&t.closest('a'),img=t.closest&&(t.closest('img')||(a&&a.querySelector('img')));if(img&&allowed(img,true)&&open(img))e.preventDefault();});
  root.addEventListener('keydown',function(e){if((e.key!=='Enter'&&e.key!==' ')||e.altKey||e.ctrlKey||e.metaKey||e.shiftKey)return;var t=e.target,img=t instanceof HTMLImageElement?t:(t.tagName==='A'?t.querySelector('img'):null);if(img&&allowed(img,true)&&open(img))e.preventDefault();});
})();
