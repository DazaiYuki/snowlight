<?php
/** Verify the same gallery rules used for disclosure and save validation. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'SNOWLIGHT_HERO_SLIDES_MIN', 2 );
define( 'SNOWLIGHT_HERO_SLIDES_MAX', 5 );
function add_action( ...$args ) {}
function get_option( $key ) { return 'show_on_front' === $key ? 'posts' : true; }
function wp_get_attachment_metadata( $id ) {
    return array( 'width' => (int) $id === 3 ? 89 : 90, 'height' => 100 );
}
require dirname( __DIR__ ) . '/inc/gallery.php';
require dirname( __DIR__ ) . '/inc/admin-settings.php';
$rules = snowlight_admin_field_rules( 'home' );
foreach ( array( 'hero', 'wallpaper' ) as $scope ) {
    $base = 'snowlight_' . $scope . '_';
    $state = array(
        'snowlight_hero_style' => 'cinematic',
        $base . 'source'       => 'gallery',
    );
    foreach ( array(
        array( '', false ), array( '1', false ), array( '1,1', false ),
        array( '1,3', false ), array( '3,1', false ), array( '1,2', true ),
        array( '3,1,2', true ), array( array(), false ), array( '1,2x', false ),
    ) as list( $csv, $expected ) ) {
        $state[ $base . 'gallery_ids' ] = $csv;
        if ( $expected !== snowlight_admin_field_active( $base . 'playback', $rules, $state ) ) {
            throw new RuntimeException( $scope . ' playback mismatch for ' . json_encode( $csv ) );
        }
    }
    $state[ $base . 'gallery_ids' ] = '1,2';
    $state[ $base . 'source' ] = 'hero' === $scope ? 'media' : 'follow_hero_compact';
    if ( snowlight_admin_field_active( $base . 'playback', $rules, $state ) ) {
        throw new RuntimeException( 'A hidden pool cannot set the playback mode.' );
    }
}
echo "Gallery settings passed.\n";
