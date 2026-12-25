<?php
/**
 * Isolated unit & rendering tests for SnowLight Homepage Showcase (inc/showcase.php).
 *
 * Run with: php tests/test-showcase.php
 * Zero external network calls, zero real accounts or credentials.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

// ---------------------------------------------------------------------------
// Minimal deterministic WordPress stubs for isolated verification
// ---------------------------------------------------------------------------

class WP_Post {
	public $ID;
	public $post_type;
	public $post_status;
	public $post_password;
	public $post_title;
	public $post_parent;
	public $post_mime_type;

	public function __construct( array $props ) {
		$this->ID             = (int) ( $props['ID'] ?? 0 );
		$this->post_type      = (string) ( $props['post_type'] ?? 'post' );
		$this->post_status    = (string) ( $props['post_status'] ?? 'publish' );
		$this->post_password  = (string) ( $props['post_password'] ?? '' );
		$this->post_title     = (string) ( $props['post_title'] ?? '' );
		$this->post_parent    = (int) ( $props['post_parent'] ?? 0 );
		$this->post_mime_type = (string) ( $props['post_mime_type'] ?? '' );
	}
}

$GLOBALS['sl_test_options']       = array();
$GLOBALS['sl_test_posts']         = array();
$GLOBALS['sl_test_attachments']   = array();
$GLOBALS['sl_test_query_state']   = array(
	'is_admin'      => false,
	'is_front_page' => true,
	'is_paged'      => false,
	'is_search'     => false,
	'is_archive'    => false,
	'is_404'        => false,
	'page'          => 0,
);
$GLOBALS['sl_test_enqueued_css']  = array();
$GLOBALS['sl_test_caps']          = array(
	'edit_theme_options' => true,
	'read_post'          => true,
	'upload_files'       => true,
);

function add_action( $hook, $cb, $prio = 10, $args = 1 ) {}
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {}
function __( $text, $domain = 'default' ) { return (string) $text; }
function esc_html__( $text, $domain = 'default' ) { return esc_html( $text ); }
function esc_attr__( $text, $domain = 'default' ) { return esc_attr( $text ); }
function esc_html_e( $text, $domain = 'default' ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = 'default' ) { echo esc_attr( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function esc_textarea( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); }
function selected( $selected, $current = true, $display = true ) {
	$res = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function checked( $checked, $current = true, $display = true ) {
	$res = ( (string) $checked === (string) $current ) ? ' checked="checked"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function disabled( $disabled, $current = true, $display = true ) {
	$res = ( (string) $disabled === (string) $current ) ? ' disabled="disabled"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function get_current_user_id() { return 1; }
function get_transient( $key ) { return false; }
function delete_transient( $key ) { return true; }
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
	$html = '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce">';
	if ( $display ) { echo $html; }
	return $html;
}
function get_posts( $args = array() ) {
	$out = array();
	foreach ( $GLOBALS['sl_test_posts'] as $p ) {
		if ( ! ( $p instanceof WP_Post ) ) continue;
		if ( isset( $args['post_type'] ) && $p->post_type !== $args['post_type'] ) continue;
		if ( isset( $args['post_status'] ) && $p->post_status !== $args['post_status'] ) continue;
		if ( isset( $args['has_password'] ) && false === $args['has_password'] && ! empty( $p->post_password ) ) continue;
		$out[] = $p;
	}
	return $out;
}
function esc_url( $url, $protocols = array( 'http', 'https' ) ) {
	$url = trim( (string) $url );
	$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
	if ( '' !== $scheme && ! in_array( $scheme, (array) $protocols, true ) ) {
		return '';
	}
	return htmlspecialchars( $url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}
function esc_url_raw( $url, $protocols = array( 'http', 'https' ) ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
	if ( '' !== $scheme && ! in_array( $scheme, (array) $protocols, true ) ) {
		return '';
	}
	return $url;
}
function sanitize_text_field( $str ) {
	$str = wp_strip_all_tags( (string) $str );
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', $str ) );
}
function sanitize_html_class( $cls ) {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $cls );
}
function sanitize_key( $key ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}
function wp_strip_all_tags( $str ) {
	return strip_tags( (string) $str );
}
function absint( $val ) {
	return abs( (int) $val );
}
function wp_parse_url( $url, $component = -1 ) {
	return parse_url( (string) $url, $component );
}
function home_url( $path = '/' ) {
	return 'https://example.test' . ( '/' === substr( (string) $path, 0, 1 ) ? $path : '/' . $path );
}
function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
}
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['sl_test_options'] ) ? $GLOBALS['sl_test_options'][ $name ] : $default;
}
function update_option( $name, $val, $autoload = null ) {
	$GLOBALS['sl_test_options'][ $name ] = $val;
	return true;
}
function delete_option( $name ) {
	unset( $GLOBALS['sl_test_options'][ $name ] );
	return true;
}
function get_post( $id ) {
	return $GLOBALS['sl_test_posts'][ (int) $id ] ?? null;
}
function is_post_type_viewable( $type ) {
	return in_array( $type, array( 'post', 'page' ), true );
}
function get_permalink( $post ) {
	$id = $post instanceof WP_Post ? $post->ID : (int) $post;
	if ( ! isset( $GLOBALS['sl_test_posts'][ $id ] ) ) {
		return false;
	}
	return 'https://example.test/?p=' . $id;
}
function get_the_title( $post ) {
	$id = $post instanceof WP_Post ? $post->ID : (int) $post;
	return isset( $GLOBALS['sl_test_posts'][ $id ] ) ? $GLOBALS['sl_test_posts'][ $id ]->post_title : '';
}
function current_user_can( $cap, ...$args ) {
	if ( 'read_post' === $cap && isset( $args[0] ) && isset( $GLOBALS['sl_test_caps']['deny_read_id'] ) && (int) $args[0] === (int) $GLOBALS['sl_test_caps']['deny_read_id'] ) {
		return false;
	}
	return ! empty( $GLOBALS['sl_test_caps'][ $cap ] );
}
function is_admin() { return (bool) $GLOBALS['sl_test_query_state']['is_admin']; }
function is_front_page() { return (bool) $GLOBALS['sl_test_query_state']['is_front_page']; }
function is_paged() { return (bool) $GLOBALS['sl_test_query_state']['is_paged']; }
function is_search() { return (bool) $GLOBALS['sl_test_query_state']['is_search']; }
function is_archive() { return (bool) $GLOBALS['sl_test_query_state']['is_archive']; }
function is_404() { return (bool) $GLOBALS['sl_test_query_state']['is_404']; }
function get_query_var( $key, $default = '' ) {
	return $GLOBALS['sl_test_query_state'][ $key ] ?? $default;
}
function wp_get_theme( $stylesheet = null ) {
	return new class {
		public function get( $k ) { return 'Version' === $k ? '1.0.2' : 'SnowLight'; }
	};
}
function get_template() { return 'snowlight'; }
function wp_style_is( $handle, $list = 'enqueued' ) { return 'snowlight-reading' === $handle; }
function snowlight_enqueue_optimized_style( $handle, $rel, $deps, $ver ) {
	$GLOBALS['sl_test_enqueued_css'][ $handle ] = $rel;
}
function wp_get_attachment_image_src( $id, $size = 'medium_large' ) {
	$att = $GLOBALS['sl_test_attachments'][ (int) $id ] ?? null;
	if ( ! is_array( $att ) ) {
		return false;
	}
	if ( isset( $att['sizes'][ $size ] ) ) {
		return $att['sizes'][ $size ];
	}
	$url = $att['url'] ?? '';
	if ( '' === $url ) {
		return false;
	}
	$w = (int) ( $att['width'] ?? 768 );
	$h = (int) ( $att['height'] ?? 432 );
	return array( $url, $w, $h, false );
}
function wp_get_attachment_image_url( $id, $size = 'thumbnail' ) {
	$src = wp_get_attachment_image_src( $id, $size );
	return is_array( $src ) && ! empty( $src[0] ) ? (string) $src[0] : false;
}
function wp_get_attachment_image_srcset( $id, $size = 'medium_large' ) {
	$att = $GLOBALS['sl_test_attachments'][ (int) $id ] ?? null;
	if ( ! is_array( $att ) ) {
		return false;
	}
	if ( isset( $att['srcset_by_size'][ $size ] ) ) {
		return $att['srcset_by_size'][ $size ];
	}
	return $att['srcset'] ?? false;
}
function wp_get_attachment_image( $id, $size = 'medium_large', $icon = false, $attrs = array() ) {
	$url = $GLOBALS['sl_test_attachments'][ (int) $id ]['url'] ?? '';
	if ( '' === $url ) {
		return '';
	}
	$attr_str = '';
	foreach ( $attrs as $k => $v ) {
		$attr_str .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}
	return '<img src="' . esc_url( $url ) . '"' . $attr_str . '>';
}
function snowlight_wallpaper_normalize_port( $scheme, $port ) {
	if ( null === $port || '' === $port ) {
		if ( 'http' === $scheme ) return 80;
		if ( 'https' === $scheme ) return 443;
		return 0;
	}
	$port = (int) $port;
	return ( $port >= 1 && $port <= 65535 ) ? $port : 0;
}
function snowlight_gallery_validate_media_url( $url, $scope = 'hero' ) {
	$scope = ( 'wallpaper' === $scope ) ? 'wallpaper' : 'hero';
	if ( ! is_string( $url ) || '' === $url || strlen( $url ) > 2048 ) return '';
	if ( 1 !== preg_match( '//u', $url ) ) return '';
	if (
		1 === preg_match( '/[\x00-\x20\x7F"\'()<>\\\\{};]/', $url ) ||
		1 === preg_match( '/[\x{0080}-\x{009F}\x{2028}\x{2029}]/u', $url ) ||
		false !== strpos( $url, '/*' ) ||
		false !== strpos( $url, '*/' ) ||
		1 === preg_match( '/%(?:0[0-9a-f]|1[0-9a-f]|22|27|28|29|3[bce]|5c|60|7[bdf])/i', $url )
	) return '';
	if ( 1 !== preg_match( '~^([a-zA-Z][a-zA-Z0-9+.-]*)://([^/?#]+)(/[^#]*)?$~', $url, $m ) ) return '';
	if ( false !== strpos( $m[2], '@' ) || ':' === substr( $m[2], -1 ) ) return '';
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['fragment'] ) ) return '';
	$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
	$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	$port   = snowlight_wallpaper_normalize_port( $scheme, isset( $parts['port'] ) ? $parts['port'] : null );
	$path   = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || '' === $host || 0 === $port || '' === $path || '/' !== $path[0] ) return '';
	$decoded_path = rawurldecode( $path );
	if ( 1 !== preg_match( '//u', $decoded_path ) || 1 === preg_match( '/[\x00-\x1F\x7F\\\\]/', $decoded_path ) ) return '';
	foreach ( array( $path, $decoded_path ) as $check_path ) {
		foreach ( explode( '/', $check_path ) as $segment ) {
			if ( '.' === $segment || '..' === $segment ) return '';
		}
	}
	if ( 1 === preg_match( '~\.svgz?$~i', $decoded_path ) ) return '';
	if ( 'wallpaper' === $scope && 1 === preg_match( '~\.gif$~i', $decoded_path ) ) return '';
	$home_parts  = wp_parse_url( home_url( '/' ) );
	$home_scheme = ( is_array( $home_parts ) && isset( $home_parts['scheme'] ) ) ? strtolower( (string) $home_parts['scheme'] ) : '';
	$home_host   = ( is_array( $home_parts ) && isset( $home_parts['host'] ) ) ? strtolower( (string) $home_parts['host'] ) : '';
	$home_port   = snowlight_wallpaper_normalize_port( $home_scheme, ( is_array( $home_parts ) && isset( $home_parts['port'] ) ) ? $home_parts['port'] : null );
	$same_origin = ( '' !== $home_host && $home_port > 0 && $scheme === $home_scheme && $host === $home_host && $port === $home_port );
	if ( ! $same_origin ) {
		if ( 'https' !== $scheme || 443 !== $port || strlen( $host ) > 253 ) return '';
		if ( false !== filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) ) return '';
		if (
			1 !== preg_match( '~^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$~D', $host ) ||
			1 === preg_match( '~(?:^|\.)(?:localhost|local|localdomain|internal|intranet|test|invalid|home|lan|arpa)$~D', $host )
		) return '';
	}
	return esc_url_raw( $url, array( 'http', 'https' ) ) === $url ? $url : '';
}
function snowlight_gallery_safe_srcset( $attachment_id, $size, $scope = 'hero' ) {
	$raw = wp_get_attachment_image_srcset( $attachment_id, $size );
	if ( ! is_string( $raw ) || '' === trim( $raw ) ) return '';
	$valid   = array();
	$entries = preg_split( '/,\s+/', trim( $raw ) );
	if ( ! is_array( $entries ) ) return '';
	foreach ( $entries as $entry ) {
		$entry = trim( $entry );
		if ( '' === $entry ) continue;
		$parts = preg_split( '/\s+/', $entry );
		if ( ! is_array( $parts ) || empty( $parts[0] ) ) continue;
		$url = snowlight_gallery_validate_media_url( $parts[0], $scope );
		if ( '' === $url ) continue;
		if ( isset( $parts[1] ) && preg_match( '/^(?:[1-9]\d*w|[0-9]+(?:\.[0-9]+)?x)$/D', $parts[1] ) ) {
			$valid[] = $url . ' ' . $parts[1];
		} else {
			$valid[] = $url;
		}
	}
	return implode( ', ', $valid );
}
function snowlight_gallery_attachment_url( $id, $scope = 'hero', $size = 'full' ) {
	$id = snowlight_gallery_validate_attachment_id( $id, $scope );
	if ( ! $id ) return '';
	$src = wp_get_attachment_image_src( $id, $size );
	if ( is_array( $src ) && ! empty( $src[0] ) && is_string( $src[0] ) ) {
		$valid = snowlight_gallery_validate_media_url( $src[0], $scope );
		if ( '' !== $valid ) return $valid;
	}
	if ( 'full' !== $size ) {
		$full_src = wp_get_attachment_image_src( $id, 'full' );
		if ( is_array( $full_src ) && ! empty( $full_src[0] ) && is_string( $full_src[0] ) ) {
			return snowlight_gallery_validate_media_url( $full_src[0], $scope );
		}
	}
	return '';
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
function snowlight_gallery_validate_attachment_id( $id, $scope = 'hero' ) {
	$id = absint( $id );
	if ( $id <= 0 || empty( $GLOBALS['sl_test_attachments'][ $id ] ) ) {
		return 0;
	}
	$att = $GLOBALS['sl_test_attachments'][ $id ];
	if ( empty( $att['valid'] ) ) {
		return 0;
	}
	return $id;
}

require_once dirname( __DIR__ ) . '/inc/showcase.php';

// ---------------------------------------------------------------------------
// Assertion harness
// ---------------------------------------------------------------------------

$passed = 0;
$failed = 0;

function sl_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
}

