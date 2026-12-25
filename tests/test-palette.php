<?php
/** Standalone PHP smoke and WCAG test of the actual module: php tests/test-palette.php */
define( 'ABSPATH', __DIR__ . '/' );
$palette_mods = array();
function __( $text, $domain = '' ) { return $text; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_theme_mod( $key, $default = false ) { global $palette_mods; return $palette_mods[$key] ?? $default; }
function is_admin() { return false; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function get_template_directory() { return dirname( __DIR__ ); }
require dirname( __DIR__ ) . '/inc/palettes.php';
$n = 0;
function check( $ok, $label ) { global $n; if ( ! $ok ) throw new RuntimeException( $label ); ++$n; }
check( ! snowlight_palette_settings()['active'], 'default unchanged; no palette active' );
ob_start(); snowlight_print_palette(); $out = ob_get_clean();
check( '' === $out, 'default emits no CSS' );
check( 'lang="zh-CN"' === snowlight_palette_language_attributes( 'lang="zh-CN"' ), 'default HTML attributes identical' );
check( '' === snowlight_sanitize_palette_accent( 'red;}</style><script>' ), 'unsafe value rejected' );
check( '' === snowlight_sanitize_palette_accent( '#abc' ), 'short value rejected' );
check( '#aabbcc' === snowlight_sanitize_palette_accent( ' #AABBCC ' ), 'valid hex normalized' );
check( 'snow' === snowlight_sanitize_palette( 'invalid' ), 'unknown palette rejected' );
foreach ( snowlight_palette_presets() as $name => $variants ) {
	foreach ( array( false, true ) as $dark ) {
		$tokens = snowlight_palette_tokens( $name, '', $dark );
		$surfaces = array( $tokens['--sl-bg'], $tokens['--sl-surface'], $tokens['--sl-surface-alt'], $tokens['--sl-sky-a'], $tokens['--sl-sky-b'] );
		foreach ( array( '--sl-ink','--sl-ink-soft','--sl-muted','--sl-accent','--sl-plum-strong' ) as $key ) {
			foreach ( $surfaces as $surface ) check( snowlight_palette_contrast( $tokens[$key], $surface ) >= 4.5, "$name AA foreground $key" );
		}
		check( snowlight_palette_contrast( $tokens['--sl-accent'], $tokens['--sl-palette-button-ink'] ) >= 4.5, "$name AA button" );
		if ( 'snow' !== $name ) foreach ( $surfaces as $surface ) check( snowlight_palette_contrast( $tokens['--sl-accent'], snowlight_palette_mix( $surface, $tokens['--sl-accent'], $dark ? .16 : .12 ) ) >= 4.5, "$name AA tinted control" );
		foreach ( array( '#ffffff','#000000','#ffff00','#00ff00','#ff0000','#ff00ff','#0000ff','#808080','#7d8350','#3a3a3a' ) as $accent ) {
			$t = snowlight_palette_tokens( $name, $accent, $dark );
			foreach ( $surfaces as $surface ) {
				check( snowlight_palette_contrast( $t['--sl-accent'], $surface ) >= 4.7, "$name custom AA margin" );
				check( snowlight_palette_contrast( $t['--sl-accent'], snowlight_palette_mix( $surface, $t['--sl-accent'], $dark ? .16 : .12 ) ) >= 4.7, "$name custom AA tinted" );
				check( snowlight_palette_contrast( $t['--sl-plum-strong'], $surface ) >= 4.5, "$name strong custom AA" );
			}
			check( snowlight_palette_contrast( $t['--sl-accent'], $t['--sl-palette-button-ink'] ) >= 4.7, "$name custom AA button" );
		}
	}
}
$palette_mods['snowlight_palette'] = 'forest';
check( snowlight_palette_settings()['active'], 'selected preset active' );
check( 'lang="zh-CN" data-sl-palette="forest"' === snowlight_palette_language_attributes( 'lang="zh-CN"' ), 'only named allowlisted attribute' );
ob_start(); snowlight_print_palette(); $out = ob_get_clean();
check( false !== strpos( $out, '#f2f6f1' ) && false !== strpos( $out, '#161f19' ), 'both light/dark colors emitted before paint' );
check( false !== strpos( $out, 'prefers-color-scheme:dark' ) && false !== strpos( $out, 'data-sl-scheme="light"' ), 'existing manual and system mode preserved' );
echo "$n actual module tests passed.\\n";
