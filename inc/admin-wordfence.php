<?php
/** Read-only presentation for the Login tab. Never used in sign-in or settings validation. */
defined( 'ABSPATH' ) || exit;

/** Mirror the role policy labels in the reviewed Wordfence Login Security settings screen. */
function snowlight_admin_wf_role_labels( $settings ) {
    if ( is_multisite() || ! is_callable( array( $settings, 'get_required_passkey_role_activation_time' ) )
        || ! defined( 'WordfenceLS\Controller_Permissions::CAP_MANAGE_PASSKEY_SELF' ) ) {
        return null;
    }

    $roles  = wp_roles();
    $groups = array( 'required' => array(), 'optional' => array(), 'disabled' => array() );
    foreach ( $roles->role_objects as $slug => $role ) {
        if ( ! isset( $roles->role_names[ $slug ] ) || ! $role instanceof WP_Role ) return null;
        $since = $settings->get_required_passkey_role_activation_time( $slug );
        if ( false === $since ) {
            $state = $role->has_cap( WordfenceLS\Controller_Permissions::CAP_MANAGE_PASSKEY_SELF ) ? 'optional' : 'disabled';
        } elseif ( is_int( $since ) && $since >= 0 ) {
            $state = 'required';
        } else {
            return null;
        }
        $groups[ $state ][] = translate_user_role( $roles->role_names[ $slug ] );
    }
    return array_filter( $groups ) ?: null;
}

/** Only read the global switches, never individual accounts, credentials or enrollment totals. */
function snowlight_admin_wf_status() {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_theme_options' ) ) return null;

    $unknown = array( 'status' => 'unknown' );
    try {
        if ( ! function_exists( 'is_plugin_active' ) ) return $unknown;
        if ( ! is_plugin_active( 'wordfence/wordfence.php' ) ) {
            if ( defined( 'WORDFENCE_VERSION' ) || defined( 'WORDFENCE_LS_VERSION' )
                || is_plugin_active( 'wordfence-login-security/wordfence-login-security.php' ) ) return $unknown;
            return array( 'status' => 'inactive' );
        }

        // These are public methods, not a version-independent integration contract.
        // Review a new implementation before reporting it. No configuration is inferred from a plugin name.
        if ( ! defined( 'WORDFENCE_VERSION' ) || '9.2.1' !== WORDFENCE_VERSION
            || ! defined( 'WORDFENCE_LS_VERSION' ) || '9.2.1' !== WORDFENCE_LS_VERSION
            || ! defined( 'WORDFENCE_BUILD_NUMBER' ) || '1796832765' !== WORDFENCE_BUILD_NUMBER
            || ! defined( 'WORDFENCE_FCPATH' ) || ! is_file( WORDFENCE_FCPATH )
            || realpath( WORDFENCE_FCPATH ) !== realpath( WP_PLUGIN_DIR . '/wordfence/wordfence.php' )
            || ! is_callable( array( WordfenceLS\Controller_Settings::class, 'shared' ) )
            || ! is_callable( array( WordfenceLS\Controller_Permissions::class, 'shared' ) ) ) return $unknown;

        $permissions = WordfenceLS\Controller_Permissions::shared();
        if ( ! $permissions instanceof WordfenceLS\Controller_Permissions
            || ! is_callable( array( $permissions, 'can_manage_settings' ) ) ) return $unknown;
        if ( true !== $permissions->can_manage_settings() ) return null;
        $settings = WordfenceLS\Controller_Settings::shared();
        if ( ! $settings instanceof WordfenceLS\Controller_Settings
            || ! is_callable( array( $settings, 'are_passkeys_enabled' ) ) ) return $unknown;
        $passkeys = $settings->are_passkeys_enabled();
        if ( ! is_bool( $passkeys ) ) return $unknown;
        $two_factor = is_callable( array( $settings, 'is_2fa_enabled' ) ) ? $settings->is_2fa_enabled() : null;
        return array(
            'status'     => 'known',
            'passkeys'   => $passkeys,
            'two_factor' => is_bool( $two_factor ) ? $two_factor : null,
            'roles'      => $passkeys ? snowlight_admin_wf_role_labels( $settings ) : null,
        );
    } catch ( Throwable $error ) {
        return $unknown;
    }
}

function snowlight_admin_wf_panel() {
    $info = snowlight_admin_wf_status();
    if ( ! $info ) return;
    $title = __( 'Wordfence 登录安全', 'snowlight' );
    if ( 'inactive' === $info['status'] ) {
        echo '<p class="description sl-wf-inactive">' . esc_html__( 'Wordfence 未启用。', 'snowlight' ) . '</p>';
        return;
    }
    echo '<section class="sl-wf-panel" aria-labelledby="sl-wf-heading">';
    echo '<h3 id="sl-wf-heading">' . esc_html( $title ) . ' <span>' . esc_html__( '只读', 'snowlight' ) . '</span></h3>';
    if ( 'unknown' === $info['status'] ) {
        echo '<p>' . esc_html__( '通行密钥状态未知。当前版本或接口尚未核实，请到 Wordfence 的登录安全设置中确认。', 'snowlight' ) . '</p></section>';
        return;
    }
    $switches = array( 'passkeys' => __( '通行密钥', 'snowlight' ), 'two_factor' => __( '双重验证', 'snowlight' ) );
    echo '<dl class="sl-wf-switches">';
    foreach ( $switches as $key => $name ) {
        $value = $info[ $key ];
        $text  = null === $value ? __( '未知', 'snowlight' ) : ( $value ? __( '已开启', 'snowlight' ) : __( '已关闭', 'snowlight' ) );
        echo '<div><dt>' . esc_html( $name ) . '</dt><dd' . ( true === $value ? ' class="is-on"' : '' ) . '>' . esc_html( $text ) . '</dd></div>';
    }
    echo '</dl>';
    if ( $info['passkeys'] && $info['roles'] ) {
        $labels = array(
            'required' => __( '必须使用', 'snowlight' ),
            'optional' => __( '可选', 'snowlight' ),
            'disabled' => __( '未开放', 'snowlight' ),
        );
        echo '<details><summary>' . esc_html__( '查看各角色的通行密钥设置', 'snowlight' ) . '</summary><dl class="sl-wf-roles">';
        foreach ( $info['roles'] as $state => $names ) {
            echo '<div><dt>' . esc_html( $labels[ $state ] ) . '</dt><dd>' . esc_html( implode( wp_get_list_item_separator(), $names ) ) . '</dd></div>';
        }
        echo '</dl></details>';
    } elseif ( $info['passkeys'] ) {
        echo '<p>' . esc_html__( '无法确认各角色的设置，请在 Wordfence 中查看。', 'snowlight' ) . '</p>';
    }
    echo '<p>' . esc_html__( '这里只显示 Wordfence 的站点设置，不代表具体账号已绑定或可用。', 'snowlight' ) . '</p></section>';
}
