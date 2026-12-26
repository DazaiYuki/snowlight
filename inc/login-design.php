<?php
/**
 * Optional presentation for the native WordPress login screens.
 *
 * @package Snowlight
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Pick one public image per orientation. wp-login.php is never page-cached by core. */
function snowlight_login_gallery_pick( $csv ): array {
	if ( ! is_string( $csv ) || strlen( $csv ) > 1000 || ! preg_match( '/^[1-9][0-9]*(?:,[1-9][0-9]*){0,59}$/D', $csv ) ) {
		return array();
	}

	$ids = array_unique( explode( ',', $csv ) );
	if ( count( $ids ) > 1 ) {
		_prime_post_caches( array_map( 'intval', $ids ), false, true );
	}
	shuffle( $ids );
	$picks = array();
	foreach ( $ids as $id ) {
		$id = snowlight_gallery_valid_id( $id, 'hero' );
		if ( $id ) {
			$picks[ snowlight_gallery_orientation( $id ) ] ??= $id;
			if ( count( $picks ) === 2 ) {
				break;
			}
		}
	}
	if ( ! $picks ) {
		return array();
	}
	return array(
		'id'        => $picks['wide'] ?? $picks['long'],
		'mobile_id' => $picks['long'] ?? $picks['wide'],
	);
}

/** Resolve configured artwork only. Never run a front-page query or a carousel here. */
function snowlight_login_background_media(): array {
	$source = get_theme_mod( 'snowlight_login_background', 'hero' );
	if ( 'gallery' === $source ) {
		return snowlight_login_gallery_pick( get_theme_mod( 'snowlight_login_gallery_ids', '' ) );
	}
	if ( 'external' === $source ) {
		return array( 'desktop' => snowlight_gallery_external_url( get_theme_mod( 'snowlight_login_external_url', '' ) ) );
	}
	if ( 'media' === $source ) {
		return array( 'id' => snowlight_gallery_valid_id( get_theme_mod( 'snowlight_login_image', 0 ) ) );
	}
	if ( 'hero' !== $source ) {
		return array();
	}

	if ( 'slideshow' === snowlight_hero_get_style() ) {
		$slides = snowlight_hero_get_slides();
		shuffle( $slides );
		foreach ( $slides as $slide ) {
			if ( ! empty( $slide['media'] ) ) {
				return $slide['media'];
			}
			$id = snowlight_gallery_valid_id( $slide['image_id'] );
			if ( $id ) {
				return array( 'id' => $id );
			}
		}
		if ( $slides ) {
			return array(); // Text-only slideshow, no unrelated single-image fallback.
		}
	}
	if ( 'media' !== snowlight_gallery_source( get_theme_mod( 'snowlight_hero_source', 'media' ) ) ) {
		return snowlight_gallery_media( 'hero' ) ?: array();
	}
	$id = apply_filters( 'snowlight_hero_image_id', get_theme_mod( 'snowlight_hero_image', 0 ) );
	return array( 'id' => snowlight_gallery_valid_id( $id ) );
}

