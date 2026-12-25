<?php
/**
 * Isolated PHP unit & security test suite for SnowLight local user avatars,
 * third-party plugin detection, optional static CDN.
 *
 * Run with: php tests/run-php-tests.php
 */

declare(strict_types=1);

error_reporting( E_ALL );

$ROOT     = realpath( __DIR__ . '/..' );
$TMP_BASE = sys_get_temp_dir() . '/snowlight-test-' . bin2hex( random_bytes( 6 ) );
$WP_CORE  = $TMP_BASE . '/wp-core';
$WP_INC   = $WP_CORE . '/wp-includes';
$WP_ADM   = $WP_CORE . '/wp-admin';
$UPLOADS  = $TMP_BASE . '/uploads';
$PLUGINS  = $TMP_BASE . '/plugins';

foreach ( array( $WP_INC, $WP_ADM, $UPLOADS, $PLUGINS ) as $dir ) {
	mkdir( $dir, 0777, true );
}

define( 'ABSPATH', $WP_CORE . '/' );
define( 'WPINC', 'wp-includes' );

// Minimal WordPress test harness state.
$SL_TEST = array(
	'options'     => array(
		'show_avatars'   => 1,
		'avatar_default' => 'mystery',
		'active_plugins' => array(),
	),
	'theme_mods'  => array(
		'snowlight_registered_avatar_source' => 'prefer_local',
		'snowlight_cdn_mode'                 => 'local',
		'snowlight_cdn_custom_base'          => '',
	),
	'home_url'    => 'https://blog.example.com',
	'uploads_dir' => $UPLOADS,
	'uploads_url' => 'https://blog.example.com/wp-content/uploads',
	'theme_dir'   => $ROOT,
	'theme_ver'   => '1.0.1',
	'is_admin'    => false,
	'is_preview'  => false,
	'current_uid' => 1,
	'caps'        => array(
		'edit_user'    => true,
		'upload_files' => true,
		'read_post'    => true,
	),
	'posts'       => array(),
	'post_meta'   => array(),
	'attach_file' => array(),
	'attach_meta' => array(),
	'users'       => array(),
	'user_meta'   => array(),
	'comment_meta'=> array(),
	'deleted'     => array(),
	'next_id'     => 1000,
);

$wp_filter = array();
$pagenow   = 'index.php';

class WP_Error {
	public $code;
	public $message;
	public function __construct( $code = '', $message = '' ) {
		$this->code    = (string) $code;
		$this->message = (string) $message;
	}
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}

class WP_Post {
	public $ID            = 0;
	public $post_type     = 'post';
	public $post_status   = 'publish';
	public $post_password = '';
	public $post_parent   = 0;
	public $post_author   = 1;
	public $post_mime_type = '';
	public function __construct( array $props = array() ) {
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
	}
}

class WP_User {
	public $ID           = 0;
	public $user_email   = '';
	public $display_name = '';
	public $user_login   = '';
	public function __construct( array $props = array() ) {
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
	}
}

class WP_Comment {
	public $comment_ID           = 0;
	public $comment_post_ID      = 0;
	public $comment_approved     = '1';
	public $comment_type         = 'comment';
	public $user_id              = 0;
	public $comment_author_email = '';
	public function __construct( array $props = array() ) {
		foreach ( $props as $k => $v ) {
			$this->$k = $v;
		}
	}
}

class Snowlight_Test_Image_Editor {
	private $path;
	public $last_crop = null;
	public function __construct( string $path ) { $this->path = $path; }
	public function crop( $x, $y, $w, $h, $dst_w = null, $dst_h = null, $src_abs = false ) {
		$this->last_crop = compact( 'x', 'y', 'w', 'h', 'dst_w', 'dst_h', 'src_abs' );
		return true;
	}
	public function save( $dest ) {
		copy( $this->path, $dest );
		return array(
			'path'      => $dest,
			'mime-type' => 'image/png',
			'width'     => (int) ( $this->last_crop['dst_w'] ?? 128 ),
			'height'    => (int) ( $this->last_crop['dst_h'] ?? 128 ),
		);
	}
}

