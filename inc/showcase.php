<?php
/**
 * Optional repeatable Homepage Showcase sections for SnowLight.
 *
 * Disabled and unloaded by default until at least one active section with a
 * renderable card is configured under Appearance -> SnowLight -> Homepage Showcase.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SNOWLIGHT_SHOWCASE_OPTION', 'snowlight_home_showcase' );
define( 'SNOWLIGHT_SHOWCASE_SCHEMA', 1 );
define( 'SNOWLIGHT_SHOWCASE_MAX_SECTIONS', 6 );
define( 'SNOWLIGHT_SHOWCASE_MAX_CARDS', 12 );
define( 'SNOWLIGHT_SHOWCASE_MAX_PAYLOAD_BYTES', 131072 );
define( 'SNOWLIGHT_SHOWCASE_SECTION_TITLE_MAX', 80 );
define( 'SNOWLIGHT_SHOWCASE_SECTION_DESC_MAX', 200 );
define( 'SNOWLIGHT_SHOWCASE_CARD_TITLE_MAX', 80 );
define( 'SNOWLIGHT_SHOWCASE_CARD_DESC_MAX', 180 );

/**
 * Returns the UTF-8 character length of a string.
 *
 * @param string $value Input string.
 * @return int
 */
function snowlight_showcase_strlen( $value ) {
	return function_exists( 'mb_strlen' )
		? mb_strlen( (string) $value, 'UTF-8' )
		: strlen( (string) $value );
}

/**
 * Returns the allowlist of built-in outline icon labels.
 *
 * @return array<string, string>
 */
function snowlight_showcase_icon_choices() {
	return array(
		''          => __( '无图标', 'snowlight' ),
		'sparkles'  => __( '精选亮点', 'snowlight' ),
		'compass'   => __( '导览探索', 'snowlight' ),
		'grid'      => __( '服务入口', 'snowlight' ),
		'book'      => __( '指南文档', 'snowlight' ),
		'folder'    => __( '作品项目', 'snowlight' ),
		'calendar'  => __( '日程预约', 'snowlight' ),
		'megaphone' => __( '公告通知', 'snowlight' ),
		'building'  => __( '机构部门', 'snowlight' ),
		'users'     => __( '团队人员', 'snowlight' ),
		'shield'    => __( '安全保障', 'snowlight' ),
		'heart'     => __( '关怀健康', 'snowlight' ),
		'phone'     => __( '联系咨询', 'snowlight' ),
		'clock'     => __( '时间安排', 'snowlight' ),
		'map-pin'   => __( '位置交通', 'snowlight' ),
		'globe'     => __( '门户网站', 'snowlight' ),
		'download'  => __( '资料下载', 'snowlight' ),
		'help'      => __( '帮助问答', 'snowlight' ),
	);
}

/**
 * Returns hardcoded safe SVG inner paths for each built-in icon key.
 *
 * @return array<string, string>
 */
function snowlight_showcase_icon_paths() {
	return array(
		'sparkles'  => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 3v3M20.5 4.5h-3M5 17v3M6.5 18.5h-3"/>',
		'compass'   => '<circle cx="12" cy="12" r="9"/><polygon points="16 8 14 14 8 16 10 10 16 8"/>',
		'grid'      => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
		'book'      => '<path d="M4.5 5.5A2.5 2.5 0 0 1 7 3h12.5v16.5H7a2.5 2.5 0 0 0-2.5 2.5V5.5z"/><path d="M4.5 19.5A2.5 2.5 0 0 1 7 17h12.5"/>',
		'folder'    => '<path d="M3.5 6.5a2 2 0 0 1 2-2h4.2l2 2.2h6.8a2 2 0 0 1 2 2v8.8a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-11z"/>',
		'calendar'  => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M8 3v4M16 3v4M3.5 9.5h17"/>',
		'megaphone' => '<path d="M4.5 13.5V9.5a1 1 0 0 1 1-1h3.5l8-3.5v13l-8-3.5H5.5a1 1 0 0 1-1-1z"/><path d="M8.5 14.5l1.2 4.5a1 1 0 0 0 1 .7h1.3"/>',
		'building'  => '<path d="M4.5 20.5h15"/><path d="M6.5 20.5V5.5a1.5 1.5 0 0 1 1.5-1.5h8a1.5 1.5 0 0 1 1.5 1.5v15"/><path d="M10 8.5h1M13 8.5h1M10 12h1M13 12h1M10.5 20.5v-4h3v4"/>',
		'users'     => '<circle cx="9.5" cy="8.5" r="3"/><path d="M3.5 19.5a6 6 0 0 1 12 0"/><circle cx="16.5" cy="9.5" r="2.2"/><path d="M16 14.5a4.5 4.5 0 0 1 4.5 5"/>',
		'shield'    => '<path d="M12 3l7 3v5.5c0 4.5-3 7.8-7 9.5-4-1.7-7-5-7-9.5V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.5-3.6"/>',
		'heart'     => '<path d="M12 19.5s-7-4.4-7-10a4.2 4.2 0 0 1 7-3.1A4.2 4.2 0 0 1 19 9.5c0 5.6-7 10-7 10z"/>',
		'phone'     => '<path d="M6.5 4.5h3l1.3 3.5-1.8 1.5a11.5 11.5 0 0 0 5.5 5.5l1.5-1.8 3.5 1.3v3a1.5 1.5 0 0 1-1.6 1.5A14.5 14.5 0 0 1 5 6.1 1.5 1.5 0 0 1 6.5 4.5z"/>',
		'clock'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'map-pin'   => '<path d="M12 20.5s6.5-5.5 6.5-10.5a6.5 6.5 0 1 0-13 0c0 5 6.5 10.5 6.5 10.5z"/><circle cx="12" cy="10" r="2.2"/>',
		'globe'     => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5a12.5 12.5 0 0 1 0 17M12 3.5a12.5 12.5 0 0 0 0 17"/>',
		'download'  => '<path d="M12 4v11"/><path d="M8 11.5L12 15.5l4-4"/><path d="M4.5 19.5h15"/>',
		'help'      => '<circle cx="12" cy="12" r="8.5"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.7 2.2c-.8.4-1.2 1-1.2 1.8v.5"/><circle cx="12" cy="16.8" r=".6" fill="currentColor" stroke="none"/>',
	);
}

/**
 * Renders a built-in outline SVG icon strictly from the static allowlist.
 *
 * @param string $icon_key Built-in icon key.
 * @param string $class    Optional CSS class attribute.
 * @return string
 */
function snowlight_showcase_render_icon_svg( $icon_key, $class = 'sl-showcase-card__icon-svg' ) {
	if ( ! is_string( $icon_key ) || '' === $icon_key ) {
		return '';
	}
	$paths = snowlight_showcase_icon_paths();
	if ( ! isset( $paths[ $icon_key ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $icon_key ] . '</svg>';
}

/**
 * Returns valid section display position choices.
 *
 * @return array<string, string>
 */
function snowlight_showcase_position_choices() {
	return array(
		'before_posts' => __( '头图之后、文章之前（默认）', 'snowlight' ),
		'after_posts'  => __( '文章之后', 'snowlight' ),
	);
}

/**
 * Returns valid desktop column choices.
 *
 * @return array<string, string>
 */
function snowlight_showcase_column_choices() {
	return array(
		'auto' => __( '自适应（推荐）', 'snowlight' ),
		'2'    => __( '2 列', 'snowlight' ),
		'3'    => __( '3 列', 'snowlight' ),
		'4'    => __( '4 列', 'snowlight' ),
	);
}

/**
 * Returns valid mobile column choices.
 *
 * @return array<string, string>
 */
function snowlight_showcase_mobile_column_choices() {
	return array(
		'1' => __( '单列（默认）', 'snowlight' ),
		'2' => __( '双列（超窄屏自动回退单列）', 'snowlight' ),
	);
}

/**
 * Returns valid card image source choices.
 *
 * @return array<string, string>
 */
function snowlight_showcase_image_source_choices() {
	return array(
		'none'     => __( '无图（简洁卡片）', 'snowlight' ),
		'media'    => __( '媒体库图片', 'snowlight' ),
		'external' => __( 'HTTPS 外链图片', 'snowlight' ),
	);
}

/**
 * Returns valid card link type choices.
 *
 * @return array<string, string>
 */
function snowlight_showcase_link_type_choices() {
	return array(
		'none' => __( '无链接（纯展示）', 'snowlight' ),
		'post' => __( '站内页面 / 文章', 'snowlight' ),
		'url'  => __( '自定义链接', 'snowlight' ),
	);
}

/**
 * Returns default structure for a single showcase card.
 *
 * @param string $id Optional stable card ID.
 * @return array<string, mixed>
 */
function snowlight_showcase_default_card( $id = '' ) {
	return array(
		'id'           => '' !== $id ? $id : 'card_1',
		'enabled'      => true,
		'title'        => '',
		'description'  => '',
		'icon'         => '',
		'image_source' => 'none',
		'image_id'     => 0,
		'image_url'    => '',
		'link_type'    => 'none',
		'post_id'      => 0,
		'url'          => '',
		'new_tab'      => false,
	);
}

/**
 * Returns default structure for a single showcase section.
 *
 * @param string $id Optional stable section ID.
 * @return array<string, mixed>
 */
function snowlight_showcase_default_section( $id = '' ) {
	return array(
		'id'             => '' !== $id ? $id : 'sec_1',
		'enabled'        => true,
		'title'          => '',
		'description'    => '',
		'position'       => 'before_posts',
		'columns'        => 'auto',
		'mobile_columns' => '1',
		'cards'          => array(),
	);
}

/**
 * Sanitizes a section or card stable identifier.
 *
 * @param mixed  $raw      Candidate ID.
 * @param string $fallback Fallback ID when invalid.
 * @return string
 */
function snowlight_showcase_sanitize_id( $raw, $fallback ) {
	if ( is_string( $raw ) && 1 === preg_match( '/^[a-z0-9_-]{1,32}$/D', $raw ) ) {
		return $raw;
	}
	return $fallback;
}

/**
 * Collects valid stable IDs present in a bounded list of section or card entries.
 *
 * @param array<int, mixed> $items Candidate section or card rows.
 * @return array<string, bool> Map of valid ID => true.
 */
function snowlight_showcase_collect_valid_ids( $items ) {
	$ids = array();
	if ( ! is_array( $items ) ) {
		return $ids;
	}
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || ! isset( $item['id'] ) ) {
			continue;
		}
		$valid = snowlight_showcase_sanitize_id( $item['id'], '' );
		if ( '' !== $valid ) {
			$ids[ $valid ] = true;
		}
	}
	return $ids;
}

/**
 * Resolves a deterministic, strictly bounded unique section or card ID.
 *
 * Preserves a valid raw ID when it has not already been seen; otherwise generates
 * a valid fallback matching /^[a-z0-9_-]{1,32}$/D using an incrementing counter
 * bounded by the number of occupied IDs so it can never loop indefinitely.
 *
 * @param mixed               $raw           Raw candidate ID.
 * @param string              $fallback_base Preferred fallback base (e.g. 'sec_1' or 'card_1_2').
 * @param array<string, bool> $seen          Map of IDs already assigned in the current list (updated in place).
 * @param array<string, bool> $reserved      Optional map of IDs to avoid when synthesizing a fallback.
 * @return array{id:string,preserved:bool}
 */
function snowlight_showcase_allocate_unique_id( $raw, $fallback_base, &$seen, $reserved = array() ) {
	if ( ! is_array( $seen ) ) {
		$seen = array();
	}
	if ( ! is_array( $reserved ) ) {
		$reserved = array();
	}

	$candidate = snowlight_showcase_sanitize_id( $raw, '' );
	if ( '' !== $candidate && ! isset( $seen[ $candidate ] ) ) {
		$seen[ $candidate ] = true;
		return array(
			'id'        => $candidate,
			'preserved' => true,
		);
	}

	$base = is_string( $fallback_base ) ? strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $fallback_base ) ) : '';
	if ( '' === $base ) {
		$base = 'item';
	}
	if ( strlen( $base ) > 32 ) {
		$base = substr( $base, 0, 32 );
	}

	$occupied = $seen + $reserved;

	if ( ! isset( $occupied[ $base ] ) ) {
		$seen[ $base ] = true;
		return array(
			'id'        => $base,
			'preserved' => false,
		);
	}

	$max_counter   = count( $occupied ) + 2;
	$suffix_budget = strlen( (string) ( $max_counter + 1 ) ) + 1; // '_' + counter digits.
	$prefix        = substr( $base, 0, max( 1, 32 - $suffix_budget ) );

	for ( $counter = 1; $counter <= $max_counter; ++$counter ) {
		$next_id = $prefix . '_' . $counter;
		if ( ! isset( $occupied[ $next_id ] ) ) {
			$seen[ $next_id ] = true;
			return array(
				'id'        => $next_id,
				'preserved' => false,
			);
		}
	}

	$fallback_id          = $prefix . '_' . ( $max_counter + 1 );
	$seen[ $fallback_id ] = true;
	return array(
		'id'        => $fallback_id,
		'preserved' => false,
	);
}

/**
 * Validates a plain-text field, rejecting HTML markup, control characters, and over-length values.
 *
 * @param mixed $raw        Raw user value.
 * @param int   $max_length Maximum UTF-8 characters.
 * @return array{ok:bool,value:string,reason:string}
 */