// Seed mock posts & attachments
$GLOBALS['sl_test_posts'] = array(
	10 => new WP_Post( array( 'ID' => 10, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Public Service Guide' ) ),
	11 => new WP_Post( array( 'ID' => 11, 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'Draft Post' ) ),
	12 => new WP_Post( array( 'ID' => 12, 'post_type' => 'page', 'post_status' => 'private', 'post_title' => 'Private Page' ) ),
	13 => new WP_Post( array( 'ID' => 13, 'post_type' => 'post', 'post_status' => 'publish', 'post_password' => 'secret', 'post_title' => 'Protected Post' ) ),
	14 => new WP_Post( array( 'ID' => 14, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Published News' ) ),
);
$GLOBALS['sl_test_attachments'] = array(
	100 => array( 'valid' => true, 'url' => 'https://example.test/wp-content/uploads/card-1.webp' ),
	101 => array( 'valid' => true, 'url' => 'https://cdn.example.org/uploads/card-2.jpg' ),
	102 => array( 'valid' => false, 'url' => 'https://example.test/wp-content/uploads/vector.svg' ),
);

// 1. Default empty state: zero sections, zero CSS, zero HTML output
sl_assert( array() === snowlight_showcase_get_renderable_sections( null, true ), 'default cache reset' );
sl_assert( array() === snowlight_showcase_get_renderable_sections(), 'default empty returns no renderable sections' );
snowlight_showcase_enqueue_assets();
sl_assert( empty( $GLOBALS['sl_test_enqueued_css'] ), 'default empty does not enqueue showcase CSS' );
ob_start();
snowlight_render_home_showcase( 'before_posts' );
$html_empty = ob_get_clean();
sl_assert( '' === $html_empty, 'default empty renders zero HTML' );

// 2. Valid multi-section submission with media, external, icon-only, post link, external link, disabled card
$submission = array(
	array(
		'id'             => 'sec_services',
		'enabled'        => true,
		'title'          => 'Core Services',
		'description'    => 'Quick entry points for visitors.',
		'position'       => 'before_posts',
		'columns'        => '3',
		'mobile_columns' => '2',
		'cards'          => array(
			array(
				'id'           => 'card_guide',
				'enabled'      => true,
				'title'        => '', // Tests fallback to published page title
				'description'  => 'Step-by-step instructions [gallery] kept as plain text.',
				'icon'         => 'book',
				'image_source' => 'media',
				'image_id'     => '100',
				'link_type'    => 'post',
				'post_id'      => '10',
				'new_tab'      => false,
			),
			array(
				'id'           => 'card_portal',
				'enabled'      => true,
				'title'        => 'External Portal',
				'description'  => 'Visit partner documentation.',
				'icon'         => 'globe',
				'image_source' => 'external',
				'image_url'    => 'https://images.example.org/banner.webp',
				'link_type'    => 'url',
				'url'          => 'https://partner.example.org/docs',
				'new_tab'      => true,
			),
			array(
				'id'           => 'card_paused',
				'enabled'      => false,
				'title'        => 'Paused Card',
				'description'  => 'Should not render on front end.',
				'icon'         => 'clock',
				'image_source' => 'none',
				'link_type'    => 'none',
			),
		),
	),
	array(
		'id'             => 'sec_footer_band',
		'enabled'        => true,
		'title'          => 'Resources',
		'description'    => '',
		'position'       => 'after_posts',
		'columns'        => 'auto',
		'mobile_columns' => '1',
		'cards'          => array(
			array(
				'id'           => 'card_rel',
				'enabled'      => true,
				'title'        => 'About Us',
				'description'  => 'Clean no-image card with relative link.',
				'icon'         => 'building',
				'image_source' => 'none',
				'link_type'    => 'url',
				'url'          => '/about/',
				'new_tab'      => false,
			),
		),
	),
);

$res = snowlight_showcase_validate_submission( $submission, snowlight_showcase_get_stored_config(), true );
sl_assert( empty( $res['errors'] ), 'valid multi-section submission produces zero errors' );
update_option( SNOWLIGHT_SHOWCASE_OPTION, $res['config'], false );
snowlight_showcase_get_renderable_sections( null, true );

// 3. Render checks (before_posts & after_posts) + CSS enqueue
snowlight_showcase_enqueue_assets();
sl_assert( isset( $GLOBALS['sl_test_enqueued_css']['snowlight-showcase'] ), 'active showcase enqueues CSS on front page' );

ob_start();
snowlight_render_home_showcase( 'before_posts' );
$html_before = ob_get_clean();
sl_assert( false !== strpos( $html_before, 'Core Services' ), 'before_posts renders section title' );
sl_assert( false !== strpos( $html_before, 'Public Service Guide' ), 'blank card title falls back to linked page title' );
sl_assert( false !== strpos( $html_before, '[gallery]' ), 'shortcodes are never executed and render as plain text' );
sl_assert( false !== strpos( $html_before, 'referrerpolicy="no-referrer"' ), 'external image emits referrerpolicy=no-referrer' );
sl_assert( false !== strpos( $html_before, 'target="_blank" rel="noopener noreferrer"' ), 'new-tab link emits rel=noopener noreferrer' );
sl_assert( false === strpos( $html_before, 'Paused Card' ), 'disabled card is excluded from frontend output' );
sl_assert( false === strpos( $html_before, 'Resources' ), 'after_posts section does not render in before_posts slot' );
sl_assert( false !== strpos( $html_before, 'sl-showcase--count-2' ), '2 active cards get count-2 balanced class' );

ob_start();
snowlight_render_home_showcase( 'after_posts' );
$html_after = ob_get_clean();
sl_assert( false !== strpos( $html_after, 'Resources' ), 'after_posts renders section title' );
sl_assert( false !== strpos( $html_after, 'https://example.test/about/' ), 'relative link resolves to site home_url' );
sl_assert( false !== strpos( $html_after, 'sl-showcase--count-1' ), 'single card gets count-1 centered class' );

// 4. Front-page-only gating (paged, search, archive, static nextpage)
$GLOBALS['sl_test_enqueued_css'] = array();
$GLOBALS['sl_test_query_state']['is_paged'] = true;
snowlight_showcase_enqueue_assets();
sl_assert( empty( $GLOBALS['sl_test_enqueued_css'] ), 'paged front page (/page/2/) does not enqueue CSS' );
ob_start();
snowlight_render_home_showcase( 'before_posts' );
sl_assert( '' === ob_get_clean(), 'paged front page renders zero HTML' );

$GLOBALS['sl_test_query_state']['is_paged'] = false;
$GLOBALS['sl_test_query_state']['page']     = 2;
sl_assert( ! snowlight_showcase_is_front_page(), 'static front page nextpage > 1 is excluded' );

$GLOBALS['sl_test_query_state']['page']      = 0;
$GLOBALS['sl_test_query_state']['is_search'] = true;
sl_assert( ! snowlight_showcase_is_front_page(), 'search view is excluded' );

$GLOBALS['sl_test_query_state']['is_search']  = false;
$GLOBALS['sl_test_query_state']['is_archive'] = true;
sl_assert( ! snowlight_showcase_is_front_page(), 'archive view is excluded' );

$GLOBALS['sl_test_query_state']['is_archive']    = false;
$GLOBALS['sl_test_query_state']['is_front_page'] = false;
sl_assert( ! snowlight_showcase_is_front_page(), 'inner page / secondary posts page is excluded' );
$GLOBALS['sl_test_query_state']['is_front_page'] = true;

// 5. Partial invalid input preserves existing valid values and reports section/card errors
$bad_update = $submission;
$bad_update[0]['title']                    = '<script>alert(1)</script>';
$bad_update[0]['columns']                  = '99';
$bad_update[0]['cards'][0]['image_id']     = '102'; // invalid SVG attachment
$bad_update[0]['cards'][0]['post_id']      = '12';  // private page
$bad_update[0]['cards'][1]['image_url']    = 'http://insecure.example.org/a.jpg';
$bad_update[0]['cards'][1]['url']          = 'javascript:alert(1)';
$bad_update[0]['cards'][1]['icon']         = '<svg onload=alert(1)>';
$bad_update[1]['cards'][0]['description']  = str_repeat( 'a', 200 ); // exceeds 180 limit
$bad_update[1]['cards'][0]['title']        = 'Updated Valid Title';

$existing_before = snowlight_showcase_get_stored_config();
$res_partial     = snowlight_showcase_validate_submission( $bad_update, $existing_before, true );

sl_assert( count( $res_partial['errors'] ) === 8, 'partial submission reports all 8 specific field errors (got ' . count( $res_partial['errors'] ) . ')' );
sl_assert( 'Core Services' === $res_partial['config']['sections'][0]['title'], 'HTML section title preserves previous valid title' );
sl_assert( '3' === $res_partial['config']['sections'][0]['columns'], 'invalid column count preserves previous valid columns' );
sl_assert( 100 === $res_partial['config']['sections'][0]['cards'][0]['image_id'], 'invalid SVG attachment preserves previous valid image_id' );
sl_assert( 10 === $res_partial['config']['sections'][0]['cards'][0]['post_id'], 'private page preserves previous valid post_id' );
sl_assert( 'https://images.example.org/banner.webp' === $res_partial['config']['sections'][0]['cards'][1]['image_url'], 'http external image preserves previous valid https image_url' );
sl_assert( 'https://partner.example.org/docs' === $res_partial['config']['sections'][0]['cards'][1]['url'], 'javascript: URL preserves previous valid url' );
sl_assert( 'globe' === $res_partial['config']['sections'][0]['cards'][1]['icon'], 'arbitrary SVG icon preserves previous valid built-in icon' );
sl_assert( 'Updated Valid Title' === $res_partial['config']['sections'][1]['cards'][0]['title'], 'sibling valid field updates normally during partial failure' );
sl_assert( 'Clean no-image card with relative link.' === $res_partial['config']['sections'][1]['cards'][0]['description'], 'over-length description preserves previous valid description' );

// 6. Security edge cases: protocol-relative URL, localhost external image, SVG external image, draft/passworded post
sl_assert( '' === snowlight_showcase_sanitize_link_url( '//evil.example.com/phish' ), 'rejects protocol-relative URL' );
sl_assert( '' === snowlight_showcase_sanitize_link_url( '/\\evil.example.com' ), 'rejects backslash relative URL' );
sl_assert( '' === snowlight_showcase_sanitize_link_url( 'data:text/html,<script>alert(1)</script>' ), 'rejects data: URL' );
sl_assert( '' === snowlight_showcase_sanitize_link_url( 'https://user:pass@example.org/' ), 'rejects URL with userinfo credentials' );
sl_assert( 0 === snowlight_showcase_validate_post_id( 11 ), 'rejects draft post ID' );
sl_assert( 0 === snowlight_showcase_validate_post_id( 12 ), 'rejects private page ID' );
sl_assert( 0 === snowlight_showcase_validate_post_id( 13 ), 'rejects password-protected post ID' );
sl_assert( 14 === snowlight_showcase_validate_post_id( 14 ), 'accepts published public post ID' );

// 7. Section and card hard caps (max 6 sections, max 12 cards)
$too_many_sections = array();
for ( $i = 1; $i <= 9; ++$i ) {
	$cards = array();
	for ( $j = 1; $j <= 15; ++$j ) {
		$cards[] = array( 'id' => "c_{$i}_{$j}", 'enabled' => true, 'title' => "Card {$j}" );
	}
	$too_many_sections[] = array( 'id' => "s_{$i}", 'enabled' => true, 'title' => "Section {$i}", 'cards' => $cards );
}
$res_caps = snowlight_showcase_validate_submission( $too_many_sections, array( 'schema' => 1, 'sections' => array() ), true );
sl_assert( count( $res_caps['config']['sections'] ) === SNOWLIGHT_SHOWCASE_MAX_SECTIONS, 'sections capped at ' . SNOWLIGHT_SHOWCASE_MAX_SECTIONS );
sl_assert( count( $res_caps['config']['sections'][0]['cards'] ) === SNOWLIGHT_SHOWCASE_MAX_CARDS, 'cards capped at ' . SNOWLIGHT_SHOWCASE_MAX_CARDS );
sl_assert( ! empty( $res_caps['errors'] ), 'exceeding section/card caps produces clear error feedback' );

// 8. Runtime degradation when a previously valid attachment is later deleted or post becomes private
$GLOBALS['sl_test_attachments'][100]['valid'] = false;
$GLOBALS['sl_test_posts'][10]->post_status    = 'private';
snowlight_showcase_get_renderable_sections( null, true );
$degraded = snowlight_showcase_get_renderable_sections( 'before_posts' );
sl_assert( 'none' === $degraded[0]['cards'][0]['image_type'], 'invalidated attachment degrades cleanly to no-image card' );
sl_assert( '' === $degraded[0]['cards'][0]['href'], 'newly private page degrades cleanly to unlinked card without leaking URL' );

// Restore fixtures for additional regression tests
$GLOBALS['sl_test_attachments'][100]['valid'] = true;
$GLOBALS['sl_test_posts'][10]->post_status    = 'publish';

// 9. Payload extraction: missing, truncated, malformed JSON vs intentional valid empty list
$saved_existing = snowlight_showcase_get_stored_config();
sl_assert( ! empty( $saved_existing['sections'] ), 'precondition: stored config has sections' );

$ext_missing = snowlight_showcase_extract_submitted_sections( array(), $saved_existing );
sl_assert( ! $ext_missing['ok'], 'missing POST payload is rejected instead of clearing config' );

$ext_empty_json_no_sentinel = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '' ),
	$saved_existing
);
sl_assert( ! $ext_empty_json_no_sentinel['ok'], 'empty sl_showcase_json without non-JS sentinel is rejected' );

$ext_non_string_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => array( 'bad' ) ),
	$saved_existing
);
sl_assert( ! $ext_non_string_json['ok'], 'non-string sl_showcase_json is rejected' );

