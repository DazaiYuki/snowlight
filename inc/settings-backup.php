<?php
/**
 * Administrator-initiated, authenticated settings snapshots. No post data,
 * credentials, arbitrary options, PHP serialization or remote transport.
 *
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) exit;

const SNOWLIGHT_BACKUP_PREFIX = 'SnowLight.1.';
const SNOWLIGHT_BACKUP_MAX = 262144;
const SNOWLIGHT_BACKUP_JSON_MAX = 524288;

function snowlight_backup_access() {
    return current_user_can( 'edit_theme_options' ) && current_user_can( 'manage_options' );
}

function snowlight_backup_updates_access() {
    return ! is_multisite() && snowlight_update_settings_access();
}

function snowlight_backup_fields() {
    $fields = array();
    foreach ( array( 'identity', 'home', 'reading', 'comments', 'performance', 'login' ) as $tab ) {
        $fields += snowlight_admin_fields( $tab );
    }
    foreach ( array( 'summary_show', 'summary_listing', 'annotation_show' ) as $suffix ) {
        $fields[ 'snowlight_ai_' . $suffix ] = snowlight_admin_field( '', 'check', true, 'snowlight_hero_sanitize_checkbox' );
    }
    return $fields;
}

function snowlight_backup_ai_keys() {
    return array( 'auto', 'annotation_auto', 'endpoint', 'model', 'prompt', 'annotation_prompt', 'limit', 'timeout', 'exclude' );
}

function snowlight_backup_require( $ok, $reason = 'invalid' ) {
    if ( ! $ok ) throw new UnexpectedValueException( $reason );
}

function snowlight_backup_key() {
    $scope = array( SNOWLIGHT_BACKUP_PREFIX, get_current_blog_id(), home_url( '/' ), get_stylesheet() );
    return hash_hmac( 'sha256', wp_json_encode( $scope ), wp_salt( 'auth' ), true );
}

function snowlight_backup_encode( $data ) {
    $raw = json_encode( $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES, 16 );
    snowlight_backup_require( strlen( $raw ) <= SNOWLIGHT_BACKUP_JSON_MAX );
    $z = gzdeflate( $raw, 6 );
    snowlight_backup_require( false !== $z );
    $nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
    $encoded = SNOWLIGHT_BACKUP_PREFIX . base64_encode( $nonce . sodium_crypto_secretbox( $z, $nonce, snowlight_backup_key() ) );
    snowlight_backup_require( strlen( $encoded ) <= SNOWLIGHT_BACKUP_MAX );
    return $encoded;
}

function snowlight_backup_decode( $code ) {
    snowlight_backup_require( is_string( $code ) && strlen( $code ) <= SNOWLIGHT_BACKUP_MAX && str_starts_with( $code, SNOWLIGHT_BACKUP_PREFIX ) );
    $payload = substr( $code, strlen( SNOWLIGHT_BACKUP_PREFIX ) );
    $bytes = base64_decode( $payload, true );
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    snowlight_backup_require( false !== $bytes && strlen( $bytes ) > $n + SODIUM_CRYPTO_SECRETBOX_MACBYTES && base64_encode( $bytes ) === $payload );
    // Authenticate before inflating. Never fall back to unsigned JSON.
    $compressed = sodium_crypto_secretbox_open( substr( $bytes, $n ), substr( $bytes, 0, $n ), snowlight_backup_key() );
    snowlight_backup_require( false !== $compressed );
    $json = @gzinflate( $compressed, SNOWLIGHT_BACKUP_JSON_MAX );
    snowlight_backup_require( false !== $json );
    return json_decode( $json, true, 16, JSON_THROW_ON_ERROR );
}

function snowlight_backup_exact_keys( $values, $keys ) {
    snowlight_backup_require( is_array( $values ) && count( $values ) === count( $keys ) && ! array_diff( $keys, array_keys( $values ) ) );
}

/** Bind local media references without copying media or exposing paths. */
function snowlight_backup_media( $ids ) {
    $result = array();
    foreach ( array_unique( array_filter( $ids ) ) as $id ) {
        $post = get_post( $id );
        snowlight_backup_require( $post && 'attachment' === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'read_post', $id ), 'media' );
        $result[ $id ] = hash( 'sha256', wp_json_encode( array( $post->guid, $post->post_date_gmt, get_post_meta( $id, '_wp_attached_file', true ) ) ) );
    }
    return $result;
}