function snowlight_showcase_validate_plain_text( $raw, $max_length ) {
	if ( '' === $raw ) {
		return array(
			'ok'     => true,
			'value'  => '',
			'reason' => '',
		);
	}
	if ( ! is_string( $raw ) ) {
		return array(
			'ok'     => false,
			'value'  => '',
			'reason' => 'type',
		);
	}
	if ( 1 !== preg_match( '//u', $raw ) ) {
		return array(
			'ok'     => false,
			'value'  => '',
			'reason' => 'encoding',
		);
	}
	$normalized = str_replace( array( "\r\n", "\r", "\n", "\t" ), ' ', $raw );
	if ( 1 === preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $normalized ) ) {
		return array(
			'ok'     => false,
			'value'  => '',
			'reason' => 'chars',
		);
	}
	$trimmed = trim( preg_replace( '/ {2,}/', ' ', $normalized ) );
	if ( '' === $trimmed ) {
		return array(
			'ok'     => true,
			'value'  => '',
			'reason' => '',
		);
	}
	if ( false !== strpos( $trimmed, '<' ) || false !== strpos( $trimmed, '>' ) ) {
		return array(
			'ok'     => false,
			'value'  => '',
			'reason' => 'html',
		);
	}
	if ( snowlight_showcase_strlen( $trimmed ) > $max_length ) {
		return array(
			'ok'     => false,
			'value'  => '',
			'reason' => 'length',
		);
	}
	$clean = trim( sanitize_text_field( $trimmed ) );
	return array(
		'ok'     => true,
		'value'  => $clean,
		'reason' => '',
	);
}

/**
 * Validates a publicly viewable, published, non-password-protected post or page ID.
 *
 * @param mixed $raw Candidate post ID.
 * @return int Valid post ID or 0.
 */
function snowlight_showcase_validate_post_id( $raw ) {
	$post_id = 0;
	if ( is_int( $raw ) ) {
		$post_id = $raw > 0 ? $raw : 0;
	} elseif ( is_string( $raw ) && 1 === preg_match( '/^[1-9]\d{0,18}$/D', trim( $raw ) ) ) {
		$trimmed = trim( $raw );
		$parsed  = (int) $trimmed;
		$post_id = ( $parsed > 0 && (string) $parsed === $trimmed ) ? $parsed : 0;
	}
	if ( $post_id <= 0 ) {
		return 0;
	}

	$post = get_post( $post_id );
	if ( ! ( $post instanceof WP_Post ) ) {
		return 0;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return 0;
	}
	if ( 'publish' !== $post->post_status || ! empty( $post->post_password ) ) {
		return 0;
	}
	if ( function_exists( 'is_post_type_viewable' ) && ! is_post_type_viewable( $post->post_type ) ) {
		return 0;
	}
	$permalink = get_permalink( $post );
	if ( ! is_string( $permalink ) || '' === $permalink ) {
		return 0;
	}
	return $post_id;
}

/**
 * Validates a card target URL (safe root-relative path or http/https URL).
 *
 * Preserves valid root-relative paths (e.g. "/services/") so links stay portable across hosts.
 *
 * @param mixed $raw Candidate URL.
 * @return string Sanitized URL or empty string when invalid.
 */
function snowlight_showcase_sanitize_link_url( $raw ) {
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$value = trim( $raw );
	if ( '' === $value || strlen( $value ) > 2048 ) {
		return '';
	}
	if ( 1 !== preg_match( '//u', $value ) ) {
		return '';
	}
	if ( 1 === preg_match( '/[\x00-\x20\x7F<>"\x27\\\\]/', $value ) ) {
		return '';
	}

	// Root-relative site path (reject protocol-relative "//" and "/\").
	if ( '/' === $value[0] ) {
		if ( strlen( $value ) > 1 && ( '/' === $value[1] || '\\' === $value[1] ) ) {
			return '';
		}
		$resolved = esc_url_raw( home_url( $value ), array( 'http', 'https' ) );
		if ( ! is_string( $resolved ) || '' === $resolved ) {
			return '';
		}
		return $value;
	}

	if ( 1 !== preg_match( '#^https?://#i', $value ) ) {
		return '';
	}

	$parts = wp_parse_url( $value );
	if (
		! is_array( $parts ) ||
		empty( $parts['scheme'] ) ||
		! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) ||
		empty( $parts['host'] ) ||
		isset( $parts['user'] ) ||
		isset( $parts['pass'] )
	) {
		return '';
	}

	$host = (string) $parts['host'];
	if ( 1 === preg_match( '/[\s%@]/', $host ) ) {
		return '';
	}

	$sanitized = esc_url_raw( $value, array( 'http', 'https' ) );
	if ( ! is_string( $sanitized ) || '' === $sanitized ) {
		return '';
	}

	$reparse = wp_parse_url( $sanitized );
	if (
		! is_array( $reparse ) ||
		empty( $reparse['scheme'] ) ||
		! in_array( strtolower( (string) $reparse['scheme'] ), array( 'http', 'https' ), true ) ||
		empty( $reparse['host'] ) ||
		isset( $reparse['user'] ) ||
		isset( $reparse['pass'] )
	) {
		return '';
	}

	return $sanitized;
}

/**
 * Checks whether a resolved URL points outside the current site's host.
 *
 * @param string $url Absolute HTTP(S) URL.
 * @return bool
 */
function snowlight_showcase_is_external_url( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return false;
	}
	$home_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	$target_host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $home_host || '' === $target_host ) {
		return false;
	}
	return $home_host !== $target_host;
}

/**
 * Validates a Media Library attachment ID for showcase cards, reusing gallery validation.
 *
 * @param mixed $raw        Candidate attachment ID.
 * @param bool  $check_read Whether to require current user read_post capability (admin save).
 * @return int Valid attachment ID or 0.
 */
function snowlight_showcase_validate_attachment_id( $raw, $check_read = false ) {
	$id = function_exists( 'snowlight_gallery_validate_attachment_id' )
		? snowlight_gallery_validate_attachment_id( $raw, 'hero' )
		: ( function_exists( 'snowlight_hero_sanitize_attachment_id' ) ? snowlight_hero_sanitize_attachment_id( $raw ) : 0 );
	if ( $id <= 0 ) {
		return 0;
	}
	if ( $check_read && ! current_user_can( 'read_post', $id ) ) {
		return 0;
	}
	return $id;
}

/**
 * Normalizes a boolean-like scalar value strictly.
 *
 * @param mixed $raw     Raw value.
 * @param bool  $default Fallback when malformed.
 * @return bool
 */
function snowlight_showcase_parse_bool( $raw, $default = false ) {
	if ( is_bool( $raw ) ) {
		return $raw;
	}
	if ( 1 === $raw || '1' === $raw || 'true' === $raw ) {
		return true;
	}
	if ( 0 === $raw || '0' === $raw || 'false' === $raw || '' === $raw || null === $raw ) {
		return false;
	}
	return $default;
}

/**
 * Strictly validates a boolean-like scalar value for admin submissions.
 *
 * Accepts bool, 0/1, '0'/'1', and 'true'/'false'. Rejects non-scalars, null,
 * empty strings, and unrecognized values so malformed input never silently flips
 * a saved boolean to false.
 *
 * @param mixed $raw Candidate value.
 * @return array{ok:bool,value:bool}
 */
function snowlight_showcase_validate_bool( $raw ) {
	if ( is_bool( $raw ) ) {
		return array(
			'ok'    => true,
			'value' => $raw,
		);
	}
	if ( 1 === $raw || '1' === $raw || 'true' === $raw ) {
		return array(
			'ok'    => true,
			'value' => true,
		);
	}
	if ( 0 === $raw || '0' === $raw || 'false' === $raw ) {
		return array(
			'ok'    => true,
			'value' => false,
		);
	}
	return array(
		'ok'    => false,
		'value' => false,
	);
}

/**
 * Checks whether an array uses sequential 0-based integer keys (a JSON list).
 *
 * @param array<mixed> $value Candidate array.
 * @return bool
 */
function snowlight_showcase_is_list_array( $value ) {
	if ( array() === $value ) {
		return true;
	}
	return array_keys( $value ) === range( 0, count( $value ) - 1 );
}

/**
 * Reads stored showcase configuration cleanly without mutating the database.
 *
 * @return array{schema:int,sections:array<int,array<string,mixed>>}
 */
function snowlight_showcase_get_stored_config() {
	$raw = get_option( SNOWLIGHT_SHOWCASE_OPTION, null );
	if ( ! is_array( $raw ) || empty( $raw['sections'] ) || ! is_array( $raw['sections'] ) ) {
		return array(
			'schema'   => SNOWLIGHT_SHOWCASE_SCHEMA,
			'sections' => array(),
		);
	}

	$positions      = snowlight_showcase_position_choices();
	$columns        = snowlight_showcase_column_choices();
	$mobile_columns = snowlight_showcase_mobile_column_choices();
	$icons          = snowlight_showcase_icon_choices();
	$image_sources  = snowlight_showcase_image_source_choices();
	$link_types     = snowlight_showcase_link_type_choices();

	$raw_secs = array();
	foreach ( $raw['sections'] as $raw_sec ) {
		if ( ! is_array( $raw_sec ) ) {
			continue;
		}
		$raw_secs[] = $raw_sec;
		if ( count( $raw_secs ) >= SNOWLIGHT_SHOWCASE_MAX_SECTIONS ) {
			break;
		}
	}

	$sections      = array();
	$seen_secs     = array();
	$reserved_secs = snowlight_showcase_collect_valid_ids( $raw_secs );
	$sec_idx       = 0;

	foreach ( $raw_secs as $raw_sec ) {
		++$sec_idx;
		$sec_id_res = snowlight_showcase_allocate_unique_id(
			$raw_sec['id'] ?? '',
			'sec_' . $sec_idx,
			$seen_secs,
			$reserved_secs
		);
		$sec_id     = $sec_id_res['id'];

		$title_res = snowlight_showcase_validate_plain_text( $raw_sec['title'] ?? '', SNOWLIGHT_SHOWCASE_SECTION_TITLE_MAX );
		$desc_res  = snowlight_showcase_validate_plain_text( $raw_sec['description'] ?? '', SNOWLIGHT_SHOWCASE_SECTION_DESC_MAX );

		$pos = ( isset( $raw_sec['position'] ) && is_string( $raw_sec['position'] ) && isset( $positions[ $raw_sec['position'] ] ) )
			? $raw_sec['position']
			: 'before_posts';
		$col = ( isset( $raw_sec['columns'] ) && is_string( $raw_sec['columns'] ) && isset( $columns[ $raw_sec['columns'] ] ) )
			? $raw_sec['columns']
			: 'auto';
		$mcol = ( isset( $raw_sec['mobile_columns'] ) && is_string( $raw_sec['mobile_columns'] ) && isset( $mobile_columns[ $raw_sec['mobile_columns'] ] ) )
			? $raw_sec['mobile_columns']
			: '1';

		$raw_cards_list = array();
		if ( isset( $raw_sec['cards'] ) && is_array( $raw_sec['cards'] ) ) {
			foreach ( $raw_sec['cards'] as $raw_card ) {
				if ( ! is_array( $raw_card ) ) {
					continue;
				}
				$raw_cards_list[] = $raw_card;
				if ( count( $raw_cards_list ) >= SNOWLIGHT_SHOWCASE_MAX_CARDS ) {
					break;
				}
			}
		}

		$cards          = array();
		$seen_cards     = array();
		$reserved_cards = snowlight_showcase_collect_valid_ids( $raw_cards_list );
		$card_idx       = 0;

		foreach ( $raw_cards_list as $raw_card ) {
			++$card_idx;
			$card_id_res = snowlight_showcase_allocate_unique_id(
				$raw_card['id'] ?? '',
				'card_' . $sec_idx . '_' . $card_idx,
				$seen_cards,
				$reserved_cards
			);
			$card_id     = $card_id_res['id'];

			$c_title = snowlight_showcase_validate_plain_text( $raw_card['title'] ?? '', SNOWLIGHT_SHOWCASE_CARD_TITLE_MAX );
			$c_desc  = snowlight_showcase_validate_plain_text( $raw_card['description'] ?? '', SNOWLIGHT_SHOWCASE_CARD_DESC_MAX );
			$c_icon  = ( isset( $raw_card['icon'] ) && is_string( $raw_card['icon'] ) && isset( $icons[ $raw_card['icon'] ] ) )
				? $raw_card['icon']
				: '';
			$img_src = ( isset( $raw_card['image_source'] ) && is_string( $raw_card['image_source'] ) && isset( $image_sources[ $raw_card['image_source'] ] ) )
				? $raw_card['image_source']
				: 'none';
			$img_id  = absint( $raw_card['image_id'] ?? 0 );
			$img_url = ( isset( $raw_card['image_url'] ) && is_string( $raw_card['image_url'] ) )
				? snowlight_gallery_external_url( $raw_card['image_url'] )
				: '';
			$l_type  = ( isset( $raw_card['link_type'] ) && is_string( $raw_card['link_type'] ) && isset( $link_types[ $raw_card['link_type'] ] ) )
				? $raw_card['link_type']
				: 'none';
			$post_id = absint( $raw_card['post_id'] ?? 0 );
			$url     = ( isset( $raw_card['url'] ) && is_string( $raw_card['url'] ) )
				? snowlight_showcase_sanitize_link_url( $raw_card['url'] )
				: '';

			$cards[] = array(
				'id'           => $card_id,
				'enabled'      => snowlight_showcase_parse_bool( $raw_card['enabled'] ?? true, true ),
				'title'        => $c_title['ok'] ? $c_title['value'] : '',
				'description'  => $c_desc['ok'] ? $c_desc['value'] : '',
				'icon'         => $c_icon,
				'image_source' => $img_src,
				'image_id'     => $img_id,
				'image_url'    => $img_url,
				'link_type'    => $l_type,
				'post_id'      => $post_id,
				'url'          => $url,
				'new_tab'      => snowlight_showcase_parse_bool( $raw_card['new_tab'] ?? false, false ),
			);
		}

		$sections[] = array(
			'id'             => $sec_id,
			'enabled'        => snowlight_showcase_parse_bool( $raw_sec['enabled'] ?? true, true ),
			'title'          => $title_res['ok'] ? $title_res['value'] : '',
			'description'    => $desc_res['ok'] ? $desc_res['value'] : '',
			'position'       => $pos,
			'columns'        => $col,
			'mobile_columns' => $mcol,
			'cards'          => $cards,
		);
	}

	return array(
		'schema'   => SNOWLIGHT_SHOWCASE_SCHEMA,
		'sections' => $sections,
	);
}

