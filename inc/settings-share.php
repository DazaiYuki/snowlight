<?php
/**
 * Portable display preferences. The checksum detects copying errors only.
 * Every value must pass the closed v1 schema even with a correct checksum.
 */
defined( 'ABSPATH' ) || exit;

const SNOWLIGHT_SHARE_PREFIX = 'SnowLight.Style.1.';
const SNOWLIGHT_SHARE_MAX = 1536;

/** Stable order is part of v1. No free text, media references, URLs or plugin options. */
function snowlight_share_fields() {
    $fields = snowlight_admin_fields( 'home' ) + snowlight_admin_fields( 'reading' );
    $allowed = array(
        'palette', 'palette_accent', 'glass_strength', 'hero_display', 'hero_style',
        'hero_playback', 'hero_slideshow_autoplay', 'hero_slideshow_interval',
        'wallpaper_source', 'wallpaper_playback', 'wallpaper_fit', 'wallpaper_motion',
        'wallpaper_filter', 'wallpaper_intensity', 'pagination_mode', 'article_auto_toc',
        'toc_side', 'post_author_box', 'image_viewer_enabled',
    );
    $specs = array();
    foreach ( $allowed as $key ) {
        $name = 'snowlight_' . $key;
        $specs[ $name ] = $fields[ $name ];
    }
    return $specs;
}

function snowlight_share_values( $mods ) {
    $values = array();
    foreach ( snowlight_share_fields() as $name => $spec ) {
        $v = $mods[ $name ] ?? $spec['default'];
        if ( 'snowlight_wallpaper_source' === $name && ! in_array( $v, array( 'follow_hero', 'follow_hero_compact' ), true ) ) {
            $v = 'local';
        } else {
            $v = call_user_func( $spec['sanitize'], $v );
        }
        $values[] = $v;
    }
    return $values;
}

/** A tiny flat array needs no compression, so untrusted codes never enter an inflater. */
function snowlight_share_encode( $values ) {
    $json = json_encode( $values, JSON_THROW_ON_ERROR, 3 );
    snowlight_backup_require( strlen( $json ) <= 1024 );
    return SNOWLIGHT_SHARE_PREFIX . base64_encode( $json ) . '.' . hash( 'sha256', $json );
}

function snowlight_share_decode( $code ) {
    snowlight_backup_require( is_string( $code ) && strlen( $code ) <= SNOWLIGHT_SHARE_MAX && str_starts_with( $code, SNOWLIGHT_SHARE_PREFIX ) );
    $json = base64_decode( explode( '.', substr( $code, strlen( SNOWLIGHT_SHARE_PREFIX ) ), 2 )[0], true );
    snowlight_backup_require( false !== $json && strlen( $json ) <= 1024 );
    $values = json_decode( $json, false, 3, JSON_THROW_ON_ERROR );
    $fields = snowlight_share_fields();
    snowlight_backup_require( is_array( $values ) && count( $values ) === count( $fields )
        && hash_equals( snowlight_share_encode( $values ), $code ) );
    $clean = array_combine( array_keys( $fields ), $values );
    foreach ( $clean as $name => $v ) {
        $spec = $fields[ $name ];
        if ( 'snowlight_wallpaper_source' === $name ) {
            snowlight_backup_require( in_array( $v, array( 'local', 'follow_hero', 'follow_hero_compact' ), true ) );
            if ( 'local' === $v ) continue;
        }
        $valid = match ( $spec['type'] ) {
            'check' => is_bool( $v ),
            'select' => is_string( $v ) && isset( $spec['choices'][ $v ] ),
            'number' => is_int( $v ) && $v >= $spec['choices'][0] && $v <= $spec['choices'][1],
            'text' => 'snowlight_palette_accent' === $name && is_string( $v ) && ( '' === $v || preg_match( '/^#[a-f0-9]{6}$/D', $v ) ),
            default => false,
        };
        snowlight_backup_require( $valid && call_user_func( $spec['sanitize'], $v ) === $v );
    }
    return $clean;
}

/** Don't switch a local image source, reveal dormant slides, or hide a configured cover. */
function snowlight_share_plan( $code, $mods ) {
    $values = snowlight_share_decode( $code );
    $current = array_combine( array_keys( $values ), snowlight_share_values( $mods ) );
    $changes = $skipped = array();
    foreach ( $values as $name => $value ) {
        $old = $current[ $name ];
        if ( $old === $value ) continue;
        if ( ( 'snowlight_wallpaper_source' === $name && ( 'local' === $value || 'local' === $old ) )
            || ( 'snowlight_hero_style' === $name && ( 'slideshow' === $value || 'slideshow' === $old
                || ( 'local' !== $current['snowlight_wallpaper_source'] && 'cinematic' !== $value ) ) ) ) {
            $skipped[] = $name;
            continue;
        }
        $changes[ $name ] = $value;
    }
    return compact( 'changes', 'skipped', 'current' );
}