/** Validate inactive controls too. Null denotes a setting that was never explicitly saved. */
function snowlight_backup_validate_fields( $values, &$ids ) {
    $fields = snowlight_backup_fields();
    // A complete 1.3.1 snapshot predates this group. Retain current login settings on restore.
    if ( is_array( $values ) && ! array_key_exists( 'snowlight_login_design', $values ) ) {
        $fields = array_diff_key( $fields, snowlight_admin_fields( 'login' ) );
    }
    snowlight_backup_exact_keys( $values, array_keys( $fields ) );
    $resolved = array();
    foreach ( $fields as $name => $spec ) {
        $value = $values[ $name ];
        $resolved[ $name ] = $value ?? $spec['default'];
        if ( null === $value ) continue;
        snowlight_backup_require( is_string( $value ) || is_int( $value ) || is_bool( $value ) );
        $type = $spec['type'];
        $raw = is_bool( $value ) ? (string) (int) $value : (string) $value;
        if ( 'check' === $type ) {
            snowlight_backup_require( in_array( $raw, array( '0', '1' ), true ) );
        } elseif ( 'select' === $type ) {
            snowlight_backup_require( ! is_bool( $value ) && array_key_exists( $raw, $spec['choices'] ) );
        } elseif ( 'media' === $type || 'number' === $type ) {
            snowlight_backup_require( ! is_bool( $value ) && ctype_digit( $raw ) && (string) (int) $value === $raw );
            if ( 'media' === $type ) $ids[] = (int) $raw;
            else snowlight_backup_require( (int) $raw >= $spec['choices'][0] && (int) $raw <= $spec['choices'][1] );
        } else {
            snowlight_backup_require( is_string( $value ) && ( 'richtext' !== $type || strlen( $raw ) <= 12000 ) );
        }
        // Core may already use an offloaded logo or a legacy icon below today's upload size.
        // Only retain the very same public attachment, still bound to its media fingerprint.
        if ( in_array( $name, array( 'custom_logo', 'site_icon' ), true ) && $value
            && $raw === (string) snowlight_admin_get_value( $name, $spec )
            && snowlight_login_logo_url( $value, 'site_icon' === $name ) ) continue;
        $clean = call_user_func( $spec['sanitize'], $raw );
        $normalized = is_bool( $clean ) ? (string) (int) $clean : (string) $clean;
        snowlight_backup_require( null !== $clean && $normalized === $raw, in_array( $type, array( 'media', 'gallery' ), true ) ? 'media' : 'invalid' );
        if ( 'gallery' === $type && '' !== $raw ) $ids = array_merge( $ids, array_map( 'intval', explode( ',', $raw ) ) );
    }
    foreach ( array( 'reading' => 'snowlight_ga4_id', 'performance' => 'snowlight_cdn_custom_base' ) as $tab => $required ) {
        $rules = snowlight_admin_field_rules( $tab );
        if ( isset( $rules[ $required ] ) && snowlight_admin_field_active( $required, $rules, $resolved ) ) {
            snowlight_backup_require( ! empty( $resolved[ $required ] ) );
        }
    }
}

function snowlight_backup_validate_ai( $ai ) {
    snowlight_backup_require( is_array( $ai ) && ! array_diff( array_keys( $ai ), snowlight_backup_ai_keys() ) );
    $c = $ai + snowlight_ai_defaults();
    snowlight_backup_require( is_bool( $c['auto'] ) && is_bool( $c['annotation_auto'] ) );
    snowlight_backup_require( is_int( $c['limit'] ) && $c['limit'] >= 1000 && $c['limit'] <= 30000 );
    snowlight_backup_require( is_int( $c['timeout'] ) && $c['timeout'] >= 5 && $c['timeout'] <= 60 );
    snowlight_backup_require( is_string( $c['endpoint'] ) && '' !== $c['endpoint'] && snowlight_ai_endpoint_shape( $c['endpoint'] ) === $c['endpoint'] );
    foreach ( array( 'model', 'prompt', 'annotation_prompt' ) as $key ) {
        $text = $c[ $key ];
        snowlight_backup_require( is_string( $text ) && ! empty( $text ) );
        $len = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
        snowlight_backup_require( 'model' === $key ? ( $len <= 150 && $text === sanitize_text_field( $text ) ) : ( $len <= 6000 && $text === sanitize_textarea_field( $text ) ) );
    }
    snowlight_backup_require( is_string( $c['exclude'] ) && implode( ',', array_unique( array_filter( array_map( 'absint', explode( ',', $c['exclude'] ) ) ) ) ) === $c['exclude'] );
}

