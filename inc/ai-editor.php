<?php
/** Per-post opt-in and opt-out. A preference never overrides publication or visibility rules. */
if ( ! defined( 'ABSPATH' ) ) exit;

function snowlight_ai_post_mode( $id, $kind ) {
    $value = get_post_meta( $id, '_snowlight_ai_' . $kind . '_mode', true );
    return in_array( $value, array( 'on', 'off' ), true ) ? $value : 'inherit';
}

function snowlight_ai_allowed( $post, $kind, $config ) {
    if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) return false;
    if ( ! get_theme_mod( 'snowlight_ai_' . $kind . '_show', true ) || 'off' === snowlight_ai_post_mode( $post->ID, $kind ) ) return false;
    $exclude = array_map( 'absint', preg_split( '/[\s,，]+/u', (string) $config['exclude'], -1, PREG_SPLIT_NO_EMPTY ) ?: array() );
    return ! in_array( (int) $post->ID, $exclude, true );
}

function snowlight_ai_auto_for( $post, $kind, $config ) {
    if ( ! snowlight_ai_allowed( $post, $kind, $config ) ) return false;
    if ( 'on' === snowlight_ai_post_mode( $post->ID, $kind ) ) return true;
    return 'annotation' === $kind ? $config['annotation_auto'] : ( $config['auto'] && ! has_excerpt( $post ) );
}

add_action( 'init', static function() {
    foreach ( array( 'summary', 'annotation' ) as $kind ) {
        register_post_meta( 'post', '_snowlight_ai_' . $kind . '_mode', array(
            'type' => 'string', 'single' => true, 'default' => 'inherit',
            'show_in_rest' => array( 'schema' => array(
                'type' => 'string', 'enum' => array( 'inherit', 'on', 'off' ), 'context' => array( 'edit' ),
            ) ),
            'auth_callback' => static function( $allowed, $key, $id, $user_id ) {
                return 'post' === get_post_type( $id ) && user_can( $user_id, 'edit_post', $id );
            },
        ) );
    }
} );

function snowlight_ai_post_labels() {
    return array(
        'title' => __( 'AI 功能', 'snowlight' ),
        'fields' => array( 'summary' => __( 'AI 摘要', 'snowlight' ), 'annotation' => __( 'AI 注解', 'snowlight' ) ),
        'choices' => array( 'inherit' => __( '跟随全站', 'snowlight' ), 'on' => __( '开启', 'snowlight' ), 'off' => __( '关闭', 'snowlight' ) ),
        'help' => __( '开启后，公开发布或更新本文时可自动生成。关闭后停止生成并隐藏已有内容。全站显示开关、排除列表和文章密码优先。', 'snowlight' ),
    );
}

add_action( 'enqueue_block_editor_assets', static function() {
    $screen = get_current_screen();
    if ( ! $screen || 'post' !== $screen->post_type || 'post' !== $screen->base ) return;
    $file = '/assets/js/ai-editor.js';
    wp_enqueue_script( 'snowlight-ai-editor', get_template_directory_uri() . $file,
        array( 'wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-components', 'wp-element', 'wp-data' ),
        snowlight_asset_version( get_template_directory() . $file, '1.2.8' ), true );
    wp_localize_script( 'snowlight-ai-editor', 'snowlightAIEditor', snowlight_ai_post_labels() );
} );

add_action( 'add_meta_boxes_post', static function( $post ) {
    if ( ! current_user_can( 'edit_post', $post->ID ) ) return;
    $labels = snowlight_ai_post_labels();
    add_meta_box( 'snowlight-ai-post', $labels['title'], static function( $post ) use ( $labels ) {
        wp_nonce_field( 'snowlight_ai_post_' . $post->ID, '_sl_ai_post_nonce', false );
        foreach ( $labels['fields'] as $kind => $label ) {
            $mode = snowlight_ai_post_mode( $post->ID, $kind );
            echo '<p><label>' . esc_html( $label ) . '<select class="widefat" name="sl_ai_post[' . esc_attr( $kind ) . ']">';
            foreach ( $labels['choices'] as $value => $name ) {
                echo '<option value="' . esc_attr( $value ) . '"' . selected( $mode, $value, false ) . '>' . esc_html( $name ) . '</option>';
            }
            echo '</select></label></p>';
        }
        echo '<p class="description">' . esc_html( $labels['help'] ) . '</p>';
    }, 'post', 'side', 'default', array( '__back_compat_meta_box' => true ) );
} );

add_action( 'save_post_post', static function( $id ) {
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
        || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id )
        || ! is_string( $_POST['_sl_ai_post_nonce'] ?? null ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_sl_ai_post_nonce'] ) ), 'snowlight_ai_post_' . $id ) ) return;
    $input = $_POST['sl_ai_post'] ?? null;
    if ( ! is_array( $input ) ) return;
    foreach ( array( 'summary', 'annotation' ) as $kind ) {
        $mode = $input[ $kind ] ?? null;
        if ( in_array( $mode, array( 'inherit', 'on', 'off' ), true ) && snowlight_ai_post_mode( $id, $kind ) !== $mode ) {
            update_post_meta( $id, '_snowlight_ai_' . $kind . '_mode', $mode );
        }
    }
} );

// Both editors finish writing registered meta before wp_after_insert_post.
// Revoke queued and running work immediately, keeping generated text and hashes.
function snowlight_ai_mode_changed( $meta_id, $id, $key ) {
    if ( ! in_array( $key, array( '_snowlight_ai_summary_mode', '_snowlight_ai_annotation_mode' ), true ) || 'post' !== get_post_type( $id ) ) return;
    $kind = '_snowlight_ai_summary_mode' === $key ? 'summary' : 'annotation';
    $GLOBALS['snowlight_ai_mode_changes'][ $id ][ $kind ] = true;
    $prefix = 'summary' === $kind ? 'snowlight_ai' : 'snowlight_annotation';
    $state_key = 'summary' === $kind ? '_snowlight_ai_state' : '_snowlight_ai_annotation_state';
    $state = get_post_meta( $id, $state_key, true );
    if ( ! is_array( $state ) || ! in_array( $state['state'] ?? '', array( 'queued', 'running' ), true ) ) return;
    delete_post_meta( $id, $state_key, $state );
    if ( ! is_string( $state['hash'] ?? null ) ) return;
    for ( $attempt = 0; $attempt <= 2; $attempt++ ) {
        foreach ( array( false, true ) as $manual ) {
            wp_clear_scheduled_hook( $prefix . '_run', array( (int) $id, $state['hash'], $attempt, $manual ) );
        }
    }
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $snowlight_meta_hook ) {
    add_action( $snowlight_meta_hook, 'snowlight_ai_mode_changed', 10, 3 );
}
unset( $snowlight_meta_hook );

function snowlight_ai_mode_saved( $id, $kind ) {
    $changed = ! empty( $GLOBALS['snowlight_ai_mode_changes'][ $id ][ $kind ] );
    unset( $GLOBALS['snowlight_ai_mode_changes'][ $id ][ $kind ] );
    return $changed;
}
