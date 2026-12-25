"""Verify palettes directly from PHP's canonical preset data; no dependencies."""
from pathlib import Path
import json, re, itertools, gettext
root=Path(__file__).resolve().parents[1]
source=(root/'inc/palettes.php').read_text(encoding='utf8')
data=json.loads(source.split("<<<'PALETTES_JSON'",1)[1].split('PALETTES_JSON',1)[0])
def rgb(hex):
    return [int(hex[i:i+2],16) for i in (1,3,5)]
def luminance(hex):
    x=[v/255 for v in rgb(hex)]
    return sum(n*(v/12.92 if v<=0.04045 else ((v+0.055)/1.055)**2.4) for n,v in zip((.2126,.7152,.0722),x))
def contrast(a,b):
    x,y=luminance(a),luminance(b)
    return (max(x,y)+.05)/(min(x,y)+.05)
def mix(a,b,w):
    # PHP round() half-up for these nonnegative channels.
    return '#'+''.join(f'{int(x*(1-w)+y*w+.5):02x}' for x,y in zip(rgb(a),rgb(b)))
def accent(custom,surfaces,button,dark):
    x=rgb(custom)
    gray='#'+f'{int((max(x)+min(x))/2+.5):02x}'*3
    base=mix(custom,gray,.30)
    target='#f5f7f5' if dark else '#151b18'
    for step in range(101):
        c=mix(base,target,step/100)
        if all(contrast(c,b)>=4.7 for b in [*surfaces,button]) and all(contrast(c,mix(b,c,.16 if dark else .12))>=4.7 for b in surfaces):
            return c
    return target
assert set(data)=={'snow','forest','sakura','dusk','apricot','mist'}
count=0
for name,variants in data.items():
    assert set(variants)=={'light','dark'}
    for mode,c in variants.items():
        assert len(c)==12 and all(re.fullmatch(r'#[0-9a-f]{6}',x) for x in c)
        dark=mode=='dark'
        surfaces=[*c[:3],*c[8:10]]
        button='#111916' if dark else '#ffffff'
        relevant=c[3:8]
        worst=min(contrast(text,bg) for text in relevant for bg in surfaces)
        button_ratio=contrast(c[6],button)
        print(f'{name:8s} {mode}: min text {worst:.2f}, filled button {button_ratio:.2f}')
        assert worst>=4.5,(name,mode,worst)
        assert button_ratio>=4.5,(name,mode,button_ratio)
        count+=len(relevant)*len(surfaces)+1
        if name!='snow':
            assert all(contrast(c[6],mix(b,c[6],.16 if dark else .12))>=4.5 for b in surfaces)
            count+=len(surfaces)
        for sample in ('#ffffff','#000000','#ffff00','#00ff00','#ff0000','#ff00ff','#0000ff','#808080','#7d8350','#3a3a3a'):
            safe=accent(sample,surfaces,button,dark)
            assert all(contrast(safe,bg)>=4.7 for bg in [*surfaces,button]),(name,mode,sample,safe)
            assert all(contrast(safe,mix(b,safe,.16 if dark else .12))>=4.7 for b in surfaces)
            strong=mix(safe,'#f5f7f5' if dark else '#151b18',.20)
            assert all(contrast(strong,bg)>=4.5 for bg in surfaces)
            count+=len(surfaces)*3+1
# Tests for default scope and bounded optional inputs.
assert "return array( 'preset' => $preset, 'custom' => $custom, 'active' => 'snow' !== $preset || '' !== $custom );" in source
assert "if ( ! $settings['active'] ) return;" in source
assert "preg_match( '/^#[0-9a-f]{6}$/iD'" in source
assert 'prefers-color-scheme:dark' in source and 'data-sl-scheme="light"' in source
assert 'palettes.css' in (root/'tools/package-release.py').read_text(encoding='utf8')
assert "inc/palettes.php" in (root/'tools/package-release.py').read_text(encoding='utf8')
for locale in ['en_US','ja','zh_HK','zh_TW']:
    with (root/'languages'/f'{locale}.mo').open('rb') as f:
        catalog=gettext.GNUTranslations(f)
    assert catalog.gettext('站点配色')!='站点配色'
print(f'{count} WCAG contrast assertions passed; six palette pairs and 120 custom accents tested.')