function snowlight_backup_keep_local_ai( $ai ) {
    $local = snowlight_ai_config();
    $saved = defined( 'SNOWLIGHT_AI_API_KEY' ) || ! empty( $local['key_cipher'] ) || ! empty( $local['key'] );
    return $saved && $local['endpoint'] !== ( $ai['endpoint'] ?? snowlight_ai_defaults()['endpoint'] );
}

function snowlight_backup_validate( $data, $export = false ) {
    snowlight_backup_exact_keys( $data, array( 'schema', 'fields', 'ai', 'showcase', 'updates', 'media' ) );
    snowlight_backup_require( 1 === $data['schema'] );
    if ( null !== $data['updates'] ) {
        snowlight_backup_require( snowlight_backup_updates_access() && in_array( $data['updates'], array( '0', '1' ), true ) );
    }
    $ids = array();
    snowlight_backup_validate_fields( $data['fields'], $ids );
    snowlight_backup_validate_ai( $data['ai'] );
    $showcase = $data['showcase'];
    snowlight_backup_exact_keys( $showcase, array( 'schema', 'sections' ) );
    snowlight_backup_require( SNOWLIGHT_SHOWCASE_SCHEMA === $showcase['schema'] && is_array( $showcase['sections'] ) && array_is_list( $showcase['sections'] ) );
    $checked = snowlight_showcase_validate_submission( $showcase['sections'], array( 'sections' => array() ), true );
    snowlight_backup_require( empty( $checked['errors'] ) && empty( $checked['rejected'] ) && $showcase === ( $checked['config'] ?? null ) );
    foreach ( $showcase['sections'] as $section ) {
        foreach ( $section['cards'] as $card ) $ids[] = $card['image_id'];
    }
    $media = snowlight_backup_media( $ids );
    if ( ! $export ) snowlight_backup_require( $data['media'] === $media, 'media' );
    $data['media'] = $media;
    return $data;
}

function snowlight_backup_snapshot() {
    $mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
    $fields = array_fill_keys( array_keys( snowlight_backup_fields() ), null );
    $fields = array_intersect_key( $mods, $fields ) + $fields;
    $fields['site_icon'] = (int) get_option( 'site_icon', 0 );
    $ai = get_option( 'snowlight_ai_settings', array() );
    return snowlight_backup_validate( array(
        'schema'   => 1,
        'fields'   => $fields,
        'showcase' => snowlight_showcase_get_stored_config(),
        'ai'       => array_intersect_key( $ai, array_flip( snowlight_backup_ai_keys() ) ),
        'updates'  => snowlight_backup_updates_access() ? (string) get_site_option( 'snowlight_github_updates', '1' ) : null,
        'media'    => array(),
    ), true );
}

// Core casts site_icon to an integer on write and returns a string after a cold read.
function snowlight_backup_same( $name, $left, $right ) {
    if ( 'site_icon' === $name && null !== $left && null !== $right ) return (string) $left === (string) $right;
    return $left === $right;
}

/** Changes pass through the WP Options API. Roll back even a partially applied filter write. */
function snowlight_backup_write( $plan ) {
    $undo = array();
    try {
        foreach ( $plan as $name => $next ) {
            $old = get_option( $name, null );
            if ( snowlight_backup_same( $name, $old, $next ) ) continue;
            $undo[ $name ] = $old;
            if ( null === $next ) delete_option( $name );
            else update_option( $name, $next );
            snowlight_backup_require( snowlight_backup_same( $name, get_option( $name, null ), $next ), 'write' );
        }
    } catch ( Throwable $error ) {
        foreach ( array_reverse( $undo, true ) as $name => $old ) {
            if ( snowlight_backup_same( $name, get_option( $name, null ), $old ) ) continue;
            if ( null === $old ) delete_option( $name );
            else update_option( $name, $old );
        }
        throw new UnexpectedValueException( 'write' );
    }
    return array_keys( $undo );
}