$ext_truncated_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '{"sections":[{"id":"sec_1"' ),
	$saved_existing
);
sl_assert( ! $ext_truncated_json['ok'], 'truncated JSON payload is rejected' );

$ext_missing_sections_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '{}' ),
	$saved_existing
);
sl_assert( ! $ext_missing_sections_json['ok'], 'JSON without sections key is rejected' );

$ext_non_array_sections_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '{"sections":"oops"}' ),
	$saved_existing
);
sl_assert( ! $ext_non_array_sections_json['ok'], 'JSON with non-array sections is rejected' );

$ext_object_sections_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '{"sections":{"k":{"id":"sec_1","cards":[]}}}' ),
	$saved_existing
);
sl_assert( ! $ext_object_sections_json['ok'], 'JSON object sections map is rejected' );

$ext_non_js_truncated = snowlight_showcase_extract_submitted_sections(
	array(
		'sl_showcase_json' => '',
		'sl_showcase'      => array( 'sections' => $submission ),
	),
	$saved_existing
);
sl_assert( ! $ext_non_js_truncated['ok'], 'non-JS POST missing end-of-form sentinel is rejected as truncated' );

$ext_non_js_bad_sections = snowlight_showcase_extract_submitted_sections(
	array(
		'sl_showcase_json'          => '',
		'sl_showcase_form_complete' => '1',
		'sl_showcase'               => array( 'sections' => 'corrupt' ),
	),
	$saved_existing
);
sl_assert( ! $ext_non_js_bad_sections['ok'], 'non-JS POST with non-array sections is rejected' );