function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function __( $text, $domain = '' ) { unset( $domain ); return (string) $text; }
function esc_html__( $text, $domain = '' ) { return __( $text, $domain ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( __( $text, $domain ) ); }
function esc_attr_e( $text, $domain = '' ) { echo esc_attr( __( $text, $domain ) ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url, $protocols = null ) { return esc_url_raw( $url, $protocols ); }
function esc_url_raw( $url, $protocols = null ) {
	$url = trim( (string) $url );
	if ( '' === $url ) return '';
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) return '';
	$allowed = is_array( $protocols ) ? $protocols : array( 'http', 'https' );
	if ( ! in_array( strtolower( $parts['scheme'] ), $allowed, true ) ) return '';
	return $url;
}
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function wp_normalize_path( $path ) { return preg_replace( '|(?<=.)/+|', '/', str_replace( '\\', '/', (string) $path ) ); }
function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; }
function wp_basename( $path ) { return basename( (string) $path ); }
function wp_unslash( $value ) { return $value; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function add_query_arg( $key, $val, $url ) {
	$sep = false === strpos( $url, '?' ) ? '?' : '&';
	return $url . $sep . rawurlencode( (string) $key ) . '=' . rawurlencode( (string) $val );
}
function get_template_directory() { global $SL_TEST; return $SL_TEST['theme_dir']; }
function get_template_directory_uri() { global $SL_TEST; return $SL_TEST['home_url'] . '/wp-content/themes/snowlight'; }
function get_template() { return 'snowlight'; }
function wp_get_theme( $stylesheet = '' ) {
	unset( $stylesheet );
	return new class {
		public function get( $k ) {
			global $SL_TEST;
			return 'Version' === $k ? $SL_TEST['theme_ver'] : '';
		}
	};
}
function home_url( $path = '' ) { global $SL_TEST; return rtrim( $SL_TEST['home_url'], '/' ) . '/' . ltrim( (string) $path, '/' ); }
function admin_url( $path = '' ) { return home_url( 'wp-admin/' . ltrim( (string) $path, '/' ) ); }
function is_admin() { global $SL_TEST; return (bool) $SL_TEST['is_admin']; }
function is_customize_preview() { global $SL_TEST; return (bool) $SL_TEST['is_preview']; }
function is_multisite() { return false; }
function get_option( $k, $default = false ) { global $SL_TEST; return array_key_exists( $k, $SL_TEST['options'] ) ? $SL_TEST['options'][ $k ] : $default; }
function get_site_option( $k, $default = false ) { return get_option( $k, $default ); }
function get_theme_mod( $k, $default = false ) { global $SL_TEST; return array_key_exists( $k, $SL_TEST['theme_mods'] ) ? $SL_TEST['theme_mods'][ $k ] : $default; }
function get_current_user_id() { global $SL_TEST; return (int) $SL_TEST['current_uid']; }
function current_user_can( $cap, ...$args ) {
	global $SL_TEST;
	if ( isset( $SL_TEST['caps'][ $cap ] ) && is_callable( $SL_TEST['caps'][ $cap ] ) ) {
		return (bool) $SL_TEST['caps'][ $cap ]( ...$args );
	}
	return ! empty( $SL_TEST['caps'][ $cap ] );
}
function wp_get_upload_dir() {
	global $SL_TEST;
	return array(
		'basedir' => $SL_TEST['uploads_dir'],
		'baseurl' => $SL_TEST['uploads_url'],
		'path'    => $SL_TEST['uploads_dir'],
		'url'     => $SL_TEST['uploads_url'],
		'error'   => false,
	);
}
function wp_upload_dir() { return wp_get_upload_dir(); }
function _wp_upload_dir() {
	global $SL_TEST;
	$native = wp_get_upload_dir();
	$native['baseurl'] = $native['url'] = $SL_TEST['native_uploads_url'] ?? $SL_TEST['uploads_url'];
	return $native;
}
class Snowlight_Test_Json_Response extends RuntimeException {
	public $success;
	public $data;
	public $status;
	public function __construct( $success, $data, $status ) {
		$this->success = $success;
		$this->data = $data;
		$this->status = $status;
	}
}
function wp_send_json_error( $data = null, $status = null ) { throw new Snowlight_Test_Json_Response( false, $data, $status ); }
function wp_send_json_success( $data = null, $status = null ) { throw new Snowlight_Test_Json_Response( true, $data, $status ); }
function sl_test_avatar_preview( $attachment_id, $user_id, $nonce ) {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'attachment_id' => (string) $attachment_id, 'user_id' => (string) $user_id, 'nonce' => $nonce, 'preview_only' => '1' );
	try {
		snowlight_ajax_crop_user_avatar();
	} catch ( Snowlight_Test_Json_Response $response ) {
		return $response;
	}
	throw new RuntimeException( 'Preview did not return JSON' );
}
function wp_unique_filename( $dir, $filename ) {
	$path = rtrim( $dir, '/' ) . '/' . $filename;
	if ( ! file_exists( $path ) ) return $filename;
	return 'dup-' . bin2hex( random_bytes( 3 ) ) . '-' . $filename;
}
function wp_generate_password( $len = 12, $special = true, $extra = false ) {
	unset( $special, $extra );
	return substr( bin2hex( random_bytes( max( 1, (int) ceil( $len / 2 ) ) ) ), 0, (int) $len );
}
function wp_create_nonce( $action ) { return hash_hmac( 'sha256', (string) $action, 'test-secret' ); }
function wp_verify_nonce( $nonce, $action ) { return is_string( $nonce ) && hash_equals( wp_create_nonce( $action ), $nonce ) ? 1 : false; }
function wp_nonce_field( $action, $name ) { echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '">'; }
function add_filter( $tag, $cb, $priority = 10, $accepted = 1 ) {
	global $wp_filter;
	if ( ! isset( $wp_filter[ $tag ] ) ) {
		$wp_filter[ $tag ] = (object) array( 'callbacks' => array() );
	}
	$wp_filter[ $tag ]->callbacks[ $priority ][] = array( 'function' => $cb, 'accepted_args' => $accepted );
	ksort( $wp_filter[ $tag ]->callbacks );
	return true;
}
function add_action( $tag, $cb, $priority = 10, $accepted = 1 ) { return add_filter( $tag, $cb, $priority, $accepted ); }
function remove_filter( $tag, $callback, $priority = 10 ) { global $wp_filter; foreach ( $wp_filter[ $tag ]->callbacks[ $priority ] ?? array() as $i => $entry ) { if ( $entry['function'] === $callback ) { unset( $wp_filter[ $tag ]->callbacks[ $priority ][ $i ] ); return true; } } return false; }
function remove_all_filters( $tag ) { global $wp_filter; unset( $wp_filter[ $tag ] ); }
function apply_filters( $tag, $value, ...$args ) {
	global $wp_filter;
	if ( empty( $wp_filter[ $tag ]->callbacks ) ) return $value;
	foreach ( $wp_filter[ $tag ]->callbacks as $group ) {
		foreach ( $group as $entry ) {
			$fn = $entry['function'];
			$n  = (int) $entry['accepted_args'];
			$call_args = array_slice( array_merge( array( $value ), $args ), 0, max( 1, $n ) );
			$value = $fn( ...$call_args );
		}
	}
	return $value;
}
function get_post( $id ) { global $SL_TEST; return $SL_TEST['posts'][ (int) $id ] ?? null; }
function get_post_type( $id ) { $p = get_post( $id ); return $p ? $p->post_type : false; }
function get_post_mime_type( $id ) { $p = get_post( $id ); return $p ? $p->post_mime_type : false; }
function is_post_type_viewable( $type ) { return in_array( $type, array( 'post', 'page' ), true ); }
function get_attached_file( $id, $unfiltered = false ) { unset( $unfiltered ); global $SL_TEST; return $SL_TEST['attach_file'][ (int) $id ] ?? false; }
function wp_get_attachment_url( $id ) {
	global $SL_TEST;
	$file = get_attached_file( $id );
	if ( ! $file ) return false;
	return $SL_TEST['uploads_url'] . '/' . basename( $file );
}
function wp_get_attachment_image_src( $id, $size = 'thumbnail' ) {
	unset( $size );
	$url = wp_get_attachment_url( $id );
	if ( ! $url ) return false;
	$meta = wp_get_attachment_metadata( $id );
	return array( $url, (int) ( $meta['width'] ?? 128 ), (int) ( $meta['height'] ?? 128 ), false );
}
function wp_get_attachment_metadata( $id ) { global $SL_TEST; return $SL_TEST['attach_meta'][ (int) $id ] ?? array(); }
function wp_update_attachment_metadata( $id, $meta ) { global $SL_TEST; $SL_TEST['attach_meta'][ (int) $id ] = $meta; return true; }
function wp_generate_attachment_metadata( $id, $file ) {
	unset( $id );
	$info = wp_getimagesize( $file );
	return array( 'width' => (int) ( $info[0] ?? 128 ), 'height' => (int) ( $info[1] ?? 128 ) );
}
function wp_insert_attachment( $args, $file = '', $parent = 0, $wp_error = false ) {
	unset( $parent, $wp_error );
	global $SL_TEST;
	$id = ++$SL_TEST['next_id'];
	$SL_TEST['posts'][ $id ]       = new WP_Post( array(
		'ID'             => $id,
		'post_type'      => 'attachment',
		'post_status'    => $args['post_status'] ?? 'inherit',
		'post_mime_type' => $args['post_mime_type'] ?? 'image/png',
	) );
	$SL_TEST['attach_file'][ $id ] = $file;
	return $id;
}
function wp_delete_attachment( $id, $force = false ) {
	unset( $force );
	global $SL_TEST;
	$SL_TEST['deleted'][] = (int) $id;
	unset( $SL_TEST['posts'][ (int) $id ], $SL_TEST['attach_file'][ (int) $id ], $SL_TEST['post_meta'][ (int) $id ] );
	return true;
}
function get_post_meta( $id, $key, $single = false ) {
	global $SL_TEST;
	$val = $SL_TEST['post_meta'][ (int) $id ][ $key ] ?? '';
	return $single ? $val : array( $val );
}
function update_post_meta( $id, $key, $val ) { global $SL_TEST; $SL_TEST['post_meta'][ (int) $id ][ $key ] = $val; return true; }
function get_user_meta( $uid, $key, $single = false ) {
	global $SL_TEST;
	$val = $SL_TEST['user_meta'][ (int) $uid ][ $key ] ?? '';
	return $single ? $val : array( $val );
}
function update_user_meta( $uid, $key, $val ) { global $SL_TEST; $SL_TEST['user_meta'][ (int) $uid ][ $key ] = $val; return true; }
function delete_user_meta( $uid, $key ) { global $SL_TEST; unset( $SL_TEST['user_meta'][ (int) $uid ][ $key ] ); return true; }
function get_userdata( $uid ) { global $SL_TEST; return $SL_TEST['users'][ (int) $uid ] ?? false; }
function get_user_by( $field, $value ) {
	global $SL_TEST;
	foreach ( $SL_TEST['users'] as $u ) {
		if ( 'email' === $field && 0 === strcasecmp( $u->user_email, (string) $value ) ) return $u;
		if ( 'id' === $field && (int) $u->ID === (int) $value ) return $u;
	}
	return false;
}
function get_users( array $args = array() ) {
	global $SL_TEST;
	$out     = array();
	$exclude = array_map( 'intval', (array) ( $args['exclude'] ?? array() ) );
	foreach ( $SL_TEST['user_meta'] as $uid => $meta ) {
		if ( in_array( (int) $uid, $exclude, true ) ) continue;
		if ( isset( $args['meta_key'], $args['meta_value'] ) && isset( $meta[ $args['meta_key'] ] ) && (string) $meta[ $args['meta_key'] ] === (string) $args['meta_value'] ) {
			$out[] = (int) $uid;
		}
	}
	return $out;
}
function wp_check_filetype_and_ext( $file, $filename, $mimes = null ) {
	unset( $file );
	$ext = strtolower( (string) pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
	$map = is_array( $mimes ) ? $mimes : array( 'png' => 'image/png', 'jpg|jpeg|jpe' => 'image/jpeg', 'svg' => 'image/svg+xml' );
	foreach ( $map as $exts => $mime ) {
		if ( in_array( $ext, explode( '|', $exts ), true ) ) {
			return array( 'ext' => $ext, 'type' => $mime, 'proper_filename' => false );
		}
	}
	return array( 'ext' => false, 'type' => false, 'proper_filename' => false );
}
function wp_get_image_mime( $file ) {
	$bytes = is_readable( $file ) ? file_get_contents( $file, false, null, 0, 16 ) : '';
	if ( 0 === strpos( (string) $bytes, "\x89PNG\r\n\x1a\n" ) ) return 'image/png';
	if ( 0 === strpos( (string) $bytes, "\xFF\xD8\xFF" ) ) return 'image/jpeg';
	if ( false !== stripos( (string) $bytes, '<svg' ) ) return 'image/svg+xml';
	return false;
}
function wp_getimagesize( $file ) {
	$info = @getimagesize( $file );
	return is_array( $info ) ? $info : false;
}
function wp_get_image_editor( $file ) { return new Snowlight_Test_Image_Editor( $file ); }
function get_comment_meta( $id, $key, $single = false ) { global $SL_TEST; return $SL_TEST['comment_meta'][ (int) $id ][ $key ] ?? ''; }
function get_avatar_data( $id_or_email, $args = array() ) {
	$args = array_merge( array( 'size' => 96, 'default' => 'mystery', 'rating' => 'g', 'url' => false, 'found_avatar' => false ), is_array( $args ) ? $args : array() );
	$args = apply_filters( 'pre_get_avatar_data', $args, $id_or_email );
	if ( empty( $args['url'] ) ) {
		$email = '';
		if ( is_int( $id_or_email ) ) {
			$u = get_userdata( $id_or_email );
			$email = $u ? $u->user_email : '';
		} elseif ( $id_or_email instanceof WP_User ) {
			$email = $id_or_email->user_email;
		} elseif ( $id_or_email instanceof WP_Comment ) {
			$email = $id_or_email->comment_author_email;
		} elseif ( is_string( $id_or_email ) ) {
			$email = $id_or_email;
		}
		$hash = '' !== $email ? md5( strtolower( trim( $email ) ) ) : '';
		$args['url'] = 'https://secure.gravatar.com/avatar/' . $hash . '?s=' . (int) $args['size'] . '&d=' . rawurlencode( (string) $args['default'] ) . '&r=g';
	}
	return apply_filters( 'get_avatar_data', $args, $id_or_email );
}
function get_avatar_url( $id_or_email, $args = array() ) {
	$data = get_avatar_data( $id_or_email, $args );
	return apply_filters( 'get_avatar_url', $data['url'] ?? '', $id_or_email, $data );
}
function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ) {
	$args['size']    = $size;
	$args['default'] = '' !== $default ? $default : 'mystery';
	$pre             = apply_filters( 'pre_get_avatar', null, $id_or_email, $args );
	if ( is_string( $pre ) ) return $pre;
	$url  = get_avatar_url( $id_or_email, $args );
	$html = '' !== $url ? '<img src="' . esc_url( $url ) . '" width="' . (int) $size . '" height="' . (int) $size . '" alt="' . esc_attr( $alt ) . '">' : '';
	return apply_filters( 'get_avatar', $html, $id_or_email, $size, $default, $alt, $args );
}
function snowlight_sanitize_registered_avatar_source( $value ) { return in_array( $value, array( 'prefer_local', 'gravatar', 'local' ), true ) ? $value : 'prefer_local'; }