/**
 * Formats a localized plain-text validation error for a section or card field.
 *
 * @param string $context Section or section+card prefix label.
 * @param string $field   Localized field name.
 * @param string $reason  Validation failure reason ('html', 'length', etc.).
 * @param int    $max_len Optional max character length.
 * @return string
 */
function snowlight_showcase_text_error_message( $context, $field, $reason, $max_len ) {
	if ( 'html' === $reason ) {
		return sprintf(
			/* translators: 1: section/card context, 2: field label. */
			__( '%1$s的%2$s不允许包含 HTML 标签，已保留原值。', 'snowlight' ),
			$context,
			$field
		);
	}
	if ( 'length' === $reason ) {
		return sprintf(
			/* translators: 1: section/card context, 2: field label, 3: max character length. */
			__( '%1$s的%2$s超过 %3$d 个字符上限，已保留原值。', 'snowlight' ),
			$context,
			$field,
			$max_len
		);
	}
	return sprintf(
		/* translators: 1: section/card context, 2: field label. */
		__( '%1$s的%2$s格式无效，已保留原值。', 'snowlight' ),
		$context,
		$field
	);
}

/**
 * Validates and merges submitted showcase sections against the previously saved config.
 *
 * Any invalid individual field preserves its previously saved valid value (or safe default
 * for a new item) without wiping sibling fields or other sections.
 *
 * @param array<int, mixed>  $raw_sections Raw submitted sections list.
 * @param array<string,mixed> $existing     Previously stored configuration.
 * @param bool               $check_read   Whether to enforce current_user_can( 'read_post' ) for attachments.
 * @return array{config:array<string,mixed>,errors:string[],invalid_ids:string[]}
 */
