"""Local Chromium layout test of production CSS and representative markup.
Run: python tests/test-hero-options-browser.py. No network or live WP access."""
from pathlib import Path
import subprocess, json, re, html, uuid
root=Path(__file__).resolve().parents[1]
qa=root.parent/'snowlight-editorial-bg-browser-qa-1225'
qa.mkdir(exist_ok=True)
chrome=next((Path(x) for x in (r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe') if Path(x).is_file()),None)
assert chrome
css_files=('assets/css/site.min.css','style.min.css','assets/reading.min.css','assets/css/home-nav.min.css','assets/css/hero-styles.min.css','assets/css/hero-options.css')
css='\n'.join((root/x).read_text(encoding='utf-8') for x in css_files)
runid=uuid.uuid4().hex[:8]
def run(label,width,height,synced=True,admin=False,long=False):
    body='home blog snowlight--has-hero snowlight--hero-style-cinematic'
    if synced:body+=' sl-has-wallpaper sl-wallpaper-hero-sync sl-wallpaper-subtle'
    if admin:body+=' admin-bar'
    hero='site-hero site-hero--cinematic'+(' site-hero--synced-backdrop' if synced else '')
    stage='<div class="sl-wallpaper-stage" aria-hidden="true"><div class="sl-wallpaper-stage__image" style="background:linear-gradient(120deg,#e7dfbd,#b2d4e9)"></div></div>' if synced else ''
    nextlink='<a class="sl-fullscreen-cover-next" href="#content"><span>向下阅读</span><svg width="16" height="16"><path d="M3 6l5 5 5-5"/></svg></a>' if synced else ''
    title='雪光社的全屏首页封面' if not long else '长标题与多行说明测试：全屏首页允许自然延伸，不裁切文字'
    sub='一段真实页面长度的副标题，用于校验底部留白以及移动设备可读性。' if not long else ('一段较长的多行文字，包括文字放大和横屏狭窄视口，保证全文与按钮不会被硬性高度裁切。'*6)
    admin_css='html{margin-top:32px!important;--wp-admin--admin-bar--height:32px}' if admin else ''
    page=f'''<!doctype html><html class="sl-enhanced" lang="zh-CN"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>{css}
{admin_css}
</style></head><body class="{body}">{stage}
<header class="site-header site-header--reference-home"><div class="site-container site-header__inner"><div class="site-brand"><a class="site-title" href="#">SnowLight</a></div><nav class="site-nav"><a href="#content">阅读</a></nav></div></header>
<section class="{hero}"><div class="sl-hero-cinematic__scrim"></div><div class="site-container sl-hero-cinematic__inner"><div class="sl-hero-cinematic__copy"><h2 class="sl-hero__title">{title}</h2><p class="sl-hero__subtitle">{sub}</p><div class="sl-hero__actions"><a class="sl-hero__cta" href="#content">阅读更多</a></div></div>{nextlink}</div></section>
<main id="content" class="site-main" tabindex="-1"><article><h2>后续文章</h2><p>正文内容</p></article></main><footer class="site-footer">Footer</footer>
<script>
const rect=(q)=>{{const x=document.querySelector(q);if(!x)return null;const r=x.getBoundingClientRect();return {{top:r.top,bottom:r.bottom,left:r.left,right:r.right,width:r.width,height:r.height}}}};
const h=document.querySelector('section.site-hero');
const result={{viewport:[innerWidth,innerHeight],hero:rect('section.site-hero'),main:rect('#content'),header:rect('.site-header'),title:rect('.sl-hero__title'),cta:rect('.sl-hero__cta'),next:rect('.sl-fullscreen-cover-next'),minHeight:getComputedStyle(h).minHeight,background:getComputedStyle(h).backgroundImage,stage:document.querySelectorAll('.sl-wallpaper-stage').length}};
document.body.insertAdjacentHTML('beforeend','<pre id="result"></pre>');document.querySelector('#result').textContent=JSON.stringify(result);
</script></body></html>'''
    file=qa/(runid+'-'+label+'.html');file.write_text(page,encoding='utf-8')
    log=qa/(runid+'-'+label+'.log')
    cmd=[str(chrome),'--headless=new','--disable-gpu','--disable-background-networking','--disable-component-update','--no-first-run','--no-default-browser-check','--no-proxy-server','--host-resolver-rules=MAP * ~NOTFOUND','--hide-scrollbars',f'--window-size={width},{height}','--user-data-dir='+str(qa/(runid+'-'+label+'-profile')),'--dump-dom',file.as_uri()]
    res=subprocess.run(cmd,stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=45,creationflags=getattr(subprocess,'CREATE_NO_WINDOW',0))
    log.write_bytes(res.stderr)
    match=re.search(r'<pre id="result">([^<]+)</pre>',res.stdout.decode('utf-8',errors='replace'))
    assert match,(label,res.returncode,log)
    data=json.loads(html.unescape(match.group(1)));(qa/(runid+'-'+label+'.json')).write_text(json.dumps(data,indent=2))
    vh=data['viewport'][1];h=data['hero'];main=data['main'];target=vh-(32 if admin else 0)
    assert h['height']>0 and main['top']>=h['bottom']-1,(label,data)
    if synced:
        assert h['height']>=target-1,(label,'not full viewport',data)
        assert float(data['minHeight'].replace('px',''))>=target-1,(label,'min-height',data)
        assert data['stage']==1 and data['background']=='none',(label,'single synchronized stage',data)
        assert data['next'] and data['next']['height']>=44,(label,'scroll hint',data)
        assert all(x['top']>=h['top']-1 and x['bottom']<=h['bottom']+1 for x in (data['title'],data['cta'],data['next'])),(label,'content clipped',data)
    else:
        assert h['height']<vh-20 and data['stage']==0 and not data['next'],(label,'ordinary mode changed',data)
    print(f"PASS {label}: actual viewport {data['viewport'][0]}x{vh}, hero {h['height']:.0f}, main top {main['top']:.0f}, CTA within cover; min-height {data['minHeight']}")
for case in [('desktop',1440,1000,True,False,False),('desktop-ordinary',1440,1000,False,False,False),('portrait',390,844,True,False,False),('landscape',844,390,True,False,False),('landscape-long',844,390,True,False,True),('admin-bar',1440,1000,True,True,False)]:
    run(*case)
print('6 real Chromium layout scenarios passed; source CSS and representative markup, isolated local file fixture.')
