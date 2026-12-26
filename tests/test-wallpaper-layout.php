<?php
/** php tests/test-wallpaper-layout.php — bounded pools and stale settings. */
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/inc/wallpaper-layout.php';
function get_theme_mod( $key, $default ) {
    global $mods;
    return $mods[ $key ] ?? $default;
}
function snowlight_gallery_source( $source ) { return $source; }
function snowlight_gallery_valid_id( $id, $scope ) {
    // 7 is a GIF, allowed only on a standalone hero. 8 is unavailable.
    return 8 === (int) $id || ( 7 === (int) $id && 'wallpaper' === $scope ) ? 0 : (int) $id;
}
function verify_layout( $ok, $message ) {
    if ( ! $ok ) { throw new RuntimeException( $message ); }
}
foreach ( array( 'cover', 'contain', 'tile' ) as $fit ) {
    verify_layout( snowlight_wallpaper_fit( $fit ) === $fit, $fit );
}
foreach ( array( '', null, array(), 'stretch', 'center', 'url(//invalid)' ) as $invalid ) {
    verify_layout( 'cover' === snowlight_wallpaper_fit( $invalid ), 'fit fallback' );
    verify_layout( 'fixed' === snowlight_wallpaper_motion( $invalid ), 'motion fallback' );
    verify_layout( 'random' === snowlight_gallery_playback( $invalid ), 'playback fallback' );
}
$mods = array(
    'snowlight_hero_source'        => 'gallery',
    'snowlight_hero_gallery_ids'   => '7,8,9,10',
    'snowlight_hero_gallery_index' => array(
        'csv'  => '7,8,9,10',
        'wide' => array( 7, 8, 9, 9, 32, '10px', array() ),
        'long' => array( 10 ),
    ),
);
$alone = snowlight_wallpaper_get_gallery_buckets( 'hero' );
verify_layout( array( 7, 9 ) === $alone['wide'], 'keep valid hero-only media' );
$both = snowlight_wallpaper_pick_gallery_media( 'hero', true );
verify_layout( array( 'id' => 9, 'mobile_id' => 10 ) === $both, 'safe shared media' );
verify_layout( null === snowlight_wallpaper_build_gallery_config( 'hero', 'cover', 'high', true ), 'one image per orientation needs no script' );
$mods['snowlight_hero_gallery_ids'] = '9';
verify_layout( null === snowlight_wallpaper_pick_gallery_media( 'hero', true ), 'stale index' );
echo "Wallpaper tests passed.\n";