$ext_non_js_empty_wipes_existing = snowlight_showcase_extract_submitted_sections(
	array(
		'sl_showcase_json'          => '',
		'sl_showcase_form_complete' => '1',
		'sl_showcase'               => array( 'sections' => array() ),
	),
	$saved_existing
);
sl_assert( ! $ext_non_js_empty_wipes_existing['ok'], 'non-JS POST cannot wipe existing sections with empty array' );

$ext_valid_empty_json = snowlight_showcase_extract_submitted_sections(
	array( 'sl_showcase_json' => '{"sections":[]}' ),
	$saved_existing
);
sl_assert( $ext_valid_empty_json['ok'] && array() === $ext_valid_empty_json['sections'], 'explicit valid JS JSON empty list is accepted' );

$ext_non_js_already_empty = snowlight_showcase_extract_submitted_sections(
	array(
		'sl_showcase_json'          => '',
		'sl_showcase_form_complete' => '1',
		'sl_showcase_empty'         => '1',
	),
	array( 'schema' => 1, 'sections' => array() )
);
sl_assert( $ext_non_js_already_empty['ok'] && array() === $ext_non_js_already_empty['sections'], 'non-JS empty form on already-empty config is accepted' );

// 10. Structural corruption in validate_submission rejects whole save & preserves original config
$res_non_array_secs = snowlight_showcase_validate_submission( 'bad', $saved_existing, true );
sl_assert( ! empty( $res_non_array_secs['rejected'] ) && $res_non_array_secs['config'] === $saved_existing, 'non-array sections rejects save and preserves config' );