function snowlight_backup_restore( $code ) {
    $data = snowlight_backup_validate( snowlight_backup_decode( $code ) );
    $option = 'theme_mods_' . get_stylesheet();
    $mods = get_option( $option, array() );
    if ( ! empty( $data['fields']['snowlight_passkeys'] ) && empty( $mods['snowlight_passkeys'] ) ) {
        snowlight_backup_require( '' === snowlight_pk_unavailable() );
    }
    if ( array_key_exists( 'snowlight_login_captcha_mode', $data['fields'] ) ) {
        $login_key = $data['fields']['snowlight_login_site_key'] ?? '';
        if ( 'turnstile' === $data['fields']['snowlight_login_captcha_mode'] ) {
            snowlight_backup_require( $login_key && snowlight_login_secret() && $login_key === snowlight_login_site_key(), 'captcha' );
        } elseif ( $login_key !== snowlight_login_site_key() && get_option( 'snowlight_login_secret', '' ) ) {
            unset( $data['fields']['snowlight_login_site_key'] );
        }
    }
    // Validate even skipped fields first. Never pair a retained secret with another service.
    $skip_ai = snowlight_backup_keep_local_ai( $data['ai'] );
    if ( $skip_ai ) {
        unset( $data['fields']['snowlight_ai_summary_show'], $data['fields']['snowlight_ai_summary_listing'], $data['fields']['snowlight_ai_annotation_show'] );
    }
    $icon = $data['fields']['site_icon'];
    unset( $data['fields']['site_icon'] );
    $mode = $data['fields']['snowlight_captcha_mode'] ?? 'off';
    $site_key = $data['fields']['snowlight_turnstile_site_key'] ?? '';
    if ( 'turnstile' === $mode ) {
        snowlight_backup_require( $site_key && snowlight_turnstile_secret() && $site_key === ( $mods['snowlight_turnstile_site_key'] ?? '' ), 'captcha' );
    }
    if ( ( $mods['snowlight_turnstile_site_key'] ?? '' ) !== $site_key && get_option( 'snowlight_turnstile_secret', '' ) ) {
        snowlight_backup_require( 'turnstile' !== $mode, 'captcha' );
        unset( $data['fields']['snowlight_turnstile_site_key'] );
    }
    foreach ( $data['fields'] as $name => $value ) {
        if ( null === $value ) unset( $mods[ $name ] );
        else $mods[ $name ] = $value;
    }
    foreach ( array( 'hero', 'wallpaper' ) as $scope ) {
        $prefix = 'snowlight_' . $scope . '_gallery_';
        $csv = $mods[ $prefix . 'ids' ] ?? '';
        if ( '' === $csv ) {
            unset( $mods[ $prefix . 'index' ] );
            continue;
        }
        $index = array( 'csv' => $csv, 'wide' => array(), 'long' => array() );
        foreach ( explode( ',', $csv ) as $id ) $index[ snowlight_gallery_orientation( (int) $id ) ][] = (int) $id;
        $mods[ $prefix . 'index' ] = $index;
    }
    $ai = get_option( 'snowlight_ai_settings', array() );
    $ai = array_replace( array_diff_key( $ai, array_flip( snowlight_backup_ai_keys() ) ), $data['ai'] );
    $plan = array(
        $option => $mods,
        SNOWLIGHT_SHOWCASE_OPTION => $data['showcase']['sections'] ? $data['showcase'] : null,
        'snowlight_ai_settings' => $ai ?: null,
        'site_icon' => $icon ? (string) $icon : null,
    );
    if ( $skip_ai ) unset( $plan['snowlight_ai_settings'] );
    if ( null !== $data['updates'] ) $plan['snowlight_github_updates'] = $data['updates'];
    $changed = snowlight_backup_write( $plan );
    if ( in_array( 'snowlight_github_updates', $changed, true ) ) {
        delete_site_transient( 'snowlight_github_release_v1' );
        delete_site_transient( 'update_themes' );
    }
    if ( $changed ) snowlight_admin_expire_home_cache();
    if ( $skip_ai ) return 'ai_skipped';
    return $changed ? 'restored' : 'unchanged';
}

