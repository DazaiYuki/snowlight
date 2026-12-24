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
    if(src){var img=document.createElement('img');img.src=src;img.alt='';preview.append(img);}
    else { var span=document.createElement('span');span.textContent=i18n.empty||'No image selected';preview.append(span); }
  }
  var rc=document.querySelector('[name=sl_confirm_reset]'),rb=document.querySelector('[name=sl_reset]');if(rc&&rb){rb.disabled=!rc.checked;rc.addEventListener('change',function(){rb.disabled=!rc.checked;});}
  var hero=document.getElementById('sl-setting-snowlight_hero_style'),carousel=document.getElementById('sl-admin-carousel'); if(hero&&carousel)hero.addEventListener('change',function(){if(hero.value==='slideshow')carousel.open=true;});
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
})();