/** Bind approval to the exact preview, site, operator and destination preferences. */
function snowlight_share_action( $code, $plan ) {
    return 'snowlight_share_apply_' . get_current_blog_id() . '_' . hash( 'sha256', $code . wp_json_encode( $plan ) );
}

function snowlight_share_input() {
    $input = $_POST['sl_style_code'] ?? null;
    snowlight_backup_require( is_string( $input ) && strlen( $input ) <= SNOWLIGHT_SHARE_MAX );
    return trim( wp_unslash( $input ) );
}

function snowlight_share_apply() {
    if ( ! snowlight_backup_access() ) wp_die( '', '', array( 'response' => 403 ) );
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( '', '', array( 'response' => 405 ) );
    nocache_headers();
    try {
        $code = snowlight_share_input();
        $key = 'theme_mods_' . get_stylesheet();
        $mods = get_option( $key, array() );
        $plan = snowlight_share_plan( $code, $mods );
        snowlight_backup_require( '1' === ( $_POST['confirm'] ?? '' ) && ! empty( $plan['changes'] ) );
        check_admin_referer( snowlight_share_action( $code, $plan ), 'sl_apply_nonce' );
        snowlight_backup_write( array( $key => array_replace( $mods, $plan['changes'] ) ) );
        snowlight_admin_expire_home_cache();
        $notice = 'applied';
        foreach ( $plan['skipped'] as $name ) $notice .= 'snowlight_hero_style' === $name ? '_cover' : '_background';
    } catch ( Throwable $error ) {
        $notice = 'invalid';
    }
    wp_safe_redirect( add_query_arg( 'sl_style', $notice, snowlight_admin_page_url( 'backup' ) ) );
    exit;
}
add_action( 'admin_post_snowlight_share_apply', 'snowlight_share_apply' );

function snowlight_share_label( $spec, $v ) {
    if ( is_bool( $v ) ) return $v ? __( '开启', 'snowlight' ) : __( '关闭', 'snowlight' );
    if ( 'select' === $spec['type'] ) return $spec['choices'][ $v ];
    return '' === $v ? __( '默认', 'snowlight' ) : (string) $v;
}

// Reject stale preview forms before WordPress sends the admin page header.
add_action( 'admin_init', static function () {
    if ( 'snowlight-settings' !== ( $_GET['page'] ?? '' ) || 'backup' !== ( $_GET['tab'] ?? '' )
        || ! isset( $_POST['sl_style_op'] ) ) return;
    if ( ! snowlight_backup_access() || ! is_string( $_POST['sl_preview_nonce'] ?? null )
        || ! wp_verify_nonce( $_POST['sl_preview_nonce'], 'snowlight_share_preview' ) ) {
        wp_die( esc_html__( 'Invalid request.' ), '', array( 'response' => 403 ) );
    }
} );