// Load actual theme modules under test.
require_once $ROOT . '/inc/gallery.php';
require_once $ROOT . '/inc/avatars.php';
require_once $ROOT . '/inc/user-avatar-admin.php';
require_once $ROOT . '/inc/static-cdn.php';

// Generate a mathematically valid 64x64 RGB PNG using standard PNG chunks and zlib.
function sl_test_make_png( int $w, int $h ): string {
	$chunk = static function ( string $type, string $data ): string {
		return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
	};
	$ihdr = pack( 'NNCCCCC', $w, $h, 8, 2, 0, 0, 0 );
	$raw  = '';
	$row  = "\x00" . str_repeat( "\x4a\x90\xc2", $w );
	for ( $y = 0; $y < $h; $y++ ) {
		$raw .= $row;
	}
	return "\x89PNG\r\n\x1a\n"
		. $chunk( 'IHDR', $ihdr )
		. $chunk( 'IDAT', gzcompress( $raw ) )
		. $chunk( 'IEND', '' );
}

$PNG_64 = sl_test_make_png( 64, 64 );
$valid_png = $UPLOADS . '/photo-valid.png';
file_put_contents( $valid_png, $PNG_64 );
$valid_png_2 = $UPLOADS . '/photo-second.png';
file_put_contents( $valid_png_2, $PNG_64 );
$svg_file = $UPLOADS . '/malicious.svg';
file_put_contents( $svg_file, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );
$outside_png = $TMP_BASE . '/outside.png';
file_put_contents( $outside_png, $PNG_64 );

