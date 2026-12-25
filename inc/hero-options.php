<?php
/**
 * Optional editorial background and the explicit synchronized cover.
 * Ordinary cinematic, editorial defaults and other hero styles are untouched.
 *
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_sanitize_editorial_background( $value ): string {
	if ( ! is_string( $value ) ) return '';
	$value = trim( $value );
	return preg_match( '/^#[0-9a-f]{6}$/iD', $value ) ? strtolower( $value ) : '';
}

function snowlight_hero_editorial_background(): string {
	if ( ! is_front_page() || is_paged() || 'editorial' !== snowlight_hero_get_style() ) return '';
	return snowlight_sanitize_editorial_background( get_theme_mod( 'snowlight_hero_editorial_background', '' ) );
}

/**
 * A synchronized background needs a resolved image on the cinematic homepage.
 */
function snowlight_hero_fullscreen_active(): bool {
    return snowlight_hero_sync_active() && 'follow_hero' === get_theme_mod( 'snowlight_wallpaper_source', 'follow_hero' );
}

function snowlight_hero_sync_active(): bool {
	return is_front_page() && ! is_paged()
		&& 'cinematic' === snowlight_hero_get_style()
		&& function_exists( 'snowlight_is_front_hero_wallpaper_synced' )
		&& snowlight_is_front_hero_wallpaper_synced();
}

/** Blend secondary text toward a surface only while its WCAG contrast remains AA. */
function snowlight_editorial_soft_color( string $ink, array $surfaces, string $towards, float $limit ): string {
	$last = $ink;
	for ( $step = 1; $step <= (int) round( $limit * 100 ); ++$step ) {
		$candidate = snowlight_palette_mix( $ink, $towards, $step / 100 );
		$ok = true;
		foreach ( $surfaces as $surface ) {
			if ( snowlight_palette_contrast( $candidate, $surface ) < 4.5 ) { $ok = false; break; }
		}
		if ( ! $ok ) break;
		$last = $candidate;
	}
	return $last;
}

/** Exact chosen background; pure black or white guarantees at least 4.58:1 for every sRGB color. */
function snowlight_editorial_color_tokens( string $color ): array {
	$bg = snowlight_sanitize_editorial_background( $color );
	if ( '' === $bg ) return array();
	$dark = snowlight_palette_contrast( '#ffffff', $bg ) >= snowlight_palette_contrast( '#000000', $bg );
	$ink = $dark ? '#ffffff' : '#000000';
	$anchor = $dark ? '#000000' : '#ffffff';
	$chip = snowlight_palette_mix( $bg, $anchor, .12 );
	$hover = snowlight_palette_mix( $bg, $anchor, .24 );
	$soft = snowlight_editorial_soft_color( $ink, array( $bg, $chip, $hover ), $bg, .25 );
	$border = $ink;
	for ( $i = 1; $i <= 75; ++$i ) {
		$candidate = snowlight_palette_mix( $ink, $bg, $i / 100 );
		if ( snowlight_palette_contrast( $candidate, $bg ) < 3.05 || snowlight_palette_contrast( $candidate, $chip ) < 3.05 ) break;
		$border = $candidate;
	}
	// Navigation is only re-tinted while it is on top of the custom-color hero.
	// Test against opposite-color backgrounds too, for the most transparent island surface.
	$nav = snowlight_palette_mix( $bg, $dark ? '#101514' : '#ffffff', .88 );
	$nav_over_black = snowlight_palette_mix( $nav, '#000000', .20 );
	$nav_over_white = snowlight_palette_mix( $nav, '#ffffff', .20 );
	$nav_surfaces = array( $nav, $nav_over_black, $nav_over_white );
	$nav_ink = $dark ? '#ffffff' : '#101514';
	$nav_muted = snowlight_editorial_soft_color( $nav_ink, $nav_surfaces, $nav, .25 );
	$nav_button_ink = $dark ? '#101514' : '#ffffff';
	$nav_accent = snowlight_palette_safe_accent( $bg, $nav_surfaces, $nav_button_ink, $dark );
	$nav_border = snowlight_palette_rgba( $nav_ink, '.32' );
	return array(
		'--sl-editorial-bg'=>$bg, '--sl-editorial-ink'=>$ink, '--sl-editorial-soft'=>$soft,
		'--sl-editorial-chip'=>$chip, '--sl-editorial-hover'=>$hover, '--sl-editorial-border'=>$border,
		'--sl-editorial-nav-rgb'=>implode( ' ', snowlight_palette_rgb( $nav ) ),
		'--sl-editorial-nav-ink'=>$nav_ink, '--sl-editorial-nav-muted'=>$nav_muted,
		'--sl-editorial-nav-accent'=>$nav_accent, '--sl-editorial-nav-accent-ink'=>$nav_button_ink,
		'--sl-editorial-nav-border'=>$nav_border, '--sl-editorial-nav-glass'=>snowlight_palette_rgba( $nav, '.92' ),
		'--sl-editorial-nav-panel'=>snowlight_palette_rgba( $nav, '.97' ),
		'--sl-editorial-nav-hover'=>snowlight_palette_rgba( $nav_accent, '.11' ),
		'--sl-editorial-nav-faint'=>snowlight_palette_rgba( $nav_accent, '.075' ),
	);
}

/** Critical, fixed local CSS only when an explicitly enabled feature is active. */
function snowlight_print_hero_options(): void {
	$editorial = snowlight_hero_editorial_background();
	$synced = snowlight_hero_sync_active();
	if ( '' === $editorial && ! $synced ) return;
	echo '<style id="sl-hero-options">';
	if ( '' !== $editorial ) {
		echo 'html:root body.snowlight--hero-style-editorial{' . snowlight_palette_css_tokens( snowlight_editorial_color_tokens( $editorial ) ) . '}';
	}
	$local = get_template_directory() . '/assets/css/hero-options.css';
	if ( is_readable( $local ) ) echo (string) file_get_contents( $local );
	echo "</style>\n";
}
add_action( 'wp_head', 'snowlight_print_hero_options', 99 );
