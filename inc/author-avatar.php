<?php
/** Registered author avatars with optional local-only mode; guest comment avatars stay local-only. @package Snowlight */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$snowlight_parse_origin = static function ( string $url ): ?array {
	if ( '' === $url || 1 === preg_match( '/[\x00-\x20\x7f]/', $url ) ) {
		return null;
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return null;
	}
	$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
	$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
	if ( ( 'http' !== $scheme && 'https' !== $scheme ) || '' === $host ) {
		return null;
	}
	$port = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
	if ( $port < 1 || $port > 65535 ) {
		return null;
	}
	return array(
		'scheme' => $scheme,
		'host'   => $host,
		'port'   => $port,
		'path'   => isset( $parts['path'] ) ? (string) $parts['path'] : '/',
	);
};

$snowlight_home_origin   = $snowlight_parse_origin( home_url( '/' ) );
$snowlight_uploads_dir   = wp_get_upload_dir();
$snowlight_uploads_base  = ( is_array( $snowlight_uploads_dir ) && empty( $snowlight_uploads_dir['error'] ) && isset( $snowlight_uploads_dir['baseurl'] ) && is_string( $snowlight_uploads_dir['baseurl'] ) )
	? $snowlight_parse_origin( $snowlight_uploads_dir['baseurl'] )
	: null;
$snowlight_avatar_origin = (
	null !== $snowlight_home_origin
	&& null !== $snowlight_uploads_base
	&& $snowlight_home_origin['scheme'] === $snowlight_uploads_base['scheme']
	&& $snowlight_home_origin['host'] === $snowlight_uploads_base['host']
	&& $snowlight_home_origin['port'] === $snowlight_uploads_base['port']
) ? $snowlight_uploads_base : null;
$snowlight_uploads_path  = ( null !== $snowlight_avatar_origin ) ? rtrim( $snowlight_avatar_origin['path'], '/' ) . '/' : '';
$snowlight_avatar_cache         = array();
$snowlight_comment_avatar_cache = array();

$snowlight_has_avatar_url_filter = static function (): bool {
	if ( ! function_exists( 'has_filter' ) ) {
		return true;
	}
	return false !== has_filter( 'get_avatar_url' )
		|| false !== has_filter( 'pre_get_avatar_data' )
		|| false !== has_filter( 'get_avatar_data' );
};

