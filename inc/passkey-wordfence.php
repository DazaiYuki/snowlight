<?php
/** Narrow compatibility with the full Wordfence plugin. Never replace its callbacks or assert a Wordfence login. */
defined( 'ABSPATH' ) || exit;

/**
 * Pin the reviewed plugin build, entry point and authentication implementations.
 * Cache file verification only for this request. Re-read hooks and policy each time.
 */
function snowlight_pk_wf_files() {
    static $checked = null;
    if ( null !== $checked ) return $checked;
    $checked = false;
    $root = WP_PLUGIN_DIR . '/wordfence/';
    if ( ! defined( 'WORDFENCE_VERSION' ) || '9.2.1' !== WORDFENCE_VERSION
        || ! defined( 'WORDFENCE_BUILD_NUMBER' ) || '1796832765' !== WORDFENCE_BUILD_NUMBER
        || ! defined( 'WORDFENCE_LS_VERSION' ) || '9.2.1' !== WORDFENCE_LS_VERSION
        || ! defined( 'WORDFENCE_FCPATH' ) || realpath( WORDFENCE_FCPATH ) !== realpath( $root . 'wordfence.php' ) ) return false;

    // Official WordPress.org 9.2.1 SHA-256 manifest. Review these files before adding another version.
    $files = array(
        '' => array( 'wordfence.php', 'd1b23f0a772123847e66758e07b9c1736fc49f8a0a7813343917ab028bffba5e' ),
        'wordfence' => array( 'lib/wordfenceClass.php', '4368a98fc64e8e8a1db01407baf8a8df7c006801bab882b4bb4473e90d853fd2' ),
        'wfAuthenticationLog' => array( 'lib/wfAuthenticationLog.php', 'c4f80fbadd9e51052334e3601e5579edc64622ee4d9b53db38223e99fa0c1907' ),
        'wfCredentialsController' => array( 'lib/wfCredentialsController.php', 'd79495369f64b7aebe87206de0abe83c11566e10368488e55a65fa243ccf7d46' ),
        'wfConfig' => array( 'lib/wfConfig.php', '5e58d7f89daff177feef1a89dca40619e2bc6e0ee8de9e2dc83fe91a99e647f7' ),
        'wfUtils' => array( 'lib/wfUtils.php', 'a41f9cb3da032f46713ad9570153629a4ae5782d67a5b21df990681605b3a234' ),
        'wfBlock' => array( 'models/block/wfBlock.php', '2969b9a33e253cb778fc79b09bdd99229be6ba3ab0d253488d3b5aebacf60789' ),
        'WordfenceLS\Controller_WordfenceLS' => array( 'modules/login-security/classes/controller/wordfencels.php', '3b0ffe1e0353fc962cc2dfa476c8023ecf97ae87f9c8fdbda877dba72d1708c4' ),
        'WordfenceLS\Controller_Users' => array( 'modules/login-security/classes/controller/users.php', 'd2059046b2e6214b9f6bcc613566d8488e70b2cc495b1efaf731bd04617f06a9' ),
        'WordfenceLS\Controller_Settings' => array( 'modules/login-security/classes/controller/settings.php', 'db3ac3138b6ee49def244739ec23d79ad8bfe01a567c8faaae3596314145fbaf' ),
        'WordfenceLS\Controller_Permissions' => array( 'modules/login-security/classes/controller/permissions.php', '6732b5b9d8045818bbf082e98be2d4a324943cdc2e0fd863a921165929544382' ),
        'WordfenceLS\Controller_CAPTCHA' => array( 'modules/login-security/classes/controller/captcha.php', 'a1ced62889a7226fdf25ddc1e1f0c1438955f98bd2d4fcf2b129799a5f7c8275' ),
        'WordfenceLS\Controller_Passkey' => array( 'modules/login-security/classes/controller/passkey.php', 'a4f4a2e9fb84a7db63a55300781eb1623b82a0b5c24304db58720df97d9c8dba' ),
        'WordfenceLS\Controller_TOTP' => array( 'modules/login-security/classes/controller/totp.php', '77ac6255dcaec4281478d39d31a75b99b2995f86b3e5966966522037ed0c8144' ),
    );
    foreach ( $files as $class => list( $path, $digest ) ) {
        $file = $root . $path;
        if ( ! is_readable( $file ) || hash_file( 'sha256', $file ) !== $digest ) return false;
        if ( $class && ( ! class_exists( $class ) || ( new ReflectionClass( $class ) )->getFileName() !== realpath( $file ) ) ) return false;
    }
    $checked = true;
    return true;
}

