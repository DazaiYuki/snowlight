<?php
/**
 * Optional site-wide eye-comfort color presets. Default SnowLight is unchanged.
 *
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_palette_choices(): array {
	return array(
		'snow'   => __( '雪光蓝（默认）', 'snowlight' ),
		'forest' => __( '森林绿', 'snowlight' ),
		'sakura' => __( '雾樱粉', 'snowlight' ),
		'dusk'   => __( '暮紫', 'snowlight' ),
		'apricot'=> __( '暖杏', 'snowlight' ),
		'mist'   => __( '中性灰', 'snowlight' ),
	);
}

function snowlight_sanitize_palette( $value ): string {
	return is_string( $value ) && in_array( $value, array( 'snow', 'forest', 'sakura', 'dusk', 'apricot', 'mist' ), true ) ? $value : 'snow';
}

function snowlight_sanitize_palette_accent( $value ): string {
	if ( ! is_string( $value ) ) return '';
	$value = trim( $value );
	return preg_match( '/^#[0-9a-f]{6}$/iD', $value ) ? strtolower( $value ) : '';
}

/** Static pairs: canvas, surface, alternate, text, secondary text, muted,
 * accent, strong accent, sky A/B, border and hero backdrop, respectively. */
function snowlight_palette_presets(): array {
	static $data = null;
	if ( null === $data ) {
		$data = json_decode( <<<'PALETTES_JSON'
{
  "snow": {
    "light": [
      "#f4f8fb",
      "#ffffff",
      "#eaf1f7",
      "#1c2733",
      "#4c5d70",
      "#526476",
      "#2d6c96",
      "#215375",
      "#e6f0f8",
      "#eef5fa",
      "#dce5ee",
      "#26394a"
    ],
    "dark": [
      "#121820",
      "#19222c",
      "#212d3b",
      "#e8f0f7",
      "#a6b7c8",
      "#a6b7c8",
      "#84bfe3",
      "#a6d2ee",
      "#1a2634",
      "#1f2c3a",
      "#2b3a4a",
      "#172330"
    ]
  },
  "forest": {
    "light": [
      "#f2f6f1",
      "#fcfefb",
      "#e6eee5",
      "#222d25",
      "#46594a",
      "#4d5e50",
      "#38664a",
      "#285038",
      "#e1ece1",
      "#ebf2e9",
      "#d5e2d4",
      "#26392c"
    ],
    "dark": [
      "#161f19",
      "#202b23",
      "#29382d",
      "#e6efe7",
      "#b3c3b6",
      "#b3c3b6",
      "#a7caaf",
      "#b9d9bf",
      "#26352a",
      "#2b3c30",
      "#3c4e40",
      "#1b2b21"
    ]
  },
  "sakura": {
    "light": [
      "#faf5f6",
      "#fffcfd",
      "#f1e6ea",
      "#30252b",
      "#64505b",
      "#6a5660",
      "#7e4b5d",
      "#6e3d50",
      "#f0e2e8",
      "#f6edf1",
      "#e6d6dd",
      "#3a2932"
    ],
    "dark": [
      "#211b20",
      "#2c242a",
      "#3b2e35",
      "#f0e7eb",
      "#c7b3bf",
      "#c7b3bf",
      "#dbafc1",
      "#ead0dc",
      "#392c33",
      "#403039",
      "#503c47",
      "#31232b"
    ]
  },
  "dusk": {
    "light": [
      "#f6f3f9",
      "#fdfbff",
      "#ebe5f2",
      "#2e2838",
      "#5c5368",
      "#62586d",
      "#645085",
      "#513d70",
      "#e8e1f0",
      "#f0ebf5",
      "#ddd4e8",
      "#30283e"
    ],
    "dark": [
      "#1d1924",
      "#292433",
      "#352d41",
      "#ebe6f2",
      "#c0b6d0",
      "#c0b6d0",
      "#c2b7e2",
      "#d4c8f1",
      "#332b40",
      "#3b3249",
      "#4c405b",
      "#292237"
    ]
  },
  "apricot": {
    "light": [
      "#faf6ed",
      "#fefcf7",
      "#f0e8d9",
      "#302a23",
      "#625748",
      "#685b4a",
      "#785130",
      "#694425",
      "#eee2d0",
      "#f6eddf",
      "#e4d8c5",
      "#3a3023"
    ],
    "dark": [
      "#221e19",
      "#2e2820",
      "#3b3227",
      "#f0e9de",
      "#c6b8a5",
      "#c6b8a5",
      "#e1bb91",
      "#efd0ae",
      "#392f23",
      "#41372b",
      "#514638",
      "#31271e"
    ]
  },
  "mist": {
    "light": [
      "#f5f6f6",
      "#fdfefe",
      "#e9ecec",
      "#272d30",
      "#505b60",
      "#596267",
      "#4b6164",
      "#3b4e51",
      "#e4eaea",
      "#edf0f0",
      "#d9dede",
      "#2b3538"
    ],
    "dark": [
      "#1b1d1e",
      "#272b2c",
      "#343a3b",
      "#eaeeee",
      "#bac4c3",
      "#bac4c3",
      "#bed2d1",
      "#c4d7d5",
      "#303a3a",
      "#394241",
      "#485453",
      "#252e2e"
    ]
  }
}
PALETTES_JSON
		, true );
	}
	return $data;
}