$res_corrupt_sec_elem = snowlight_showcase_validate_submission( array( 'corrupt', $submission[0] ), $saved_existing, true );
sl_assert( ! empty( $res_corrupt_sec_elem['rejected'] ) && $res_corrupt_sec_elem['config'] === $saved_existing, 'non-array section element rejects entire save instead of silently dropping' );

$sec_missing_cards = $submission[0];
unset( $sec_missing_cards['cards'] );
$res_missing_cards = snowlight_showcase_validate_submission( array( $sec_missing_cards ), $saved_existing, true );
sl_assert( ! empty( $res_missing_cards['rejected'] ) && $res_missing_cards['config'] === $saved_existing, 'section missing cards key rejects entire save and preserves config' );

$sec_non_array_cards          = $submission[0];
$sec_non_array_cards['cards'] = 'not-an-array';
$res_non_array_cards          = snowlight_showcase_validate_submission( array( $sec_non_array_cards ), $saved_existing, true );
sl_assert( ! empty( $res_non_array_cards['rejected'] ) && $res_non_array_cards['config'] === $saved_existing, 'section with non-array cards rejects entire save and preserves config' );

$sec_corrupt_card          = $submission[0];
$sec_corrupt_card['cards'] = array( $submission[0]['cards'][0], 'corrupt-card' );
$res_corrupt_card          = snowlight_showcase_validate_submission( array( $sec_corrupt_card ), $saved_existing, true );
sl_assert( ! empty( $res_corrupt_card['rejected'] ) && $res_corrupt_card['config'] === $saved_existing, 'non-array card element rejects entire save and preserves config' );

$res_explicit_empty = snowlight_showcase_validate_submission( array(), $saved_existing, true );
sl_assert( empty( $res_explicit_empty['rejected'] ) && array() === $res_explicit_empty['config']['sections'], 'valid empty sections list is accepted without rejection' );

// 11. Non-scalar image_id/post_id, invalid/missing booleans, missing text vs explicit clear
$field_edge = $submission;
$field_edge[0]['enabled']              = 'not-a-bool';
unset( $field_edge[0]['title'] );
$field_edge[0]['description']          = null;
$field_edge[0]['cards'][0]['image_id'] = array( 'bad' );
$field_edge[0]['cards'][0]['post_id']  = false;
unset( $field_edge[0]['cards'][0]['enabled'] );
unset( $field_edge[0]['cards'][0]['description'] );
$field_edge[0]['cards'][1]['new_tab']  = array( 'nope' );
$field_edge[1]['title']                = ''; // Explicit clear
$field_edge[1]['cards'][0]['title']    = ''; // Explicit clear

$res_field_edge = snowlight_showcase_validate_submission( $field_edge, $saved_existing, true );
sl_assert( empty( $res_field_edge['rejected'] ), 'field-level errors do not structurally reject valid container' );
sl_assert( true === $res_field_edge['config']['sections'][0]['enabled'], 'invalid section enabled preserves previous true instead of flipping to false' );
sl_assert( 'Core Services' === $res_field_edge['config']['sections'][0]['title'], 'missing section title preserves previous saved title' );
sl_assert( 'Quick entry points for visitors.' === $res_field_edge['config']['sections'][0]['description'], 'null section description is rejected and preserves previous description' );
sl_assert( 100 === $res_field_edge['config']['sections'][0]['cards'][0]['image_id'], 'non-scalar image_id does not clear previously saved image_id' );
sl_assert( 10 === $res_field_edge['config']['sections'][0]['cards'][0]['post_id'], 'boolean false post_id does not clear previously saved post_id' );
sl_assert( true === $res_field_edge['config']['sections'][0]['cards'][0]['enabled'], 'missing card enabled preserves previous true instead of flipping to false' );
sl_assert( 'Step-by-step instructions [gallery] kept as plain text.' === $res_field_edge['config']['sections'][0]['cards'][0]['description'], 'missing card description preserves previous saved value' );
sl_assert( true === $res_field_edge['config']['sections'][0]['cards'][1]['new_tab'], 'invalid new_tab preserves previous true instead of flipping to false' );
sl_assert( '' === $res_field_edge['config']['sections'][1]['title'], 'explicit empty string clears section title' );
sl_assert( '' === $res_field_edge['config']['sections'][1]['cards'][0]['title'], 'explicit empty string clears card title' );
sl_assert( count( $res_field_edge['errors'] ) === 5, 'precise error count reported for 5 invalid fields (got ' . count( $res_field_edge['errors'] ) . ')' );

// 12. Cross-section duplicate card IDs must never leak data across sections
$cross_existing = array(
	'schema'   => 1,
	'sections' => array(
		array(
			'id'             => 'sec_alpha',
			'enabled'        => true,
			'title'          => 'Alpha',
			'description'    => '',
			'position'       => 'before_posts',
			'columns'        => 'auto',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'card_shared',
					'enabled'      => true,
					'title'        => 'Alpha Card Title',
					'description'  => 'Alpha Desc',
					'icon'         => 'book',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => 'https://alpha.example.org/',
					'new_tab'      => true,
				),
			),
		),
		array(
			'id'             => 'sec_beta',
			'enabled'        => true,
			'title'          => 'Beta',
			'description'    => '',
			'position'       => 'after_posts',
			'columns'        => 'auto',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'card_shared',
					'enabled'      => true,
					'title'        => 'Beta Card Title',
					'description'  => 'Beta Desc',
					'icon'         => 'globe',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => 'https://beta.example.org/',
					'new_tab'      => false,
				),
			),
		),
	),
);
$cross_update = $cross_existing['sections'];
$cross_update[0]['cards'][0]['title'] = '<b>Invalid Alpha HTML</b>';
$cross_update[0]['cards'][0]['url']   = 'javascript:alert(1)';
$res_cross                            = snowlight_showcase_validate_submission( $cross_update, $cross_existing, true );
sl_assert( 'Alpha Card Title' === $res_cross['config']['sections'][0]['cards'][0]['title'], 'cross-section same card ID preserves Alpha title without leaking Beta title' );
sl_assert( 'https://alpha.example.org/' === $res_cross['config']['sections'][0]['cards'][0]['url'], 'cross-section same card ID preserves Alpha URL without leaking Beta URL' );
sl_assert( 'Beta Card Title' === $res_cross['config']['sections'][1]['cards'][0]['title'], 'Beta card remains unaffected' );
sl_assert( in_array( 'sec_alpha::card_shared', $res_cross['invalid_ids'], true ) && ! in_array( 'sec_beta::card_shared', $res_cross['invalid_ids'], true ), 'invalid_ids scopes card errors to section_id::card_id' );

