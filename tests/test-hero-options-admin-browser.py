"""Real Chromium test of hidden field native validation and editorial color controls."""
from pathlib import Path
import subprocess, json,re,html,uuid
root=Path(__file__).resolve().parents[1];qa=root.parent/'snowlight-editorial-bg-browser-qa-1225';qa.mkdir(exist_ok=True)
chrome=next(Path(x) for x in (r'C:\Program Files\Google\Chrome\Application\chrome.exe',r'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe') if Path(x).is_file())
js=(root/'assets/js/admin-settings.js').read_text(encoding='utf-8');runid=uuid.uuid4().hex[:8]
page='''<!doctype html><html><head><meta charset="utf-8"></head><body>
<form id="form">
<select id="sl-setting-snowlight_hero_style" name="style"><option value="classic">classic</option><option value="editorial" selected>editorial</option><option value="cinematic">cinematic</option><option value="slideshow">slideshow</option></select>
<div data-sl-setting="snowlight_hero_editorial_background"><div data-sl-editorial-color>
<input type="text" name="sl_settings[snowlight_hero_editorial_background]" value="#26394a" pattern="#[0-9A-Fa-f]{6}" data-sl-editorial-hex>
<input type="color" value="#26394a" data-sl-editorial-picker><button type="button" data-sl-editorial-clear>clear</button></div></div></form>
<pre id="result"></pre><script>'''+js+'''</script><script>
const form=document.getElementById('form'),mode=document.getElementById('sl-setting-snowlight_hero_style'),row=document.querySelector('[data-sl-setting="snowlight_hero_editorial_background"]'),hex=document.querySelector('[data-sl-editorial-hex]'),picker=document.querySelector('[data-sl-editorial-picker]'),clear=document.querySelector('[data-sl-editorial-clear]'),name=hex.name;
const result={initialVisible:!row.hidden&&!hex.disabled&&form.checkValidity()};
hex.value='bad color';hex.dispatchEvent(new Event('input',{bubbles:true}));
result.invalidBlocksEditorial=!form.checkValidity();
function change(v){mode.value=v;mode.dispatchEvent(new Event('change',{bubbles:true}));}
change('cinematic');result.hiddenDisabled=row.hidden&&hex.disabled&&picker.disabled&&clear.disabled;
result.validAfterSwitch=form.checkValidity()&&!new FormData(form).has(name);
change('editorial');result.reenabled=!row.hidden&&!hex.disabled&&!picker.disabled&&!clear.disabled&&!form.checkValidity();
clear.click();result.clearValid=hex.value===''&&form.checkValidity()&&new FormData(form).get(name)==='';
picker.value='#ffffff';picker.dispatchEvent(new Event('input',{bubbles:true}));result.pickerSync=hex.value==='#ffffff'&&form.checkValidity();
change('slideshow');result.otherModeValid=form.checkValidity()&&!new FormData(form).has(name);
document.querySelector('#result').textContent=JSON.stringify(result);
</script></body></html>'''
file=qa/(runid+'-admin-controls.html');file.write_text(page,encoding='utf-8')
cmd=[str(chrome),'--headless=new','--disable-gpu','--disable-background-networking','--disable-component-update','--no-first-run','--no-default-browser-check','--no-proxy-server','--host-resolver-rules=MAP * ~NOTFOUND','--user-data-dir='+str(qa/(runid+'-admin-profile')),'--dump-dom',file.as_uri()]
proc=subprocess.run(cmd,stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=40,creationflags=getattr(subprocess,'CREATE_NO_WINDOW',0))
m=re.search(r'<pre id="result">([^<]+)</pre>',proc.stdout.decode('utf-8',errors='replace'));assert m,proc.stderr[-1000:]
data=json.loads(html.unescape(m.group(1)));print(json.dumps(data));assert all(data.values()),data
print(f'{len(data)} real Chromium admin validation/switch/picker assertions passed.')