$snowlight_validate_local_avatar_url = static function ( $url ) use (
	$snowlight_avatar_origin,
	$snowlight_uploads_path,
	$snowlight_parse_origin
): string {
	if ( null === $snowlight_avatar_origin || '' === $snowlight_uploads_path || ! is_string( $url ) || '' === $url ) {
		return '';
	}
	// Reject query, fragment (including empty trailing '?' or '#'), quotes/brackets, and encoded separators/dots.
	if (
		false !== strpos( $url, '?' )
		|| false !== strpos( $url, '#' )
		|| false !== strpos( $url, '\\' )
		|| false !== strpos( $url, '%' )
		|| 1 === preg_match( '/["\'<>]/', $url )
	) {
		return '';
	}

	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return '';
	}
	$parsed = $snowlight_parse_origin( $url );
	if (
		null === $parsed
		|| $parsed['scheme'] !== $snowlight_avatar_origin['scheme']
		|| $parsed['host'] !== $snowlight_avatar_origin['host']
		|| $parsed['port'] !== $snowlight_avatar_origin['port']
	) {
		return '';
	}

	$path = $parsed['path'];
	if ( 0 !== strpos( $path, $snowlight_uploads_path ) || strlen( $path ) <= strlen( $snowlight_uploads_path ) ) {
		return '';
	}

	// Reject empty segments, raw or multiply-encoded traversal segments, and backslashes.
	$check = $path;
	for ( $i = 0; $i < 3; $i++ ) {
		if ( false !== strpos( $check, '\\' ) || false !== strpos( $check, "\0" ) ) {
			return '';
		}
		foreach ( explode( '/', ltrim( $check, '/' ) ) as $seg ) {
			if ( '' === $seg || '.' === $seg || '..' === $seg ) {
				return '';
			}
		}
		$decoded = rawurldecode( $check );
		if ( $decoded === $check ) {
			break;
		}
		$check = $decoded;
	}

	$filename = (string) pathinfo( $path, PATHINFO_FILENAME );
	$ext      = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( '' === $filename || ! in_array( $ext, array( 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif' ), true ) ) {
		return '';
	}

	return $url;
};

$snowlight_native_registered_avatars = 'native' === get_theme_mod( 'snowlight_registered_avatar_source', 'native' );

$snowlight_get_author_avatar_url = static function ( int $author_id, int $size = 28 ) use (
	&$snowlight_avatar_cache,
	$snowlight_avatar_origin,
	$snowlight_uploads_path,
	$snowlight_has_avatar_url_filter,
	$snowlight_validate_local_avatar_url,
    $snowlight_native_registered_avatars
): string {
	if ( $author_id <= 0 || ! get_option( 'show_avatars' ) || ( ! $snowlight_native_registered_avatars && ( null === $snowlight_avatar_origin || '' === $snowlight_uploads_path ) ) ) {
		return '';
	}
	$size      = $size > 0 ? min( 128, $size ) : 28;
	$cache_key = $author_id . ':' . $size;
	if ( array_key_exists( $cache_key, $snowlight_avatar_cache ) ) {
		return $snowlight_avatar_cache[ $cache_key ];
	}
	if ( ! $snowlight_native_registered_avatars && ! $snowlight_has_avatar_url_filter() ) {
		return '';
	}

	$snowlight_avatar_cache[ $cache_key ] = '';
	$url                                  = get_avatar_url(
		$author_id,
		array(
			'size'    => $size,
			'default' => $snowlight_native_registered_avatars ? get_option( 'avatar_default', 'mystery' ) : 'blank',
		)
	);
	$validated = $snowlight_validate_local_avatar_url( $url );
    if ( '' === $validated && $snowlight_native_registered_avatars ) {
        // Only browser-loaded HTTPS URLs from the existing WordPress avatar provider. No server fetch.
        $validated = snowlight_gallery_external_url( $url );
    }
	$snowlight_avatar_cache[ $cache_key ] = $validated;
	return $validated;
};

$snowlight_get_comment_avatar_url = static function ( $comment, int $size = 64 ) use (
	&$snowlight_comment_avatar_cache,
	$snowlight_avatar_origin,
	$snowlight_uploads_path,
	$snowlight_has_avatar_url_filter,
	$snowlight_validate_local_avatar_url,
	$snowlight_get_author_avatar_url
): string {
	if ( ! ( $comment instanceof WP_Comment ) || ! get_option( 'show_avatars' ) || null === $snowlight_avatar_origin || '' === $snowlight_uploads_path ) {
		return '';
	}

	if ( '1' !== (string) $comment->comment_approved ) {
		return '';
	}
	$comment_type = isset( $comment->comment_type ) ? (string) $comment->comment_type : '';
	if ( '' !== $comment_type && 'comment' !== $comment_type ) {
		return '';
	}

	$user_id = isset( $comment->user_id ) ? (int) $comment->user_id : 0;
	if ( $user_id > 0 ) {
		return $snowlight_get_author_avatar_url( $user_id, $size );
	}
	if ( $user_id < 0 ) {
		return '';
	}

	$comment_id = isset( $comment->comment_ID ) ? (int) $comment->comment_ID : 0;
	if ( $comment_id <= 0 ) {
		return '';
	}

	$size      = $size > 0 ? min( 128, $size ) : 64;
	$cache_key = $comment_id . ':' . $size;
	if ( array_key_exists( $cache_key, $snowlight_comment_avatar_cache ) ) {
		return $snowlight_comment_avatar_cache[ $cache_key ];
	}
	if ( ! $snowlight_has_avatar_url_filter() ) {
		return '';
	}

	$snowlight_comment_avatar_cache[ $cache_key ] = '';
	// A guest email is unverified. Do not resolve a registered user's local avatar through it.
	$comment_email = is_string( $comment->comment_author_email ) ? strtolower( trim( $comment->comment_author_email ) ) : '';
	if ( '' !== $comment_email && get_user_by( 'email', $comment_email ) instanceof WP_User ) {
		return '';
	}
	$url                                          = get_avatar_url(
		$comment,
		array(
			'size'    => $size,
			'default' => 'blank',
		)
	);
	$validated                                    = $snowlight_validate_local_avatar_url( $url );
	$snowlight_comment_avatar_cache[ $cache_key ] = $validated;
	return $validated;
};