// 13. Media Library image hardening: referrerpolicy=no-referrer, medium_large & srcset validation, CDN preservation
$GLOBALS['sl_test_attachments'][200] = array(
	'valid'  => true,
	'url'    => 'https://cdn.example.org/uploads/hero-full.webp?v=2',
	'sizes'  => array(
		'medium_large' => array( 'https://cdn.example.org/uploads/hero%20768.webp?v=2', 768, 432, true ),
		'full'         => array( 'https://cdn.example.org/uploads/hero-full.webp?v=2', 1600, 900, false ),
	),
	'srcset' => 'https://cdn.example.org/uploads/hero%20768.webp?v=2 768w, http://cdn.example.org/insecure.jpg 600w, https://127.0.0.1/private.jpg 400w, https://cdn.example.org/vector.svg 300w, javascript:alert(1) 200w, https://example.test/wp-content/uploads/local-480.webp 480w',
);
$GLOBALS['sl_test_attachments'][201] = array(
	'valid'  => true,
	'url'    => 'https://cdn.example.org/uploads/safe-full.jpg',
	'sizes'  => array(
		'medium_large' => array( 'http://cdn.example.org/unsafe-http-variant.jpg', 768, 432, true ),
		'full'         => array( 'https://cdn.example.org/uploads/safe-full.jpg', 1200, 675, false ),
	),
	'srcset' => 'http://cdn.example.org/unsafe-http-variant.jpg 768w, https://cdn.example.org/uploads/safe-full.jpg 1200w',
);
$GLOBALS['sl_test_attachments'][202] = array(
	'valid' => true,
	'url'   => 'https://127.0.0.1/ssrf.jpg',
	'sizes' => array(
		'medium_large' => array( 'https://127.0.0.1/ssrf-768.jpg', 768, 432, true ),
		'full'         => array( 'https://127.0.0.1/ssrf.jpg', 1200, 675, false ),
	),
);

$media_cfg = array(
	'schema'   => 1,
	'sections' => array(
		array(
			'id'             => 'sec_media',
			'enabled'        => true,
			'title'          => 'CDN Media',
			'description'    => '',
			'position'       => 'before_posts',
			'columns'        => '3',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'card_cdn',
					'enabled'      => true,
					'title'        => 'CDN Card',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'media',
					'image_id'     => 200,
					'image_url'    => '',
					'link_type'    => 'none',
					'post_id'      => 0,
					'url'          => '',
					'new_tab'      => false,
				),
				array(
					'id'           => 'card_fallback',
					'enabled'      => true,
					'title'        => 'Variant Fallback',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'media',
					'image_id'     => 201,
					'image_url'    => '',
					'link_type'    => 'none',
					'post_id'      => 0,
					'url'          => '',
					'new_tab'      => false,
				),
				array(
					'id'           => 'card_blocked',
					'enabled'      => true,
					'title'        => 'Blocked Private IP',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'media',
					'image_id'     => 202,
					'image_url'    => '',
					'link_type'    => 'none',
					'post_id'      => 0,
					'url'          => '',
					'new_tab'      => false,
				),
			),
		),
	),
);
update_option( SNOWLIGHT_SHOWCASE_OPTION, $media_cfg, false );
snowlight_showcase_get_renderable_sections( null, true );
ob_start();
snowlight_render_home_showcase( 'before_posts' );
$html_media = ob_get_clean();

sl_assert( false !== strpos( $html_media, 'src="https://cdn.example.org/uploads/hero%20768.webp?v=2"' ), 'valid public HTTPS CDN medium_large image is preserved' );
sl_assert( false !== strpos( $html_media, 'referrerpolicy="no-referrer"' ), 'Media Library card image emits referrerpolicy=no-referrer' );
sl_assert( false !== strpos( $html_media, 'loading="lazy"' ), 'Media Library card image keeps lazy loading' );
sl_assert( false !== strpos( $html_media, 'width="768" height="432"' ), 'Media Library card image preserves variant dimensions' );
sl_assert( false !== strpos( $html_media, 'https://example.test/wp-content/uploads/local-480.webp 480w' ), 'valid srcset entries are retained' );
sl_assert( false === strpos( $html_media, 'http://cdn.example.org/insecure.jpg' ), 'insecure HTTP CDN srcset entry is stripped' );
sl_assert( false === strpos( $html_media, '127.0.0.1' ), 'private IP URLs are stripped from src and srcset' );
sl_assert( false === strpos( $html_media, 'vector.svg' ), 'SVG srcset entry is stripped' );
sl_assert( false === strpos( $html_media, 'javascript:alert' ), 'javascript: srcset entry is stripped' );
sl_assert( false !== strpos( $html_media, 'src="https://cdn.example.org/uploads/safe-full.jpg"' ), 'unsafe medium_large variant falls back safely to validated full URL' );
sl_assert( false === strpos( $html_media, 'unsafe-http-variant.jpg' ), 'unsafe medium_large variant never renders' );
$media_renderable = snowlight_showcase_get_renderable_sections( 'before_posts' );
sl_assert( 'none' === $media_renderable[0]['cards'][2]['image_type'], 'attachment with only private IP URLs degrades cleanly to no-image' );

// 14. Stale/unavailable post_id placeholder, save preservation, inactive control disabling, and reset formnovalidate
$stale_targets = snowlight_showcase_admin_link_targets( array( 12 ) );
sl_assert( ! isset( $stale_targets['pages'][12] ) && ! isset( $stale_targets['posts'][12] ), 'private page is excluded from selectable link targets' );
ob_start();
snowlight_showcase_render_post_options( $stale_targets, 12 );
$opts_html = ob_get_clean();
sl_assert( false !== strpos( $opts_html, 'value="12" selected disabled data-sl-sc-stale-post="1"' ), 'unavailable saved post_id renders clear selected disabled placeholder' );
sl_assert( false === strpos( $opts_html, 'Private Page' ), 'unavailable post placeholder never leaks private post title' );

$stale_existing = array(
	'schema'   => 1,
	'sections' => array(
		array(
			'id'             => 'sec_stale',
			'enabled'        => true,
			'title'          => 'Stale Link Section',
			'description'    => '',
			'position'       => 'before_posts',
			'columns'        => 'auto',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'card_stale',
					'enabled'      => true,
					'title'        => 'Card With Stale Link',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'post',
					'post_id'      => 12,
					'url'          => '',
					'new_tab'      => false,
				),
			),
		),
	),
);
$stale_js_save = $stale_existing['sections'];
$stale_js_save[0]['cards'][0]['title']   = 'Updated Title';
$stale_js_save[0]['cards'][0]['post_id'] = '12';
$res_stale_js                            = snowlight_showcase_validate_submission( $stale_js_save, $stale_existing, true );
sl_assert( empty( $res_stale_js['errors'] ) && 12 === $res_stale_js['config']['sections'][0]['cards'][0]['post_id'], 'normal JS save preserves unchanged unavailable post_id without error' );
sl_assert( 'Updated Title' === $res_stale_js['config']['sections'][0]['cards'][0]['title'], 'normal JS save still saves sibling edits alongside unavailable post_id' );

$stale_nojs_save = $stale_existing['sections'];
unset( $stale_nojs_save[0]['cards'][0]['post_id'] ); // disabled option omitted in non-JS POST
$res_stale_nojs = snowlight_showcase_validate_submission( $stale_nojs_save, $stale_existing, true );
sl_assert( empty( $res_stale_nojs['errors'] ) && 12 === $res_stale_nojs['config']['sections'][0]['cards'][0]['post_id'], 'normal non-JS save preserves unavailable post_id when disabled option omitted' );

$stale_bad_swap = $stale_existing['sections'];
$stale_bad_swap[0]['cards'][0]['post_id'] = '11'; // switching to a different draft post
$res_stale_swap                           = snowlight_showcase_validate_submission( $stale_bad_swap, $stale_existing, true );
sl_assert( ! empty( $res_stale_swap['errors'] ) && 12 === $res_stale_swap['config']['sections'][0]['cards'][0]['post_id'], 'switching to a different unavailable post_id is still rejected' );

update_option( SNOWLIGHT_SHOWCASE_OPTION, $res_stale_js['config'], false );
snowlight_showcase_get_renderable_sections( null, true );
ob_start();
snowlight_render_home_showcase( 'before_posts' );
$html_stale_front = ob_get_clean();
sl_assert( false !== strpos( $html_stale_front, 'Updated Title' ), 'card with stale post_id still renders its own text safely' );
sl_assert( false === strpos( $html_stale_front, '<a ' ) && false === strpos( $html_stale_front, '?p=12' ), 'frontend never renders link or URL for unavailable post_id' );

ob_start();
snowlight_showcase_admin_render_card( snowlight_showcase_default_card( 'c_dis' ), 0, 0, $stale_targets, false, true );
$card_admin_html = ob_get_clean();
sl_assert( 1 === preg_match( '/<input[^>]*type="url"[^>]*data-sl-sc-field="image_url"[^>]*disabled/', $card_admin_html ), 'inactive external image_url control is disabled in initial admin HTML' );