function snowlight_palette_rgb( string $hex ): array {
	return array( hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) );
}

function snowlight_palette_mix( string $a, string $b, float $weight ): string {
	$weight = max( 0, min( 1, $weight ) );
	$x = snowlight_palette_rgb( $a ); $y = snowlight_palette_rgb( $b );
	return sprintf( '#%02x%02x%02x', (int) round( $x[0] * ( 1 - $weight ) + $y[0] * $weight ), (int) round( $x[1] * ( 1 - $weight ) + $y[1] * $weight ), (int) round( $x[2] * ( 1 - $weight ) + $y[2] * $weight ) );
}

function snowlight_palette_luminance( string $hex ): float {
	$linear = static function ( $n ) { $v = $n / 255; return $v <= .04045 ? $v / 12.92 : pow( ( $v + .055 ) / 1.055, 2.4 ); };
	$rgb = snowlight_palette_rgb( $hex );
	return .2126 * $linear( $rgb[0] ) + .7152 * $linear( $rgb[1] ) + .0722 * $linear( $rgb[2] );
}

function snowlight_palette_contrast( string $a, string $b ): float {
	$x = snowlight_palette_luminance( $a ); $y = snowlight_palette_luminance( $b );
	return ( max( $x, $y ) + .05 ) / ( min( $x, $y ) + .05 );
}

/** Desaturate arbitrary input and adjust towards readable light/dark ink.
 * WCAG AA is enforced against all primary surfaces and the filled button label.
 */
function snowlight_palette_safe_accent( string $custom, array $surfaces, string $button_ink, bool $dark ): string {
	$custom = snowlight_sanitize_palette_accent( $custom );
	if ( '' === $custom ) return $dark ? '#84bfe3' : '#2d6c96';
	$rgb = snowlight_palette_rgb( $custom );
	$mean = (int) round( ( max( $rgb ) + min( $rgb ) ) / 2 );
	$gray = sprintf( '#%02x%02x%02x', $mean, $mean, $mean );
	$base = snowlight_palette_mix( $custom, $gray, .30 );
	$target = $dark ? '#f5f7f5' : '#151b18';
	$tests = array_merge( $surfaces, array( $button_ink ) );
	for ( $step = 0; $step <= 100; ++$step ) {
		$candidate = snowlight_palette_mix( $base, $target, $step / 100 );
		$ok = true;
		foreach ( $tests as $background ) {
			if ( snowlight_palette_contrast( $candidate, $background ) < 4.7 ) { $ok = false; break; }
		}
		// Links and controls may appear on a lightly accent-tinted hover surface.
		if ( $ok ) {
			foreach ( $surfaces as $background ) {
				$tinted = snowlight_palette_mix( $background, $candidate, $dark ? .16 : .12 );
				if ( snowlight_palette_contrast( $candidate, $tinted ) < 4.7 ) { $ok = false; break; }
			}
		}
		if ( $ok ) return $candidate;
	}
	return $target;
}

function snowlight_palette_rgba( string $hex, string $opacity ): string {
	$rgb = snowlight_palette_rgb( $hex );
	return 'rgba(' . implode( ',', $rgb ) . ',' . $opacity . ')';
}

/** The default path returns before emitting CSS or markup. */
function snowlight_palette_settings(): array {
	$preset = snowlight_sanitize_palette( get_theme_mod( 'snowlight_palette', 'snow' ) );
	$custom = snowlight_sanitize_palette_accent( get_theme_mod( 'snowlight_palette_accent', '' ) );
	return array( 'preset' => $preset, 'custom' => $custom, 'active' => 'snow' !== $preset || '' !== $custom );
}