function snowlight_backup_input() {
    $code = $_POST['code'] ?? '';
    snowlight_backup_require( is_string( $code ) && strlen( $code ) <= SNOWLIGHT_BACKUP_MAX );
    $code = trim( wp_unslash( $code ) );
    $file = $_FILES['backup_file'] ?? null;
    if ( null !== $file && UPLOAD_ERR_NO_FILE !== ( $file['error'] ?? null ) ) {
        snowlight_backup_require( '' === $code && UPLOAD_ERR_OK === ( $file['error'] ?? null ) &&
            is_uploaded_file( $file['tmp_name'] ) && (int) $file['size'] <= SNOWLIGHT_BACKUP_MAX );
        $raw = file_get_contents( $file['tmp_name'], false, null, 0, SNOWLIGHT_BACKUP_MAX + 1 );
        snowlight_backup_require( is_string( $raw ) && strlen( $raw ) <= SNOWLIGHT_BACKUP_MAX );
        $code = trim( $raw );
    }
    return $code;
}

function snowlight_backup_post() {
    if ( ! snowlight_backup_access() ) wp_die( '', '', array( 'response' => 403 ) );
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( '', '', array( 'response' => 405 ) );
    check_admin_referer( 'snowlight_backup' );
    nocache_headers();
    $op = $_POST['op'] ?? '';
    $ajax = 'export' === $op && '1' === ( $_POST['ajax'] ?? '' );
    try {
        if ( 'export' === $op ) {
            $code = snowlight_backup_encode( snowlight_backup_snapshot() );
            if ( $ajax ) wp_send_json_success( array( 'code' => $code ) );
            header( 'Content-Type: text/plain; charset=utf-8' );
            header( 'Content-Disposition: attachment; filename="SnowLight-' . gmdate( 'Ymd-His' ) . '.txt"' );
            echo $code; // ASCII envelope, never arbitrary text.
            exit;
        }
        snowlight_backup_require( 'restore' === $op && '1' === ( $_POST['confirm'] ?? '' ) );
        $notice = snowlight_backup_restore( snowlight_backup_input() );
    } catch ( Throwable $error ) {
        if ( $ajax ) wp_send_json_error( null, 400 );
        $notice = in_array( $error->getMessage(), array( 'media', 'write', 'captcha' ), true ) ? $error->getMessage() : 'invalid';
    }
    wp_safe_redirect( add_query_arg( 'sl_backup', $notice, snowlight_admin_page_url( 'backup' ) ) );
    exit;
}
add_action( 'admin_post_snowlight_backup', 'snowlight_backup_post' );

