"""Exact-bg editorial color contrast and fullscreen source assertions."""
from pathlib import Path
import re, itertools
root=Path(__file__).resolve().parents[1]
# Reuse mathematical primitives and custom accent algorithm from the palette tests.
ns={'__file__':str(root/'tests/test-palette-contrast.py')}
exec((root/'tests/test-palette-contrast.py').read_text(encoding='utf-8').split('count=0')[0],ns)
rgb,mix,contrast,accent=(ns[k] for k in ('rgb','mix','contrast','accent'))
def soft(ink,surfaces,towards,limit):
    last=ink
    for step in range(1,int(limit*100+.5)+1):
        c=mix(ink,towards,step/100)
        if any(contrast(c,bg)<4.5 for bg in surfaces):break
        last=c
    return last
def pair(bg):
    dark=contrast('#ffffff',bg)>=contrast('#000000',bg)
    ink='#ffffff' if dark else '#000000';anchor='#000000' if dark else '#ffffff'
    chip=mix(bg,anchor,.12);hover=mix(bg,anchor,.24);muted=soft(ink,[bg,chip,hover],bg,.25)
    border=ink
    for i in range(1,76):
        c=mix(ink,bg,i/100)
        if contrast(c,bg)<3.05 or contrast(c,chip)<3.05:break
        border=c
    nav=mix(bg,'#101514' if dark else '#ffffff',.88)
    surfaces=[nav,mix(nav,'#000000',.20),mix(nav,'#ffffff',.20)]
    ni='#ffffff' if dark else '#101514';nm=soft(ni,surfaces,nav,.25)
    bi='#101514' if dark else '#ffffff';na=accent(bg,surfaces,bi,dark)
    return ink,muted,chip,hover,border,surfaces,ni,nm,na,bi
colors={'#ffffff','#000000','#777777','#757575','#767676','#26394a','#222222','#101010','#f0f4f0','#fefefe','#ff0000','#00ff00','#0000ff','#ffff00','#ff00ff','#00ffff'}
for r,g,b in itertools.product(range(0,256,51),repeat=3):colors.add(f'#{r:02x}{g:02x}{b:02x}')
checks=0
for bg in sorted(colors):
    ink,muted,chip,hover,border,surfaces,ni,nm,na,bi=pair(bg)
    for c in (ink,muted):
        for surface in (bg,chip,hover):
            assert contrast(c,surface)>=4.5,(bg,c,surface)
            checks+=1
    for surface in (bg,chip):
        assert contrast(border,surface)>=3.0,(bg,border,surface)
        checks+=1
    for c in (ni,nm,na):
        for surface in surfaces:
            assert contrast(c,surface)>=4.5,(bg,c,surface)
            checks+=1
    assert contrast(na,bi)>=4.5,(bg,na,bi)
    checks+=1
src=(root/'inc/hero-options.php').read_text(encoding='utf8')
css=(root/'assets/css/hero-options.css').read_text(encoding='utf8')
admin=(root/'inc/admin-settings.php').read_text(encoding='utf8')
render=(root/'inc/hero-styles.php').read_text(encoding='utf8')
assert "if ( '' === $editorial && ! $fullscreen ) return;" in src
assert "'editorial' !== snowlight_hero_get_style()" in src
assert "'cinematic' === snowlight_hero_get_style()" in src and 'snowlight_is_front_hero_wallpaper_synced()' in src
assert '/^#[0-9a-f]{6}$/iD' in src
assert "'snowlight_sanitize_editorial_background'===$spec['sanitize'] && ''!==trim($raw) && ''===$value" in admin
assert 'body.sl-wallpaper-hero-sync .site-hero.site-hero--cinematic.site-hero--synced-backdrop' in css
assert 'min-height: 100vh' in css and 'min-height: 100svh' in css and 'min-height: 100dvh' in css
assert 'href="#content"' in render and 'if ( $synced_backdrop )' in render
assert 'inc/hero-options.php' in (root/'tools/package-release.py').read_text(encoding='utf8')
assert 'assets/css/hero-options.css' in (root/'tools/package-release.py').read_text(encoding='utf8')
print(f'{checks} WCAG assertions passed on {len(colors)} exact editorial backgrounds; fullscreen scope/height and invalid-save guards verified.')