function snowlight_palette_tokens( string $preset, string $custom, bool $dark ): array {
	$data = snowlight_palette_presets();
	$c = $data[ snowlight_sanitize_palette( $preset ) ][ $dark ? 'dark' : 'light' ];
	list( $bg, $surface, $alt, $ink, $soft, $muted, $accent, $strong, $sky_a, $sky_b, $border, $hero ) = $c;
	$button_ink = $dark ? '#111916' : '#ffffff';
	if ( '' !== snowlight_sanitize_palette_accent( $custom ) ) {
		$accent = snowlight_palette_safe_accent( $custom, array( $bg, $surface, $alt, $sky_a, $sky_b ), $button_ink, $dark );
		$strong = snowlight_palette_mix( $accent, $dark ? '#f5f7f5' : '#151b18', .20 );
	}
	$rgb = snowlight_palette_rgb( $surface );
	return array(
		'--sl-bg'=>$bg, '--sl-surface'=>$surface, '--sl-surface-alt'=>$alt,
		'--sl-ink'=>$ink, '--sl-text'=>$ink, '--sl-ink-soft'=>$soft, '--sl-muted'=>$muted,
		'--sl-accent'=>$accent, '--sl-plum'=>$accent, '--sl-plum-strong'=>$strong,
		'--sl-slate'=>$accent, '--sl-slate-strong'=>$strong, '--sl-sky-a'=>$sky_a, '--sl-sky-b'=>$sky_b,
		'--sl-border'=>$border, '--sl-hero-bg'=>$hero,
		'--sl-rule'=>snowlight_palette_rgba( $ink, $dark ? '.15' : '.13' ),
		'--sl-rule-strong'=>snowlight_palette_rgba( $ink, $dark ? '.28' : '.25' ),
		'--sl-tint-plum'=>snowlight_palette_rgba( $accent, $dark ? '.14' : '.09' ),
		'--sl-tint-slate'=>snowlight_palette_rgba( $accent, $dark ? '.13' : '.10' ),
		'--sl-botanical'=>snowlight_palette_rgba( $accent, $dark ? '.12' : '.10' ),
		'--sl-leaf'=>snowlight_palette_rgba( $strong, $dark ? '.11' : '.10' ),
		'--sl-pill-bg'=>snowlight_palette_rgba( $surface, '.92' ), '--sl-pill-text'=>$ink,
		'--sl-pill-border'=>snowlight_palette_rgba( $accent, $dark ? '.24' : '.16' ),
		'--sl-palette-surface-rgb'=>implode( ' ', $rgb ), '--sl-palette-button-ink'=>$button_ink,
		'--sl-palette-glass-bg'=>snowlight_palette_rgba( $surface, '.88' ),
		'--sl-palette-panel-bg'=>snowlight_palette_rgba( $surface, '.96' ),
		'--sl-palette-control-border'=>snowlight_palette_rgba( $accent, $dark ? '.32' : '.30' ),
		'--sl-palette-hover'=>snowlight_palette_rgba( $accent, $dark ? '.16' : '.11' ),
		'--sl-palette-faint'=>snowlight_palette_rgba( $accent, $dark ? '.10' : '.065' ),
		'--sl-glass-rim'=>snowlight_palette_rgba( $accent, $dark ? '.22' : '.17' ),
		'--sl-footer-base'=>snowlight_palette_rgba( $surface, $dark ? '.76' : '.72' ),
		'--sl-footer-bg-top'=>snowlight_palette_rgba( $surface, '.75' ),
		'--sl-footer-bg-mid'=>snowlight_palette_rgba( $alt, '.58' ),
		'--sl-footer-bg-end'=>snowlight_palette_rgba( $sky_a, '.68' ),
		'--sl-footer-glow-a'=>snowlight_palette_rgba( $dark ? $accent : '#ffffff', $dark ? '.12' : '.78' ),
		'--sl-footer-glow-b'=>snowlight_palette_rgba( $accent, '.09' ),
		'--sl-footer-divider'=>snowlight_palette_rgba( $accent, '.14' ),
		'--sl-footer-chip-bg'=>snowlight_palette_rgba( $accent, $dark ? '.08' : '.055' ),
		'--sl-footer-chip-hover'=>snowlight_palette_rgba( $accent, $dark ? '.17' : '.12' ),
		'--sl-footer-chip-border'=>snowlight_palette_rgba( $accent, '.16' ),
		'--sl-footer-chip-border-hover'=>snowlight_palette_rgba( $accent, '.30' ),
	);
}

function snowlight_palette_css_tokens( array $tokens ): string {
	$out = '';
	foreach ( $tokens as $key => $value ) {
		// All values are generated from registered hex colors and fixed alpha constants.
		$out .= $key . ':' . $value . ';';
	}
	return $out;
}

function snowlight_palette_language_attributes( $attributes, $doctype = 'html' ) {
	$settings = snowlight_palette_settings();
	if ( ! $settings['active'] || is_admin() || 'html' !== $doctype ) return $attributes;
	return $attributes . ' data-sl-palette="' . esc_attr( $settings['preset'] ) . '"';
}
add_filter( 'language_attributes', 'snowlight_palette_language_attributes', 20, 2 );

/** No font, resource, JS or CSS request: selected palette is available at first paint. */
function snowlight_print_palette(): void {
	$settings = snowlight_palette_settings();
	if ( ! $settings['active'] ) return;
	$light = snowlight_palette_css_tokens( snowlight_palette_tokens( $settings['preset'], $settings['custom'], false ) );
	$dark = snowlight_palette_css_tokens( snowlight_palette_tokens( $settings['preset'], $settings['custom'], true ) );
	$selector = 'html:root[data-sl-palette]';
	echo '<style id="sl-site-palette">' . $selector . ',' . $selector . '[data-sl-scheme="light"]{' . $light . '}' . $selector . '[data-sl-scheme="dark"]{' . $dark . '}@media(prefers-color-scheme:dark){' . $selector . ':not([data-sl-scheme="light"]){' . $dark . '}}' . "\n";
	$local_css = get_template_directory() . '/assets/css/palettes.css';
	if ( is_readable( $local_css ) ) echo (string) file_get_contents( $local_css ); // Fixed local source, not user-provided markup.
	echo "</style>\n";
}
add_action( 'wp_head', 'snowlight_print_palette', 0 );