function snowlight_backup_render() {
    $messages = array(
        'restored' => __( '设置已恢复，本站密钥未更改。', 'snowlight' ),
        'unchanged' => __( '当前设置与备份一致。', 'snowlight' ),
        'invalid' => __( '备份无效或不属于本站。请检查备份码和文件。', 'snowlight' ),
        'media' => __( '媒体库中的图片缺失或已替换，未恢复设置。', 'snowlight' ),
        'ai_skipped' => __( '其他设置已恢复。备份中的 API 地址不同，已保留本站的地址、密钥、模型、提示词、生成与显示选项、排除列表、字数及超时限制。', 'snowlight' ),
        'captcha' => __( '请先配置与备份相同的 Turnstile 密钥对。', 'snowlight' ),
        'write' => __( '无法写入设置，请检查数据库后重试。', 'snowlight' ),
    );
    $notice = $_GET['sl_backup'] ?? '';
    if ( is_string( $notice ) && isset( $messages[ $notice ] ) ) {
        $ok = in_array( $notice, array( 'restored', 'unchanged', 'ai_skipped' ), true );
        echo '<div class="sl-backup-notice notice inline ' . ( $ok ? 'notice-success' : 'notice-error' ) . '" role="' . ( $ok ? 'status' : 'alert' ) . '"><p>' . esc_html( $messages[ $notice ] ) . '</p></div>';
    }
    snowlight_share_render();
    $url = admin_url( 'admin-post.php' );
    ?>
    <form class="sl-backup" id="sl-backup-export" method="post" action="<?php echo esc_url( $url ); ?>" aria-labelledby="sl-backup-export-title">
        <h3 id="sl-backup-export-title" class="sl-admin-group-title"><?php esc_html_e( '导出设置', 'snowlight' ); ?></h3>
        <div class="sl-backup-body">
            <?php wp_nonce_field( 'snowlight_backup', '_wpnonce', false ); ?>
            <input type="hidden" name="action" value="snowlight_backup">
            <input type="hidden" name="op" value="export">
            <p class="description"><?php esc_html_e( '备份包含主题设置、站点图标、图库、首页展示区和 AI 设置。有主题更新权限时，也会包含更新设置。', 'snowlight' ); ?> <?php esc_html_e( '不会导出密码、API 密钥、文章、媒体文件、菜单或插件设置。', 'snowlight' ); ?></p>
            <p class="description"><?php esc_html_e( '备份仅限本站使用。更改站点地址或 WordPress 安全密钥后，旧备份将无法解密。图片仍需保留在本站媒体库中。', 'snowlight' ); ?></p>
            <button type="submit" class="button button-primary"><?php esc_html_e( '生成备份', 'snowlight' ); ?></button>
            <div id="sl-backup-result" hidden>
                <label for="sl-backup-output"><?php esc_html_e( '备份码', 'snowlight' ); ?></label>
                <textarea id="sl-backup-output" rows="3" dir="ltr" spellcheck="false" autocomplete="off" readonly></textarea>
                <div class="sl-backup-actions">
                    <button type="button" class="button" id="sl-backup-copy"><?php esc_html_e( '复制备份码', 'snowlight' ); ?></button>
                    <a class="button" download="snowlight-backup.txt" id="sl-backup-download"><?php esc_html_e( '下载 .txt 文件', 'snowlight' ); ?></a>
                </div>
            </div>
            <p role="status" aria-atomic="true" id="sl-backup-status"
                data-busy="<?php echo esc_attr__( '正在生成备份…', 'snowlight' ); ?>"
                data-ready="<?php echo esc_attr__( '备份已生成，请复制或下载。', 'snowlight' ); ?>"
                data-error="<?php echo esc_attr__( '无法生成备份，请刷新页面后重试。', 'snowlight' ); ?>"
                data-copied="<?php echo esc_attr__( '备份码已复制。', 'snowlight' ); ?>"
                data-manual="<?php echo esc_attr__( '已选中备份码，请手动复制。', 'snowlight' ); ?>"></p>
        </div>
    </form>
    <form class="sl-backup" id="sl-backup-restore" method="post" action="<?php echo esc_url( $url ); ?>" enctype="multipart/form-data" aria-labelledby="sl-backup-restore-title">
        <h3 id="sl-backup-restore-title" class="sl-admin-group-title"><?php esc_html_e( '恢复设置', 'snowlight' ); ?></h3>
        <div class="sl-backup-body">
            <?php /* Keep the field name without repeating the export form's HTML id. */ ?>
            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'snowlight_backup' ) ); ?>">
            <input type="hidden" name="action" value="snowlight_backup">
            <input type="hidden" name="op" value="restore">
            <p class="description"><?php esc_html_e( '恢复时保留本站密钥。如果已保存密钥且 API 地址不同，将跳过全部 AI 设置。', 'snowlight' ); ?></p>
            <div>
                <label for="sl-backup-input"><?php esc_html_e( '粘贴备份码', 'snowlight' ); ?></label>
                <textarea id="sl-backup-input" name="code" rows="3" maxlength="262144" dir="ltr" autocomplete="off" autocapitalize="off" spellcheck="false"
                    data-choice="<?php echo esc_attr__( '请粘贴备份码或选择文件，二选一。', 'snowlight' ); ?>"></textarea>
            </div>
            <div>
                <label for="sl-backup-file"><?php esc_html_e( '或选择 .txt 文件（最大 256 KiB）', 'snowlight' ); ?></label>
                <input id="sl-backup-file" type="file" name="backup_file" accept=".txt,text/plain" data-invalid="<?php echo esc_attr__( '请选择不超过 256 KiB 的非空 .txt 文件。', 'snowlight' ); ?>">
            </div>
            <label class="sl-backup-confirm"><input type="checkbox" name="confirm" value="1" required autocomplete="off"> <?php esc_html_e( '我确认用此备份覆盖当前设置', 'snowlight' ); ?></label>
            <button type="submit" class="button button-primary"><?php esc_html_e( '从备份恢复', 'snowlight' ); ?></button>
        </div>
    </form>
    <?php
}
