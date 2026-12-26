<?php
/** Standalone presentation checks. No WordPress installation, logins or network needed. */
namespace {
    if ( PHP_SAPI !== 'cli' || defined( 'ABSPATH' ) ) exit( 1 );
    define( 'ABSPATH', __DIR__ . '/' );
    define( 'WP_PLUGIN_DIR', sys_get_temp_dir() . '/sl-wf-' . bin2hex( random_bytes( 8 ) ) );
    $entry = WP_PLUGIN_DIR . '/wordfence/wordfence.php';
    if ( ! mkdir( dirname( $entry ), 0700, true ) || ! touch( $entry ) ) exit( 1 );
    register_shutdown_function( static function () use ( $entry ) {
        unlink( $entry );
        rmdir( dirname( $entry ) );
        rmdir( WP_PLUGIN_DIR );
    } );

    $admin = true;
    $caps = array( 'manage_options', 'edit_theme_options' );
    $plugins = array();
    $network = false;
    function is_admin() { return $GLOBALS['admin']; }
    function current_user_can( $cap ) { return in_array( $cap, $GLOBALS['caps'], true ); }
    function is_plugin_active( $key ) { return in_array( $key, $GLOBALS['plugins'], true ); }
    function is_multisite() { return $GLOBALS['network']; }
    function translate_user_role( $name ) { return $name; }
    function wp_get_list_item_separator() { return ', '; }
    function __( $text ) { return $text; }
    function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES ); }
    function esc_html__( $text ) { return esc_html( $text ); }
    class WP_Role {
        public function __construct( private bool $optional ) {}
        public function has_cap( $cap ) { return 'self' === $cap && $this->optional; }
    }
    function wp_roles() {
        return (object) array(
            'role_names'   => array( 'e' => 'Editor', 'a' => 'Author', 's' => 'Subscriber' ),
            'role_objects' => array( 'e' => new WP_Role( true ), 'a' => new WP_Role( true ), 's' => new WP_Role( false ) ),
        );
    }
    function check( $ok, $label ) {
        if ( ! $ok ) throw new RuntimeException( $label );
        echo "PASS $label\n";
    }
    function panel() {
        ob_start();
        snowlight_admin_wf_panel();
        return ob_get_clean();
    }
    require dirname( __DIR__ ) . '/inc/admin-wordfence.php';
    $admin = false;
    check( '' === panel(), 'not on public pages' );
    $admin = true;
    foreach ( array( 'manage_options', 'edit_theme_options' ) as $only ) {
        $caps = array( $only );
        check( '' === panel(), "hidden with only $only" );
    }
    $caps = array( 'manage_options', 'edit_theme_options' );
    check( 'inactive' === snowlight_admin_wf_status()['status'], 'not active' );
    $plugins = array( 'wordfence-login-security/wordfence-login-security.php' );
    check( 'unknown' === snowlight_admin_wf_status()['status'], 'standalone edition' );
    $plugins = array( 'wordfence/wordfence.php' );
    check( 'unknown' === snowlight_admin_wf_status()['status'], 'active but unavailable' );

    $variant = $argv[1] ?? '';
    define( 'WORDFENCE_VERSION', '--future' === $variant ? 'next' : '9.2.1' );
    define( 'WORDFENCE_LS_VERSION', WORDFENCE_VERSION );
    define( 'WORDFENCE_BUILD_NUMBER', '--build' === $variant ? 'other' : '1796832765' );
    define( 'WORDFENCE_FCPATH', $entry );
    check( 'unknown' === snowlight_admin_wf_status()['status'], 'no settings classes' );
}

namespace WordfenceLS {
    // Define at execution time so that the missing-interface case runs first.
    if ( defined( 'WORDFENCE_VERSION' ) ) {
        class Controller_Permissions {
            public const CAP_MANAGE_PASSKEY_SELF = 'self';
            public static $allowed = true;
            public static function shared() { return new self(); }
            public function can_manage_settings() { return self::$allowed; }
        }
        class Controller_Settings {
            public static $enabled = false;
            public static $two = false;
            public static $reads = 0;
            public static function shared() { ++self::$reads; return new self(); }
            public function are_passkeys_enabled() {
                if ( self::$enabled === null ) throw new \RuntimeException();
                return self::$enabled;
            }
            public function is_2fa_enabled() { return self::$two; }
            public function get_required_passkey_role_activation_time( $role ) { return 'e' === $role ? 123 : false; }
        }
    }
}

namespace {
    use WordfenceLS\Controller_Settings as Settings;
    if ( in_array( $variant, array( '--future', '--build' ), true ) ) {
        check( 'unknown' === snowlight_admin_wf_status()['status'] && 0 === Settings::$reads, "$variant stays unknown without calling getters" );
        exit;
    }
    if ( '' !== $variant ) exit( 2 );
    WordfenceLS\Controller_Permissions::$allowed = false;
    check( '' === panel() && 0 === Settings::$reads, 'Wordfence settings permission required' );
    WordfenceLS\Controller_Permissions::$allowed = true;
    foreach ( array( false, true ) as $passkeys ) {
        foreach ( array( false, true ) as $two ) {
            Settings::$enabled = $passkeys;
            Settings::$two = $two;
            $info = snowlight_admin_wf_status();
            check( 'known' === $info['status'] && $passkeys === $info['passkeys'] && $two === $info['two_factor']
                && $passkeys === str_contains( panel(), '<details>' ), 'independent switches ' . (int) $passkeys . '/' . (int) $two );
        }
    }
    check( $info['roles'] === array( 'required' => array( 'Editor' ), 'optional' => array( 'Author' ), 'disabled' => array( 'Subscriber' ) ), 'role labels' );
    check( ! preg_match( '/<(input|textarea|select|button|form)\b/', panel() ), 'no settings fields' );
    $network = true;
    check( null === snowlight_admin_wf_status()['roles'], 'no single-site role claims on a network' );
    $network = false;
    Settings::$two = null;
    check( null === snowlight_admin_wf_status()['two_factor'], 'missing second switch stays unknown' );
    Settings::$enabled = 1;
    check( 'unknown' === snowlight_admin_wf_status()['status'], 'non-boolean result' );
    Settings::$enabled = null;
    check( 'unknown' === snowlight_admin_wf_status()['status'], 'unavailable getter' );
}
