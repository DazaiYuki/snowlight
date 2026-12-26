<?php
/** Site-local public credentials only. No authentication data in theme preferences. */
defined( 'ABSPATH' ) || exit;

function snowlight_pk_table() {
    global $wpdb;
    return $wpdb->prefix . 'snowlight_passkeys';
}

function snowlight_pk_prepare_store() {
    global $wpdb;
    if ( get_option( 'snowlight_pk_schema' ) ) return;
    $table = snowlight_pk_table();
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( "CREATE TABLE $table (
        ref char(64) NOT NULL,
        user_id bigint(20) unsigned NOT NULL,
        rp varchar(253) NOT NULL,
        handle varchar(64) NOT NULL,
        credential text NOT NULL,
        public_key text NOT NULL,
        sign_count bigint(20) unsigned NOT NULL DEFAULT 0,
        revision bigint(20) unsigned NOT NULL DEFAULT 0,
        label varchar(192) NOT NULL,
        created bigint(20) unsigned NOT NULL,
        PRIMARY KEY  (ref),
        KEY user_id (user_id)
    ) $charset;" );
    snowlight_pk_require( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) );
    update_option( 'snowlight_pk_schema', 1, false );
}

function snowlight_pk_records( $uid, $rp ) {
    global $wpdb;
    if ( ! get_option( 'snowlight_pk_schema' ) ) return array();
    $table = snowlight_pk_table();
    return $wpdb->get_results( $wpdb->prepare(
        "SELECT ref, handle, credential, label, created FROM $table WHERE user_id=%d AND rp=%s ORDER BY created, ref", $uid, $rp
    ), ARRAY_A ) ?: array();
}

function snowlight_passkey_list( $uid ) {
    if ( ! $uid || (int) $uid !== get_current_user_id() || ! snowlight_passkeys_enabled() ) return array();
    $rows = snowlight_pk_records( $uid, wp_parse_url( snowlight_pk_site(), PHP_URL_HOST ) );
    return array_map( static function ( $row ) {
        return array( 'id' => $row['ref'], 'label' => $row['label'], 'created' => wp_date( get_option( 'date_format' ), (int) $row['created'] ) );
    }, $rows );
}

function snowlight_pk_store( $uid, $rp, $data, $record ) {
    global $wpdb;
    snowlight_pk_require( count( snowlight_pk_records( $uid, $rp ) ) < 12 );
    // A single INSERT with a unique key, never replace another account's record.
    $previous = $wpdb->suppress_errors();
    try {
        $ok = $wpdb->insert( snowlight_pk_table(), array(
            'ref' => hash( 'sha256', $record['id'] ), 'user_id' => $uid, 'rp' => $rp, 'handle' => $data['handle'],
            'credential' => $record['id'], 'public_key' => $record['public_key'], 'sign_count' => $record['counter'],
            'label' => $data['label'], 'created' => time(),
        ) );
    } finally {
        $wpdb->suppress_errors( $previous );
    }
    snowlight_pk_require( 1 === $ok );
}

function snowlight_pk_manage( $uid, $rp, $op ) {
    global $wpdb;
    $ref = snowlight_pk_input( 'key_id', 64 );
    snowlight_pk_require( preg_match( '/^[a-f0-9]{64}$/D', $ref ) );
    $where = array( 'ref' => $ref, 'user_id' => $uid, 'rp' => $rp );
    if ( 'delete' === $op ) {
        snowlight_pk_require( 1 === $wpdb->delete( snowlight_pk_table(), $where ) );
    } else {
        $label = snowlight_pk_label();
        snowlight_pk_require( in_array( $ref, array_column( snowlight_pk_records( $uid, $rp ), 'ref' ), true ) );
        snowlight_pk_require( false !== $wpdb->update( snowlight_pk_table(), array( 'label' => $label ), $where ) );
    }
}

function snowlight_pk_check_record( $rp, $origin, $challenge, $credential ) {
    global $wpdb;
    snowlight_pk_require( get_option( 'snowlight_pk_schema' ) && is_string( $credential['id'] ?? null ) && strlen( $credential['id'] ) <= 1364 );
    $ref = hash( 'sha256', $credential['id'] );
    $table = snowlight_pk_table();
    $row = $wpdb->get_row( $wpdb->prepare(
        "SELECT user_id, credential AS id, public_key, sign_count, handle, revision FROM $table WHERE ref=%s AND rp=%s",
        $ref, $rp
    ), ARRAY_A );
    snowlight_pk_require( $row && hash_equals( $row['id'], $credential['id'] ) );
    $uid = (int) $row['user_id'];
    $row['counter'] = (int) $row['sign_count'];
    $next = snowlight_pk_verify_get( $rp, $origin, $challenge, $credential, $row );
    snowlight_pk_require( $next > $row['counter'] || ( 0 === $next && 0 === $row['counter'] ) );
    // Also detect concurrent removal or use when a synced authenticator reports zero.
    snowlight_pk_require( 1 === $wpdb->query( $wpdb->prepare(
        "UPDATE $table SET sign_count=%d, revision=revision+1 WHERE ref=%s AND user_id=%d AND rp=%s AND revision=%d",
        $next, $ref, $uid, $rp, (int) $row['revision']
    ) ) );
    return $uid;
}

add_action( 'deleted_user', static function ( $uid ) {
    global $wpdb;
    if ( get_option( 'snowlight_pk_schema' ) ) $wpdb->delete( snowlight_pk_table(), array( 'user_id' => $uid ) );
} );