function snowlight_showcase_validate_submission( $raw_sections, $existing, $check_read = true ) {
	$positions      = snowlight_showcase_position_choices();
	$columns        = snowlight_showcase_column_choices();
	$mobile_columns = snowlight_showcase_mobile_column_choices();
	$icons          = snowlight_showcase_icon_choices();
	$image_sources  = snowlight_showcase_image_source_choices();
	$link_types     = snowlight_showcase_link_type_choices();

	$prev_sections_by_id = array();
	$prev_cards_by_sec   = array();
	if ( is_array( $existing ) && ! empty( $existing['sections'] ) && is_array( $existing['sections'] ) ) {
		foreach ( $existing['sections'] as $prev_sec ) {
			if ( ! is_array( $prev_sec ) || ! isset( $prev_sec['id'] ) || ! is_string( $prev_sec['id'] ) || '' === $prev_sec['id'] ) {
				continue;
			}
			$prev_sec_id = $prev_sec['id'];
			if ( ! isset( $prev_sections_by_id[ $prev_sec_id ] ) ) {
				$prev_sections_by_id[ $prev_sec_id ] = $prev_sec;
			}
			if ( ! empty( $prev_sec['cards'] ) && is_array( $prev_sec['cards'] ) ) {
				foreach ( $prev_sec['cards'] as $prev_card ) {
					if ( is_array( $prev_card ) && isset( $prev_card['id'] ) && is_string( $prev_card['id'] ) && '' !== $prev_card['id'] ) {
						$prev_card_id = $prev_card['id'];
						if ( ! isset( $prev_cards_by_sec[ $prev_sec_id ][ $prev_card_id ] ) ) {
							$prev_cards_by_sec[ $prev_sec_id ][ $prev_card_id ] = $prev_card;
						}
					}
				}
			}
		}
	}

	$errors      = array();
	$invalid_ids = array();
	$clean_secs  = array();
	$seen_secs   = array();

	if ( ! is_array( $raw_sections ) ) {
		return array(
			'config'      => $existing,
			'errors'      => array( __( '提交的数据结构无效，已保留原设置。', 'snowlight' ) ),
			'invalid_ids' => array(),
			'rejected'    => true,
		);
	}

	// Reject structural corruption as a whole rather than silently skipping or wiping groups.
	foreach ( $raw_sections as $sec_key => $raw_sec_check ) {
		if ( ! is_int( $sec_key ) || ! is_array( $raw_sec_check ) ) {
			return array(
				'config'      => $existing,
				'errors'      => array( __( '提交的数据结构无效，已保留原设置。', 'snowlight' ) ),
				'invalid_ids' => array(),
				'rejected'    => true,
			);
		}
		if ( ! array_key_exists( 'cards', $raw_sec_check ) || ! is_array( $raw_sec_check['cards'] ) ) {
			return array(
				'config'      => $existing,
				'errors'      => array( __( '提交的数据结构无效，已保留原设置。', 'snowlight' ) ),
				'invalid_ids' => array(),
				'rejected'    => true,
			);
		}
		foreach ( $raw_sec_check['cards'] as $card_key => $raw_card_check ) {
			if ( ! is_int( $card_key ) || ! is_array( $raw_card_check ) ) {
				return array(
					'config'      => $existing,
					'errors'      => array( __( '提交的数据结构无效，已保留原设置。', 'snowlight' ) ),
					'invalid_ids' => array(),
					'rejected'    => true,
				);
			}
		}
	}

	$raw_list = array_values( $raw_sections );
	if ( count( $raw_list ) > SNOWLIGHT_SHOWCASE_MAX_SECTIONS ) {
		$errors[] = sprintf(
			/* translators: %d: maximum number of showcase sections. */
			__( '展示区数量超出上限（最多 %d 组），已忽略超出部分。', 'snowlight' ),
			SNOWLIGHT_SHOWCASE_MAX_SECTIONS
		);
		$raw_list = array_slice( $raw_list, 0, SNOWLIGHT_SHOWCASE_MAX_SECTIONS );
	}

	$reserved_secs = snowlight_showcase_collect_valid_ids( $raw_list )
		+ array_fill_keys( array_keys( $prev_sections_by_id ), true );

	foreach ( $raw_list as $index => $raw_sec ) {
		$sec_num = $index + 1;
		$sec_ctx = sprintf(
			/* translators: %d: 1-based section index. */
			__( '展示区 %d', 'snowlight' ),
			$sec_num
		);

		if ( ! is_array( $raw_sec ) ) {
			$errors[] = sprintf(
				/* translators: %s: section label. */
				__( '%s数据格式无效，已跳过。', 'snowlight' ),
				$sec_ctx
			);
			continue;
		}

		$sec_id_res = snowlight_showcase_allocate_unique_id(
			$raw_sec['id'] ?? '',
			'sec_' . $sec_num,
			$seen_secs,
			$reserved_secs
		);
		$sec_id     = $sec_id_res['id'];

		$prev_sec = ( $sec_id_res['preserved'] && isset( $prev_sections_by_id[ $sec_id ] ) )
			? $prev_sections_by_id[ $sec_id ]
			: snowlight_showcase_default_section( $sec_id );

		$enabled = (bool) ( $prev_sec['enabled'] ?? true );
		if ( array_key_exists( 'enabled', $raw_sec ) ) {
			$en_res = snowlight_showcase_validate_bool( $raw_sec['enabled'] );
			if ( $en_res['ok'] ) {
				$enabled = $en_res['value'];
			} else {
				$errors[]      = sprintf( __( '%s的启用状态无效，已保留原值。', 'snowlight' ), $sec_ctx );
				$invalid_ids[] = $sec_id;
			}
		}

		$sec_title = (string) ( $prev_sec['title'] ?? '' );
		if ( array_key_exists( 'title', $raw_sec ) ) {
			$title_res = snowlight_showcase_validate_plain_text( $raw_sec['title'], SNOWLIGHT_SHOWCASE_SECTION_TITLE_MAX );
			if ( $title_res['ok'] ) {
				$sec_title = $title_res['value'];
			} else {
				$errors[]      = snowlight_showcase_text_error_message( $sec_ctx, __( '标题', 'snowlight' ), $title_res['reason'], SNOWLIGHT_SHOWCASE_SECTION_TITLE_MAX );
				$invalid_ids[] = $sec_id;
			}
		}

		$sec_desc = (string) ( $prev_sec['description'] ?? '' );
		if ( array_key_exists( 'description', $raw_sec ) ) {
			$desc_res = snowlight_showcase_validate_plain_text( $raw_sec['description'], SNOWLIGHT_SHOWCASE_SECTION_DESC_MAX );
			if ( $desc_res['ok'] ) {
				$sec_desc = $desc_res['value'];
			} else {
				$errors[]      = snowlight_showcase_text_error_message( $sec_ctx, __( '说明', 'snowlight' ), $desc_res['reason'], SNOWLIGHT_SHOWCASE_SECTION_DESC_MAX );
				$invalid_ids[] = $sec_id;
			}
		}

		$sec_pos = (string) ( $prev_sec['position'] ?? 'before_posts' );
		if ( array_key_exists( 'position', $raw_sec ) ) {
			$raw_pos = $raw_sec['position'];
			if ( is_string( $raw_pos ) && isset( $positions[ $raw_pos ] ) ) {
				$sec_pos = $raw_pos;
			} else {
				$errors[]      = sprintf( __( '%s的显示位置无效，已保留原值。', 'snowlight' ), $sec_ctx );
				$invalid_ids[] = $sec_id;
			}
		}

		$sec_col = (string) ( $prev_sec['columns'] ?? 'auto' );
		if ( array_key_exists( 'columns', $raw_sec ) ) {
			$raw_col = $raw_sec['columns'];
			if ( is_string( $raw_col ) && isset( $columns[ $raw_col ] ) ) {
				$sec_col = $raw_col;
			} else {
				$errors[]      = sprintf( __( '%s的桌面列数无效，已保留原值。', 'snowlight' ), $sec_ctx );
				$invalid_ids[] = $sec_id;
			}
		}

		$sec_mcol = (string) ( $prev_sec['mobile_columns'] ?? '1' );
		if ( array_key_exists( 'mobile_columns', $raw_sec ) ) {
			$raw_mcol = $raw_sec['mobile_columns'];
			if ( is_string( $raw_mcol ) && isset( $mobile_columns[ $raw_mcol ] ) ) {
				$sec_mcol = $raw_mcol;
			} else {
				$errors[]      = sprintf( __( '%s的移动端列数无效，已保留原值。', 'snowlight' ), $sec_ctx );
				$invalid_ids[] = $sec_id;
			}
		}

		$raw_cards = array_values( $raw_sec['cards'] );
		if ( count( $raw_cards ) > SNOWLIGHT_SHOWCASE_MAX_CARDS ) {
			$errors[]  = sprintf(
				/* translators: 1: section label, 2: maximum cards per section. */
				__( '%1$s的卡片数量超出上限（最多 %2$d 张），已忽略超出部分。', 'snowlight' ),
				$sec_ctx,
				SNOWLIGHT_SHOWCASE_MAX_CARDS
			);
			$raw_cards = array_slice( $raw_cards, 0, SNOWLIGHT_SHOWCASE_MAX_CARDS );
		}

		$clean_cards    = array();
		$seen_cards     = array();
		$prev_sec_cards = ( $sec_id_res['preserved'] && isset( $prev_cards_by_sec[ $sec_id ] ) )
			? $prev_cards_by_sec[ $sec_id ]
			: array();
		$reserved_cards = snowlight_showcase_collect_valid_ids( $raw_cards )
			+ array_fill_keys( array_keys( $prev_sec_cards ), true );

		foreach ( $raw_cards as $c_index => $raw_card ) {
			$card_num = $c_index + 1;
			$card_ctx = sprintf(
				/* translators: 1: section number, 2: card number. */
				__( '展示区 %1$d · 卡片 %2$d', 'snowlight' ),
				$sec_num,
				$card_num
			);

			if ( ! is_array( $raw_card ) ) {
				$errors[] = sprintf( __( '%s数据格式无效，已跳过。', 'snowlight' ), $card_ctx );
				continue;
			}

			$card_id_res = snowlight_showcase_allocate_unique_id(
				$raw_card['id'] ?? '',
				'card_' . $sec_num . '_' . $card_num,
				$seen_cards,
				$reserved_cards
			);
			$card_id     = $card_id_res['id'];

			$prev_card = ( $card_id_res['preserved'] && isset( $prev_sec_cards[ $card_id ] ) )
				? $prev_sec_cards[ $card_id ]
				: snowlight_showcase_default_card( $card_id );
			$card_err_key = $sec_id . '::' . $card_id;

			$c_enabled = (bool) ( $prev_card['enabled'] ?? true );
			if ( array_key_exists( 'enabled', $raw_card ) ) {
				$ce_res = snowlight_showcase_validate_bool( $raw_card['enabled'] );
				if ( $ce_res['ok'] ) {
					$c_enabled = $ce_res['value'];
				} else {
					$errors[]      = sprintf( __( '%s的启用状态无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_title = (string) ( $prev_card['title'] ?? '' );
			if ( array_key_exists( 'title', $raw_card ) ) {
				$ct_res = snowlight_showcase_validate_plain_text( $raw_card['title'], SNOWLIGHT_SHOWCASE_CARD_TITLE_MAX );
				if ( $ct_res['ok'] ) {
					$c_title = $ct_res['value'];
				} else {
					$errors[]      = snowlight_showcase_text_error_message( $card_ctx, __( '标题', 'snowlight' ), $ct_res['reason'], SNOWLIGHT_SHOWCASE_CARD_TITLE_MAX );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_desc = (string) ( $prev_card['description'] ?? '' );
			if ( array_key_exists( 'description', $raw_card ) ) {
				$cd_res = snowlight_showcase_validate_plain_text( $raw_card['description'], SNOWLIGHT_SHOWCASE_CARD_DESC_MAX );
				if ( $cd_res['ok'] ) {
					$c_desc = $cd_res['value'];
				} else {
					$errors[]      = snowlight_showcase_text_error_message( $card_ctx, __( '说明', 'snowlight' ), $cd_res['reason'], SNOWLIGHT_SHOWCASE_CARD_DESC_MAX );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_icon = (string) ( $prev_card['icon'] ?? '' );
			if ( array_key_exists( 'icon', $raw_card ) ) {
				$raw_icon = $raw_card['icon'];
				if ( is_string( $raw_icon ) && isset( $icons[ $raw_icon ] ) ) {
					$c_icon = $raw_icon;
				} else {
					$errors[]      = sprintf( __( '%s的内置图标无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_img_src = (string) ( $prev_card['image_source'] ?? 'none' );
			if ( array_key_exists( 'image_source', $raw_card ) ) {
				$raw_img_src = $raw_card['image_source'];
				if ( is_string( $raw_img_src ) && isset( $image_sources[ $raw_img_src ] ) ) {
					$c_img_src = $raw_img_src;
				} else {
					$errors[]      = sprintf( __( '%s的图片来源无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_img_id  = absint( $prev_card['image_id'] ?? 0 );
			$c_img_url = (string) ( $prev_card['image_url'] ?? '' );

			if ( 'media' === $c_img_src && array_key_exists( 'image_id', $raw_card ) ) {
				$raw_id = $raw_card['image_id'];
				if ( ! is_int( $raw_id ) && ! is_string( $raw_id ) ) {
					$errors[]      = sprintf( __( '%s的媒体库图片无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				} elseif ( is_int( $raw_id ) ) {
					if ( 0 === $raw_id ) {
						$c_img_id = 0;
					} elseif ( $raw_id < 0 ) {
						$errors[]      = sprintf( __( '%s的媒体库图片无效，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					} else {
						$valid_id = snowlight_showcase_validate_attachment_id( $raw_id, $check_read );
						if ( $valid_id > 0 ) {
							$c_img_id = $valid_id;
						} else {
							$errors[]      = sprintf( __( '%s的媒体库图片无效或不支持该格式，已保留原值。', 'snowlight' ), $card_ctx );
							$invalid_ids[] = $card_err_key;
						}
					}
				} else {
					$id_str = trim( $raw_id );
					if ( '' === $id_str || '0' === $id_str ) {
						$c_img_id = 0;
					} elseif ( 1 !== preg_match( '/^[1-9]\d{0,18}$/D', $id_str ) ) {
						$errors[]      = sprintf( __( '%s的媒体库图片无效，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					} else {
						$valid_id = snowlight_showcase_validate_attachment_id( $id_str, $check_read );
						if ( $valid_id > 0 ) {
							$c_img_id = $valid_id;
						} else {
							$errors[]      = sprintf( __( '%s的媒体库图片无效或不支持该格式，已保留原值。', 'snowlight' ), $card_ctx );
							$invalid_ids[] = $card_err_key;
						}
					}
				}
			} elseif ( 'external' === $c_img_src && array_key_exists( 'image_url', $raw_card ) ) {
				$raw_img_url = $raw_card['image_url'];
				if ( ! is_string( $raw_img_url ) ) {
					$errors[]      = sprintf( __( '%s的外链图片地址无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				} elseif ( '' === trim( $raw_img_url ) ) {
					$c_img_url = '';
				} else {
					$valid_url = snowlight_gallery_external_url( $raw_img_url );
					if ( '' !== $valid_url ) {
						$c_img_url = $valid_url;
					} else {
						$errors[]      = sprintf( __( '%s的外链图片必须为公开 HTTPS 位图地址，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					}
				}
			}

			$c_link_type = (string) ( $prev_card['link_type'] ?? 'none' );
			if ( array_key_exists( 'link_type', $raw_card ) ) {
				$raw_link_type = $raw_card['link_type'];
				if ( is_string( $raw_link_type ) && isset( $link_types[ $raw_link_type ] ) ) {
					$c_link_type = $raw_link_type;
				} else {
					$errors[]      = sprintf( __( '%s的链接类型无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				}
			}

			$c_post_id = absint( $prev_card['post_id'] ?? 0 );
			$c_url     = (string) ( $prev_card['url'] ?? '' );

			if ( 'post' === $c_link_type && array_key_exists( 'post_id', $raw_card ) ) {
				$raw_pid = $raw_card['post_id'];
				if ( ! is_int( $raw_pid ) && ! is_string( $raw_pid ) ) {
					$errors[]      = sprintf( __( '%s所选的站内页面或文章无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				} elseif ( is_int( $raw_pid ) ) {
					if ( 0 === $raw_pid ) {
						$c_post_id = 0;
					} elseif ( $raw_pid < 0 ) {
						$errors[]      = sprintf( __( '%s所选的站内页面或文章无效，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					} else {
						$valid_pid = snowlight_showcase_validate_post_id( $raw_pid );
						if ( $valid_pid > 0 ) {
							$c_post_id = $valid_pid;
						} elseif ( $c_post_id > 0 && $raw_pid === $c_post_id ) {
							// Keep previously saved unavailable post_id untouched during unrelated saves.
							$c_post_id = $c_post_id;
						} else {
							$errors[]      = sprintf( __( '%s所选的站内页面或文章不可公开访问，已保留原值。', 'snowlight' ), $card_ctx );
							$invalid_ids[] = $card_err_key;
						}
					}
				} else {
					$pid_str = trim( $raw_pid );
					if ( '' === $pid_str || '0' === $pid_str ) {
						$c_post_id = 0;
					} elseif ( 1 !== preg_match( '/^[1-9]\d{0,18}$/D', $pid_str ) ) {
						$errors[]      = sprintf( __( '%s所选的站内页面或文章无效，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					} else {
						$valid_pid = snowlight_showcase_validate_post_id( $pid_str );
						if ( $valid_pid > 0 ) {
							$c_post_id = $valid_pid;
						} elseif ( $c_post_id > 0 && (string) $c_post_id === $pid_str ) {
							// Keep previously saved unavailable post_id untouched during unrelated saves.
							$c_post_id = $c_post_id;
						} else {
							$errors[]      = sprintf( __( '%s所选的站内页面或文章不可公开访问，已保留原值。', 'snowlight' ), $card_ctx );
							$invalid_ids[] = $card_err_key;
						}
					}
				}
			} elseif ( 'url' === $c_link_type && array_key_exists( 'url', $raw_card ) ) {
				$raw_url = $raw_card['url'];
				if ( ! is_string( $raw_url ) ) {
					$errors[]      = sprintf( __( '%s的目标链接无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				} elseif ( '' === trim( $raw_url ) ) {
					$c_url = '';
				} else {
					$valid_link = snowlight_showcase_sanitize_link_url( $raw_url );
					if ( '' !== $valid_link ) {
						$c_url = $valid_link;
					} else {
						$errors[]      = sprintf( __( '%s的目标链接无效，仅支持站内相对路径或 http(s) 链接，已保留原值。', 'snowlight' ), $card_ctx );
						$invalid_ids[] = $card_err_key;
					}
				}
			}

			$c_new_tab = (bool) ( $prev_card['new_tab'] ?? false );
			if ( 'url' === $c_link_type && array_key_exists( 'new_tab', $raw_card ) ) {
				$nt_res = snowlight_showcase_validate_bool( $raw_card['new_tab'] );
				if ( $nt_res['ok'] ) {
					$c_new_tab = $nt_res['value'];
				} else {
					$errors[]      = sprintf( __( '%s的新标签页打开设置无效，已保留原值。', 'snowlight' ), $card_ctx );
					$invalid_ids[] = $card_err_key;
				}
			}

			$clean_cards[] = array(
				'id'           => $card_id,
				'enabled'      => $c_enabled,
				'title'        => $c_title,
				'description'  => $c_desc,
				'icon'         => $c_icon,
				'image_source' => $c_img_src,
				'image_id'     => $c_img_id,
				'image_url'    => $c_img_url,
				'link_type'    => $c_link_type,
				'post_id'      => $c_post_id,
				'url'          => $c_url,
				'new_tab'      => $c_new_tab,
			);
		}

		$clean_secs[] = array(
			'id'             => $sec_id,
			'enabled'        => $enabled,
			'title'          => $sec_title,
			'description'    => $sec_desc,
			'position'       => $sec_pos,
			'columns'        => $sec_col,
			'mobile_columns' => $sec_mcol,
			'cards'          => $clean_cards,
		);
	}

	return array(
		'config'      => array(
			'schema'   => SNOWLIGHT_SHOWCASE_SCHEMA,
			'sections' => $clean_secs,
		),
		'errors'      => array_slice( $errors, 0, 20 ),
		'invalid_ids' => array_values( array_unique( $invalid_ids ) ),
		'rejected'    => false,
	);
}

/**
 * Resolves a validated Media Library image (src, dimensions, and filtered srcset)
 * for a showcase card without performing any server-side HTTP requests.
 *
 * Reuses gallery attachment, media URL, and srcset validators so both same-origin
 * uploads and public HTTPS CDN/offloaded variants are verified before rendering.
 *
 * @param int $attachment_id Attachment ID.
 * @return array{id:int,src:string,width:int,height:int,srcset:string}|null
 */
function snowlight_showcase_resolve_media_image( $attachment_id ) {
	$valid_att = snowlight_showcase_validate_attachment_id( $attachment_id, false );
	if ( $valid_att <= 0 ) {
		return null;
	}

	$validate_url = static function ( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		if ( function_exists( 'snowlight_gallery_validate_media_url' ) ) {
			return snowlight_gallery_validate_media_url( $url, 'hero' );
		}
		return snowlight_gallery_external_url( $url );
	};

	$chosen_size = 'medium_large';
	$src         = '';
	$width       = 0;
	$height      = 0;

	if ( function_exists( 'wp_get_attachment_image_src' ) ) {
		foreach ( array( 'medium_large', 'full' ) as $candidate_size ) {
			$candidate = wp_get_attachment_image_src( $valid_att, $candidate_size );
			if ( is_array( $candidate ) && ! empty( $candidate[0] ) && is_string( $candidate[0] ) ) {
				$clean_url = $validate_url( $candidate[0] );
				if ( '' !== $clean_url ) {
					$chosen_size = $candidate_size;
					$src         = $clean_url;
					$width       = isset( $candidate[1] ) ? absint( $candidate[1] ) : 0;
					$height      = isset( $candidate[2] ) ? absint( $candidate[2] ) : 0;
					break;
				}
			}
		}
	} elseif ( function_exists( 'snowlight_gallery_attachment_url' ) ) {
		$src = snowlight_gallery_attachment_url( $valid_att, 'hero', 'medium_large' );
	}

	if ( '' === $src ) {
		return null;
	}

	$srcset = '';
	if ( function_exists( 'snowlight_gallery_safe_srcset' ) ) {
		$srcset = snowlight_gallery_safe_srcset( $valid_att, $chosen_size, 'hero' );
	} elseif ( function_exists( 'wp_get_attachment_image_srcset' ) ) {
		$raw_srcset = wp_get_attachment_image_srcset( $valid_att, $chosen_size );
		if ( is_string( $raw_srcset ) && '' !== trim( $raw_srcset ) ) {
			$entries = preg_split( '/,\s+/', trim( $raw_srcset ) );
			$valid   = array();
			if ( is_array( $entries ) ) {
				foreach ( $entries as $entry ) {
					$entry = trim( $entry );
					if ( '' === $entry ) {
						continue;
					}
					$parts = preg_split( '/\s+/', $entry );
					if ( ! is_array( $parts ) || empty( $parts[0] ) ) {
						continue;
					}
					$clean_entry_url = $validate_url( $parts[0] );
					if ( '' === $clean_entry_url ) {
						continue;
					}
					if ( isset( $parts[1] ) && 1 === preg_match( '/^(?:[1-9]\d*w|[0-9]+(?:\.[0-9]+)?x)$/D', $parts[1] ) ) {
						$valid[] = $clean_entry_url . ' ' . $parts[1];
					} else {
						$valid[] = $clean_entry_url;
					}
				}
			}
			$srcset = implode( ', ', $valid );
		}
	}

	return array(
		'id'     => $valid_att,
		'src'    => $src,
		'width'  => $width,
		'height' => $height,
		'srcset' => $srcset,
	);
}

/**
 * Checks whether the current request is the first page of the site's front page.
 *
 * Supports both default latest-posts front page and a standard static front page,
 * excluding subsequent pages, search, archives, inner pages, and secondary posts pages.
 *
 * @return bool
 */
function snowlight_showcase_is_front_page() {
	if ( is_admin() || ! is_front_page() || is_paged() || is_search() || is_archive() || is_404() ) {
		return false;
	}
	if ( absint( get_query_var( 'page' ) ) > 1 ) {
		return false;
	}
	return true;
}

/**
 * Resolves renderable showcase sections for the current front page, cached per request.
 *
 * Re-validates every attachment ID, external image URL, and internal post/page at render time
 * so deleted, private, passworded, or malformed items degrade cleanly.
 *
 * @param string|null $position Optional position filter ('before_posts' or 'after_posts').
 * @param bool        $reset    Internal cache reset flag for tests.
 * @return array<int, array<string, mixed>>
 */
function snowlight_showcase_get_renderable_sections( $position = null, $reset = false ) {
	static $resolved = null;
	if ( $reset ) {
		$resolved = null;
		return array();
	}

	if ( null === $resolved ) {
		$resolved = array();
		$stored   = snowlight_showcase_get_stored_config();
		if ( ! empty( $stored['sections'] ) ) {
			// Batch-prime attachment and linked post/page caches to avoid N+1 queries.
			$prime_ids = array();
			foreach ( $stored['sections'] as $sec ) {
				if ( empty( $sec['enabled'] ) || empty( $sec['cards'] ) ) {
					continue;
				}
				foreach ( $sec['cards'] as $card ) {
					if ( empty( $card['enabled'] ) ) {
						continue;
					}
					if ( 'media' === $card['image_source'] && ! empty( $card['image_id'] ) ) {
						$prime_ids[] = (int) $card['image_id'];
					}
					if ( 'post' === $card['link_type'] && ! empty( $card['post_id'] ) ) {
						$prime_ids[] = (int) $card['post_id'];
					}
				}
			}
			if ( ! empty( $prime_ids ) && function_exists( '_prime_post_caches' ) ) {
				_prime_post_caches( array_values( array_unique( $prime_ids ) ), false, true );
			}

			foreach ( $stored['sections'] as $sec ) {
				if ( empty( $sec['enabled'] ) || empty( $sec['cards'] ) ) {
					continue;
				}
				$render_cards = array();
				foreach ( $sec['cards'] as $card ) {
					if ( empty( $card['enabled'] ) ) {
						continue;
					}

					$href        = '';
					$is_external = false;
					$new_tab     = false;
					$fallback_title = '';

					if ( 'post' === $card['link_type'] && ! empty( $card['post_id'] ) ) {
						$valid_pid = snowlight_showcase_validate_post_id( (int) $card['post_id'] );
						if ( $valid_pid > 0 ) {
							$href           = (string) get_permalink( $valid_pid );
							$fallback_title = trim( wp_strip_all_tags( (string) get_the_title( $valid_pid ) ) );
						}
					} elseif ( 'url' === $card['link_type'] && '' !== $card['url'] ) {
						$clean_url = snowlight_showcase_sanitize_link_url( $card['url'] );
						if ( '' !== $clean_url ) {
							$href        = ( '/' === $clean_url[0] ) ? home_url( $clean_url ) : $clean_url;
							$is_external = snowlight_showcase_is_external_url( $href );
							$new_tab     = ! empty( $card['new_tab'] );
						}
					}

					$image_type   = 'none';
					$image_id     = 0;
					$image_url    = '';
					$image_width  = 0;
					$image_height = 0;
					$image_srcset = '';
					if ( 'media' === $card['image_source'] && ! empty( $card['image_id'] ) ) {
						$resolved_media = snowlight_showcase_resolve_media_image( (int) $card['image_id'] );
						if ( is_array( $resolved_media ) ) {
							$image_type   = 'media';
							$image_id     = $resolved_media['id'];
							$image_url    = $resolved_media['src'];
							$image_width  = $resolved_media['width'];
							$image_height = $resolved_media['height'];
							$image_srcset = $resolved_media['srcset'];
						}
					} elseif ( 'external' === $card['image_source'] && '' !== $card['image_url'] ) {
						$valid_ext = snowlight_gallery_external_url( $card['image_url'] );
						if ( '' !== $valid_ext ) {
							$image_type = 'external';
							$image_url  = $valid_ext;
						}
					}

					$title = '' !== $card['title'] ? $card['title'] : $fallback_title;
					$desc  = $card['description'];
					$icon  = snowlight_showcase_render_icon_svg( $card['icon'] );

					// Skip completely empty cards (no text, no valid image, no icon).
					if ( '' === $title && '' === $desc && 'none' === $image_type && '' === $icon ) {
						continue;
					}

					$render_cards[] = array(
						'id'           => $card['id'],
						'title'        => $title,
						'description'  => $desc,
						'icon_svg'     => $icon,
						'image_type'   => $image_type,
						'image_id'     => $image_id,
						'image_url'    => $image_url,
						'image_width'  => $image_width,
						'image_height' => $image_height,
						'image_srcset' => $image_srcset,
						'href'         => $href,
						'is_external'  => $is_external,
						'new_tab'      => $new_tab,
					);
				}

				if ( empty( $render_cards ) ) {
					continue;
				}

				$resolved[] = array(
					'id'             => $sec['id'],
					'title'          => $sec['title'],
					'description'    => $sec['description'],
					'position'       => $sec['position'],
					'columns'        => $sec['columns'],
					'mobile_columns' => $sec['mobile_columns'],
					'cards'          => $render_cards,
				);
			}
		}
	}

	if ( null === $position ) {
		return $resolved;
	}

	return array_values(
		array_filter(
			$resolved,
			static function ( $sec ) use ( $position ) {
				return $sec['position'] === $position;
			}
		)
	);
}

/**
 * Enqueues showcase frontend CSS strictly on the first page of the front page
 * and only when at least one active showcase section is renderable.
 */
function snowlight_showcase_enqueue_assets() {
	if ( ! snowlight_showcase_is_front_page() ) {
		return;
	}
	if ( empty( snowlight_showcase_get_renderable_sections() ) ) {
		return;
	}

	$parent_version = (string) wp_get_theme( get_template() )->get( 'Version' );
	$deps           = array();
	foreach ( array( 'snowlight-phase1', 'snowlight-reading' ) as $dep ) {
		if ( wp_style_is( $dep, 'enqueued' ) ) {
			$deps[] = $dep;
		}
	}

	snowlight_enqueue_optimized_style( 'snowlight-showcase', 'assets/css/showcase.css', $deps, $parent_version );
}
add_action( 'wp_enqueue_scripts', 'snowlight_showcase_enqueue_assets', 28 );

/**
 * Renders configured homepage showcase sections for a given position slot.
 *
 * @param string $position 'before_posts' or 'after_posts'.
 */
function snowlight_render_home_showcase( $position = 'before_posts' ) {
	if ( ! in_array( $position, array( 'before_posts', 'after_posts' ), true ) ) {
		return;
	}
	if ( ! snowlight_showcase_is_front_page() ) {
		return;
	}

	$sections = snowlight_showcase_get_renderable_sections( $position );
	if ( empty( $sections ) ) {
		return;
	}

	echo '<div class="sl-showcase-stack sl-showcase-stack--' . esc_attr( $position ) . '">';
	foreach ( $sections as $sec_index => $section ) {
		$card_count   = count( $section['cards'] );
		$heading_id   = 'sl-showcase-heading-' . sanitize_html_class( $section['id'] . '-' . ( $sec_index + 1 ) );
		$has_heading  = '' !== $section['title'];
		$section_attr = $has_heading
			? ' aria-labelledby="' . esc_attr( $heading_id ) . '"'
			: ' aria-label="' . esc_attr__( '首页展示区', 'snowlight' ) . '"';

		$section_classes = array(
			'sl-showcase',
			'sl-showcase--cols-' . sanitize_html_class( $section['columns'] ),
			'sl-showcase--mobile-' . sanitize_html_class( $section['mobile_columns'] ),
		);
		if ( 1 === $card_count ) {
			$section_classes[] = 'sl-showcase--count-1';
		} elseif ( 2 === $card_count ) {
			$section_classes[] = 'sl-showcase--count-2';
		}

		echo '<section class="' . esc_attr( implode( ' ', $section_classes ) ) . '"' . $section_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		if ( $has_heading || '' !== $section['description'] ) {
			echo '<header class="sl-showcase__header">';
			if ( $has_heading ) {
				echo '<h2 class="sl-showcase__title" id="' . esc_attr( $heading_id ) . '">' . esc_html( $section['title'] ) . '</h2>';
			}
			if ( '' !== $section['description'] ) {
				echo '<p class="sl-showcase__desc">' . esc_html( $section['description'] ) . '</p>';
			}
			echo '</header>';
		}

		$sizes_attr = '4' === $section['columns']
			? '(min-width: 60rem) 240px, (min-width: 32.5rem) 46vw, 94vw'
			: ( '2' === $section['columns']
				? '(min-width: 35rem) 400px, 94vw'
				: '(min-width: 48rem) 265px, (min-width: 32.5rem) 46vw, 94vw' );

		echo '<div class="sl-showcase__grid">';
		foreach ( $section['cards'] as $card ) {
			$has_media = ( 'media' === $card['image_type'] && $card['image_id'] > 0 && '' !== $card['image_url'] )
				|| ( 'external' === $card['image_type'] && '' !== $card['image_url'] );
			$has_link  = '' !== $card['href'];
			$has_text  = '' !== $card['title'] || '' !== $card['description'];

			$card_classes = array( 'sl-showcase-card' );
			$card_classes[] = $has_media ? 'sl-showcase-card--with-media' : 'sl-showcase-card--no-media';
			if ( '' !== $card['icon_svg'] ) {
				$card_classes[] = 'sl-showcase-card--has-icon';
			}
			if ( $has_link ) {
				$card_classes[] = 'sl-showcase-card--linked';
			}

			echo '<article class="' . esc_attr( implode( ' ', $card_classes ) ) . '">';

			if ( $has_link ) {
				$link_attrs = ' class="sl-showcase-card__surface sl-showcase-card__link" href="' . esc_url( $card['href'], array( 'http', 'https' ) ) . '"';
				if ( $card['new_tab'] ) {
					$link_attrs .= ' target="_blank" rel="noopener noreferrer"';
				}
				if ( '' === $card['title'] ) {
					$fallback_aria = '' !== $card['description'] ? $card['description'] : __( '查看详情', 'snowlight' );
					$link_attrs   .= ' aria-label="' . esc_attr( $fallback_aria ) . '"';
				}
				echo '<a' . $link_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every attribute escaped above.
			} else {
				echo '<div class="sl-showcase-card__surface">';
			}

			if ( $has_media ) {
				$img_alt = $has_text ? '' : ( '' !== $section['title'] ? $section['title'] : __( '展示卡片图片', 'snowlight' ) );
				echo '<div class="sl-showcase-card__media"' . ( '' === $img_alt ? ' aria-hidden="true"' : '' ) . '>';
				if ( 'media' === $card['image_type'] ) {
					$img_attrs = ' class="sl-showcase-card__image"'
						. ' src="' . esc_url( $card['image_url'], array( 'http', 'https' ) ) . '"'
						. ' alt="' . esc_attr( $img_alt ) . '"';
					if ( ! empty( $card['image_width'] ) && ! empty( $card['image_height'] ) ) {
						$img_attrs .= ' width="' . esc_attr( (string) $card['image_width'] ) . '" height="' . esc_attr( (string) $card['image_height'] ) . '"';
					}
					if ( ! empty( $card['image_srcset'] ) ) {
						$img_attrs .= ' srcset="' . esc_attr( $card['image_srcset'] ) . '" sizes="' . esc_attr( $sizes_attr ) . '"';
					}
					$img_attrs .= ' loading="lazy" decoding="async" fetchpriority="low" referrerpolicy="no-referrer"';
					echo '<img' . $img_attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every attribute escaped above.
				} else {
					echo '<img class="sl-showcase-card__image" src="' . esc_url( $card['image_url'], array( 'https' ) ) . '" alt="' . esc_attr( $img_alt ) . '" loading="lazy" decoding="async" fetchpriority="low" referrerpolicy="no-referrer">';
				}
				echo '</div>';
			}

			if ( $has_text || '' !== $card['icon_svg'] || $has_link ) {
				echo '<div class="sl-showcase-card__body">';
				if ( '' !== $card['icon_svg'] || '' !== $card['title'] || $has_link ) {
					echo '<div class="sl-showcase-card__head">';
					if ( '' !== $card['icon_svg'] ) {
						echo '<span class="sl-showcase-card__icon" aria-hidden="true">' . $card['icon_svg'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static hardcoded SVG paths.
					}
					if ( '' !== $card['title'] ) {
						echo '<h3 class="sl-showcase-card__title">' . esc_html( $card['title'] ) . '</h3>';
					} elseif ( ! $has_text && $has_link ) {
						echo '<span class="sl-showcase-card__title sl-showcase-card__title--fallback">' . esc_html__( '查看详情', 'snowlight' ) . '</span>';
					}
					if ( $has_link ) {
						$cue_glyph = ( $card['new_tab'] || $card['is_external'] ) ? '↗' : '→';
						echo '<span class="sl-showcase-card__cue" aria-hidden="true">' . esc_html( $cue_glyph ) . '</span>';
					}
					echo '</div>';
				}
				if ( '' !== $card['description'] ) {
					echo '<p class="sl-showcase-card__desc">' . esc_html( $card['description'] ) . '</p>';
				}
				if ( $has_link && $card['new_tab'] ) {
					echo '<span class="screen-reader-text">' . esc_html__( '（新标签页打开）', 'snowlight' ) . '</span>';
				}
				echo '</div>';
			}

			echo $has_link ? '</a>' : '</div>';
			echo '</article>';
		}
		echo '</div>';
		echo '</section>';
	}
	echo '</div>';
}

/* ==========================================================================
 * Admin Settings Tab: Appearance -> SnowLight -> Homepage Showcase
 * ========================================================================== */

/**
 * Returns the admin URL for the Homepage Showcase settings tab.
 *
 * @return string
 */
function snowlight_showcase_admin_url() {
	return add_query_arg(
		array(
			'page' => 'snowlight-settings',
			'tab'  => 'showcase',
		),
		admin_url( 'themes.php' )
	);
}

/**
 * Builds the transient key used to pass per-field validation feedback across PRG.
 *
 * @return string
 */
function snowlight_showcase_feedback_transient_key() {
	return 'sl_showcase_fb_' . absint( get_current_user_id() );
}

/**
 * Extracts raw submitted showcase sections from an unslashed POST payload.
 *
 * Distinguishes intentional valid empty lists (JS JSON `{"sections":[]}` or an
 * already-empty non-JS form) from missing, malformed, or truncated POST payloads.
 *
 * @param array<string, mixed> $post_data Unslashed POST array.
 * @param array<string, mixed> $existing  Previously stored configuration.
 * @return array{ok:bool,sections:array<int,mixed>,error:string}
 */
function snowlight_showcase_extract_submitted_sections( $post_data, $existing ) {
	if ( ! is_array( $post_data ) ) {
		return array(
			'ok'       => false,
			'sections' => array(),
			'error'    => __( '提交的数据不完整或已被截断，已保留原设置。', 'snowlight' ),
		);
	}

	if ( array_key_exists( 'sl_showcase_json', $post_data ) ) {
		if ( ! is_string( $post_data['sl_showcase_json'] ) ) {
			return array(
				'ok'       => false,
				'sections' => array(),
				'error'    => __( '提交的数据结构无效，已保留原设置。', 'snowlight' ),
			);
		}
		$json_raw = $post_data['sl_showcase_json'];
		if ( '' !== trim( $json_raw ) ) {
			if ( strlen( $json_raw ) > SNOWLIGHT_SHOWCASE_MAX_PAYLOAD_BYTES ) {
				return array(
					'ok'       => false,
					'sections' => array(),
					'error'    => __( '提交的配置体积超出限制，已保留原设置。', 'snowlight' ),
				);
			}
			$decoded = json_decode( $json_raw, true );
			if (
				JSON_ERROR_NONE !== json_last_error() ||
				! is_array( $decoded ) ||
				! array_key_exists( 'sections', $decoded ) ||
				! is_array( $decoded['sections'] ) ||
				! snowlight_showcase_is_list_array( $decoded['sections'] )
			) {
				return array(
					'ok'       => false,
					'sections' => array(),
					'error'    => __( '提交的数据结构无效，已保留原设置。', 'snowlight' ),
				);
			}
			return array(
				'ok'       => true,
				'sections' => $decoded['sections'],
				'error'    => '',
			);
		}
	}

	$form_complete = isset( $post_data['sl_showcase_form_complete'] )
		&& is_string( $post_data['sl_showcase_form_complete'] )
		&& '1' === $post_data['sl_showcase_form_complete'];
	if ( ! $form_complete ) {
		return array(
			'ok'       => false,
			'sections' => array(),
			'error'    => __( '提交的数据不完整或已被截断，已保留原设置。', 'snowlight' ),
		);
	}

	$existing_sections = ( is_array( $existing ) && isset( $existing['sections'] ) && is_array( $existing['sections'] ) )
		? $existing['sections']
		: array();

	if ( ! array_key_exists( 'sl_showcase', $post_data ) ) {
		$explicit_empty = isset( $post_data['sl_showcase_empty'] )
			&& is_string( $post_data['sl_showcase_empty'] )
			&& '1' === $post_data['sl_showcase_empty'];
		if ( $explicit_empty && empty( $existing_sections ) ) {
			return array(
				'ok'       => true,
				'sections' => array(),
				'error'    => '',
			);
		}
		return array(
			'ok'       => false,
			'sections' => array(),
			'error'    => __( '提交的数据不完整或已被截断，已保留原设置。', 'snowlight' ),
		);
	}

	$submitted = $post_data['sl_showcase'];
	if (
		! is_array( $submitted ) ||
		! array_key_exists( 'sections', $submitted ) ||
		! is_array( $submitted['sections'] )
	) {
		return array(
			'ok'       => false,
			'sections' => array(),
			'error'    => __( '提交的数据结构无效，已保留原设置。', 'snowlight' ),
		);
	}

	$sections = $submitted['sections'];
	if ( empty( $sections ) ) {
		if ( ! empty( $existing_sections ) ) {
			return array(
				'ok'       => false,
				'sections' => array(),
				'error'    => __( '提交的数据结构无效，已保留原设置。', 'snowlight' ),
			);
		}
		return array(
			'ok'       => true,
			'sections' => array(),
			'error'    => '',
		);
	}

	$existing_empty_cards_ids = array();
	foreach ( $existing_sections as $prev_sec ) {
		if ( is_array( $prev_sec ) && ! empty( $prev_sec['id'] ) && empty( $prev_sec['cards'] ) ) {
			$existing_empty_cards_ids[ (string) $prev_sec['id'] ] = true;
		}
	}
	foreach ( $sections as $idx => $sec ) {
		if ( ! is_int( $idx ) ) {
			return array(
				'ok'       => false,
				'sections' => array(),
				'error'    => __( '提交的数据结构无效，已保留原设置。', 'snowlight' ),
			);
		}
		if (
			is_array( $sec ) &&
			! array_key_exists( 'cards', $sec ) &&
			isset( $sec['cards_empty'] ) &&
			is_string( $sec['cards_empty'] ) &&
			'1' === $sec['cards_empty']
		) {
			$sec_id = isset( $sec['id'] ) && is_string( $sec['id'] ) ? $sec['id'] : '';
			if ( '' !== $sec_id && isset( $existing_empty_cards_ids[ $sec_id ] ) ) {
				$sections[ $idx ]['cards'] = array();
			}
		}
	}

	return array(
		'ok'       => true,
		'sections' => $sections,
		'error'    => '',
	);
}

/**
 * Handles saving or resetting the Homepage Showcase configuration.
 */
function snowlight_showcase_admin_save() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to edit theme options.' ), '', array( 'response' => 403 ) );
	}
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'Invalid request.' ), '', array( 'response' => 405 ) );
	}
	check_admin_referer( 'snowlight_showcase_save' );

	$feedback_key = snowlight_showcase_feedback_transient_key();
	delete_transient( $feedback_key );

	if ( isset( $_POST['sl_reset'] ) ) {
		$confirmed = isset( $_POST['sl_confirm_reset'] ) && '1' === (string) wp_unslash( $_POST['sl_confirm_reset'] );
		if ( ! $confirmed ) {
			wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'confirm', snowlight_showcase_admin_url() ) );
			exit;
		}
		delete_option( SNOWLIGHT_SHOWCASE_OPTION );
		wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'reset', snowlight_showcase_admin_url() ) );
		exit;
	}

	$existing  = snowlight_showcase_get_stored_config();
	$post_data = wp_unslash( $_POST );
	$extracted = snowlight_showcase_extract_submitted_sections( $post_data, $existing );
	if ( ! $extracted['ok'] ) {
		set_transient(
			$feedback_key,
			array(
				'errors'      => array( $extracted['error'] ),
				'invalid_ids' => array(),
			),
			120
		);
		wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'error', snowlight_showcase_admin_url() ) );
		exit;
	}

	$result = snowlight_showcase_validate_submission( $extracted['sections'], $existing, true );
	if ( ! empty( $result['rejected'] ) ) {
		set_transient(
			$feedback_key,
			array(
				'errors'      => $result['errors'],
				'invalid_ids' => array(),
			),
			120
		);
		wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'error', snowlight_showcase_admin_url() ) );
		exit;
	}

	$next = $result['config'];

	if ( empty( $next['sections'] ) ) {
		delete_option( SNOWLIGHT_SHOWCASE_OPTION );
	} else {
		update_option( SNOWLIGHT_SHOWCASE_OPTION, $next, false );
	}

	if ( ! empty( $result['errors'] ) ) {
		set_transient(
			$feedback_key,
			array(
				'errors'      => $result['errors'],
				'invalid_ids' => $result['invalid_ids'],
			),
			120
		);
		wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'partial', snowlight_showcase_admin_url() ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'sl_showcase_notice', 'saved', snowlight_showcase_admin_url() ) );
	exit;
}
add_action( 'admin_post_snowlight_showcase_save', 'snowlight_showcase_admin_save' );

/**
 * Queries published, non-password-protected pages and posts for the admin link picker.
 *
 * @param int[] $ensure_ids Currently saved post IDs to keep visible even if older than the cap.
 * @return array{pages:array<int,string>,posts:array<int,string>}
 */
function snowlight_showcase_admin_link_targets( $ensure_ids = array() ) {
	$pages = array();
	$posts = array();

	$query_pages = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 100,
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query_pages as $p ) {
		if ( $p instanceof WP_Post ) {
			$label           = trim( wp_strip_all_tags( (string) $p->post_title ) );
			$pages[ $p->ID ] = '' !== $label ? $label : sprintf( __( '页面 #%d', 'snowlight' ), $p->ID );
		}
	}

	$query_posts = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 100,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $query_posts as $p ) {
		if ( $p instanceof WP_Post ) {
			$label           = trim( wp_strip_all_tags( (string) $p->post_title ) );
			$posts[ $p->ID ] = '' !== $label ? $label : sprintf( __( '文章 #%d', 'snowlight' ), $p->ID );
		}
	}

	foreach ( array_unique( array_filter( array_map( 'absint', (array) $ensure_ids ) ) ) as $extra_id ) {
		if ( isset( $pages[ $extra_id ] ) || isset( $posts[ $extra_id ] ) ) {
			continue;
		}
		if ( snowlight_showcase_validate_post_id( $extra_id ) > 0 ) {
			$extra = get_post( $extra_id );
			if ( $extra instanceof WP_Post ) {
				$label = trim( wp_strip_all_tags( (string) $extra->post_title ) );
				if ( 'page' === $extra->post_type ) {
					$pages[ $extra->ID ] = '' !== $label ? $label : sprintf( __( '页面 #%d', 'snowlight' ), $extra->ID );
				} elseif ( 'post' === $extra->post_type ) {
					$posts[ $extra->ID ] = '' !== $label ? $label : sprintf( __( '文章 #%d', 'snowlight' ), $extra->ID );
				}
			}
		}
	}

	return array(
		'pages' => $pages,
		'posts' => $posts,
	);
}

/**
 * Renders the HTML `<option>` elements for the internal page/post picker.
 *
 * @param array{pages:array<int,string>,posts:array<int,string>} $targets  Link targets map.
 * @param int                                                    $selected Selected post ID.
 */
function snowlight_showcase_render_post_options( $targets, $selected = 0 ) {
	$selected            = absint( $selected );
	$has_selected_target = $selected > 0
		&& ( isset( $targets['pages'][ $selected ] ) || isset( $targets['posts'][ $selected ] ) );

	echo '<option value="0"' . selected( 0, $selected, false ) . '>' . esc_html__( '请选择站内页面或文章…', 'snowlight' ) . '</option>';
	if ( $selected > 0 && ! $has_selected_target ) {
		echo '<option value="' . esc_attr( (string) $selected ) . '" selected disabled data-sl-sc-stale-post="1">'
			. esc_html(
				sprintf(
					/* translators: %d: unavailable post or page ID. */
					__( '已选内容已失效或不再公开（ID #%d）', 'snowlight' ),
					$selected
				)
			)
			. '</option>';
	}
	if ( ! empty( $targets['pages'] ) ) {
		echo '<optgroup label="' . esc_attr__( '页面', 'snowlight' ) . '">';
		foreach ( $targets['pages'] as $pid => $label ) {
			echo '<option value="' . esc_attr( (string) $pid ) . '"' . selected( (int) $pid, $selected, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</optgroup>';
	}
	if ( ! empty( $targets['posts'] ) ) {
		echo '<optgroup label="' . esc_attr__( '文章', 'snowlight' ) . '">';
		foreach ( $targets['posts'] as $pid => $label ) {
			echo '<option value="' . esc_attr( (string) $pid ) . '"' . selected( (int) $pid, $selected, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</optgroup>';
	}
}

/**
 * Renders a single card editor panel (also used inside `<template>` for dynamic creation).
 *
 * @param array<string, mixed>                                   $card         Card data.
 * @param int|string                                             $sec_idx      Section index or placeholder.
 * @param int|string                                             $card_idx     Card index or placeholder.
 * @param array{pages:array<int,string>,posts:array<int,string>} $link_targets Published pages/posts.
 * @param bool                                                   $is_invalid   Whether card had validation errors.
 * @param bool                                                   $open         Whether `<details>` starts expanded.
 */
function snowlight_showcase_admin_render_card( $card, $sec_idx, $card_idx, $link_targets, $is_invalid = false, $open = false ) {
	$prefix       = 'sl_showcase[sections][' . $sec_idx . '][cards][' . $card_idx . ']';
	$icons        = snowlight_showcase_icon_choices();
	$img_sources  = snowlight_showcase_image_source_choices();
	$link_types   = snowlight_showcase_link_type_choices();
	$can_upload   = current_user_can( 'upload_files' );
	$att_id       = absint( $card['image_id'] ?? 0 );
	$att_preview  = '';
	if ( $att_id > 0 ) {
		if ( function_exists( 'snowlight_gallery_attachment_url' ) ) {
			$att_preview = snowlight_gallery_attachment_url( $att_id, 'hero', 'thumbnail' );
		} elseif ( function_exists( 'wp_get_attachment_image_url' ) ) {
			$att_preview = (string) wp_get_attachment_image_url( $att_id, 'thumbnail' );
		}
	}
	$img_source   = (string) ( $card['image_source'] ?? 'none' );
	$link_type    = (string) ( $card['link_type'] ?? 'none' );
	$card_title   = (string) ( $card['title'] ?? '' );
	$summary_name = '' !== $card_title ? $card_title : __( '未命名卡片', 'snowlight' );
	$is_enabled   = ! empty( $card['enabled'] );
	$icon_svg     = snowlight_showcase_render_icon_svg( (string) ( $card['icon'] ?? '' ), 'sl-sc-icon-svg' );
	?>
	<details class="sl-sc-card<?php echo $is_invalid ? ' sl-sc-card--invalid' : ''; ?><?php echo $is_enabled ? '' : ' is-disabled'; ?>" data-sl-sc-card<?php echo ( $open || $is_invalid ) ? ' open' : ''; ?>>
		<summary class="sl-sc-card__summary">
			<span class="sl-sc-card__summary-main">
				<span class="sl-sc-badge sl-sc-badge--index" data-sl-sc-card-index><?php echo esc_html( is_int( $card_idx ) ? '#' . ( $card_idx + 1 ) : '#' ); ?></span>
				<strong class="sl-sc-card__summary-title" data-sl-sc-card-title-preview><?php echo esc_html( $summary_name ); ?></strong>
				<span class="sl-sc-badge<?php echo $is_enabled ? ' sl-sc-badge--on' : ' sl-sc-badge--off'; ?>" data-sl-sc-card-status><?php echo esc_html( $is_enabled ? __( '已启用', 'snowlight' ) : __( '已停用', 'snowlight' ) ); ?></span>
			</span>
		</summary>
		<div class="sl-sc-card__body">
			<input type="hidden" data-sl-sc-field="id" name="<?php echo esc_attr( $prefix . '[id]' ); ?>" value="<?php echo esc_attr( (string) ( $card['id'] ?? '' ) ); ?>">
			<div class="sl-sc-item-bar">
				<label class="sl-sc-switch-label">
					<input type="hidden" data-sl-sc-fallback="enabled" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="0">
					<input class="sl-admin-toggle" type="checkbox" role="switch" data-sl-sc-field="enabled" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="1"<?php checked( $is_enabled ); ?>>
					<span><?php esc_html_e( '启用此卡片', 'snowlight' ); ?></span>
				</label>
				<div class="sl-sc-item-actions">
					<button type="button" class="button button-small" data-sl-sc-card-up aria-label="<?php esc_attr_e( '上移卡片', 'snowlight' ); ?>"><?php esc_html_e( '上移', 'snowlight' ); ?></button>
					<button type="button" class="button button-small" data-sl-sc-card-down aria-label="<?php esc_attr_e( '下移卡片', 'snowlight' ); ?>"><?php esc_html_e( '下移', 'snowlight' ); ?></button>
					<button type="button" class="button button-small sl-sc-btn-danger" data-sl-sc-card-delete-ask><?php esc_html_e( '删除卡片', 'snowlight' ); ?></button>
				</div>
			</div>
			<div class="sl-sc-confirm" data-sl-sc-card-confirm hidden role="region" aria-label="<?php esc_attr_e( '确认删除卡片', 'snowlight' ); ?>">
				<span><?php esc_html_e( '确定删除这张卡片？保存后将从首页移除。', 'snowlight' ); ?></span>
				<div class="sl-sc-confirm__actions">
					<button type="button" class="button button-small button-link-delete" data-sl-sc-card-delete-confirm><?php esc_html_e( '确认删除', 'snowlight' ); ?></button>
					<button type="button" class="button button-small" data-sl-sc-card-delete-cancel><?php esc_html_e( '取消', 'snowlight' ); ?></button>
				</div>
			</div>

			<div class="sl-sc-grid">
				<div class="sl-sc-control">
					<label><?php esc_html_e( '卡片标题', 'snowlight' ); ?>
						<input type="text" data-sl-sc-field="title" name="<?php echo esc_attr( $prefix . '[title]' ); ?>" value="<?php echo esc_attr( $card_title ); ?>" maxlength="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_CARD_TITLE_MAX ); ?>" placeholder="<?php esc_attr_e( '例如：服务指南、作品集、公告入口', 'snowlight' ); ?>">
					</label>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '内置图标（可选）', 'snowlight' ); ?>
						<span class="sl-sc-icon-picker">
							<span class="sl-sc-icon-preview" data-sl-sc-icon-preview aria-hidden="true"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG. ?></span>
							<select data-sl-sc-field="icon" name="<?php echo esc_attr( $prefix . '[icon]' ); ?>">
								<?php foreach ( $icons as $icon_key => $icon_label ) : ?>
									<option value="<?php echo esc_attr( $icon_key ); ?>"<?php selected( (string) ( $card['icon'] ?? '' ), $icon_key ); ?>><?php echo esc_html( $icon_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</span>
					</label>
				</div>

				<div class="sl-sc-control sl-sc-control--full">
					<label><?php esc_html_e( '简短说明（纯文本，可选）', 'snowlight' ); ?>
						<textarea rows="2" data-sl-sc-field="description" name="<?php echo esc_attr( $prefix . '[description]' ); ?>" maxlength="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_CARD_DESC_MAX ); ?>" placeholder="<?php esc_attr_e( '简洁介绍此入口或服务内容，不支持 HTML 或短代码。', 'snowlight' ); ?>"><?php echo esc_textarea( (string) ( $card['description'] ?? '' ) ); ?></textarea>
					</label>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '封面图片', 'snowlight' ); ?>
						<select data-sl-sc-field="image_source" name="<?php echo esc_attr( $prefix . '[image_source]' ); ?>">
							<?php foreach ( $img_sources as $src_key => $src_label ) : ?>
								<option value="<?php echo esc_attr( $src_key ); ?>"<?php selected( $img_source, $src_key ); ?>><?php echo esc_html( $src_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>

				<div class="sl-sc-control" data-sl-sc-img-panel="media"<?php echo 'media' === $img_source ? '' : ' hidden'; ?>>
					<span class="sl-sc-field-label"><?php esc_html_e( '媒体库图片', 'snowlight' ); ?></span>
					<div class="sl-admin-media" data-sl-sc-media>
						<input type="hidden" data-sl-sc-field="image_id" name="<?php echo esc_attr( $prefix . '[image_id]' ); ?>" value="<?php echo esc_attr( (string) $att_id ); ?>"<?php disabled( 'media' !== $img_source ); ?>>
						<div class="sl-admin-media-preview sl-sc-media-preview" data-sl-sc-media-preview aria-live="polite">
							<?php if ( $att_preview ) : ?>
								<img src="<?php echo esc_url( $att_preview, array( 'http', 'https' ) ); ?>" alt="" referrerpolicy="no-referrer">
							<?php else : ?>
								<span><?php esc_html_e( '未选择图片', 'snowlight' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="sl-admin-media-actions">
							<?php if ( $can_upload ) : ?>
								<button type="button" class="button" data-sl-sc-media-choose<?php disabled( 'media' !== $img_source ); ?>><?php esc_html_e( '选择图片', 'snowlight' ); ?></button>
							<?php endif; ?>
							<button type="button" class="button" data-sl-sc-media-remove<?php disabled( 'media' !== $img_source ); ?>><?php esc_html_e( '移除', 'snowlight' ); ?></button>
						</div>
					</div>
				</div>

				<div class="sl-sc-control" data-sl-sc-img-panel="external"<?php echo 'external' === $img_source ? '' : ' hidden'; ?>>
					<label><?php esc_html_e( '外链 HTTPS 图片地址', 'snowlight' ); ?>
						<input type="url" data-sl-sc-field="image_url" name="<?php echo esc_attr( $prefix . '[image_url]' ); ?>" value="<?php echo esc_attr( (string) ( $card['image_url'] ?? '' ) ); ?>" inputmode="url" autocapitalize="off" spellcheck="false" placeholder="https://example.com/cover.webp"<?php disabled( 'external' !== $img_source ); ?>>
					</label>
					<p class="sl-sc-help"><?php esc_html_e( '由访客浏览器加载并附带 no-referrer，不支持 SVG。', 'snowlight' ); ?></p>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '目标链接', 'snowlight' ); ?>
						<select data-sl-sc-field="link_type" name="<?php echo esc_attr( $prefix . '[link_type]' ); ?>">
							<?php foreach ( $link_types as $lt_key => $lt_label ) : ?>
								<option value="<?php echo esc_attr( $lt_key ); ?>"<?php selected( $link_type, $lt_key ); ?>><?php echo esc_html( $lt_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>

				<div class="sl-sc-control" data-sl-sc-link-panel="post"<?php echo 'post' === $link_type ? '' : ' hidden'; ?>>
					<label><?php esc_html_e( '选择站内页面或文章', 'snowlight' ); ?>
						<select data-sl-sc-field="post_id" name="<?php echo esc_attr( $prefix . '[post_id]' ); ?>"<?php disabled( 'post' !== $link_type ); ?>>
							<?php snowlight_showcase_render_post_options( $link_targets, absint( $card['post_id'] ?? 0 ) ); ?>
						</select>
					</label>
					<p class="sl-sc-help"><?php esc_html_e( '仅列出已公开且未加密的页面和文章；卡片标题留空时自动沿用目标标题。', 'snowlight' ); ?></p>
				</div>

				<div class="sl-sc-control" data-sl-sc-link-panel="url"<?php echo 'url' === $link_type ? '' : ' hidden'; ?>>
					<label><?php esc_html_e( '链接地址', 'snowlight' ); ?>
						<input type="text" data-sl-sc-field="url" name="<?php echo esc_attr( $prefix . '[url]' ); ?>" value="<?php echo esc_attr( (string) ( $card['url'] ?? '' ) ); ?>" inputmode="url" autocapitalize="off" spellcheck="false" placeholder="https://example.com/ 或 /about/"<?php disabled( 'url' !== $link_type ); ?>>
					</label>
					<label class="sl-sc-check-inline">
						<input type="hidden" data-sl-sc-fallback="new_tab" name="<?php echo esc_attr( $prefix . '[new_tab]' ); ?>" value="0"<?php disabled( 'url' !== $link_type ); ?>>
						<input type="checkbox" data-sl-sc-field="new_tab" name="<?php echo esc_attr( $prefix . '[new_tab]' ); ?>" value="1"<?php checked( ! empty( $card['new_tab'] ) ); ?><?php disabled( 'url' !== $link_type ); ?>>
						<span><?php esc_html_e( '在新标签页打开（自动附加 rel=noopener noreferrer）', 'snowlight' ); ?></span>
					</label>
				</div>
			</div>
		</div>
	</details>
	<?php
}

/**
 * Renders a single showcase section editor block (also used inside `<template>`).
 *
 * @param array<string, mixed>                                   $section      Section data.
 * @param int|string                                             $sec_idx      Section index or placeholder.
 * @param array{pages:array<int,string>,posts:array<int,string>} $link_targets Published pages/posts.
 * @param string[]                                               $invalid_ids  IDs of sections/cards with errors.
 * @param bool                                                   $open         Whether `<details>` starts expanded.
 */
function snowlight_showcase_admin_render_section( $section, $sec_idx, $link_targets, $invalid_ids = array(), $open = true ) {
	$prefix       = 'sl_showcase[sections][' . $sec_idx . ']';
	$positions    = snowlight_showcase_position_choices();
	$columns      = snowlight_showcase_column_choices();
	$mobile_cols  = snowlight_showcase_mobile_column_choices();
	$sec_id       = (string) ( $section['id'] ?? '' );
	$is_invalid   = in_array( $sec_id, $invalid_ids, true );
	$is_enabled   = ! empty( $section['enabled'] );
	$sec_title    = (string) ( $section['title'] ?? '' );
	$summary_name = '' !== $sec_title ? $sec_title : __( '未命名展示区', 'snowlight' );
	$cards        = isset( $section['cards'] ) && is_array( $section['cards'] ) ? $section['cards'] : array();
	$pos_key      = (string) ( $section['position'] ?? 'before_posts' );
	$pos_short    = 'after_posts' === $pos_key ? __( '文章之后', 'snowlight' ) : __( '头图之后', 'snowlight' );

	$has_invalid_card = false;
	foreach ( $cards as $c ) {
		if ( ! empty( $c['id'] ) && ( in_array( $sec_id . '::' . $c['id'], $invalid_ids, true ) || in_array( $c['id'], $invalid_ids, true ) ) ) {
			$has_invalid_card = true;
			break;
		}
	}
	?>
	<details class="sl-sc-section<?php echo $is_invalid ? ' sl-sc-section--invalid' : ''; ?><?php echo $is_enabled ? '' : ' is-disabled'; ?>" data-sl-sc-section<?php echo ( $open || $is_invalid || $has_invalid_card ) ? ' open' : ''; ?>>
		<summary class="sl-sc-section__summary">
			<span class="sl-sc-section__summary-main">
				<span class="sl-sc-badge sl-sc-badge--index" data-sl-sc-section-index><?php echo esc_html( is_int( $sec_idx ) ? '#' . ( $sec_idx + 1 ) : '#' ); ?></span>
				<strong class="sl-sc-section__summary-title" data-sl-sc-section-title-preview><?php echo esc_html( $summary_name ); ?></strong>
				<span class="sl-sc-badge" data-sl-sc-section-pos-preview><?php echo esc_html( $pos_short ); ?></span>
				<span class="sl-sc-badge" data-sl-sc-section-card-count><?php echo esc_html( sprintf( __( '%d 张卡片', 'snowlight' ), count( $cards ) ) ); ?></span>
				<span class="sl-sc-badge<?php echo $is_enabled ? ' sl-sc-badge--on' : ' sl-sc-badge--off'; ?>" data-sl-sc-section-status><?php echo esc_html( $is_enabled ? __( '已启用', 'snowlight' ) : __( '已停用', 'snowlight' ) ); ?></span>
			</span>
		</summary>
		<div class="sl-sc-section__body">
			<input type="hidden" data-sl-sc-sec-field="id" name="<?php echo esc_attr( $prefix . '[id]' ); ?>" value="<?php echo esc_attr( $sec_id ); ?>">
			<input type="hidden" data-sl-sc-sec-fallback="cards_empty" name="<?php echo esc_attr( $prefix . '[cards_empty]' ); ?>" value="1"<?php disabled( ! empty( $cards ) ); ?>>
			<div class="sl-sc-item-bar">
				<label class="sl-sc-switch-label">
					<input type="hidden" data-sl-sc-sec-fallback="enabled" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="0">
					<input class="sl-admin-toggle" type="checkbox" role="switch" data-sl-sc-sec-field="enabled" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="1"<?php checked( $is_enabled ); ?>>
					<span><?php esc_html_e( '启用此展示区', 'snowlight' ); ?></span>
				</label>
				<div class="sl-sc-item-actions">
					<button type="button" class="button" data-sl-sc-section-up aria-label="<?php esc_attr_e( '上移展示区', 'snowlight' ); ?>"><?php esc_html_e( '上移', 'snowlight' ); ?></button>
					<button type="button" class="button" data-sl-sc-section-down aria-label="<?php esc_attr_e( '下移展示区', 'snowlight' ); ?>"><?php esc_html_e( '下移', 'snowlight' ); ?></button>
					<button type="button" class="button sl-sc-btn-danger" data-sl-sc-section-delete-ask><?php esc_html_e( '删除展示区', 'snowlight' ); ?></button>
				</div>
			</div>
			<div class="sl-sc-confirm" data-sl-sc-section-confirm hidden role="region" aria-label="<?php esc_attr_e( '确认删除展示区', 'snowlight' ); ?>">
				<span><?php esc_html_e( '确定删除整个展示区及其中的所有卡片？保存后生效。', 'snowlight' ); ?></span>
				<div class="sl-sc-confirm__actions">
					<button type="button" class="button button-link-delete" data-sl-sc-section-delete-confirm><?php esc_html_e( '确认删除', 'snowlight' ); ?></button>
					<button type="button" class="button" data-sl-sc-section-delete-cancel><?php esc_html_e( '取消', 'snowlight' ); ?></button>
				</div>
			</div>

			<div class="sl-sc-grid">
				<div class="sl-sc-control">
					<label><?php esc_html_e( '展示区标题（可选）', 'snowlight' ); ?>
						<input type="text" data-sl-sc-sec-field="title" name="<?php echo esc_attr( $prefix . '[title]' ); ?>" value="<?php echo esc_attr( $sec_title ); ?>" maxlength="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_SECTION_TITLE_MAX ); ?>" placeholder="<?php esc_attr_e( '例如：常用服务、精选作品、快捷入口', 'snowlight' ); ?>">
					</label>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '显示位置', 'snowlight' ); ?>
						<select data-sl-sc-sec-field="position" name="<?php echo esc_attr( $prefix . '[position]' ); ?>">
							<?php foreach ( $positions as $pk => $plabel ) : ?>
								<option value="<?php echo esc_attr( $pk ); ?>"<?php selected( $pos_key, $pk ); ?>><?php echo esc_html( $plabel ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>

				<div class="sl-sc-control sl-sc-control--full">
					<label><?php esc_html_e( '展示区说明（纯文本，可选）', 'snowlight' ); ?>
						<input type="text" data-sl-sc-sec-field="description" name="<?php echo esc_attr( $prefix . '[description]' ); ?>" value="<?php echo esc_attr( (string) ( $section['description'] ?? '' ) ); ?>" maxlength="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_SECTION_DESC_MAX ); ?>" placeholder="<?php esc_attr_e( '用一句话补充说明本组卡片的用途。', 'snowlight' ); ?>">
					</label>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '桌面端列数', 'snowlight' ); ?>
						<select data-sl-sc-sec-field="columns" name="<?php echo esc_attr( $prefix . '[columns]' ); ?>">
							<?php foreach ( $columns as $ck => $clabel ) : ?>
								<option value="<?php echo esc_attr( $ck ); ?>"<?php selected( (string) ( $section['columns'] ?? 'auto' ), $ck ); ?>><?php echo esc_html( $clabel ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>

				<div class="sl-sc-control">
					<label><?php esc_html_e( '移动端列数', 'snowlight' ); ?>
						<select data-sl-sc-sec-field="mobile_columns" name="<?php echo esc_attr( $prefix . '[mobile_columns]' ); ?>">
							<?php foreach ( $mobile_cols as $mk => $mlabel ) : ?>
								<option value="<?php echo esc_attr( $mk ); ?>"<?php selected( (string) ( $section['mobile_columns'] ?? '1' ), $mk ); ?>><?php echo esc_html( $mlabel ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</div>
			</div>

			<div class="sl-sc-cards-block">
				<div class="sl-sc-cards-header">
					<h4><?php esc_html_e( '卡片列表', 'snowlight' ); ?> <span class="sl-sc-cards-limit" data-sl-sc-cards-limit><?php echo esc_html( sprintf( __( '（%1$d / %2$d）', 'snowlight' ), count( $cards ), SNOWLIGHT_SHOWCASE_MAX_CARDS ) ); ?></span></h4>
					<button type="button" class="button" data-sl-sc-add-card<?php disabled( count( $cards ) >= SNOWLIGHT_SHOWCASE_MAX_CARDS ); ?>><?php esc_html_e( '添加卡片', 'snowlight' ); ?></button>
				</div>
				<p class="sl-sc-empty-cards" data-sl-sc-empty-cards<?php echo empty( $cards ) ? '' : ' hidden'; ?>><?php esc_html_e( '此展示区还没有卡片，点击“添加卡片”创建入口项。', 'snowlight' ); ?></p>
				<div class="sl-sc-cards" data-sl-sc-cards>
					<?php
					foreach ( $cards as $c_index => $card ) {
						$c_invalid = ! empty( $card['id'] ) && ( in_array( $sec_id . '::' . $card['id'], $invalid_ids, true ) || in_array( $card['id'], $invalid_ids, true ) );
						snowlight_showcase_admin_render_card( $card, $sec_idx, $c_index, $link_targets, $c_invalid, false );
					}
					?>
				</div>
			</div>
		</div>
	</details>
	<?php
}

/**
 * Renders the independent "Homepage Showcase" tab inside Appearance -> SnowLight.
 */
function snowlight_showcase_admin_render() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to edit theme options.' ), '', array( 'response' => 403 ) );
	}

	$config       = snowlight_showcase_get_stored_config();
	$sections     = $config['sections'];
	$notice       = isset( $_GET['sl_showcase_notice'] ) && is_string( $_GET['sl_showcase_notice'] ) ? sanitize_key( wp_unslash( $_GET['sl_showcase_notice'] ) ) : '';
	$feedback_key = snowlight_showcase_feedback_transient_key();
	$feedback     = get_transient( $feedback_key );
	if ( false !== $feedback ) {
		delete_transient( $feedback_key );
	}
	$errors      = ( is_array( $feedback ) && ! empty( $feedback['errors'] ) && is_array( $feedback['errors'] ) ) ? $feedback['errors'] : array();
	$invalid_ids = ( is_array( $feedback ) && ! empty( $feedback['invalid_ids'] ) && is_array( $feedback['invalid_ids'] ) ) ? $feedback['invalid_ids'] : array();

	$messages = array(
		'saved'   => __( '首页展示区设置已保存。', 'snowlight' ),
		'reset'   => __( '已清空所有首页展示区，前台恢复默认不显示。', 'snowlight' ),
		'partial' => __( '部分字段未通过校验，已保留原有效值；其余有效更改已保存。', 'snowlight' ),
		'error'   => __( '提交的数据无效，已保留原有设置。', 'snowlight' ),
		'confirm' => __( '请先勾选确认框再清空首页展示区。', 'snowlight' ),
	);

	$saved_post_ids = array();
	foreach ( $sections as $sec ) {
		foreach ( $sec['cards'] as $c ) {
			if ( ! empty( $c['post_id'] ) ) {
				$saved_post_ids[] = (int) $c['post_id'];
			}
		}
	}
	$link_targets = snowlight_showcase_admin_link_targets( $saved_post_ids );

	if ( isset( $messages[ $notice ] ) ) {
		$warn = in_array( $notice, array( 'partial', 'error', 'confirm' ), true );
		echo '<div class="notice ' . ( $warn ? 'notice-warning' : 'notice-success' ) . ' inline" role="' . ( $warn ? 'alert' : 'status' ) . '"><p>' . esc_html( $messages[ $notice ] ) . '</p>';
		if ( ! empty( $errors ) ) {
			echo '<ul class="ul-disc">';
			foreach ( $errors as $err ) {
				if ( is_string( $err ) && '' !== $err ) {
					echo '<li>' . esc_html( $err ) . '</li>';
				}
			}
			echo '</ul>';
		}
		echo '</div>';
	}
	?>
	<p class="description"><?php esc_html_e( '在首页头图之后或文章列表之后展示可重复配置的入口卡片，适合个人作品集、专栏导航、机构服务入口或常用指引。默认不添加任何展示区，且不加载额外样式或脚本；仅显示在站点首页第 1 页（支持默认文章首页与标准静态首页），不会在分页、搜索或归档页重复出现。', 'snowlight' ); ?></p>

	<form class="sl-sc-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-sl-sc-root data-max-sections="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_MAX_SECTIONS ); ?>" data-max-cards="<?php echo esc_attr( (string) SNOWLIGHT_SHOWCASE_MAX_CARDS ); ?>">
		<input type="hidden" name="action" value="snowlight_showcase_save">
		<input type="hidden" name="sl_showcase_json" value="" data-sl-sc-json>
		<?php wp_nonce_field( 'snowlight_showcase_save' ); ?>

		<div class="sl-sc-toolbar">
			<div class="sl-sc-toolbar__info">
				<button type="button" class="button" data-sl-sc-add-section<?php disabled( count( $sections ) >= SNOWLIGHT_SHOWCASE_MAX_SECTIONS ); ?>><?php esc_html_e( '添加展示区', 'snowlight' ); ?></button>
				<span class="sl-sc-count" data-sl-sc-section-count><?php echo esc_html( sprintf( __( '已配置 %1$d / %2$d 组', 'snowlight' ), count( $sections ), SNOWLIGHT_SHOWCASE_MAX_SECTIONS ) ); ?></span>
			</div>
			<button type="submit" class="button button-primary"><?php esc_html_e( '保存更改', 'snowlight' ); ?></button>
		</div>

		<div class="sl-sc-empty" data-sl-sc-empty<?php echo empty( $sections ) ? '' : ' hidden'; ?>>
			<p><strong><?php esc_html_e( '当前尚未配置首页展示区', 'snowlight' ); ?></strong></p>
			<p><?php esc_html_e( '未配置时前台保持简洁，不渲染展示模块也不加载额外前端 CSS。点击上方“添加展示区”即可开始创建（最多 6 组，每组最多 12 张卡片）。', 'snowlight' ); ?></p>
		</div>

		<div class="sl-sc-sections" data-sl-sc-sections>
			<?php
			foreach ( $sections as $sec_idx => $section ) {
				snowlight_showcase_admin_render_section( $section, $sec_idx, $link_targets, $invalid_ids, true );
			}
			?>
		</div>

		<div class="sl-admin-save">
			<button type="submit" class="button button-primary"><?php esc_html_e( '保存更改', 'snowlight' ); ?></button>
			<div class="sl-admin-reset">
				<label><input type="checkbox" name="sl_confirm_reset" value="1"> <?php esc_html_e( '清空所有首页展示区', 'snowlight' ); ?></label>
				<button name="sl_reset" value="1" type="submit" formnovalidate class="button"><?php esc_html_e( '恢复默认', 'snowlight' ); ?></button>
			</div>
		</div>

		<?php if ( empty( $sections ) ) : ?>
			<input type="hidden" name="sl_showcase_empty" value="1" data-sl-sc-empty-marker>
		<?php endif; ?>
		<input type="hidden" name="sl_showcase_form_complete" value="1">

		<div class="screen-reader-text" aria-live="polite" aria-atomic="true" data-sl-sc-live></div>
	</form>

	<template id="sl-sc-section-tpl">
		<?php snowlight_showcase_admin_render_section( snowlight_showcase_default_section( '__SEC_ID__' ), '__SEC_IDX__', $link_targets, array(), true ); ?>
	</template>
	<template id="sl-sc-card-tpl">
		<?php snowlight_showcase_admin_render_card( snowlight_showcase_default_card( '__CARD_ID__' ), '__SEC_IDX__', '__CARD_IDX__', $link_targets, false, true ); ?>
	</template>
	<div hidden aria-hidden="true" data-sl-sc-icon-bank>
		<?php
		foreach ( array_keys( snowlight_showcase_icon_paths() ) as $icon_key ) {
			echo '<span data-sl-sc-icon-key="' . esc_attr( $icon_key ) . '">' . snowlight_showcase_render_icon_svg( $icon_key, 'sl-sc-icon-svg' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG allowlist.
		}
		?>
	</div>
	<?php
}
