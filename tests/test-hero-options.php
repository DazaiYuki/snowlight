<?php
/** Actual module smoke test: php tests/test-hero-options.php */
define('ABSPATH',__DIR__.'/');
$mods=array();$front=true;$paged=false;$synced=false;$style='editorial';
function __( $s, $d='') { return $s; }
function add_action(...$args) {}
function add_filter(...$args) {}
function get_theme_mod($k,$d=false){global $mods;return $mods[$k]??$d;}
function is_front_page(){global $front;return $front;}
function is_paged(){global $paged;return $paged;}
function snowlight_hero_get_style(){global $style;return $style;}
function snowlight_is_front_hero_wallpaper_synced(){global $synced;return $synced;}
function get_template_directory(){return dirname(__DIR__);}
require dirname(__DIR__).'/inc/palettes.php';
require dirname(__DIR__).'/inc/hero-options.php';
$n=0;function check($ok,$label){global $n;if(!$ok)throw new RuntimeException($label);++$n;}
check(''===snowlight_hero_editorial_background(),'empty default follows existing colors');
ob_start();snowlight_print_hero_options();$out=ob_get_clean();check($out==='','empty default emits no additional CSS');
check(''===snowlight_sanitize_editorial_background('#abc'),'short hex rejected');
check(''===snowlight_sanitize_editorial_background('red;}</style>'),'unsafe rejected');
check('#aabbcc'===snowlight_sanitize_editorial_background(' #AABBCC '),'valid HEX normalized');
foreach(array('#ffffff','#000000','#777777','#757575','#767676','#26394a','#101010','#f0f4f0','#ff0000','#00ff00','#0000ff','#ffff00','#ff00ff') as $bg){
 $t=snowlight_editorial_color_tokens($bg);
 check($t['--sl-editorial-bg']===$bg,'exact chosen bg');
 foreach(array('--sl-editorial-ink','--sl-editorial-soft') as $fg)foreach(array('--sl-editorial-bg','--sl-editorial-chip','--sl-editorial-hover') as $surface)check(snowlight_palette_contrast($t[$fg],$t[$surface])>=4.5,'AA editorial text');
 check(snowlight_palette_contrast($t['--sl-editorial-border'],$bg)>=3.0,'border contrast');
 check(snowlight_palette_contrast($t['--sl-editorial-nav-accent'],$t['--sl-editorial-nav-accent-ink'])>=4.5,'nav button AA');
}
$mods['snowlight_hero_editorial_background']='#ffffff';check('#ffffff'===snowlight_hero_editorial_background(),'editorial applies saved value');
$style='cinematic';check(''===snowlight_hero_editorial_background()&&!snowlight_hero_fullscreen_active(),'ordinary cinematic unchanged');
ob_start();snowlight_print_hero_options();$o=ob_get_clean();check($o==='','regular cinematic emits no optional CSS');
$synced=true;
$mods['snowlight_wallpaper_source']='follow_hero_compact';
check(snowlight_hero_sync_active()&&!snowlight_hero_fullscreen_active(),'compact shares stage but not full viewport');
$mods['snowlight_wallpaper_source']='follow_hero';
check(snowlight_hero_fullscreen_active(),'actual synced cover enables fullscreen');
ob_start();snowlight_print_hero_options();$o=ob_get_clean();check(strpos($o,'min-height: 100dvh')!==false,'fullscreen css emitted');
foreach(array('classic','editorial','slideshow') as $style){check(!snowlight_hero_fullscreen_active(),'other hero modes cannot enable fullscreen');}
$style='cinematic';$paged=true;check(!snowlight_hero_fullscreen_active(),'paged home not fullscreen');$paged=false;$front=false;check(!snowlight_hero_fullscreen_active(),'inner pages not fullscreen');
echo "$n actual PHP hero option assertions passed.\n";
