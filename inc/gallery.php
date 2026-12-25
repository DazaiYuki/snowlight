<?php
/** Media Library galleries and optional browser-loaded HTTPS image sources. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_gallery_source( $value ) {
    return in_array( $value, array( 'media', 'gallery', 'external' ), true ) ? $value : 'media';
}
function snowlight_gallery_external_url( $value ) {
    if ( ! is_string( $value ) ) return '';
    $value = trim( $value );
    if ( '' === $value || strlen( $value ) > 2048 || preg_match( '~[\x00-\x20\x7f<>"\x27\\\\{},;]|%(?:0[0-9a-f]|1[0-9a-f]|20|22|25|27|2c|3[bce]|5[cbd]|7[bd])~i', $value ) ) return '';
    $parts = wp_parse_url( $value );
    if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] ) || ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] ) ) return '';
    $host = strtolower( $parts['host'] );
    if ( ! preg_match( '~^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$~D', $host ) || preg_match( '~\.(?:localhost|local|internal|test|invalid|home|lan)$~D', $host ) || preg_match( '~\.svgz?$~i', $parts['path'] ?? '' ) ) return '';
    return esc_url_raw( $value, array( 'https' ) ) === $value ? $value : '';
}
function snowlight_gallery_valid_id( $id ) {
    $id = snowlight_hero_sanitize_attachment_id( $id );
    if ( ! $id || ! snowlight_wallpaper_validate_local_url( wp_get_attachment_url( $id ) ) ) return 0;
    return $id;
}
function snowlight_gallery_csv( $raw ) {
    if ( ! is_string( $raw ) || strlen( $raw ) > 1000 ) return null;
    if ( '' === trim( $raw ) ) return '';
    if ( ! preg_match( '/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D', $raw ) ) return null;
    $ids = array_unique( explode( ',', $raw ) );
    if ( count( $ids ) > 60 ) return null;
    foreach ( $ids as $id ) { if ( (string) (int) $id !== $id || ! snowlight_gallery_valid_id( $id ) || ! current_user_can( 'read_post', (int) $id ) ) return null; }
    return implode( ',', $ids );
}
function snowlight_gallery_reindex( $scope ) {
    if ( ! in_array( $scope, array( 'hero', 'wallpaper' ), true ) ) return;
    $csv = get_theme_mod( "snowlight_{$scope}_gallery_ids", '' );
    $index = array( 'csv' => $csv, 'wide' => array(), 'long' => array() );
    foreach ( explode( ',', (string) $csv ) as $id ) {
        $id = snowlight_gallery_valid_id( $id );
        if ( ! $id ) continue;
        $m = wp_get_attachment_metadata( $id );
        if ( ! empty( $m['width'] ) && ! empty( $m['height'] ) ) {
            $index[ (float) $m['width'] / (float) $m['height'] >= .9 ? 'wide' : 'long' ][] = $id;
        }
    }
    set_theme_mod( "snowlight_{$scope}_gallery_index", $index );
}
function snowlight_gallery_pick( $scope, $orientation ) {
    if ( ! in_array( $scope, array( 'hero', 'wallpaper' ), true ) || ! in_array( $orientation, array( 'wide', 'long' ), true ) || 'gallery' !== get_theme_mod( "snowlight_{$scope}_source", 'media' ) ) return 0;
    $index = get_theme_mod( "snowlight_{$scope}_gallery_index", array() );
    if ( ! is_array( $index ) || ( $index['csv'] ?? null ) !== get_theme_mod( "snowlight_{$scope}_gallery_ids", '' ) ) return 0;
    foreach ( array( $orientation, 'wide' === $orientation ? 'long' : 'wide' ) as $key ) {
        $ids = isset( $index[$key] ) && is_array( $index[$key] ) ? array_slice( $index[$key], 0, 60 ) : array();
        shuffle( $ids );
        foreach ( array_slice( $ids, 0, 6 ) as $id ) { if ( $valid = snowlight_gallery_valid_id( $id ) ) return $valid; }
    }
    return 0;
}
function snowlight_gallery_media( $scope ) {
    $source = get_theme_mod( "snowlight_{$scope}_source", 'media' );
    if ( 'external' === $source ) {
        $desktop = snowlight_gallery_external_url( get_theme_mod( "snowlight_{$scope}_external_url", '' ) );
        $mobile = snowlight_gallery_external_url( get_theme_mod( "snowlight_{$scope}_external_mobile_url", '' ) );
        if ( $desktop || $mobile ) return array( 'desktop' => $desktop ?: $mobile, 'mobile' => $mobile ?: $desktop, 'id' => 0, 'mobile_id' => 0 );
    } elseif ( 'gallery' === $source ) {
        static $picks = array();
        if ( isset( $picks[$scope] ) ) return $picks[$scope];
        $id = snowlight_gallery_pick( $scope, 'wide' );
        $mobile = snowlight_gallery_pick( $scope, 'long' ) ?: $id;
        if ( $id ) return $picks[$scope] = array( 'id' => $id, 'mobile_id' => $mobile );
    }
    return null;
}
function snowlight_gallery_image( $media, $fallback_id, $size, $icon, $attrs ) {
    if ( ! is_array( $media ) ) return wp_get_attachment_image( $fallback_id, $size, $icon, $attrs );
    $srcset = ''; $img = '';
    if ( ! empty( $media['id'] ) ) {
        $img = wp_get_attachment_image( $media['id'], $size, false, $attrs );
        if ( ! empty( $media['mobile_id'] ) && $media['mobile_id'] !== $media['id'] ) {
            $srcset = wp_get_attachment_image_srcset( $media['mobile_id'], $size ) ?: wp_get_attachment_image_url( $media['mobile_id'], 'medium_large' );
        }
    } elseif ( ! empty( $media['desktop'] ) ) {
        $img = '<img src="' . esc_url( $media['desktop'], array('https') ) . '" referrerpolicy="no-referrer"';
        foreach ( array( 'class','alt','loading','fetchpriority','decoding' ) as $attr ) {
            if ( isset( $attrs[$attr] ) ) $img .= ' ' . $attr . '="' . esc_attr( $attrs[$attr] ) . '"';
        }
        $img .= '>';
        if ( $media['mobile'] !== $media['desktop'] ) $srcset = $media['mobile'];
    }
    return $srcset ? '<picture class="sl-hero-picture"><source media="(max-width: 768px)" srcset="' . esc_attr( $srcset ) . '" sizes="100vw">' . $img . '</picture>' : $img;
}
add_action( 'rest_api_init', static function() {
    register_rest_route( 'snowlight/v1', '/gallery', array(
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'args' => array(
            'pool' => array('default'=>'hero','enum'=>array('hero','wallpaper')),
            'orientation' => array('default'=>'wide','enum'=>array('wide','long')),
            'format' => array('default'=>'redirect','enum'=>array('redirect','json')),
        ),
        'callback' => static function( $request ) {
            $id = snowlight_gallery_pick( $request['pool'], $request['orientation'] );
            $url = $id ? snowlight_wallpaper_validate_local_url( wp_get_attachment_url( $id ) ) : '';
            if ( ! $url ) return new WP_REST_Response( array('code'=>'gallery_unavailable'), 404, array('Cache-Control'=>'no-store') );
            return 'json' === $request['format'] ? new WP_REST_Response( array('url'=>$url), 200, array('Cache-Control'=>'no-store') ) : new WP_REST_Response( null, 302, array('Location'=>$url,'Cache-Control'=>'no-store') );
        },
    ) );
});
