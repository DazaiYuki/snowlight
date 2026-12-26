/* Only loaded on Appearance > Snowlight. Native WP media frame. */
(function () {
  'use strict';
  var i18n=window.snowlightAdminI18n||{};
  // On narrow screens the tab strip scrolls horizontally; keep the active tab visible.
  var current=document.querySelector('.sl-admin-nav a[aria-current="page"]');
  if(current){
    var nav=current.parentNode;
    function revealTab(){
      if(!nav||nav.scrollWidth<=nav.clientWidth)return;
      var cr=current.getBoundingClientRect(),nr=nav.getBoundingClientRect();
      if(cr.left<nr.left||cr.right>nr.right)nav.scrollLeft+=cr.left-nr.left-(nav.clientWidth-cr.width)/2;
    }
    revealTab();
    if(window.ResizeObserver)new ResizeObserver(revealTab).observe(nav);
    else window.addEventListener('resize',revealTab);
  }
  document.querySelectorAll('[data-sl-ai-reset]').forEach(function(button){
    button.addEventListener('click',function(){
      var field=document.getElementById(button.getAttribute('data-sl-ai-reset'));
      if(field){field.value=button.getAttribute('data-sl-ai-default')||'';field.focus();field.dispatchEvent(new Event('input',{bubbles:true}));}
    });
  });
  function update(box,id,src){
    var error=box.querySelector('[data-sl-media-error]');if(error){error.hidden=true;error.textContent='';}
    box.querySelector('input').value=String(id||0);
    var preview=box.querySelector('[data-sl-preview]'); preview.replaceChildren();
    if(!src && !id)src=box.getAttribute('data-sl-fallback')||'';
    if(src){var img=document.createElement('img');img.src=src;img.alt='';preview.append(img);}
    else { var span=document.createElement('span');span.textContent=i18n.empty||'No image selected';preview.append(span); }
    syncFields();
  }
  var rc=document.querySelector('[name=sl_confirm_reset]'),rb=document.querySelector('[name=sl_reset]');if(rc&&rb){rb.disabled=!rc.checked;rc.addEventListener('change',function(){rb.disabled=!rc.checked;});}
  var hero=document.getElementById('sl-setting-snowlight_hero_style'),carousel=document.getElementById('sl-admin-carousel'),heroSyncNote=document.querySelector('[data-sl-wallpaper-sync-note]');
  function syncHeroNote(){
    if(!hero||!heroSyncNote)return;
    heroSyncNote.hidden=!['follow_hero','follow_hero_compact'].includes(setting('snowlight_wallpaper_source'));
    if(heroSyncNote.hidden)return;
    var style=hero.value;
    var isActive=style==='cinematic';
    var msg=isActive?heroSyncNote.getAttribute('data-msg-active'):(style==='slideshow'?heroSyncNote.getAttribute('data-msg-slideshow'):heroSyncNote.getAttribute('data-msg-other'));
    var textEl=heroSyncNote.querySelector('[data-sl-sync-text]');if(textEl&&msg)textEl.textContent=msg;
    heroSyncNote.classList.toggle('sl-admin-sync-note--warn',!isActive);
    heroSyncNote.setAttribute('role',isActive?'status':'alert');
  }
  var heroShowText=document.getElementById('sl-setting-snowlight_hero_show_text');
  var slideNote=document.querySelector('[data-sl-home-slideshow-copy-note]');
  var articleNote=document.querySelector('[data-sl-auto-copy-note]');
  var modeGroup=document.querySelector('[data-sl-home-group="mode"]');
  var avatarInfo=document.querySelector('[data-sl-avatar-info]');
  var fitPreview=document.querySelector('[data-sl-fit]');
  var rules=i18n.rules||{};
  var rows={};
  document.querySelectorAll('[data-sl-setting]').forEach(function(row){
    rows[row.dataset.slSetting]=row;
  });
  function setting(key){
    var input=document.getElementById('sl-setting-'+key);
    if(!input)return null;
    return input.type==='checkbox'?(input.checked?'1':'0'):input.value.trim();
  }
  function active(key){
    if(!rules[key])return true;
    return rules[key].some(function(branch){
      return Object.keys(branch).every(function(parent){
        var allowed=branch[parent],value=setting(parent);
        if(value===null)return false;
        if(allowed==='multiple'){
          var gallery=rows[parent]&&rows[parent].querySelector('[data-sl-gallery]');
          return /^[1-9][0-9]*(?:,[1-9][0-9]*)+$/.test(value)&&new Set(value.split(',')).size>1&&
            (!gallery||gallery.dataset.slSplitPair!==value);
        }
        return allowed==='*' ? value!==''&&value!=='0' : [].concat(allowed).indexOf(value)!==-1;
      });
    });
  }
  function disclose(block,visible,trigger){
    if(!block)return;
    if(!visible&&block.contains(document.activeElement)&&trigger&&trigger.focus&&!block.contains(trigger))trigger.focus();
    var entering=trigger && visible && block.hidden;
    block.hidden=!visible;
    if(entering && block.animate && window.matchMedia('(prefers-reduced-motion: no-preference)').matches){
      block.animate([{opacity:0.55,transform:'translateY(-3px)'},{opacity:1,transform:'none'}],
        {duration:150,easing:'cubic-bezier(.22,1,.36,1)'});
    }
    block.querySelectorAll('input,select,textarea,button').forEach(function(control){
      if(!visible&&!control.disabled){control.disabled=true;control.dataset.slInactive='1';}
      else if(visible&&control.dataset.slInactive){control.disabled=false;delete control.dataset.slInactive;}
    });
  }
  function syncFields(event){
    var trigger=event&&event.target;
    Object.keys(rules).forEach(function(key){
      disclose(rows[key],active(key),trigger);
    });
    if(fitPreview)fitPreview.setAttribute('data-sl-fit',setting('snowlight_wallpaper_fit')||'cover');
    if(modeGroup)modeGroup.hidden=!active('snowlight_hero_display');
    if(avatarInfo)avatarInfo.hidden=setting('snowlight_registered_avatar_source')==='gravatar';
    if(hero){
      var slides=hero.value==='slideshow';
      if(carousel){
        carousel.hidden=!slides;
        if(slides&&trigger===hero)carousel.open=true;
      }
      document.querySelectorAll('[data-sl-slide-slot]').forEach(function(item){
        item.hidden=!slides||Number(item.dataset.slSlideSlot)>Number(setting('snowlight_hero_slide_count'));
      });
      if(slideNote)slideNote.hidden=!slides||!heroShowText.checked;
      if(articleNote)articleNote.hidden=!active('snowlight_hero_display')||setting('snowlight_hero_display')!=='auto'||hero.value==='classic';
      syncHeroNote();
    }
    syncLogo();
    ['snowlight_ga4_id','snowlight_cdn_custom_base'].forEach(function(key){
      var input=document.getElementById('sl-setting-'+key);
      if(input)input.required=!input.disabled;
    });
  }
  document.querySelectorAll('[data-sl-media]').forEach(function(box){
    var choose=box.querySelector('[data-sl-choose]'),remove=box.querySelector('[data-sl-remove]'),frame;
    if(choose)choose.addEventListener('click',function(){
      if(!window.wp||!wp.media)return;
      if(!frame){frame=wp.media({title:i18n.choose||'Choose image',button:{text:i18n.select||'Use image'},library:{type:'image'},multiple:false});
        frame.on('select',function(){var item=frame.state().get('selection').first();if(!item)return;var a=item.toJSON();var min=Number(box.getAttribute('data-sl-square'));if(min&&(!a.width||Number(a.width)<min||Number(a.width)!==Number(a.height))){var err=box.querySelector('[data-sl-media-error]');if(err){err.hidden=false;err.textContent=i18n.iconInvalid||'Choose a square image at least 512 × 512.';}return;}if(a.id&&a.url)update(box,a.id,a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);});
      }frame.open();
    });
    if(remove)remove.addEventListener('click',function(){update(box,0,'');});
  });
  document.querySelectorAll('[data-sl-gallery]').forEach(function(box){
    var input=box.querySelector('input'),preview=box.querySelector('[data-sl-gallery-preview]'),count=box.querySelector('[data-sl-gallery-count]'),choose=box.querySelector('[data-sl-gallery-choose]'),clear=box.querySelector('[data-sl-gallery-clear]'),frame;
    function portrait(item){return item.width>0&&item.height>0&&item.width/item.height<0.9;}
    function show(items){
      input.value=items.map(function(a){return a.id;}).join(',');
      var split=items.length===2&&portrait(items[0])!==portrait(items[1]);
      box.dataset.slSplitPair=split?input.value:'';
      box.querySelector('[data-sl-split-note]').hidden=!split;
      syncFields();
      count.textContent=(i18n.galleryCount||'%d selected').replace('%d',items.length); preview.replaceChildren();items.slice(0,8).forEach(function(a){var url=a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url;if(url){var img=document.createElement('img');img.alt='';img.src=url;preview.append(img);}});}
    if(choose)choose.addEventListener('click',function(){
      if(!window.wp||!wp.media)return;
      if(!frame){frame=wp.media({title:i18n.galleryChoose||'Choose images',button:{text:i18n.select||'Use images'},library:{type:'image'},multiple:true});
        frame.on('open',function(){var selection=frame.state().get('selection');selection.reset();input.value.split(',').filter(Boolean).forEach(function(id){var a=wp.media.attachment(Number(id));a.fetch();selection.add(a);});});
        frame.on('select',function(){var items=frame.state().get('selection').toJSON();if(items.length>60){count.textContent=i18n.galleryLimit||'Choose up to 60 images';return;}show(items);});
      } frame.open();
    });
    if(clear)clear.addEventListener('click',function(){show([]);});
  });
  var logo=document.querySelector('[data-sl-setting="custom_logo"]');
  function syncLogo(){
    if(!logo)return;
    var fallback=logo.querySelector('.sl-logo-choice'),hasImage=setting('custom_logo')!=='0';
    logo.querySelector('[data-sl-remove]').hidden=!hasImage;
    if(hasImage)return;
    var preview=logo.querySelector('[data-sl-preview]'),site=document.querySelector('[data-sl-setting="site_icon"]');
    var icon=site?site.querySelector('[data-sl-preview] img')?.src:fallback.dataset.icon;
    preview.replaceChildren();
    if(icon&&setting('snowlight_use_site_icon_as_logo')==='1'){
      var image=document.createElement('img');image.src=icon;image.alt='';preview.appendChild(image);
    }else{
      var text=document.createElement('span');text.textContent=fallback.dataset.name;preview.appendChild(text);
    }
  }
  if(Object.keys(rules).length){
    document.addEventListener('change',syncFields);
    document.addEventListener('input',function(event){
      if(event.target.matches('[id^="sl-setting-"][type="text"],[id^="sl-setting-"][type="url"]'))syncFields(event);
    });
    window.addEventListener('pageshow',syncFields);
    syncFields();
  }
  var provider=document.getElementById('sl-ai-provider');
  if(provider){
    var endpoint=document.getElementById('sl-ai-endpoint');
    var custom=endpoint.value;
    function syncProvider(){
      var url=provider.options[provider.selectedIndex].dataset.url;
      if(!endpoint.readOnly)custom=endpoint.value;
      endpoint.value=url||custom;
      endpoint.readOnly=!!url;
    }
    provider.disabled=false;
    provider.addEventListener('change',syncProvider);
    syncProvider();
    var test=document.getElementById('sl-ai-test-btn');
    var remove=document.getElementById('sl-ai-delete-btn');
    var result=document.querySelector('.sl-ai-result');
    test.closest('.sl-ai-actions').hidden=false;
    test.addEventListener('click',async function(){
      if(test.disabled)return;
      test.disabled=true;
      result.dataset.state='busy';
      result.textContent=test.dataset.busy;
      try{
        var body=new FormData();
        body.set('action','snowlight_ai_test');
        body.set('_wpnonce',test.dataset.nonce);
        var response=await fetch(test.form.getAttribute('action'),{method:'POST',credentials:'same-origin',body:body});
        if(!response.ok)throw Error();
        var data=await response.json();
        if(typeof data.message!=='string'||typeof data.ok!=='boolean')throw Error();
        result.dataset.state=data.ok?'success':'error';
        result.textContent=data.message;
      }catch(err){
        result.dataset.state='error';
        result.textContent=test.dataset.error;
      }finally{test.disabled=false;}
    });
    if(remove)remove.addEventListener('click',function(){
      if(!window.confirm(remove.dataset.confirm))return;
      var form=document.createElement('form');
      form.method='post';
      form.action=remove.form.getAttribute('action');
      var fields={action:'snowlight_ai_delete',_wpnonce:remove.dataset.nonce,confirm:'1'};
      Object.keys(fields).forEach(function(name){
        var input=document.createElement('input');
        input.type='hidden';input.name=name;input.value=fields[name];form.appendChild(input);
      });
      document.body.appendChild(form);
      form.submit();
    });
  }
  var updates=document.getElementById('sl-github-updates');
  var check=document.querySelector('button[name="snowlight_updates_action"][value="check"]');
  if(updates&&check){
    function syncUpdate(){check.closest('form').hidden=check.disabled||!updates.checked;}
    updates.addEventListener('change',syncUpdate);
    syncUpdate();
  }
  // Site palette preview and native color picker; the text field remains usable without JS.
  var palette=document.getElementById('sl-setting-snowlight_palette');
  var accent=document.querySelector('[data-sl-palette-accent]');
  var hex=accent&&accent.querySelector('[data-sl-palette-hex]');
  var picker=accent&&accent.querySelector('[data-sl-palette-picker]');
  var clear=accent&&accent.querySelector('[data-sl-palette-clear]');
  function palettePreview(){
    if(!palette)return;
    var option=palette.options[palette.selectedIndex];
    if(!option)return;
    document.querySelectorAll('[data-sl-palette-swatch]').forEach(function(swatch){
      var mode=swatch.getAttribute('data-sl-palette-swatch');
      var bg=option.getAttribute('data-sl-'+mode+'-bg'),ink=option.getAttribute('data-sl-'+mode+'-text'),color=option.getAttribute('data-sl-'+mode+'-accent');
      if(!bg||!ink||!color)return;
      swatch.style.backgroundColor=bg;swatch.style.color=ink;swatch.style.borderColor=color;
      var dot=swatch.querySelector('[data-sl-palette-dot]');if(dot)dot.style.backgroundColor=color;
    });
    if(picker&&hex&&!hex.value.trim())picker.value=option.getAttribute('data-sl-light-accent')||'#2d6c96';
  }
  if(palette){palette.addEventListener('change',palettePreview);palettePreview();}
  if(picker&&hex){
    picker.addEventListener('input',function(){hex.value=picker.value;hex.dispatchEvent(new Event('input',{bubbles:true}));});
    hex.addEventListener('input',function(){if(/^#[0-9a-f]{6}$/i.test(hex.value))picker.value=hex.value;else if(!hex.value.trim())palettePreview();});
  }
  if(clear&&hex)clear.addEventListener('click',function(){hex.value='';palettePreview();hex.focus();});
  var editorialRow=document.querySelector('[data-sl-setting="snowlight_hero_editorial_background"]');
  var editorial=editorialRow&&editorialRow.querySelector('[data-sl-editorial-color]');
  var editorialHex=editorial&&editorial.querySelector('[data-sl-editorial-hex]');
  var editorialPicker=editorial&&editorial.querySelector('[data-sl-editorial-picker]');
  var editorialClear=editorial&&editorial.querySelector('[data-sl-editorial-clear]');
  function syncEditorial(){
    if(!editorialRow||!hero)return;
    var active=hero.value==='editorial';
    editorialRow.hidden=!active;
    [editorialHex,editorialPicker,editorialClear].forEach(function(control){if(control)control.disabled=!active;});
  }
  if(hero&&editorialRow){hero.addEventListener('change',syncEditorial);syncEditorial();}
  if(editorialPicker&&editorialHex){
    editorialPicker.addEventListener('input',function(){editorialHex.value=editorialPicker.value;});
    editorialHex.addEventListener('input',function(){if(/^#[0-9a-f]{6}$/i.test(editorialHex.value))editorialPicker.value=editorialHex.value;else if(!editorialHex.value.trim())editorialPicker.value='#26394a';});
  }
  if(editorialClear&&editorialHex)editorialClear.addEventListener('click',function(){editorialHex.value='';if(editorialPicker)editorialPicker.value='#26394a';editorialHex.focus();});
})();