function snowlight_share_render() {
    if ( ! snowlight_backup_access() ) return;
    $notice = $_GET['sl_style'] ?? '';
    $plan = null;
    $output = '';
    if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['sl_style_op'] ) ) {
        check_admin_referer( 'snowlight_share_preview', 'sl_preview_nonce' );
        $notice = '';
        try {
            $mods = get_option( 'theme_mods_' . get_stylesheet(), array() );
            if ( 'export' === $_POST['sl_style_op'] ) {
                $output = snowlight_share_encode( snowlight_share_values( $mods ) );
                snowlight_share_decode( $output );
            } elseif ( 'preview' === $_POST['sl_style_op'] ) {
                $code = snowlight_share_input();
                $plan = snowlight_share_plan( $code, $mods );
                $specs = snowlight_share_fields();
            }
        } catch ( Throwable $error ) {
            $output = '';
            $notice = 'invalid';
        }
    }
    ?>
    <section class="sl-backup" id="sl-style">
        <h3 class="sl-admin-group-title"><?php esc_html_e( '设置分享码', 'snowlight' ); ?></h3>
        <div class="sl-backup-body">
            <p class="description"><?php esc_html_e( '可跨站分享配色、玻璃效果、封面布局和阅读偏好。分享码可公开，不含站点内容、链接、身份或安全设置。', 'snowlight' ); ?></p>
            <p class="description"><?php esc_html_e( '首页封面图、背景图、站点标志与图标、图库和轮播图片需要自行设置。已有图片和链接会保留。', 'snowlight' ); ?></p>
            <?php if ( 'invalid' === $notice ) : ?>
                <p role="alert"><?php esc_html_e( '无法应用分享码。请检查内容并重新预览。', 'snowlight' ); ?></p>
            <?php elseif ( in_array( $notice, array( 'applied', 'applied_cover', 'applied_background', 'applied_cover_background' ), true ) ) : ?>
                <p role="status"><?php esc_html_e( '已应用预览中的更改，本站图片和其他设置未变。', 'snowlight' ); ?></p>
                <?php if ( 'applied' !== $notice ) :
                    $kept = snowlight_share_fields(); ?>
                    <p><?php esc_html_e( '为保留本站图片来源或轮播内容，已跳过以下设置。', 'snowlight' ); ?>
                        <?php if ( str_contains( $notice, '_cover' ) ) echo esc_html( $kept['snowlight_hero_style']['label'] ); ?>
                        <?php if ( str_contains( $notice, '_background' ) ) echo ' ' . esc_html( $kept['snowlight_wallpaper_source']['label'] ); ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url( snowlight_admin_page_url( 'backup' ) . '#sl-style' ); ?>">
                <?php wp_nonce_field( 'snowlight_share_preview', 'sl_preview_nonce', false ); ?>
                <button class="button" type="submit" name="sl_style_op" value="export"><?php esc_html_e( '生成分享码', 'snowlight' ); ?></button>
                <?php if ( $output ) : ?>
                    <textarea readonly aria-label="<?php esc_attr_e( '设置分享码', 'snowlight' ); ?>" rows="3" dir="ltr" id="sl-style-output" spellcheck="false"><?php echo esc_textarea( $output ); ?></textarea>
                    <button type="button" class="button" id="sl-style-copy" hidden data-done="<?php esc_attr_e( '已复制', 'snowlight' ); ?>" data-manual="<?php esc_attr_e( '请手动复制选中的内容', 'snowlight' ); ?>"><?php esc_html_e( '复制分享码', 'snowlight' ); ?></button>
                <?php endif; ?>
                <label for="sl-style-input"><?php esc_html_e( '粘贴分享码', 'snowlight' ); ?></label>
                <textarea name="sl_style_code" id="sl-style-input" rows="3" maxlength="1536" autocomplete="off" spellcheck="false" dir="ltr"></textarea>
                <button class="button" type="submit" name="sl_style_op" value="preview"><?php esc_html_e( '预览更改', 'snowlight' ); ?></button>
            </form>
            <?php if ( $plan ) : ?>
                <?php if ( $plan['skipped'] ) : ?>
                    <p><?php esc_html_e( '为保留本站图片来源或轮播内容，已跳过以下设置。', 'snowlight' ); ?>
                    <?php echo esc_html( implode( ' / ', array_map( static fn( $name ) => $specs[ $name ]['label'], $plan['skipped'] ) ) ); ?></p>
                <?php endif; ?>
                <?php if ( $plan['changes'] ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="sl-style-apply">
                        <?php wp_nonce_field( snowlight_share_action( $code, $plan ), 'sl_apply_nonce', false ); ?>
                        <input type="hidden" name="action" value="snowlight_share_apply">
                        <input type="hidden" name="sl_style_code" value="<?php echo esc_attr( $code ); ?>">
                        <ul>
                        <?php foreach ( $plan['changes'] as $name => $v ) : $spec = $specs[ $name ]; ?>
                            <li><strong><?php echo esc_html( $spec['label'] ); ?></strong> <?php echo esc_html( snowlight_share_label( $spec, $plan['current'][ $name ] ) . ' → ' . snowlight_share_label( $spec, $v ) ); ?></li>
                        <?php endforeach; ?>
                        </ul>
                        <label class="sl-backup-confirm"><input type="checkbox" name="confirm" value="1" required><?php esc_html_e( '我确认应用以上更改', 'snowlight' ); ?></label>
                        <button class="button button-primary" type="submit"><?php esc_html_e( '应用分享码', 'snowlight' ); ?></button>
                    </form>
                <?php else : ?>
                    <p role="status"><?php esc_html_e( '没有需要更改的设置。', 'snowlight' ); ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <?php
}
