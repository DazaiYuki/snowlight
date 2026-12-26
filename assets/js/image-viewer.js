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
    if(ui&&ui.img)ui.img.classList.remove('is-enter-open','is-enter-next','is-enter-prev');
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
    ui.status.classList.remove('is-loading');
    ui.img.classList.remove('is-loading');
    if(!ui.img.naturalWidth){
      ui.img.hidden=true;
      ui.status.hidden=false;
      ui.status.textContent=text('error','图片加载失败，可尝试打开原图。');
      ui.original.setAttribute('aria-describedby',ui.status.id);
      return;
    }
    state.ready=true;
    ui.status.hidden=true;
    ui.info.textContent=formatInfo(ui.img);
    layout();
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
  var paths={
    close:'M5.75 5.75 18.25 18.25M18.25 5.75 5.75 18.25',
    prev:'M15.25 4.75 8 12l7.25 7.25',
    next:'M8.75 4.75 16 12l-7.25 7.25',
    minus:'M4.75 12h14.5',
    plus:'M4.75 12h14.5M12 4.75v14.5',
    actual:'M3 8V4.5A1.5 1.5 0 0 1 4.5 3H8m8 18h3.5a1.5 1.5 0 0 0 1.5-1.5V16M5 10l2-1.5V16m8-6 2-1.5V16m-5-6v.2m0 3.6v.2',
    fit:'M8 4H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 15v3a2 2 0 0 0 2 2h3m8 0h3a2 2 0 0 0 2-2v-3M7 9h10v6H7z',
    original:'M13.5 4h6.5v6.5M20 4l-9.5 9.5M9 5H6.5A2.5 2.5 0 0 0 4 7.5v10A2.5 2.5 0 0 0 6.5 20h10a2.5 2.5 0 0 0 2.5-2.5V15'
  };
  function icon(name){
    var ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),path=document.createElementNS(ns,'path');
    svg.setAttribute('viewBox','0 0 24 24');
    svg.setAttribute('aria-hidden','true');
    svg.setAttribute('focusable','false');
    svg.setAttribute('fill','none');
    svg.setAttribute('stroke','currentColor');
    svg.setAttribute('stroke-width','1.8');
    svg.setAttribute('stroke-linecap','round');
    svg.setAttribute('stroke-linejoin','round');
    path.setAttribute('d',paths[name]);
    svg.append(path);
    return svg;
  }
  function control(name,label,action){
    var b=make(action?'button':'a','sl-iv-btn sl-iv-'+name);
    if(action){b.type='button';b.addEventListener('click',action);}
    b.setAttribute('aria-label',label);
    b.title=label;
    if(name!=='reset')b.append(icon(name));
    return b;
  }
  function init(){
    if(ui)return;
    var d=make('dialog','sl-image-dialog');
    d.setAttribute('aria-label',text('viewer','图片查看器'));
    var top=make('header','sl-iv-top'), counter=make('span','sl-iv-counter'), info=make('span','sl-iv-info');
    counter.setAttribute('aria-live','polite');
    counter.setAttribute('aria-atomic','true');
    var identity=make('div','sl-iv-identity');
    identity.append(counter,info);
    var close=control('close',text('close','关闭'),closeViewer);
    top.append(identity,close);
    var stage=make('div','sl-iv-stage'),canvas=make('div','sl-iv-canvas'),status=make('div','sl-iv-status');
    status.id='sl-iv-status';
    status.setAttribute('role','status');
    stage.append(canvas,status);
    var controls=make('div','sl-iv-controls');
    var prev=control('prev',text('prev','上一张'),function(){move(-1);});
    var next=control('next',text('next','下一张'),function(){move(1);});
    var minus=control('minus',text('minus','缩小'),function(){zoomTo(state.zoom/1.25);});
    var plus=control('plus',text('plus','放大'),function(){zoomTo(state.zoom*1.25);});
    var reset=control('reset',text('fit','适应窗口'),toggleScale),scale=make('span','sl-iv-scale');
    reset.append(icon('actual'),scale);
    var original=control('original',text('original','在新窗口打开原图'));
    original.target='_blank';
    original.rel='noopener noreferrer';
    var left=make('div','sl-iv-group'),right=make('div','sl-iv-group');
    left.append(prev,next);
    right.append(minus,reset,plus);
    controls.append(left,right,original);
    var caption=make('p','sl-iv-caption');
    caption.hidden=true;
    var foot=make('footer','sl-iv-bottom');
    foot.append(caption,controls);
    d.append(top,stage,foot);
    document.body.append(d);
    ui={d:d,stage:stage,canvas:canvas,img:null,status:status,counter:counter,info:info,caption:caption,prev:prev,next:next,reset:reset,scale:scale,plus:plus,minus:minus,close:close,original:original};
    d.addEventListener('cancel',function(e){e.preventDefault();closeViewer();});
    d.addEventListener('close',function(){
      if(d.open)return;
      clearCloseAnim();
      clearEnterClasses();
      clearTimeout(state.statusTimer);
      document.documentElement.classList.remove('sl-iv-open');
      document.documentElement.style.removeProperty('--sl-iv-gutter');
      state.pointers.clear();
      state.token++;
      ui.img.removeAttribute('src');
      state.ready=false;
      var el=state.origin;
      state.origin=null;
      state.items=[];
      if(el&&el.isConnected)el.focus({preventScroll:true});
    });
    d.addEventListener('keydown',function(e){
      if(e.altKey||e.ctrlKey||e.metaKey||state.closing)return;
      if(e.target===caption&&/^(ArrowUp|ArrowDown|PageUp|PageDown)$/.test(e.key))return;
      if(state.zoom>1&&/^Arrow/.test(e.key)){
        e.preventDefault();
        var step=60;
        if(e.key==='ArrowLeft')stage.scrollLeft-=step;
        else if(e.key==='ArrowRight')stage.scrollLeft+=step;
        else if(e.key==='ArrowUp')stage.scrollTop-=step;
        else stage.scrollTop+=step;
        return;
      }
      if(e.key==='ArrowLeft'||e.key==='PageUp'){e.preventDefault();move(-1);}
      else if(e.key==='ArrowRight'||e.key==='PageDown'){e.preventDefault();move(1);}
      else if(e.key==='+'||e.key==='='){e.preventDefault();zoomTo(state.zoom*1.25);}
      else if(e.key==='-'){e.preventDefault();zoomTo(state.zoom/1.25);}
      else if(e.key==='0'){e.preventDefault();zoomTo(1);}
      else if(e.key==='1'){e.preventDefault();zoomTo(1/state.fit);}
    });
    stage.addEventListener('wheel',function(e){
      if(!state.ready||!e.deltaY||(state.zoom>1&&!e.ctrlKey))return;
      e.preventDefault();
      zoomTo(state.zoom*(e.deltaY<0?1.12:1/1.12),anchor(e.clientX,e.clientY));
    },{passive:false});
    stage.addEventListener('dblclick',function(e){
      if(!state.ready)return;
      var bounds=ui.img.getBoundingClientRect();
      if(e.clientX<bounds.left||e.clientX>bounds.right||e.clientY<bounds.top||e.clientY>bounds.bottom)return;
      e.preventDefault();
      zoomTo(state.zoom>1?1:Math.max(2,1/state.fit),anchor(e.clientX,e.clientY));
    });
    bindGestures(stage);
    function resize(){
      if(!d.open)return;
      caption.tabIndex=caption.scrollHeight>caption.clientHeight?0:-1;
      if(!state.ready||state.view&&stage.clientWidth===state.view.w&&stage.clientHeight===state.view.h)return;
      state.pointers.clear();
      layout();
    }
    if(window.ResizeObserver)new ResizeObserver(resize).observe(stage);
    else window.addEventListener('resize',resize);
  }
  function bindGestures(stage){
    var points=state.pointers,gesture;
    function pair(){
      var p=Array.from(points.values()),a=p[0],b=p[1];
      return {distance:Math.hypot(a.x-b.x,a.y-b.y),x:(a.x+b.x)/2,y:(a.y+b.y)/2};
    }
    function startDrag(point){
      return {x:point.x,y:point.y,sx:stage.scrollLeft,sy:stage.scrollTop};
    }
    stage.addEventListener('pointerdown',function(e){
      if(state.closing||e.button!==0||points.size>=2)return;
      var point={x:e.clientX,y:e.clientY};
      points.set(e.pointerId,point);
      if(points.size===1){
        gesture=startDrag(point);
        gesture.background=e.target===stage||e.target===ui.canvas;
      }else{
        var grip=pair();
        gesture={distance:grip.distance,zoom:state.zoom,anchor:anchor(grip.x,grip.y),multi:true};
      }
      try{stage.setPointerCapture(e.pointerId);}catch(err){}
    });
    stage.addEventListener('pointermove',function(e){
      if(!points.has(e.pointerId))return;
      points.set(e.pointerId,{x:e.clientX,y:e.clientY});
      if(points.size===2&&gesture.distance>0&&gesture.anchor){
        var grip=pair();
        zoomTo(gesture.zoom*grip.distance/gesture.distance,gesture.anchor,grip);
      }else if(points.size===1&&state.zoom>1){
        stage.scrollLeft=gesture.sx-(e.clientX-gesture.x);
        stage.scrollTop=gesture.sy-(e.clientY-gesture.y);
      }
    });
    function endGesture(e){
      if(!points.delete(e.pointerId))return;
      if(points.size){
        gesture=startDrag(points.values().next().value);
        gesture.multi=true;
        return;
      }
      if(gesture.multi||e.type!=='pointerup'||state.zoom>1)return;
      var dx=e.clientX-gesture.x,dy=e.clientY-gesture.y;
      if(e.pointerType!=='mouse'&&Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.4)move(dx>0?-1:1);
      else if(e.pointerType==='mouse'&&Math.hypot(dx,dy)<6&&gesture.background)closeViewer();
    }
    stage.addEventListener('pointerup',endGesture);
    stage.addEventListener('pointercancel',endGesture);
    stage.addEventListener('lostpointercapture',endGesture);
  }
  // Keep a point in image coordinates fixed while the user changes scale.
  function anchor(x,y){
    if(!state.ready||!state.view)return null;
    var v=state.view,r=ui.stage.getBoundingClientRect();
    var ax=x===undefined?v.w/2:x-r.left,ay=y===undefined?v.h/2:y-r.top;
    return {
      left:r.left,top:r.top,x:ax,y:ay,
      u:Math.min(1,Math.max(0,(ui.stage.scrollLeft+ax-Math.max(0,v.w-v.iw)/2)/v.iw)),
      v:Math.min(1,Math.max(0,(ui.stage.scrollTop+ay-Math.max(0,v.h-v.ih)/2)/v.ih))
    };
  }
  function layout(point,grip){
    if(!ui||!ui.d.open||!state.ready)return;
    var w=ui.stage.clientWidth,h=ui.stage.clientHeight,old=state.view;
    if(w<20||h<20)return;
    var fit=Math.min(w/ui.img.naturalWidth,h/ui.img.naturalHeight,1);
    if(!point&&old){
      point=anchor();
      point.x=w/2;
      point.y=h/2;
      if(state.zoom>1)state.zoom=state.zoom*state.fit/fit;
    }
    state.fit=fit;
    state.zoom=Math.max(1,Math.min(maxZoom(),state.zoom));
    var ratio=state.fit*state.zoom;
    var iw=Math.max(1,Math.round(ui.img.naturalWidth*ratio)),ih=Math.max(1,Math.round(ui.img.naturalHeight*ratio));
    state.view={w:w,h:h,iw:iw,ih:ih};
    ui.img.style.width=ui.canvas.style.width=iw+'px';
    ui.img.style.height=ui.canvas.style.height=ih+'px';
    if(point){
      ui.stage.scrollLeft=Math.max(0,point.u*iw-(grip?grip.x-point.left:point.x));
      ui.stage.scrollTop=Math.max(0,point.v*ih-(grip?grip.y-point.top:point.y));
    }
    var focused=document.activeElement,zoomed=state.zoom>1;
    ui.stage.classList.toggle('is-zoomed',zoomed);
    var percent=Math.max(1,Math.round(ratio*100))+'%';
    ui.reset.classList.remove('is-pending');
    if(ui.scale.textContent!==percent)ui.scale.textContent=percent;
    var action=zoomed?'fit':'actual',label=zoomed?text('fit','适应窗口'):text('actual','实际大小');
    if(ui.reset.title!==label){
      ui.reset.title=label;
      ui.reset.querySelector('path').setAttribute('d',paths[action]);
    }
    ui.reset.disabled=!zoomed&&fit===1;
    ui.reset.setAttribute('aria-label',ui.reset.disabled?percent:percent+' · '+label);
    ui.minus.disabled=!zoomed;
    ui.plus.disabled=state.zoom>=maxZoom()-.0001;
    if(focused&&focused.disabled&&ui.d.contains(focused)){
      (ui.reset.disabled?ui.plus:ui.reset).focus({preventScroll:true});
    }
  }
  function maxZoom(){return Math.max(4,1/state.fit);}
  function zoomTo(value,point,grip){
    if(!state.ready||state.closing)return;
    clearEnterClasses();
    state.zoom=value;
    layout(point||anchor(),grip);
  }
  function toggleScale(){zoomTo(state.zoom>1?1:1/state.fit);}
  function show(index,dir){
    var item=state.items[index];
    if(!item)return;
    var focused=document.activeElement;
    state.index=index;
    state.dir=dir||0;
    state.zoom=state.fit=1;
    state.ready=false;
    state.view=null;
    state.pointers.clear();
    var token=++state.token;
    clearTimeout(state.statusTimer);
    clearEnterClasses();
    ui.canvas.style.width=ui.canvas.style.height='';
    ui.stage.scrollLeft=ui.stage.scrollTop=0;
    ui.stage.classList.remove('is-zoomed');
    ui.scale.textContent='';
    ui.reset.classList.add('is-pending');
    ui.reset.disabled=ui.minus.disabled=ui.plus.disabled=true;
    ui.reset.title=text('fit','适应窗口');
    ui.reset.querySelector('path').setAttribute('d',paths.fit);
    ui.reset.setAttribute('aria-label',ui.reset.title);
    ui.counter.textContent=(index+1)+' / '+state.items.length;
    ui.info.textContent='';
    ui.caption.textContent=item.caption||item.alt;
    ui.caption.hidden=!ui.caption.textContent;
    ui.caption.scrollTop=0;
    ui.caption.tabIndex=ui.caption.scrollHeight>ui.caption.clientHeight?0:-1;
    ui.prev.disabled=index===0;
    ui.next.disabled=index===state.items.length-1;
    ui.prev.parentElement.hidden=state.items.length===1;
    if(focused&&focused.disabled&&ui.d.contains(focused)){
      var fallback=focused===ui.next?ui.prev:focused===ui.prev?ui.next:ui.close;
      fallback.focus({preventScroll:true});
    }
    ui.original.href=item.src;
    ui.original.removeAttribute('aria-describedby');
    ui.status.hidden=true;
    ui.status.classList.remove('is-loading');
    // A fresh element keeps late load/error events bound to their own request.
    if(ui.img)ui.img.removeAttribute('src');
    var img=make('img','sl-iv-img is-loading');
    img.alt=item.alt;
    img.draggable=false;
    img.decoding='async';
    ui.img=img;
    ui.canvas.replaceChildren(img);
    function ready(){markImageReady(token);}
    img.addEventListener('load',ready,{once:true});
    img.addEventListener('error',ready,{once:true});
    img.addEventListener('animationend',function(){if(img===ui.img)clearEnterClasses();},{once:true});
    state.statusTimer=setTimeout(function(){
      if(ui.d.open&&token===state.token&&!state.ready){
        ui.status.classList.add('is-loading');
        ui.status.textContent=text('loading','正在加载…');
        ui.status.hidden=false;
      }
    },150);
    img.src=item.src;
  }
  function move(dir){
    var index=state.index+dir;
    if(!state.closing&&index>=0&&index<state.items.length)show(index,dir);
  }
  function open(img){
    var g=gallery(img);
    if(g.index<0)return false;
    init();
    if(ui.d.open)return false;
    clearCloseAnim();
    state.items=g.items;
    state.origin=img.closest('a')||img;
    // Compensate the document only. A stable root gutter clips the full-screen dialog.
    var html=document.documentElement,gutter=Math.max(0,window.innerWidth-html.clientWidth);
    if(gutter)html.style.setProperty('--sl-iv-gutter',gutter+'px');
    html.classList.add('sl-iv-open');
    ui.d.showModal();
    show(g.index,0);
    ui.close.focus({preventScroll:true});
    return true;
  }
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
