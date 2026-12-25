<?php
/**
 * Backward-compatible template closure bridge to inc/avatars.php.
 * Author and comment avatars follow the configured source mode.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'snowlight_get_user_avatar_url' ) ) {
	require_once get_template_directory() . '/inc/avatars.php';
}

$snowlight_avatar_cache         = array();
$snowlight_comment_avatar_cache = array();

$snowlight_get_author_avatar_url = static function ( int $author_id, int $size = 28 ) use ( &$snowlight_avatar_cache ): string {
	if ( $author_id <= 0 ) {
		return '';
	}
	$size      = $size > 0 ? min( 256, $size ) : 28;
	$cache_key = $author_id . ':' . $size;
	if ( array_key_exists( $cache_key, $snowlight_avatar_cache ) ) {
		return $snowlight_avatar_cache[ $cache_key ];
	}
	$snowlight_avatar_cache[ $cache_key ] = snowlight_get_user_avatar_url( $author_id, $size );
	return $snowlight_avatar_cache[ $cache_key ];
};

$snowlight_get_comment_avatar_url = static function ( $comment, int $size = 64 ) use ( &$snowlight_comment_avatar_cache ): string {
	if ( ! ( $comment instanceof WP_Comment ) ) {
		return '';
	}
	$comment_id = isset( $comment->comment_ID ) ? (int) $comment->comment_ID : 0;
	$user_id    = isset( $comment->user_id ) ? (int) $comment->user_id : 0;
	$size       = $size > 0 ? min( 128, $size ) : 64;
	$cache_key  = $comment_id . ':' . $user_id . ':' . $size;
	if ( array_key_exists( $cache_key, $snowlight_comment_avatar_cache ) ) {
		return $snowlight_comment_avatar_cache[ $cache_key ];
	}
	$snowlight_comment_avatar_cache[ $cache_key ] = snowlight_get_comment_avatar_url( $comment, $size );
	return $snowlight_comment_avatar_cache[ $cache_key ];
};