function snowlight_login_render_background(): void {
	$media = snowlight_login_background_media();
	if ( empty( $media['id'] ) && empty( $media['desktop'] ) ) {
		return;
	}
	$attrs = array(
		'class'          => 'sl-login-photo',
		'alt'            => '',
		'loading'        => 'eager',
		'fetchpriority'  => 'low',
		'decoding'       => 'async',
		'sizes'          => '100vw',
		'referrerpolicy' => 'no-referrer',
	);
	// The gallery helper emits one responsive picture and suppresses the referrer on external sources.
	echo '<div class="sl-login-scene" aria-hidden="true">';
	echo snowlight_gallery_image( $media, 0, 'full', false, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '</div>';
}

/**
 * Resolve only an explicitly selected login identity image. Offload plugins may
 * keep a storage URI instead of a filesystem path. Consume Core's filtered URL,
 * never that private locator or the attachment GUID, and make no server request.
 */
function snowlight_login_logo_url( $value, bool $icon = false ): string {
	$id = snowlight_wallpaper_parse_id( $value );
	$image = $id ? get_post( $id ) : null;
	if ( ! $image instanceof WP_Post || 'attachment' !== $image->post_type
		|| ! in_array( $image->post_status, array( 'inherit', 'publish' ), true )
		|| '' !== $image->post_password || ! wp_attachment_is_image( $id )
		|| ! in_array( $image->post_mime_type, snowlight_gallery_allowed_mime_map(), true ) ) {
		return '';
	}
	if ( $image->post_parent ) {
		$parent = get_post( $image->post_parent );
		if ( ! $parent || 'publish' !== $parent->post_status || '' !== $parent->post_password || ! is_post_type_viewable( $parent->post_type ) ) {
			return '';
		}
	}
	if ( $icon ) {
		if ( $id !== (int) get_option( 'site_icon' ) ) return '';
		$url = get_site_icon_url( 192 );
	} else {
		$url = wp_get_attachment_image_url( $id, 'medium' ) ?: wp_get_attachment_image_url( $id, 'full' );
	}
	$url = snowlight_gallery_validate_media_url( $url );
	if ( ! $url || ( is_ssl() && 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) ) return '';
	$path = rawurldecode( wp_parse_url( $url, PHP_URL_PATH ) );
	if ( preg_match( '~%[a-f0-9]{2}|[?#]~i', $path ) ) return '';
	$ext = pathinfo( $path, PATHINFO_EXTENSION );
	if ( '' !== $ext && ! wp_check_filetype( $path, snowlight_gallery_allowed_mime_map() )['type'] ) return '';
	return $url;
}

function snowlight_login_logo_id( $value ): int {
	return snowlight_login_logo_url( $value ) ? snowlight_wallpaper_parse_id( $value ) : 0;
}

/** Keep the login stylesheet independent of front-end styles while sharing their palette. */
function snowlight_login_colors( array $settings, bool $dark ): string {
	$tokens = snowlight_palette_tokens( $settings['preset'], $settings['custom'], $dark );
	return snowlight_palette_css_tokens(
		array(
			'--sl-login-canvas'      => $tokens['--sl-bg'],
			'--sl-login-bg'          => $tokens['--sl-surface'],
			'--sl-login-rgb'         => $tokens['--sl-palette-surface-rgb'],
			'--sl-login-fg'          => $tokens['--sl-ink'],
			'--sl-login-muted'       => snowlight_palette_mix( $tokens['--sl-ink-soft'], $tokens['--sl-ink'], .24 ),
			'--sl-login-accent'      => $tokens['--sl-plum-strong'],
			'--sl-login-button'      => $tokens['--sl-accent'],
			'--sl-login-button-text' => $tokens['--sl-palette-button-ink'],
			'--sl-login-edge'        => snowlight_palette_mix( $tokens['--sl-surface'], $tokens['--sl-ink'], .61 ),
			'--sl-login-field'       => $tokens['--sl-pill-bg'],
			'--sl-login-tint'        => $tokens['--sl-tint-plum'],
		)
	);
}

function snowlight_login_design_enqueue(): void {
	global $interim_login;
	if ( $interim_login || 'snowlight' !== get_theme_mod( 'snowlight_login_design', 'snowlight' ) ) {
		return;
	}

	snowlight_enqueue_optimized_style( 'snowlight-login', 'assets/css/login-design.css', array( 'login' ), wp_get_theme()->get( 'Version' ) );
	add_action( 'login_head', 'snowlight_restore_scheme', 1 );
	add_action( 'login_header', 'snowlight_login_render_background' );

	$settings = snowlight_palette_settings();
	$light    = snowlight_login_colors( $settings, false );
	$dark     = snowlight_login_colors( $settings, true );
	wp_add_inline_style(
		'snowlight-login',
		'body.snowlight-login{color-scheme:light;' . $light . '}'
		. 'html[data-sl-scheme="dark"] .snowlight-login{color-scheme:dark;' . $dark . '}'
		. '@media(prefers-color-scheme:dark){html:not([data-sl-scheme="light"]) .snowlight-login{color-scheme:dark;' . $dark . '}}'
	);

	add_filter(
		'login_body_class',
		static function ( $classes ) {
			$classes[] = 'snowlight-login';
			$classes[] = 'sl-glass-' . snowlight_sanitize_glass_strength( get_theme_mod( 'snowlight_glass_strength', 'medium' ) );
			return $classes;
		}
	);

	$logo = get_theme_mod( 'snowlight_login_logo', 'site' );
	if ( 'site' === $logo ) {
		$url = snowlight_login_logo_url( get_theme_mod( 'custom_logo', 0 ) )
			?: snowlight_login_logo_url( get_option( 'site_icon', 0 ), true );
	} elseif ( 'media' === $logo ) {
		$url = snowlight_login_logo_url( get_theme_mod( 'snowlight_login_logo_id', 0 ) );
	} else {
		return;
	}
	if ( ! $url ) {
		return;
	}

	// Avoid relying on :has() for Core's indented, background-image logo.
	add_filter( 'login_body_class', static function ( $classes ) {
		$classes[] = 'sl-login-branded';
		return $classes;
	} );

	// Only replace Core's default destination. Keep a plugin's own login link.
	add_filter( 'login_headerurl', static fn( $link ) => __( 'https://wordpress.org/' ) === $link ? home_url( '/' ) : $link, 5 );
	add_filter(
		'login_headertext',
		static function ( $fallback ) use ( $url ) {
			// Branding plugins often return the site name here. Inspect their final
			// label, leaving custom markup, distinct labels and hidden logos alone.
			if ( ! is_string( $fallback ) || '' === trim( $fallback ) || str_contains( $fallback, '<' ) ) {
				return $fallback;
			}
			$name = trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) );
			if ( __( 'Powered by WordPress' ) !== $fallback
				&& wp_specialchars_decode( trim( $fallback ), ENT_QUOTES ) !== wp_specialchars_decode( $name, ENT_QUOTES ) ) {
				return $fallback;
			}
			return sprintf(
				'<img class="sl-login-logo" src="%s" alt="%s" referrerpolicy="no-referrer" decoding="async">',
				esc_url( $url ),
				esc_attr( $name ?: $fallback )
			);
		},
		PHP_INT_MAX
	);
}
add_action( 'login_enqueue_scripts', 'snowlight_login_design_enqueue' );
