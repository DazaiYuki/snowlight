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
		$url = snowlight_gallery_attachment_url( get_theme_mod( 'custom_logo', 0 ), 'hero', 'medium' );
		if ( ! $url ) {
			$url = snowlight_gallery_attachment_url( get_option( 'site_icon', 0 ), 'hero', 'medium' );
		}
	} elseif ( 'media' === $logo ) {
		$url = snowlight_gallery_attachment_url( get_theme_mod( 'snowlight_login_logo_id', 0 ), 'hero', 'medium' );
	} else {
		return;
	}
	if ( ! $url ) {
		return;
	}

	// Keep core's link and accessible text. Earlier priority leaves the last word to plugins.
	add_filter( 'login_headerurl', static fn() => home_url( '/' ), 5 );
	add_filter(
		'login_headertext',
		static function ( $fallback ) use ( $url ) {
			$name = trim( wp_strip_all_tags( get_bloginfo( 'name' ) ) );
			return sprintf(
				'<img class="sl-login-logo" src="%s" alt="%s" referrerpolicy="no-referrer" decoding="async">',
				esc_url( $url ),
				esc_attr( $name ?: $fallback )
			);
		},
		5
	);
}
add_action( 'login_enqueue_scripts', 'snowlight_login_design_enqueue' );
