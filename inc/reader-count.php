<?php
/**
 * Optional first-party approximate reading counts. No raw IP or lasting identifier.
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_sanitize_reader_provider( $value ): string {
    return is_string( $value ) && in_array( $value, array( 'local', 'ga4', 'both' ), true ) ? $value : 'local';
}
function snowlight_reader_provider(): string {
    return snowlight_sanitize_reader_provider( get_theme_mod( 'snowlight_reader_provider', 'local' ) );
}
function snowlight_reader_tracking(): bool {
    return (bool) get_theme_mod( 'snowlight_reader_tracking', false ) && 'ga4' !== snowlight_reader_provider();
}
function snowlight_sanitize_ga4_id( $value ): string {
    if ( ! is_string( $value ) ) return '';
    $value = strtoupper( trim( $value ) );
    return preg_match( '/^G-[A-Z0-9]{4,20}$/D', $value ) ? $value : '';
}
function snowlight_ga4_available(): bool {
    if ( ! get_theme_mod( 'snowlight_reader_tracking', false ) || 'local' === snowlight_reader_provider() ||
        ! snowlight_sanitize_ga4_id( get_theme_mod( 'snowlight_ga4_id', '' ) ) ||
        is_admin() || is_preview() || is_customize_preview() || is_search() || is_404() || current_user_can( 'edit_posts' ) ) return false;
    if ( is_singular() ) {
        $post = get_queried_object();
        if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) return false;
    }
    return (bool) apply_filters( 'snowlight_ga4_available', true );
}
function snowlight_reader_dwell(): bool {
    return (bool) get_theme_mod( 'snowlight_reader_dwell', false );
}
function snowlight_reader_display(): bool {
    return (bool) get_theme_mod( 'snowlight_reader_display', true );
}
function snowlight_reader_tables(): array {
    global $wpdb;
    return array( $wpdb->prefix . 'snowlight_read_totals', $wpdb->prefix . 'snowlight_read_seen' );
}
function snowlight_reader_ready(): bool {
    return '1' === (string) get_option( 'snowlight_reader_schema', '' );
}
function snowlight_reader_install( bool $setting_changed = false ): void {
    if ( ! snowlight_reader_tracking() || snowlight_reader_ready() || ( ! $setting_changed && ! current_user_can( 'edit_theme_options' ) ) ) return;
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    list( $totals, $seen ) = snowlight_reader_tables();
    $collate = $wpdb->get_charset_collate();
    dbDelta( "CREATE TABLE $totals (
post_id bigint(20) unsigned NOT NULL,
total bigint(20) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (post_id)
) ENGINE=InnoDB $collate;" );
    dbDelta( "CREATE TABLE $seen (
post_id bigint(20) unsigned NOT NULL,
read_day int unsigned NOT NULL,
reader_hash char(64) NOT NULL,
PRIMARY KEY  (post_id,read_day,reader_hash),
KEY read_day (read_day)
) ENGINE=InnoDB $collate;" );
    if ( 0 === strcasecmp( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $totals ) ) ), $totals ) &&
         0 === strcasecmp( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $seen ) ) ), $seen ) ) {
        update_option( 'snowlight_reader_schema', '1', false );
        if ( ! wp_next_scheduled( 'snowlight_reader_cleanup' ) ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'snowlight_reader_cleanup' );
    }
}
add_action( 'admin_init', 'snowlight_reader_install' );
// Theme-mod changes made by the settings form, Customizer or WP-CLI can occur
// after admin_init. These hooks run only after WordPress persists the option.
add_action( 'update_option_theme_mods_' . get_stylesheet(), static function () { snowlight_reader_install( true ); } );
add_action( 'add_option_theme_mods_' . get_stylesheet(), static function () { snowlight_reader_install( true ); } );
add_action( 'snowlight_reader_cleanup', static function () {
    if ( ! snowlight_reader_ready() ) return;
    global $wpdb;
    list( , $seen ) = snowlight_reader_tables();
    // Keep only the present and preceding UTC day; the aggregate survives.
    $wpdb->query( $wpdb->prepare( "DELETE FROM $seen WHERE read_day < %d", intdiv( time(), DAY_IN_SECONDS ) - 1 ) );
} );
add_action( 'switch_theme', static function () {
    // Once this theme stops running, its daily cleanup cannot retain the short
    // marker lifetime. Delete only temporary markers, not aggregate/history.
    if ( snowlight_reader_ready() ) {
        global $wpdb;
        list( , $seen ) = snowlight_reader_tables();
        $old = $wpdb->suppress_errors( true );
        $wpdb->query( "DELETE FROM $seen" );
        $wpdb->suppress_errors( $old );
    }
    wp_clear_scheduled_hook( 'snowlight_reader_cleanup' );
} );
add_action( 'after_switch_theme', static function () {
    if ( snowlight_reader_ready() && ! wp_next_scheduled( 'snowlight_reader_cleanup' ) ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'snowlight_reader_cleanup' );
} );
add_action( 'before_delete_post', static function ( $id ) {
    if ( ! snowlight_reader_ready() || 'post' !== get_post_type( $id ) ) return;
    global $wpdb;
    foreach ( snowlight_reader_tables() as $table ) $wpdb->delete( $table, array( 'post_id' => (int) $id ), array( '%d' ) );
} );

function snowlight_reader_public_post( int $id ): bool {
    $post = get_post( $id );
    return $post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password;
}
function snowlight_reader_legacy( int $id ): ?int {
    if ( ! snowlight_reader_public_post( $id ) ) return null;
    $values = get_post_meta( $id, 'views', false );
    if ( ! is_array( $values ) || count( $values ) !== 1 ) return null;
    if ( ! is_int( $values[0] ) && ! is_string( $values[0] ) ) return null;
    $v = (string) $values[0];
    if ( ! preg_match( '/^(?:0|[1-9][0-9]{0,15})$/D', $v ) ) return null;
    $n = filter_var( $v, FILTER_VALIDATE_INT );
    return false !== $n && $n >= 0 && $n <= 9007199254740991 ? $n : null;
}
/** Fetch totals in one query for a page of posts. Zero included explicitly. */
function snowlight_reader_counts( array $ids ): array {
    if ( ! snowlight_reader_display() || ! snowlight_reader_ready() ) return array();
    $ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
    if ( ! $ids ) return array();
    global $wpdb;
    list( $totals ) = snowlight_reader_tables();
    $args = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
    $old = $wpdb->suppress_errors( true );
    $rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id,total FROM $totals WHERE post_id IN ($args)", ...$ids ), ARRAY_A );
    $failed = ! is_array( $rows ) || '' !== $wpdb->last_error;
    $wpdb->suppress_errors( $old );
    if ( $failed ) return array();
    $out = array_fill_keys( $ids, 0 );
    foreach ( $rows as $row ) $out[(int) $row['post_id']] = max( 0, (int) $row['total'] );
    return $out;
}
function snowlight_reader_meta( int $id, array $counts ): ?array {
    if ( ! snowlight_reader_display() || ! snowlight_reader_public_post( $id ) ) return null;
    $old = snowlight_reader_legacy( $id );
    if ( array_key_exists( $id, $counts ) && ( snowlight_reader_tracking() || $counts[$id] > 0 ) ) {
        $n = number_format_i18n( $counts[$id] );
        return array( 'count' => $n, 'label' => sprintf( __( '去重阅读：%s 次', 'snowlight' ), $n ), 'history' => false, 'legacy' => $old );
    }
    if ( null === $old ) return null;
    $n = number_format_i18n( $old );
    return array( 'count' => $n, 'label' => sprintf( __( '历史浏览：%s 次', 'snowlight' ), $n ), 'history' => true, 'legacy' => null );
}
function snowlight_reader_render( ?array $meta, string $class ): void {
    if ( ! $meta ) return;
    $title = $meta['label'];
    if ( null !== $meta['legacy'] ) $title .= ' · ' . sprintf( __( '旧主题历史浏览：%s 次（未计入）', 'snowlight' ), number_format_i18n( $meta['legacy'] ) );
    ?>
    <span class="<?php echo esc_attr( $class ); ?>" title="<?php echo esc_attr( $title ); ?>">
        <svg class="post-card__meta-icon post-card__views-icon" viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 3.25c-3.19 0-5.85 2.02-6.95 4.75 1.1 2.73 3.76 4.75 6.95 4.75s5.85-2.02 6.95-4.75C13.85 5.27 11.19 3.25 8 3.25Zm0 7.75a3 3 0 1 1 0-6 3 3 0 0 1 0 6Zm0-1.6a1.4 1.4 0 1 0 0-2.8 1.4 1.4 0 0 0 0 2.8Z"/></svg>
        <span class="screen-reader-text"><?php echo esc_html( $meta['label'] ); ?></span>
        <span class="post-card__views-count" aria-hidden="true"><?php if ( $meta['history'] ) esc_html_e( '历史', 'snowlight' ); ?> <?php echo esc_html( $meta['count'] ); ?></span>
    </span>
    <?php
}
function snowlight_reader_same_origin(): bool {
    $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? wp_unslash( $_SERVER['HTTP_ORIGIN'] ) : '';
    if ( ! is_string( $origin ) || strlen( $origin ) > 512 ) return false;
    $a = wp_parse_url( $origin );
    $b = wp_parse_url( home_url( '/' ) );
    if ( ! is_array( $a ) || ! is_array( $b ) || empty( $a['scheme'] ) || empty( $a['host'] ) || isset( $a['path'] ) || isset( $a['query'] ) || isset( $a['fragment'] ) || isset( $a['user'] ) || isset( $a['pass'] ) ) return false;
    $port = static function ( $u ) { return isset( $u['port'] ) ? (int) $u['port'] : ( 'https' === $u['scheme'] ? 443 : 80 ); };
    return strtolower( $a['scheme'] ) === strtolower( $b['scheme'] ) && strtolower( $a['host'] ) === strtolower( $b['host'] ) && $port( $a ) === $port( $b );
}
function snowlight_reader_record( WP_REST_Request $request ) {
    if ( ! snowlight_reader_tracking() || ! snowlight_reader_ready() ) return new WP_Error( 'snowlight_disabled', 'Unavailable', array( 'status' => 404 ) );
    if ( ! snowlight_reader_same_origin() || ! $request->is_json_content_type() || strlen( $request->get_body() ) > 512 ) return new WP_Error( 'snowlight_invalid', 'Invalid request', array( 'status' => 400 ) );
    $data = $request->get_json_params();
    if ( ! is_array( $data ) || ! isset( $data['post'], $data['reader'] ) || ! is_int( $data['post'] ) || $data['post'] < 1 || ! is_string( $data['reader'] ) || ! preg_match( '/^[a-f0-9]{32}$/D', $data['reader'] ) ) return new WP_Error( 'snowlight_invalid', 'Invalid request', array( 'status' => 400 ) );
    $id = $data['post'];
    if ( ! snowlight_reader_public_post( $id ) ) return new WP_Error( 'snowlight_missing', 'Unavailable', array( 'status' => 404 ) );
    $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    $uid = wp_validate_auth_cookie( '', 'logged_in' );
    if ( '' === $ua || preg_match( '/bot|crawler|spider|headless|preview|curl|wget|python-requests/i', $ua ) || ( $uid && user_can( $uid, 'edit_posts' ) ) ) return new WP_REST_Response( array( 'counted' => false ), 200 );
    $day = intdiv( time(), DAY_IN_SECONDS );
    // Restrict bursts per short-lived, salted network bucket. Never record raw IP.
    $addr = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $hour = intdiv( time(), HOUR_IN_SECONDS );
    $rate_key = 'sl_read_rate_' . substr( hash_hmac( 'sha256', $hour . '|' . $addr, wp_salt( 'nonce' ) ), 0, 32 );
    $rate = (int) get_transient( $rate_key );
    if ( $rate >= 240 ) return new WP_Error( 'snowlight_rate', 'Too many requests', array( 'status' => 429 ) );
    set_transient( $rate_key, $rate + 1, HOUR_IN_SECONDS );
    $hash = hash_hmac( 'sha256', $day . '|' . $id . '|' . $data['reader'], wp_salt( 'nonce' ) );
    global $wpdb;
    list( $totals, $seen ) = snowlight_reader_tables();
    // A unique key resolves concurrent requests. Roll back the marker if increment fails.
    if ( false === $wpdb->query( 'START TRANSACTION' ) ) return new WP_Error( 'snowlight_store', 'Unavailable', array( 'status' => 503 ) );
    $added = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $seen (post_id,read_day,reader_hash) VALUES (%d,%d,%s)", $id, $day, $hash ) );
    if ( false === $added ) { $wpdb->query( 'ROLLBACK' ); return new WP_Error( 'snowlight_store', 'Unavailable', array( 'status' => 503 ) ); }
    if ( 1 === $added && false === $wpdb->query( $wpdb->prepare( "INSERT INTO $totals (post_id,total) VALUES (%d,1) ON DUPLICATE KEY UPDATE total=total+1", $id ) ) ) {
        $wpdb->query( 'ROLLBACK' ); return new WP_Error( 'snowlight_store', 'Unavailable', array( 'status' => 503 ) );
    }
    if ( false === $wpdb->query( 'COMMIT' ) ) { $wpdb->query( 'ROLLBACK' ); return new WP_Error( 'snowlight_store', 'Unavailable', array( 'status' => 503 ) ); }
    return new WP_REST_Response( array( 'counted' => 1 === $added ), 200, array( 'Cache-Control' => 'no-store' ) );
}
add_action( 'rest_api_init', static function () {
    if ( snowlight_reader_tracking() ) register_rest_route( 'snowlight/v1', '/read', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => 'snowlight_reader_record', 'permission_callback' => '__return_true' ) );
} );
add_action( 'wp_enqueue_scripts', static function () {
    if ( ! snowlight_reader_tracking() || ! snowlight_reader_ready() || ! is_singular( 'post' ) || is_preview() || is_customize_preview() || current_user_can( 'edit_posts' ) || ! snowlight_reader_public_post( (int) get_queried_object_id() ) ) return;
    snowlight_enqueue_optimized_script( 'snowlight-reader-count', 'assets/js/reader-count.js', array(), (string) wp_get_theme( get_template() )->get( 'Version' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
    wp_localize_script( 'snowlight-reader-count', 'snowlightReader', array( 'post' => (int) get_queried_object_id(), 'url' => rest_url( 'snowlight/v1/read' ), 'dwell' => snowlight_reader_dwell() ? 12000 : 0 ) );
}, 30 );

add_action( 'wp_enqueue_scripts', static function () {
    if ( ! snowlight_ga4_available() ) return;
    snowlight_enqueue_optimized_script( 'snowlight-ga4', 'assets/js/ga4.js', array(), (string) wp_get_theme( get_template() )->get( 'Version' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
    wp_localize_script( 'snowlight-ga4', 'snowlightGA4', array(
        'id' => snowlight_sanitize_ga4_id( get_theme_mod( 'snowlight_ga4_id', '' ) ),
        'allow' => __( '允许 Google Analytics（可选）', 'snowlight' ),
        'revoke' => __( '停用 Google Analytics', 'snowlight' ),
    ) );
}, 31 );
function snowlight_ga4_consent_control(): void {
    if ( ! snowlight_ga4_available() ) return;
    echo '<p class="site-footer__note"><button class="site-footer__analytics" type="button" hidden aria-pressed="false" data-snowlight-ga4-consent>' . esc_html__( '允许 Google Analytics（可选）', 'snowlight' ) . '</button></p>';
}