ob_start();
snowlight_showcase_admin_render();
$admin_form_html = ob_get_clean();
sl_assert( false === strpos( $admin_form_html, '<form' ) && false === strpos( $admin_form_html, 'type="submit"' ), 'embedded showcase has no nested form or separate submit' );
sl_assert( false !== strpos( file_get_contents( dirname( __DIR__ ) . '/inc/admin-settings.php' ), 'name="sl_reset" value="1" type="submit" formnovalidate' ), 'reset button includes formnovalidate so invalid inputs never block confirmed reset' );
sl_assert( false !== strpos( $admin_form_html, 'name="sl_showcase_form_complete" value="1"' ), 'admin form includes end-of-form truncation sentinel' );

// Verify admin-showcase.js source invariants for inactive control disabling and reset handling
$admin_js_src = (string) file_get_contents( dirname( __DIR__ ) . '/assets/js/admin-showcase.js' );
sl_assert( false !== strpos( $admin_js_src, 'ctrl.disabled = !isActive;' ), 'admin-showcase.js disables inactive panel controls to prevent hidden constraint blocking' );
sl_assert( false !== strpos( $admin_js_src, 'resetBtn.formNoValidate = true;' ), 'admin-showcase.js ensures reset button bypasses native constraint validation' );
sl_assert( false !== strpos( $admin_js_src, 'el.options[el.selectedIndex].value' ), 'admin-showcase.js serializer preserves selected value including disabled stale option' );

// Additional bounded ID regressions
// 9. Regression: duplicate section/card IDs with colliding fallbacks & suffixes in get_stored_config()
$dirty_stored = array(
	'schema'   => 1,
	'sections' => array(
		array(
			'id'      => 'dup',
			'enabled' => true,
			'title'   => 'Dirty Sec 1',
			'cards'   => array(
				array( 'id' => 'cdup', 'enabled' => true, 'title' => 'Card 1' ),
				array( 'id' => 'card_1_3_2', 'enabled' => true, 'title' => 'Card 2' ),
				array( 'id' => 'cdup', 'enabled' => true, 'title' => 'Card 3' ),
				array( 'id' => 'card_1_5', 'enabled' => true, 'title' => 'Card 4' ),
				array( 'id' => 'cdup', 'enabled' => true, 'title' => 'Card 5' ),
				array( 'id' => 'card_1_5_1', 'enabled' => true, 'title' => 'Card 6' ),
			),
		),
		array(
			'id'      => 'sec_3_2',
			'enabled' => true,
			'title'   => 'Dirty Sec 2',
			'cards'   => array(
				array( 'id' => 'c_ok', 'enabled' => true, 'title' => 'Sec 2 Card' ),
			),
		),
		array(
			'id'      => 'dup',
			'enabled' => true,
			'title'   => 'Dirty Sec 3',
			'cards'   => array(
				array( 'id' => 'c_sec3', 'enabled' => true, 'title' => 'Sec 3 Card' ),
			),
		),
		array(
			'id'      => 'sec_5',
			'enabled' => true,
			'title'   => 'Dirty Sec 4',
			'cards'   => array(
				array( 'id' => 'c_sec4', 'enabled' => true, 'title' => 'Sec 4 Card' ),
			),
		),
		array(
			'id'      => 'dup',
			'enabled' => true,
			'title'   => 'Dirty Sec 5',
			'cards'   => array(
				array( 'id' => 'c_sec5', 'enabled' => true, 'title' => 'Sec 5 Card' ),
			),
		),
		array(
			'id'      => 'sec_5_1',
			'enabled' => true,
			'title'   => 'Dirty Sec 6',
			'cards'   => array(
				array( 'id' => 'c_sec6', 'enabled' => true, 'title' => 'Sec 6 Card' ),
			),
		),
	),
);
update_option( SNOWLIGHT_SHOWCASE_OPTION, $dirty_stored, false );
$clean_stored = snowlight_showcase_get_stored_config();
$stored_sec_ids = array_column( $clean_stored['sections'], 'id' );
sl_assert( 6 === count( $stored_sec_ids ), 'get_stored_config preserves all 6 sections under duplicate/fallback collision' );
sl_assert( 6 === count( array_unique( $stored_sec_ids ) ), 'get_stored_config yields strictly unique section IDs' );
foreach ( $stored_sec_ids as $sid ) {
	sl_assert( 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $sid ), 'get_stored_config section ID matches format: ' . $sid );
}
sl_assert( 'dup' === $stored_sec_ids[0], 'get_stored_config preserves first dup section ID' );
sl_assert( 'sec_3_2' === $stored_sec_ids[1], 'get_stored_config preserves existing sec_3_2 section ID' );
sl_assert( 'sec_3' === $stored_sec_ids[2], 'get_stored_config assigns deterministic unique fallback for third section' );
sl_assert( 'sec_5' === $stored_sec_ids[3], 'get_stored_config preserves existing sec_5 section ID' );
sl_assert( 'sec_5_2' === $stored_sec_ids[4], 'get_stored_config increments counter past colliding sec_5 and sec_5_1' );
sl_assert( 'sec_5_1' === $stored_sec_ids[5], 'get_stored_config preserves later valid sec_5_1 section ID' );
sl_assert(
	array( 'Dirty Sec 1', 'Dirty Sec 2', 'Dirty Sec 3', 'Dirty Sec 4', 'Dirty Sec 5', 'Dirty Sec 6' ) === array_column( $clean_stored['sections'], 'title' ),
	'get_stored_config preserves section titles and order'
);

$stored_card_ids = array_column( $clean_stored['sections'][0]['cards'], 'id' );
sl_assert( 6 === count( $stored_card_ids ), 'get_stored_config preserves all 6 cards under duplicate/fallback collision' );
sl_assert( 6 === count( array_unique( $stored_card_ids ) ), 'get_stored_config yields strictly unique card IDs' );
foreach ( $stored_card_ids as $cid ) {
	sl_assert( 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $cid ), 'get_stored_config card ID matches format: ' . $cid );
}
sl_assert( 'cdup' === $stored_card_ids[0], 'get_stored_config preserves first cdup card ID' );
sl_assert( 'card_1_3_2' === $stored_card_ids[1], 'get_stored_config preserves existing card_1_3_2 card ID' );
sl_assert( 'card_1_3' === $stored_card_ids[2], 'get_stored_config assigns deterministic unique fallback for third card' );
sl_assert( 'card_1_5' === $stored_card_ids[3], 'get_stored_config preserves existing card_1_5 card ID' );
sl_assert( 'card_1_5_2' === $stored_card_ids[4], 'get_stored_config increments card counter past colliding card_1_5 and card_1_5_1' );
sl_assert( 'card_1_5_1' === $stored_card_ids[5], 'get_stored_config preserves later valid card_1_5_1 card ID' );

snowlight_showcase_get_renderable_sections( null, true );
$renderable_dirty = snowlight_showcase_get_renderable_sections( 'before_posts' );
sl_assert( 6 === count( $renderable_dirty ), 'frontend rendering handles stored duplicate/colliding IDs cleanly without hanging' );