// Seed users & attachments.
$SL_TEST['users'][1] = new WP_User( array( 'ID' => 1, 'user_email' => 'alice@example.com', 'display_name' => 'Alice', 'user_login' => 'alice' ) );
$SL_TEST['users'][2] = new WP_User( array( 'ID' => 2, 'user_email' => 'bob@example.com', 'display_name' => 'Bob', 'user_login' => 'bob' ) );

$SL_TEST['posts'][10]       = new WP_Post( array( 'ID' => 10, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) );
$SL_TEST['attach_file'][10] = $valid_png;
$SL_TEST['attach_meta'][10] = array( 'width' => 64, 'height' => 64 );

$SL_TEST['posts'][11]       = new WP_Post( array( 'ID' => 11, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/svg+xml' ) );
$SL_TEST['attach_file'][11] = $svg_file;
$SL_TEST['attach_meta'][11] = array( 'width' => 64, 'height' => 64 );

$SL_TEST['posts'][12]       = new WP_Post( array( 'ID' => 12, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) );
$SL_TEST['attach_file'][12] = $outside_png;
$SL_TEST['attach_meta'][12] = array( 'width' => 64, 'height' => 64 );

$SL_TEST['posts'][13]       = new WP_Post( array( 'ID' => 13, 'post_type' => 'post', 'post_status' => 'private' ) );
$SL_TEST['posts'][14]       = new WP_Post( array( 'ID' => 14, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/png', 'post_parent' => 13 ) );
$SL_TEST['attach_file'][14] = $valid_png_2;
$SL_TEST['attach_meta'][14] = array( 'width' => 64, 'height' => 64 );

// Create simulated WP Core hook file and third-party plugin hook file for reflection detection tests.
file_put_contents( $WP_INC . '/core-avatar-hook.php', "<?php\nfunction wp_core_dummy_avatar_filter(\$data){ return \$data; }\n" );
require_once $WP_INC . '/core-avatar-hook.php';
file_put_contents( $PLUGINS . '/third-party-avatar.php', "<?php\nfunction third_party_custom_avatar_url(\$url){ return 'https://blog.example.com/wp-content/uploads/photo-valid.png'; }\nfunction third_party_html_avatar(\$html){ return '<img src=\"https://blog.example.com/wp-content/uploads/photo-second.png\" alt=\"\">'; }\n" );
require_once $PLUGINS . '/third-party-avatar.php';

$passed = 0;
$failed = 0;

function sl_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
		echo "[PASS] {$label}\n";
	} else {
		++$failed;
		echo "[FAIL] {$label}\n";
	}
}

// =========================================================================
// 1. Plugin detection tests (including WP Core non-false-positive check)
// =========================================================================
add_filter( 'get_avatar_data', 'wp_core_dummy_avatar_filter', 10, 1 );
sl_assert( false === snowlight_has_external_avatar_plugin(), 'Core wp-includes hook and SnowLight hooks do not trigger false positive' );

foreach ( array(
	'simple-local-avatars/simple-local-avatars.php',
	'one-user-avatar/one-user-avatar.php',
	'metronet-profile-picture/metronet-profile-picture.php',
	'avatar-manager/avatar-manager.php',
	'basic-user-avatars/init.php',
	'local-profile-pics/local-profile-pics.php',
) as $slug ) {
	$SL_TEST['options']['active_plugins'] = array( $slug );
	sl_assert( true === snowlight_has_external_avatar_plugin(), "Detects active known plugin: {$slug}" );
}
$SL_TEST['options']['active_plugins'] = array();

add_filter( 'get_avatar_url', 'third_party_custom_avatar_url', 10, 1 );
sl_assert( true === snowlight_has_external_avatar_plugin(), 'Detects third-party plugin hook on get_avatar_url' );

add_filter( 'snowlight_ignored_avatar_hook_callbacks', static function () { return array( 'third_party_custom_avatar_url' ); } );
sl_assert( false === snowlight_has_external_avatar_plugin(), 'Developer ignore filter excludes named callback' );
remove_all_filters( 'snowlight_ignored_avatar_hook_callbacks' );
remove_all_filters( 'get_avatar_url' );

add_filter( 'snowlight_has_external_avatar_plugin', static function () { return true; } );
sl_assert( true === snowlight_has_external_avatar_plugin(), 'Developer snowlight_has_external_avatar_plugin filter overrides detection' );
remove_all_filters( 'snowlight_has_external_avatar_plugin' );

// =========================================================================
// 2. Attachment validation, crop bounds, derived attachment, permissions & cleanup
// =========================================================================
sl_assert( 10 === snowlight_validate_local_avatar_attachment( 10, true ), 'Accepts valid local raster PNG attachment' );
sl_assert( 0 === snowlight_validate_local_avatar_attachment( 11, true ), 'Rejects SVG attachment' );
sl_assert( 0 === snowlight_validate_local_avatar_attachment( 12, true ), 'Rejects file outside uploads basedir' );
sl_assert( 0 === snowlight_validate_local_avatar_attachment( 14, true ), 'Rejects attachment belonging to private parent post' );
sl_assert( 0 === snowlight_validate_local_avatar_attachment( 99999, true ), 'Rejects forged/missing attachment ID' );
sl_assert( 0 === snowlight_validate_local_avatar_attachment( '10;drop', true ), 'Rejects malformed string ID' );

$SL_TEST['caps']['read_post'] = false;
sl_assert( 0 === snowlight_validate_local_avatar_attachment( 10, true ), 'Rejects attachment when read_post capability is denied' );
$SL_TEST['caps']['read_post'] = true;

// A media CDN rewrites both the attachment URL and upload_dir URL; native WP mapping remains intact.
$SL_TEST['native_uploads_url'] = $SL_TEST['uploads_url'];
$SL_TEST['uploads_url'] = 'https://cdn.example.com/media';
sl_assert( 10 === snowlight_validate_local_avatar_attachment( 10, true ), 'CDN URL rewrite does not reject verified local media' );
sl_assert( 'https://blog.example.com/wp-content/uploads/photo-valid.png' === snowlight_avatar_attachment_local_url( 10 ), 'CDN rewrite resolves attachment from native configured same-origin mapping' );
$preview_nonce = wp_create_nonce( 'snowlight_user_avatar_crop_1' );
$response = sl_test_avatar_preview( 10, 1, $preview_nonce );
sl_assert( $response->success && 64 === $response->data['width'] && 64 === $response->data['height'] && 'https://blog.example.com/wp-content/uploads/photo-valid.png' === $response->data['url'], 'Preview returns local verified URL and real image dimensions' );
$response = sl_test_avatar_preview( 10, 1, 'bad' );
sl_assert( ! $response->success && 403 === $response->status, 'Preview rejects invalid nonce' );
$response = sl_test_avatar_preview( 10, 1, wp_create_nonce( 'snowlight_user_avatar_crop_2' ) );
sl_assert( ! $response->success && 403 === $response->status, 'Preview rejects nonce bound to different user' );
foreach ( array( 'edit_user', 'upload_files', 'read_post' ) as $cap ) {
	$SL_TEST['caps'][ $cap ] = false;
	$response = sl_test_avatar_preview( 10, 1, $preview_nonce );
	sl_assert( ! $response->success, "Preview rejects missing {$cap} capability" );
	$SL_TEST['caps'][ $cap ] = true;
}
$SL_TEST['posts'][15] = new WP_Post( array( 'ID' => 15, 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image/png' ) );
$SL_TEST['attach_file'][15] = $UPLOADS . '/not-on-disk.png';
$response = sl_test_avatar_preview( 15, 1, $preview_nonce );
sl_assert( ! $response->success && 400 === $response->status && false !== strpos( $response->data['message'], '原头像不会更改' ), 'Pure remote media preview explicitly rejects missing local original' );
$response = sl_test_avatar_preview( 14, 1, $preview_nonce );
sl_assert( ! $response->success && 400 === $response->status, 'Preview rejects private-parent attachment' );
$SL_TEST['options']['active_plugins'] = array( 'simple-local-avatars/simple-local-avatars.php' );
$response = sl_test_avatar_preview( 10, 1, $preview_nonce );
sl_assert( ! $response->success && 403 === $response->status, 'Known avatar plugin suppresses built-in preview endpoint' );
$SL_TEST['options']['active_plugins'] = array();
$SL_TEST['native_uploads_url'] = 'https://blog.example.com/custom/media/sites/7';
sl_assert( 'https://blog.example.com/custom/media/sites/7/photo-valid.png' === snowlight_avatar_attachment_local_url( 10 ), 'Native nested/custom multisite-style upload URL mapping preserved' );
$SL_TEST['native_uploads_url'] = 'https://another.example.com/remote-storage';
sl_assert( '' === snowlight_avatar_attachment_local_url( 10 ), 'No fabricated same-origin URL when native and filtered mappings both external' );
$SL_TEST['uploads_url'] = 'https://blog.example.com/wp-content/uploads';
unset( $SL_TEST['native_uploads_url'] );
$_POST = array();

sl_assert( ! is_wp_error( snowlight_avatar_validate_crop_box( 64, 64, array( 'x' => 0, 'y' => 0, 'width' => 64, 'height' => 64 ) ) ), 'Accepts valid square crop box' );
sl_assert( is_wp_error( snowlight_avatar_validate_crop_box( 64, 64, array( 'x' => 30, 'y' => 0, 'width' => 40, 'height' => 40 ) ) ), 'Rejects out-of-bounds crop box' );
sl_assert( is_wp_error( snowlight_avatar_validate_crop_box( 64, 64, array( 'x' => -1, 'y' => 0, 'width' => 32, 'height' => 32 ) ) ), 'Rejects negative crop coordinate' );
sl_assert( is_wp_error( snowlight_avatar_validate_crop_box( 64, 64, array( 'x' => 0, 'y' => 0, 'width' => 60, 'height' => 30 ) ) ), 'Rejects non-square crop box' );

// Create independent derived square avatar.
$derived = snowlight_create_derived_square_avatar( 10, 1, array( 'x' => 8, 'y' => 8, 'width' => 48, 'height' => 48 ) );
sl_assert( ! is_wp_error( $derived ) && $derived['attachment_id'] !== 10, 'Creates independent derived square attachment without touching original ID' );
$derived_id = (int) $derived['attachment_id'];
sl_assert( 1 === (int) get_post_meta( $derived_id, SNOWLIGHT_LOCAL_AVATAR_DERIVED_FOR_META, true ), 'Tags derived attachment with target user ID' );
sl_assert( 10 === (int) get_post_meta( $derived_id, SNOWLIGHT_LOCAL_AVATAR_SOURCE_ID_META, true ), 'Tags derived attachment with source attachment ID' );
sl_assert( file_exists( $valid_png ), 'Original source file remains untouched on disk' );

// Profile save security checks.
$_POST = array(
	'snowlight_user_avatar_nonce'   => 'bad-nonce',
	'snowlight_local_avatar_id'     => (string) $derived_id,
	'snowlight_local_avatar_action' => 'set',
);
sl_assert( false === snowlight_save_user_avatar_profile( 1 ), 'Rejects profile avatar save with invalid nonce' );

$_POST['snowlight_user_avatar_nonce'] = wp_create_nonce( 'snowlight_user_avatar_save_2' );
sl_assert( false === snowlight_save_user_avatar_profile( 1 ), 'Rejects nonce bound to a different user ID' );

$_POST['snowlight_user_avatar_nonce'] = wp_create_nonce( 'snowlight_user_avatar_save_1' );
$SL_TEST['caps']['edit_user']         = false;
sl_assert( false === snowlight_save_user_avatar_profile( 1 ), 'Rejects profile avatar save without edit_user capability' );
$SL_TEST['caps']['edit_user'] = true;

$SL_TEST['caps']['upload_files'] = false;
sl_assert( false === snowlight_save_user_avatar_profile( 1 ), 'Rejects setting a new avatar without upload_files capability' );
$SL_TEST['caps']['upload_files'] = true;

sl_assert( true === snowlight_save_user_avatar_profile( 1 ), 'Saves valid derived avatar with proper caps and nonce' );
sl_assert( $derived_id === snowlight_get_local_user_avatar_id( 1 ), 'Persists namespaced _snowlight_local_avatar user meta' );

// User without upload_files keeps existing admin-assigned avatar on profile save.
$SL_TEST['caps']['upload_files']      = false;
$_POST['snowlight_local_avatar_action'] = 'keep';
sl_assert( true === snowlight_save_user_avatar_profile( 1 ), 'User without upload_files preserves existing local avatar when saving profile' );
sl_assert( $derived_id === snowlight_get_local_user_avatar_id( 1 ), 'Existing avatar meta remains intact' );

// Safe deletion: removing derived avatar deletes derived attachment but NEVER deletes original attachment 10.
$SL_TEST['deleted'] = array();
$_POST['snowlight_local_avatar_id']     = '0';
$_POST['snowlight_local_avatar_action'] = 'remove';
sl_assert( true === snowlight_save_user_avatar_profile( 1 ), 'User with edit_user (even without upload_files) can remove own avatar' );
sl_assert( 0 === snowlight_get_local_user_avatar_id( 1 ), 'Removes _snowlight_local_avatar user meta' );
sl_assert( in_array( $derived_id, $SL_TEST['deleted'], true ), 'Cleans up theme-derived attachment owned by user' );
sl_assert( ! in_array( 10, $SL_TEST['deleted'], true ), 'Never deletes original Media Library attachment' );

// Never delete a non-derived original attachment if stored directly, nor another user's derived attachment.
$SL_TEST['caps']['upload_files'] = true;
$SL_TEST['deleted']              = array();
sl_assert( false === snowlight_maybe_delete_derived_avatar( 10, 1, 0 ), 'Refuses to delete non-derived original attachment' );
$derived_for_2 = snowlight_create_derived_square_avatar( 10, 2, array( 'x' => 0, 'y' => 0, 'width' => 64, 'height' => 64 ) );
sl_assert( false === snowlight_maybe_delete_derived_avatar( (int) $derived_for_2['attachment_id'], 1, 0 ), 'Refuses to delete derived attachment owned by another user' );

// =========================================================================
// 3. Priority order, local-only mode, show_avatars, guest comments & legacy get_avatar plugin
// =========================================================================
update_user_meta( 1, SNOWLIGHT_LOCAL_AVATAR_META_KEY, 10 );
$SL_TEST['options']['show_avatars'] = 0;
sl_assert( '' === snowlight_get_user_avatar_url( 1, 96 ), 'Respects WordPress show_avatars = 0 global switch' );
$SL_TEST['options']['show_avatars'] = 1;

$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'local';
sl_assert( $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_user_avatar_url( 1, 96 ), 'Built-in local user avatar works in local-only mode' );
sl_assert( '' === snowlight_get_user_avatar_url( 2, 96 ), 'User without local avatar returns empty string in local-only mode (no Gravatar)' );

// Raw email string NEVER resolves user 1's local avatar.
$raw_email_data = get_avatar_data( 'alice@example.com', array( 'size' => 64 ) );
sl_assert( false === strpos( (string) $raw_email_data['url'], 'photo-valid.png' ), 'Raw email lookup never leaks registered user local avatar' );

// Local-only mode does not use the guest's email to access a registered user avatar.
$guest_spoof = new WP_Comment( array( 'comment_ID' => 55, 'comment_post_ID' => 1, 'comment_approved' => '1', 'user_id' => 0, 'comment_author_email' => 'alice@example.com' ) );
sl_assert( '' === snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'Anonymous comment with registered email stays local-only and never leaks user avatar' );
$guest_normal = new WP_Comment( array( 'comment_ID' => 56, 'comment_post_ID' => 1, 'comment_approved' => '1', 'user_id' => 0, 'comment_author_email' => 'visitor@example.org' ) );
sl_assert( '' === snowlight_get_comment_avatar_url( $guest_normal, 64 ), 'Local-only anonymous comment never returns external Gravatar' );

// Third-party HTML-only get_avatar plugin overrides built-in local avatar without erasing user meta.
add_filter( 'get_avatar', 'third_party_html_avatar', 10, 1 );
sl_assert( true === snowlight_has_external_avatar_plugin(), 'Detects legacy HTML-only get_avatar plugin' );
sl_assert( $SL_TEST['uploads_url'] . '/photo-second.png' === snowlight_get_user_avatar_url( 1, 96 ), 'Third-party get_avatar plugin takes priority over built-in local avatar' );
sl_assert( 10 === (int) get_user_meta( 1, SNOWLIGHT_LOCAL_AVATAR_META_KEY, true ), 'Theme local avatar meta is not overwritten or deleted when plugin is active' );
remove_all_filters( 'get_avatar' );
$registered_comment = new WP_Comment( array( 'comment_ID' => 57, 'comment_post_ID' => 1, 'comment_approved' => '1', 'user_id' => 1, 'comment_author_email' => 'alice@example.com' ) );
foreach ( array( 'native', 'prefer_local', 'invalid_mode' ) as $mode ) {
	$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = $mode;
	sl_assert( 'prefer_local' === snowlight_avatar_source_mode() && $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_user_avatar_url( 1, 96 ), "Local-first fallback or legacy compatibility: {$mode}" );
}
sl_assert( $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_comment_avatar_url( $registered_comment, 64 ), 'Local-first registered comment uses verified user avatar' );
$guest_url = snowlight_get_comment_avatar_url( $guest_spoof, 64 );
sl_assert( str_starts_with( $guest_url, 'https://secure.gravatar.com/avatar/' ) && false !== strpos( $guest_url, 'd=404' ) && false === strpos( $guest_url, 'photo-valid.png' ), 'Local-first anonymous matching email uses normal WP Gravatar with 404, not theme local avatar' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'gravatar';
sl_assert( str_starts_with( snowlight_get_user_avatar_url( 1, 96 ), 'https://secure.gravatar.com/avatar/' ), 'WordPress-native-only mode bypasses theme local avatar' );
sl_assert( str_starts_with( snowlight_get_comment_avatar_url( $registered_comment, 64 ), 'https://secure.gravatar.com/avatar/' ), 'WordPress-native-only registered comment bypasses theme local avatar' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'local';
sl_assert( 'local' === snowlight_avatar_source_mode() && $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_user_avatar_url( 1, 96 ), 'Explicit existing local mode remains local-only' );
delete_user_meta( 1, SNOWLIGHT_LOCAL_AVATAR_META_KEY );

// =========================================================================
// 4. Native WordPress avatars: leave URL selection to WordPress and plugins.
// =========================================================================
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'native';
sl_assert( str_starts_with( snowlight_get_user_avatar_url( 1, 96 ), 'https://secure.gravatar.com/avatar/' ), 'Native WordPress avatar is not rewritten by the theme' );
sl_assert( str_starts_with( snowlight_get_comment_avatar_url( $guest_normal, 64 ), 'https://secure.gravatar.com/avatar/' ), 'Native fallback allows ordinary WordPress guest avatar URL' );

// Reviewed WPJAM Basic mixed metadata/acceleration hook stand-ins.
$wpjam_dir = $TMP_BASE . '/wpjam-basic';
mkdir( $wpjam_dir . '/components', 0777, true ); mkdir( $wpjam_dir . '/includes', 0777, true );
define( 'WPJAM_BASIC_PLUGIN_DIR', $wpjam_dir . '/' );
file_put_contents( $wpjam_dir . '/includes/class-wpjam-api.php', <<<'FIXTURE'
<?php
class WPJAM_Hook {
 protected $args;
 public function __construct($args){$this->args=$args;}
 public function __invoke($value,$id){return array_merge($value,call_user_func($this->args['callback'],$id,$value));}
}
FIXTURE
);
file_put_contents( $wpjam_dir . '/components/wpjam-basic.php', <<<'FIXTURE'
<?php
class WPJAM_Basic {
 public static function avatar_data($id,$args){
  $uid=0;$commentAvatar='';
  if($id instanceof WP_Comment){$uid=(int)$id->user_id;$commentAvatar=get_comment_meta($id->comment_ID,'avatarurl',true);}
  elseif($id instanceof WP_User){$uid=$id->ID;}
  elseif($id instanceof WP_Post){$uid=$id->post_author;}
  elseif(is_numeric($id)){$uid=(int)$id;}
  $avatar=$commentAvatar?:($uid?get_user_meta($uid,'avatarurl',true):'');
  if($avatar)return ['url'=>$avatar,'found_avatar'=>true];
  static $filter;
  $filter??=add_filter('get_avatar_url',function($url){return str_replace(['https://secure.gravatar.com/avatar/','http://0.gravatar.com/avatar/','http://1.gravatar.com/avatar/','http://2.gravatar.com/avatar/'],'https://gravatar.loli.net/avatar/',$url);});
  return ['user_id'=>$uid,'email'=>''];
 }
 public static function other_avatar_callback($id,$args){return ['url'=>'https://another-provider.example.com/avatar.png','found_avatar'=>true];}
 public static function unrelated_closure(){return static function($url){return 'https://another-provider.example.com/avatar.png';};}
}
FIXTURE
);
require_once $wpjam_dir . '/includes/class-wpjam-api.php';
require_once $wpjam_dir . '/components/wpjam-basic.php';
$wpjam_wrapper = new WPJAM_Hook( array( 'op' => '+', 'callback' => array( 'WPJAM_Basic', 'avatar_data' ) ) );
add_filter( 'pre_get_avatar_data', $wpjam_wrapper, 10, 2 );
update_user_meta( 1, SNOWLIGHT_LOCAL_AVATAR_META_KEY, 10 );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'prefer_local';
sl_assert( ! snowlight_has_external_avatar_plugin(), 'WPJAM reviewed mixed callback does not hide local profile controls globally' );
sl_assert( $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_user_avatar_url( 1, 96 ), 'WPJAM acceleration-only preserves local-first avatar' );
sl_assert( str_starts_with( snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'https://gravatar.loli.net/avatar/' ) && ! snowlight_has_external_avatar_plugin(), 'WPJAM lazy Gravatar closure handles anonymous fallback without disabling local editor' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'gravatar';
sl_assert( str_starts_with( snowlight_get_user_avatar_url( 1, 64 ), 'https://gravatar.loli.net/avatar/' ), 'Native-only preserves WPJAM acceleration' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'local';
sl_assert( '' === snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'WPJAM local-only guest never receives external avatar' );
update_user_meta( 1, 'avatarurl', 'https://provider.example.com/avatar.png' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'prefer_local';
sl_assert( 'https://provider.example.com/avatar.png' === snowlight_get_user_avatar_url( 1, 64 ), 'Actual WPJAM per-user avatar meta retains provider priority' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'local';
sl_assert( '' === snowlight_get_user_avatar_url( 1, 64 ), 'Local-only rejects external WPJAM user avatar' );
delete_user_meta( 1, 'avatarurl' );
$SL_TEST['comment_meta'][55]['avatarurl'] = 'https://provider.example.com/comment.png';
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'prefer_local';
sl_assert( 'https://provider.example.com/comment.png' === snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'Native-enabled guest respects explicit WPJAM per-comment avatar' );
$SL_TEST['theme_mods']['snowlight_registered_avatar_source'] = 'local';
sl_assert( '' === snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'Local-only rejects external per-comment avatar' );
$SL_TEST['comment_meta'][55]['avatarurl'] = $SL_TEST['uploads_url'] . '/photo-valid.png';
sl_assert( $SL_TEST['uploads_url'] . '/photo-valid.png' === snowlight_get_comment_avatar_url( $guest_spoof, 64 ), 'Explicit trusted site-local per-comment avatar works' );
unset( $SL_TEST['comment_meta'][55] );
$unrelated = new WPJAM_Hook( array( 'op' => '+', 'callback' => array( 'WPJAM_Basic', 'other_avatar_callback' ) ) );
add_filter( 'pre_get_avatar_data', $unrelated, 10, 2 );
sl_assert( snowlight_has_external_avatar_plugin(), 'Unrelated WPJAM hook wrapper remains a detected provider' );
remove_filter( 'pre_get_avatar_data', $unrelated, 10 );
$unrelated_closure = WPJAM_Basic::unrelated_closure();
add_filter( 'get_avatar_url', $unrelated_closure, 20 );
sl_assert( snowlight_has_external_avatar_plugin(), 'Unrelated WPJAM class closure remains a detected provider' );
remove_filter( 'get_avatar_url', $unrelated_closure, 20 );
$SL_TEST['options']['active_plugins'] = array( 'simple-local-avatars/simple-local-avatars.php' );
sl_assert( snowlight_has_external_avatar_plugin(), 'Actual local avatar plugin still takes global priority alongside WPJAM' );
$SL_TEST['options']['active_plugins'] = array();
remove_filter( 'pre_get_avatar_data', $wpjam_wrapper, 10 );
remove_all_filters( 'get_avatar_url' );
delete_user_meta( 1, SNOWLIGHT_LOCAL_AVATAR_META_KEY );

// =========================================================================
// 5. Optional Static CDN (jsDelivr production + Custom HTTPS + SRI + fallback)
// =========================================================================
$cdn_dir = $TMP_BASE . '/release-theme';
mkdir( $cdn_dir . '/assets/css', 0777, true );
mkdir( $cdn_dir . '/assets/js', 0777, true );

$lm_src = "/* load-more source */\nconsole.log('lm');\n";
$lm_min = "console.log('lm');";
file_put_contents( $cdn_dir . '/assets/load-more.js', $lm_src );
file_put_contents( $cdn_dir . '/assets/load-more.min.js', $lm_min );

$rd_src = "/* reading core */\nconsole.log('core');\n";
$rd_min = "console.log('core');";
file_put_contents( $cdn_dir . '/assets/reading.js', $rd_src );
file_put_contents( $cdn_dir . '/assets/reading.min.js', $rd_min );

$iv_src = ".sl-image-dialog { display: block; }\n";
$iv_min = ".sl-image-dialog{display:block}";
file_put_contents( $cdn_dir . '/assets/css/image-viewer.css', $iv_src );
file_put_contents( $cdn_dir . '/assets/css/image-viewer.min.css', $iv_min );

$lm_min_sha = hash( 'sha256', $lm_min );
$iv_min_sha = hash( 'sha256', $iv_min );
$write_manifests = static function ( string $ver, ?string $override_iv_sha = null ) use ( $cdn_dir, $lm_src, $lm_min, $rd_src, $rd_min, $iv_src, $iv_min, $lm_min_sha, $iv_min_sha ) {
	$js_manifest = "<?php\nreturn " . var_export( array(
		'schema'  => 1,
		'version' => $ver,
		'files'   => array(
			'assets/load-more.js' => array(
				'src_size'   => strlen( $lm_src ),
				'src_sha256' => hash( 'sha256', $lm_src ),
				'min_size'   => strlen( $lm_min ),
				'min_sha256' => $lm_min_sha,
				'ver'        => substr( $lm_min_sha, 0, 12 ),
			),
			'assets/reading.js' => array(
				'src_size'   => strlen( $rd_src ),
				'src_sha256' => hash( 'sha256', $rd_src ),
				'min_size'   => strlen( $rd_min ),
				'min_sha256' => hash( 'sha256', $rd_min ),
				'ver'        => substr( hash( 'sha256', $rd_min ), 0, 12 ),
			),
		),
	), true ) . ";\n";
	file_put_contents( $cdn_dir . '/assets/js-manifest.php', $js_manifest );

	$css_variant = array(
		'size' => strlen( $iv_min ),
		'ver'  => substr( $iv_min_sha, 0, 12 ),
	);
	if ( null !== $override_iv_sha ) {
		if ( '' !== $override_iv_sha ) {
			$css_variant['sha256'] = $override_iv_sha;
		}
	} else {
		$css_variant['sha256'] = $iv_min_sha;
	}
	$css_manifest = "<?php\nreturn " . var_export( array(
		'schema'  => 1,
		'version' => $ver,
		'files'   => array(
			'assets/css/image-viewer.css' => array(
				'src_size'   => strlen( $iv_src ),
				'src_sha256' => hash( 'sha256', $iv_src ),
				'variants'   => array( '.min.css' => $css_variant ),
			),
		),
	), true ) . ";\n";
	file_put_contents( $cdn_dir . '/assets/css-manifest.php', $css_manifest );
	clearstatcache( true );
};

$write_manifests( '1.0.1' );
$SL_TEST['theme_dir'] = $cdn_dir;
$SL_TEST['theme_ver'] = '1.0.1';

// Default local mode -> returns null.
$SL_TEST['theme_mods']['snowlight_cdn_mode'] = 'local';
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'abc', $cdn_dir, true ), 'CDN default local mode does not rewrite assets' );

// jsDelivr enabled on clean release build.
$SL_TEST['theme_mods']['snowlight_cdn_mode'] = 'jsdelivr';
$js_cdn = snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true );
sl_assert(
	is_array( $js_cdn )
	&& 'https://cdn.jsdelivr.net/gh/DazaiYuki/snowlight@v1.0.1/assets/load-more.min.js' === $js_cdn['cdn_url']
	&& null === $js_cdn['ver']
	&& snowlight_cdn_format_sri( $lm_min_sha ) === $js_cdn['sri'],
	'jsDelivr resolves eligible non-critical JS to official production endpoint pinned to @v1.0.1 with SHA-256 SRI'
);

$css_cdn = snowlight_cdn_resolve_asset( 'style', 'snowlight-image-viewer', 'assets/css/image-viewer.css', 'assets/css/image-viewer.min.css', 'https://blog.example.com/wp-content/themes/snowlight/assets/css/image-viewer.min.css', 'ver456', $cdn_dir, true );
sl_assert(
	is_array( $css_cdn )
	&& 'https://cdn.jsdelivr.net/gh/DazaiYuki/snowlight@v1.0.1/assets/css/image-viewer.min.css' === $css_cdn['cdn_url']
	&& snowlight_cdn_format_sri( $iv_min_sha ) === $css_cdn['sri'],
	'jsDelivr resolves eligible non-critical CSS with SHA-256 SRI'
);

// Core reading.js ALWAYS stays local.
sl_assert(
	null === snowlight_cdn_resolve_asset( 'script', 'snowlight-reading', 'assets/reading.js', 'assets/reading.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/reading.min.js', 'ver1', $cdn_dir, true ),
	'Core reading.js always stays local even when jsDelivr CDN is enabled'
);

// script_loader_tag / style_loader_tag inject SRI + crossorigin + fallback without inline onerror.
snowlight_cdn_registry( 'reset' );
snowlight_cdn_registry( 'add', 'script', 'snowlight-load-more', $js_cdn );
$script_tag = snowlight_cdn_script_loader_tag(
	'<script defer src="' . $js_cdn['cdn_url'] . '" id="snowlight-load-more-js"></script>',
	'snowlight-load-more',
	$js_cdn['cdn_url']
);
sl_assert(
	false !== strpos( $script_tag, 'integrity="' . $js_cdn['sri'] . '"' )
	&& false !== strpos( $script_tag, 'crossorigin="anonymous"' )
	&& false !== strpos( $script_tag, 'data-sl-cdn-fallback="' )
	&& false === stripos( $script_tag, 'onerror=' ),
	'script_loader_tag injects SRI + crossorigin + data-sl-cdn-fallback with no inline onerror'
);

// Unreleased / prerelease version falls back to local.
$SL_TEST['theme_ver'] = '1.0.2-rc1';
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Prerelease version falls back to local' );
$SL_TEST['theme_ver'] = '1.0.1';

// Dev checkout (.git exists) falls back to local.
mkdir( $cdn_dir . '/.git', 0777, true );
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Git dev checkout falls back to local' );
rmdir( $cdn_dir . '/.git' );

// Modified source file -> SHA-256 mismatch -> falls back to local.
file_put_contents( $cdn_dir . '/assets/load-more.js', $lm_src . ' ' );
clearstatcache( true );
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Modified source file triggers SHA-256 mismatch and falls back to local' );
file_put_contents( $cdn_dir . '/assets/load-more.js', $lm_src );
clearstatcache( true );

// Modified built file -> SHA-256 mismatch -> falls back to local.
file_put_contents( $cdn_dir . '/assets/load-more.min.js', "console.log('xx');" );
clearstatcache( true );
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Tampered built asset triggers SHA-256 mismatch and falls back to local' );
file_put_contents( $cdn_dir . '/assets/load-more.min.js', $lm_min );
clearstatcache( true );

// Missing manifest sha256 -> falls back to local.
$write_manifests( '1.0.1', '' );
sl_assert( null === snowlight_cdn_resolve_asset( 'style', 'snowlight-image-viewer', 'assets/css/image-viewer.css', 'assets/css/image-viewer.min.css', 'https://blog.example.com/wp-content/themes/snowlight/assets/css/image-viewer.min.css', 'ver456', $cdn_dir, true ), 'Missing manifest SHA-256 falls back to local' );
$write_manifests( '1.0.1' );

// Child-overridden path, admin, customizer, login screen -> always fall back to local.
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/child/assets/load-more.min.js', 'ver123', $cdn_dir, false ), 'Child-theme overridden asset stays local' );
$SL_TEST['is_admin'] = true;
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Admin context stays local' );
$SL_TEST['is_admin'] = false;
$pagenow             = 'wp-login.php';
sl_assert( null === snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true ), 'Login screen stays local' );
$pagenow = 'index.php';

// Custom static CDN prefix validation & resolution.
sl_assert( 'https://static.example.com/wp-content/themes/snowlight' === snowlight_sanitize_cdn_custom_base( 'https://static.example.com/wp-content/themes/snowlight/' ), 'Accepts valid custom HTTPS static CDN prefix' );
foreach ( array(
	'http://static.example.com/themes/snowlight',
	'https://10.0.0.1/themes/snowlight',
	'https://localhost/themes/snowlight',
	'https://static.local/themes/snowlight',
	'https://static.example.com/../etc',
	'https://static.example.com/a//b',
	'https://static.example.com/themes?x=1',
	'https://user@static.example.com/themes',
) as $bad_cdn ) {
	sl_assert( '' === snowlight_sanitize_cdn_custom_base( $bad_cdn ), "Rejects invalid custom CDN prefix: {$bad_cdn}" );
}

$SL_TEST['theme_mods']['snowlight_cdn_mode']        = 'custom';
$SL_TEST['theme_mods']['snowlight_cdn_custom_base'] = 'https://static.example.com/wp-content/themes/snowlight/';
$custom_cdn = snowlight_cdn_resolve_asset( 'script', 'snowlight-load-more', 'assets/load-more.js', 'assets/load-more.min.js', 'https://blog.example.com/wp-content/themes/snowlight/assets/load-more.min.js', 'ver123', $cdn_dir, true );
sl_assert(
	is_array( $custom_cdn )
	&& 'https://static.example.com/wp-content/themes/snowlight/assets/load-more.min.js' === $custom_cdn['cdn_url']
	&& 'ver123' === $custom_cdn['ver'],
	'Custom HTTPS static CDN prefix resolves verified asset with SRI and cache-busted version'
);

// Cleanup temp test files.
$it = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $TMP_BASE, RecursiveDirectoryIterator::SKIP_DOTS ),
	RecursiveIteratorIterator::CHILD_FIRST
);
foreach ( $it as $f ) {
	$f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() );
}
@rmdir( $TMP_BASE );

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
