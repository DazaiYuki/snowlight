/* Only loaded on Appearance > Snowlight. Native WP media frame. */
(function () {
  'use strict';
  var i18n=window.snowlightAdminI18n||{};
  // On narrow screens the tab strip scrolls horizontally; keep the active tab visible.
  var current=document.querySelector('.sl-admin-nav a[aria-current="page"]');
  if(current){var nav=current.parentNode;if(nav&&nav.scrollWidth>nav.clientWidth){var cr=current.getBoundingClientRect(),nr=nav.getBoundingClientRect();nav.scrollLeft=Math.max(0,nav.scrollLeft+(cr.left-nr.left)-(nav.clientWidth-cr.width)/2);}}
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
  }
  var rc=document.querySelector('[name=sl_confirm_reset]'),rb=document.querySelector('[name=sl_reset]');if(rc&&rb){rb.disabled=!rc.checked;rc.addEventListener('change',function(){rb.disabled=!rc.checked;});}
  var hero=document.getElementById('sl-setting-snowlight_hero_style'),carousel=document.getElementById('sl-admin-carousel'),heroSyncNote=document.querySelector('[data-sl-hero-sync-note]');
  function syncHeroNote(){
    if(!hero||!heroSyncNote||heroSyncNote.getAttribute('data-wallpaper-follow')!=='1')return;
    var style=hero.value;
    var isActive=style==='cinematic';
    var msg=isActive?heroSyncNote.getAttribute('data-msg-active'):(style==='slideshow'?heroSyncNote.getAttribute('data-msg-slideshow'):heroSyncNote.getAttribute('data-msg-other'));
    var textEl=heroSyncNote.querySelector('[data-sl-sync-text]');if(textEl&&msg)textEl.textContent=msg;
    heroSyncNote.classList.toggle('sl-admin-sync-note--warn',!isActive);
    heroSyncNote.setAttribute('role',isActive?'status':'alert');
  }
  if(hero){hero.addEventListener('change',function(){if(carousel&&hero.value==='slideshow')carousel.open=true;syncHeroNote();});syncHeroNote();}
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
    function show(items){input.value=items.map(function(a){return a.id;}).join(','); count.textContent=(i18n.galleryCount||'%d selected').replace('%d',items.length); preview.replaceChildren();items.slice(0,8).forEach(function(a){var url=a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url;if(url){var img=document.createElement('img');img.alt='';img.src=url;preview.append(img);}});}
    if(choose)choose.addEventListener('click',function(){
      if(!window.wp||!wp.media)return;
      if(!frame){frame=wp.media({title:i18n.galleryChoose||'Choose images',button:{text:i18n.select||'Use images'},library:{type:'image'},multiple:true});
        frame.on('open',function(){var selection=frame.state().get('selection');selection.reset();input.value.split(',').filter(Boolean).forEach(function(id){var a=wp.media.attachment(Number(id));a.fetch();selection.add(a);});});
        frame.on('select',function(){var items=frame.state().get('selection').toJSON();if(items.length>60){count.textContent=i18n.galleryLimit||'Choose up to 60 images';return;}show(items);});
      } frame.open();
    });
    if(clear)clear.addEventListener('click',function(){show([]);});
  });
  var wpSyncNote=document.querySelector('[data-sl-wallpaper-sync-note]');
  document.querySelectorAll('select[id$="_source"]').forEach(function(select){
    if(select.id==='sl-setting-snowlight_registered_avatar_source')return;
    var base=select.id.slice('sl-setting-'.length,-'_source'.length);
    var fieldNames=['gallery_ids','external_url','external_mobile_url'];
    function sync(){
      fieldNames.forEach(function(suffix){var field=document.querySelector('[data-sl-setting="'+base+'_'+suffix+'"]');if(field)field.hidden= suffix==='gallery_ids' ? select.value!=='gallery' : select.value!=='external';});
      var media=document.querySelector('[data-sl-setting="'+base+(base==='snowlight_wallpaper'?'_id':'_image')+'"]');if(media)media.hidden=select.value!=='media';
      if(base==='snowlight_wallpaper'&&wpSyncNote){
        var following=select.value==='follow_hero';
        wpSyncNote.hidden=!following;
        if(following){
          var heroStyle=wpSyncNote.getAttribute('data-hero-style')||'classic';
          var isActive=heroStyle==='cinematic';
          var msg=isActive?wpSyncNote.getAttribute('data-msg-active'):(heroStyle==='slideshow'?wpSyncNote.getAttribute('data-msg-slideshow'):wpSyncNote.getAttribute('data-msg-other'));
          var textEl=wpSyncNote.querySelector('[data-sl-sync-text]');if(textEl&&msg)textEl.textContent=msg;
          wpSyncNote.classList.toggle('sl-admin-sync-note--warn',!isActive);
          wpSyncNote.setAttribute('role',isActive?'status':'alert');
        }
      }
    }
    select.addEventListener('change',sync);sync();
  });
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
  var cdnMode=document.getElementById('sl-setting-snowlight_cdn_mode');
  var cdnCustomRow=document.querySelector('[data-sl-setting="snowlight_cdn_custom_base"]');
  function syncCdnFields(){
    if(cdnCustomRow&&cdnMode)cdnCustomRow.hidden=cdnMode.value!=='custom';
  }
  if(cdnMode&&cdnCustomRow){cdnMode.addEventListener('change',syncCdnFields);syncCdnFields();}
})();