// 10. Regression: POST validate_submission handles duplicate/colliding section & card IDs without losing or clobbering existing values
$existing_for_dup = array(
	'schema'   => 1,
	'sections' => array(
		array(
			'id'             => 'dup',
			'enabled'        => true,
			'title'          => 'Saved First',
			'description'    => 'Saved First Desc',
			'position'       => 'before_posts',
			'columns'        => '3',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'cdup',
					'enabled'      => true,
					'title'        => 'Saved Card 1',
					'description'  => '',
					'icon'         => 'book',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => '/saved-1/',
					'new_tab'      => false,
				),
				array(
					'id'           => 'card_1_3_2',
					'enabled'      => true,
					'title'        => 'Saved Card 2',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => '/saved-2/',
					'new_tab'      => false,
				),
				array(
					'id'           => 'card_1_3',
					'enabled'      => true,
					'title'        => 'Saved Card 3',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => '/saved-3/',
					'new_tab'      => false,
				),
			),
		),
		array(
			'id'             => 'sec_3_2',
			'enabled'        => true,
			'title'          => 'Saved Second',
			'description'    => '',
			'position'       => 'before_posts',
			'columns'        => 'auto',
			'mobile_columns' => '1',
			'cards'          => array(
				array(
					'id'           => 'cdup',
					'enabled'      => true,
					'title'        => 'Saved Sec2 Card',
					'description'  => '',
					'icon'         => '',
					'image_source' => 'none',
					'image_id'     => 0,
					'image_url'    => '',
					'link_type'    => 'url',
					'post_id'      => 0,
					'url'          => '/sec2-card/',
					'new_tab'      => false,
				),
			),
		),
		array(
			'id'             => 'sec_3',
			'enabled'        => true,
			'title'          => 'Saved Third',
			'description'    => '',
			'position'       => 'before_posts',
			'columns'        => 'auto',
			'mobile_columns' => '1',
			'cards'          => array(),
		),
	),
);

$post_dup_payload = array(
	array(
		'id'      => 'dup',
		'enabled' => true,
		'title'   => '<script>bad</script>',
		'cards'   => array(
			array(
				'id'        => 'cdup',
				'enabled'   => true,
				'title'     => '<b>bad</b>',
				'link_type' => 'url',
				'url'       => 'javascript:alert(1)',
			),
			array(
				'id'        => 'card_1_3_2',
				'enabled'   => true,
				'title'     => 'Updated Card 2',
				'link_type' => 'url',
				'url'       => '/updated-2/',
			),
			array(
				'id'        => 'cdup',
				'enabled'   => true,
				'title'     => '<i>dup bad</i>',
				'link_type' => 'url',
				'url'       => 'javascript:alert(2)',
			),
			array(
				'id'      => 'card_1_5',
				'enabled' => true,
				'title'   => 'Card 4',
			),
			array(
				'id'      => 'cdup',
				'enabled' => true,
				'title'   => 'Card 5 Dup',
			),
			array(
				'id'      => 'card_1_5_1',
				'enabled' => true,
				'title'   => 'Card 6 Reserved',
			),
		),
	),
	array(
		'id'      => 'sec_3_2',
		'enabled' => true,
		'title'   => 'Updated Second',
		'cards'   => array(
			array(
				'id'        => 'cdup',
				'enabled'   => true,
				'title'     => '<b>bad sec2</b>',
				'link_type' => 'url',
				'url'       => '/sec2-card/',
			),
		),
	),
	array(
		'id'      => 'dup',
		'enabled' => true,
		'title'   => '<b>dup sec bad</b>',
		'cards'   => array(),
	),
	array(
		'id'      => '',
		'enabled' => true,
		'title'   => 'New Section Without ID',
		'cards'   => array(),
	),
	array(
		'id'      => 'sec_4',
		'enabled' => true,
		'title'   => 'Existing Sec 4',
		'cards'   => array(),
	),
);

$res_dup = snowlight_showcase_validate_submission( $post_dup_payload, $existing_for_dup, true );
$post_secs = $res_dup['config']['sections'];
$post_sec_ids = array_column( $post_secs, 'id' );
sl_assert( 5 === count( $post_sec_ids ), 'POST duplicate submission keeps all 5 sections' );
sl_assert( 5 === count( array_unique( $post_sec_ids ) ), 'POST duplicate submission produces strictly unique section IDs' );
foreach ( $post_sec_ids as $sid ) {
	sl_assert( 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $sid ), 'POST section ID matches format: ' . $sid );
}
sl_assert( 'dup' === $post_sec_ids[0], 'POST preserves first dup section ID' );
sl_assert( 'Saved First' === $post_secs[0]['title'], 'POST preserves previous valid title for first dup section' );
sl_assert( 'sec_3_2' === $post_sec_ids[1], 'POST preserves sec_3_2 section ID' );
sl_assert( 'Updated Second' === $post_secs[1]['title'], 'POST updates valid title on sec_3_2 section' );
sl_assert( 'sec_3_1' === $post_sec_ids[2], 'POST resolves third dup section avoiding sec_3 and sec_3_2' );
sl_assert( '' === $post_secs[2]['title'], 'POST duplicate section does not steal previous title from original dup or sec_3' );
sl_assert( 'sec_4_1' === $post_sec_ids[3], 'POST missing ID does not steal sec_4 from subsequent section' );
sl_assert( 'sec_4' === $post_sec_ids[4], 'POST preserves subsequent valid sec_4 section ID' );

$post_card_ids = array_column( $post_secs[0]['cards'], 'id' );
sl_assert( 6 === count( $post_card_ids ), 'POST keeps all 6 cards in section 1' );
sl_assert( 6 === count( array_unique( $post_card_ids ) ), 'POST produces strictly unique card IDs in section 1' );
foreach ( $post_card_ids as $cid ) {
	sl_assert( 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $cid ), 'POST card ID matches format: ' . $cid );
}
sl_assert( 'cdup' === $post_card_ids[0], 'POST preserves first cdup card ID' );
sl_assert( 'Saved Card 1' === $post_secs[0]['cards'][0]['title'], 'POST preserves previous valid title for first cdup card' );
sl_assert( '/saved-1/' === $post_secs[0]['cards'][0]['url'], 'POST preserves previous valid URL for first cdup card' );
sl_assert( 'card_1_3_2' === $post_card_ids[1], 'POST preserves existing card_1_3_2 card ID' );
sl_assert( 'Updated Card 2' === $post_secs[0]['cards'][1]['title'], 'POST updates valid title on card_1_3_2' );
sl_assert( 'card_1_3_1' === $post_card_ids[2], 'POST resolves third dup card avoiding card_1_3 and card_1_3_2' );
sl_assert( '' === $post_secs[0]['cards'][2]['title'], 'POST duplicate card does not steal previous title from first cdup or card_1_3' );
sl_assert( '' === $post_secs[0]['cards'][2]['url'], 'POST duplicate card does not steal previous URL from first cdup or card_1_3' );
sl_assert( 'card_1_5' === $post_card_ids[3], 'POST preserves existing card_1_5 card ID' );
sl_assert( 'card_1_5_2' === $post_card_ids[4], 'POST increments card counter past colliding card_1_5 and card_1_5_1' );
sl_assert( 'card_1_5_1' === $post_card_ids[5], 'POST preserves subsequent valid card_1_5_1 card ID' );
sl_assert( 'Saved Sec2 Card' === $post_secs[1]['cards'][0]['title'], 'POST scopes card previous values per section so same card ID in section 2 is not clobbered' );

// 11. Helper edge cases: 32-char fallback truncation & '0' ID handling
$long_base = str_repeat( 'a', 32 );
$edge_seen = array( 'dup' => true, $long_base => true );
$edge_res  = snowlight_showcase_allocate_unique_id( 'dup', $long_base, $edge_seen );
sl_assert( ! $edge_res['preserved'], 'helper marks colliding ID as not preserved' );
sl_assert( 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $edge_res['id'] ), 'helper keeps counter fallback within 32-char ID spec' );
sl_assert( $long_base !== $edge_res['id'] && 'dup' !== $edge_res['id'], 'helper generates distinct ID for max-length base collision' );

$zero_seen = array();
$z1        = snowlight_showcase_allocate_unique_id( '0', 'sec_1', $zero_seen );
$z2        = snowlight_showcase_allocate_unique_id( '0', 'sec_2', $zero_seen );
sl_assert( '0' === $z1['id'] && $z1['preserved'], 'helper preserves valid numeric string ID "0"' );
sl_assert( 'sec_2' === $z2['id'] && ! $z2['preserved'], 'helper deduplicates second "0" ID cleanly' );


// Summary
echo "Showcase tests: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