/** The exact hook, priority and accepted argument count for every required callback. */
function snowlight_pk_wf_hooks() {
    return array(
        'wordfence::authAction'            => array( 'wp_authenticate', 1, 2 ),
        'wordfence::authUserAction'        => array( 'wp_authenticate_user', 1, 2 ),
        'wfAuthenticationLog::beginAuthentication' => array( 'authenticate', 1, 3 ),
        'WordfenceLS\Controller_WordfenceLS::_authenticate' => array( 'authenticate', 25, 3 ),
        'wordfence::authenticateFilter'    => array( 'authenticate', 99, 3 ),
        'wfAuthenticationLog::finishAuthentication' => array( 'authenticate', PHP_INT_MAX, 3 ),
    );
}

function snowlight_pk_wf_match( &$pending, $callback, $hook, $priority, $args ) {
    if ( ! $pending ) return false;
    if ( is_array( $callback ) && isset( $callback[0], $callback[1] ) && is_object( $callback[0] ) && is_string( $callback[1] ) ) {
        $name = get_class( $callback[0] ) . '::' . $callback[1];
        if ( $callback[0] instanceof WordfenceLS\Controller_WordfenceLS
            && WordfenceLS\Controller_WordfenceLS::shared() !== $callback[0] ) return false;
    } elseif ( is_string( $callback ) && str_starts_with( $callback, 'wordfence::' ) ) {
        $name = $callback;
    } else {
        return false;
    }
    if ( ( $pending[ $name ] ?? null ) !== array( $hook, $priority, $args ) ) return false;
    list( $class, $method ) = explode( '::', $name );
    $ref = new ReflectionMethod( $class, $method );
    if ( ! $ref->isPublic() || $ref->isStatic() !== is_string( $callback )
        || $ref->getDeclaringClass()->getName() !== $class || $ref->getNumberOfParameters() !== $args ) return false;
    unset( $pending[ $name ] );
    return true;
}

/** A site-wide Wordfence preflight requires a password even for users without a second factor. */
function snowlight_pk_wf_policy() {
    global $wpdb;
    if ( ! snowlight_pk_wf_files() ) return 'wordfence-version';
    $settings = WordfenceLS\Controller_Settings::shared();
    if ( false !== $settings->are_passkeys_enabled() ) return 'wordfence-passkeys';
    if ( false !== wfCredentialsController::useLegacy2FA()
        || false !== WordfenceLS\Controller_WordfenceLS::shared()->legacy_2fa_active() ) return 'wordfence-policy';
    $captcha = WordfenceLS\Controller_CAPTCHA::shared();
    if ( $settings->get_bool( WordfenceLS\Controller_Settings::OPTION_ENABLE_AUTH_CAPTCHA )
        || $captcha->enabled() || $captcha->is_captcha_required() ) return 'wordfence-captcha';
    if ( $settings->is_2fa_enabled() && WordfenceLS\Controller_Users::shared()->any_2fa_active() ) return 'wordfence-preflight';
    if ( $wpdb->last_error || wp_script_is( 'wordfence-ls-login' ) ) return 'wordfence-policy';
    return '';
}

/** Never use an empty password for an account subject to Wordfence's password breach lookup or cache. */
function snowlight_pk_wf_account( $user ) {
    global $wpdb;
    if ( ! defined( 'WORDFENCE_VERSION' ) ) return true;
    try {
        if ( ! $user instanceof WP_User || ! $user->ID || snowlight_pk_wf_policy() ) return false;
        $users = WordfenceLS\Controller_Users::shared();
        $settings = WordfenceLS\Controller_Settings::shared();
        if ( $users->has_2fa_enrollment( $user ) || $wpdb->last_error || $users->has_2fa_active( $user )
            || $users->requires_additional_auth( $user, $grace ) || $grace || $users->requires_2fa( $user, $period ) || $period ) return false;
        // Include roles still in their grace period, including Wordfence's first-admin exception.
        if ( $settings->is_2fa_enabled() ) {
            foreach ( WordfenceLS\Controller_Permissions::shared()->get_all_roles( $user ) as $role ) {
                if ( false !== $settings->get_required_2fa_role_activation_time( $role ) ) return false;
            }
        }
        if ( wfConfig::get( 'loginSecurityEnabled' ) && wfConfig::get( 'loginSec_breachPasswds_enabled' ) ) {
            $scope = wfConfig::get( 'loginSec_breachPasswds' );
            if ( ! in_array( $scope, array( 'admins', 'pubs' ), true )
                || ( 'admins' === $scope ? wfUtils::isAdmin( $user ) : user_can( $user, 'publish_posts' ) ) ) return false;
        }
        return ! $wpdb->last_error;
    } catch ( Throwable $error ) {
        return false;
    }
}
