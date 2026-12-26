<?php
/**
 * Lightweight native article viewer. No library or media preload.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
add_action( 'wp_enqueue_scripts', static function () {
    if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) || post_password_required() || ! get_theme_mod( 'snowlight_image_viewer_enabled', true ) ) return;
    $post = get_queried_object();
    if ( ! ( $post instanceof WP_Post ) || ! preg_match( '/<img\\b|\\[gallery\\b|wp:image|wp:gallery/i', $post->post_content ) ) return;
    $version = (string) wp_get_theme( get_template() )->get( 'Version' );
    snowlight_enqueue_optimized_style( 'snowlight-image-viewer', 'assets/css/image-viewer.css', array(), $version );
    snowlight_enqueue_optimized_script( 'snowlight-image-viewer', 'assets/js/image-viewer.js', array(), $version, array( 'in_footer' => true, 'strategy' => 'defer' ) );
    wp_localize_script( 'snowlight-image-viewer', 'snowlightImageViewerI18n', array(
        'viewer' => __( '图片查看器', 'snowlight' ), 'close' => __( '关闭', 'snowlight' ),
        'prev' => __( '上一张', 'snowlight' ), 'next' => __( '下一张', 'snowlight' ),
        'minus' => __( '缩小', 'snowlight' ), 'plus' => __( '放大', 'snowlight' ),
        'fit' => __( '适应窗口', 'snowlight' ), 'actual' => __( '实际大小', 'snowlight' ),
        'original' => __( '在新窗口打开原图', 'snowlight' ),
        'open' => __( '查看大图', 'snowlight' ), 'loading' => __( '正在加载…', 'snowlight' ),
        'error' => __( '图片加载失败，可尝试打开原图。', 'snowlight' ),
    ) );
}, 27 );
/* Native attachment rendering already has attachment metadata available. */
add_filter( 'wp_get_attachment_image_attributes', static function ( $attr, $attachment ) {
    if ( is_admin() || ! is_singular() || ! wp_script_is( 'snowlight-image-viewer', 'enqueued' ) || ! get_theme_mod( 'snowlight_image_viewer_enabled', true ) ) return $attr;
    $full = wp_get_attachment_image_url( $attachment->ID, 'full' );
    if ( $full ) $attr['data-sl-full'] = esc_url( $full );
    return $attr;
}, 10, 2 );
