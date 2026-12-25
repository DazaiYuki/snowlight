<?php
/**
 * Snowlight appearance settings. Reuse theme mods and native WordPress options.
 *
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function snowlight_admin_tabs() {
    $tabs = array(
        'overview' => array( __( '概览', 'snowlight' ), 'dashicons-dashboard' ),
        'identity' => array( __( '站点身份', 'snowlight' ), 'dashicons-admin-site-alt3' ),
        'home' => array( __( '首页', 'snowlight' ), 'dashicons-admin-home' ),
        'showcase' => array( __( '首页展示区', 'snowlight' ), 'dashicons-grid-view' ),
        'appearance' => array( __( '外观', 'snowlight' ), 'dashicons-art' ),
        'reading' => array( __( '阅读', 'snowlight' ), 'dashicons-book-alt' ),
        'comments' => array( __( '评论', 'snowlight' ), 'dashicons-admin-comments' ),
        'performance' => array( __( '性能', 'snowlight' ), 'dashicons-performance' ),
    );
    if (current_user_can('manage_options')) $tabs['ai'] = array( __('AI 摘要','snowlight'), 'dashicons-format-aside' );
    if (snowlight_update_settings_access()) $tabs['updates'] = array( __('更新设置','snowlight'), 'dashicons-update' );
    return $tabs;
}

function snowlight_admin_tab( $raw ) {
    $tabs = snowlight_admin_tabs();
    return is_string( $raw ) && isset( $tabs[$raw] ) ? $raw : 'overview';
}

function snowlight_admin_field( $label, $type, $default, $sanitize, $description = '', $choices = array() ) {
    return compact( 'label', 'type', 'default', 'sanitize', 'description', 'choices' );
}

function snowlight_admin_gallery_fields( $scope, $allow_gallery = true ) {
    $choices = array(
        'media'    => __( '单张媒体库图片', 'snowlight' ),
        'external' => __( '外链图片 / 随机图 API', 'snowlight' ),
    );
    if ( $allow_gallery ) {
        $choices = array(
            'media'    => $choices['media'],
            'gallery'  => __( '媒体库随机图库', 'snowlight' ),
            'external' => $choices['external'],
        );
    }
    $source_label    = __( '图片来源', 'snowlight' );
    $source_desc     = '';
    $source_sanitize = 'snowlight_gallery_source';
    $gallery_sanitize = 'snowlight_gallery_csv_hero';
    $gallery_desc    = __( '从媒体库多选，最多60张（支持 JPEG、PNG、WebP、AVIF、GIF）。横图和竖图会智能匹配设备；页面缓存可能固定本次选择。', 'snowlight' );
    if ( 'hero' === $scope ) {
        $source_label = __( '首页封面图源', 'snowlight' );
        $source_desc  = __( '控制首页顶部封面使用的图片；轮播模式下由各张幻灯片分别设置。', 'snowlight' );
    } elseif ( 'wallpaper' === $scope ) {
        $source_label     = __( '全站背景图源', 'snowlight' );
        $source_desc      = __( '控制页面正文后方的全站背景图；选择“跟随首页封面（全屏）”时与电影感全幅图首页封面连贯使用同一张图片。', 'snowlight' );
        $choices['follow_hero'] = __( '跟随首页封面（全屏）', 'snowlight' );
        $source_desc .= ' ' . __( '选择全屏时，首屏高度自动跟随当前视口；内容过长时自然向下延伸。', 'snowlight' );
        $source_sanitize  = 'snowlight_wallpaper_sanitize_source';
        $gallery_sanitize = 'snowlight_gallery_csv_wallpaper';
        $gallery_desc     = __( '从媒体库多选，最多60张（支持 JPEG、PNG、WebP、AVIF，不支持 SVG 与 GIF）。横图和竖图会智能匹配设备；页面缓存可能固定本次选择。', 'snowlight' );
    }
    $prefix = 'snowlight_' . $scope . '_';
    $out = array(
        $prefix . 'source' => snowlight_admin_field( $source_label, 'select', 'media', $source_sanitize, $source_desc, $choices ),
    );
    if ( $allow_gallery ) {
        $out[ $prefix . 'gallery_ids' ] = snowlight_admin_field( __( '随机图库', 'snowlight' ), 'gallery', '', $gallery_sanitize, $gallery_desc );
    }
    $out[ $prefix . 'external_url' ] = snowlight_admin_field( __( '桌面端 HTTPS 图片 / API 地址', 'snowlight' ), 'image_url', '', 'snowlight_gallery_external_url', __( '由访客浏览器加载，会向外部服务发起请求。', 'snowlight' ) );
    $out[ $prefix . 'external_mobile_url' ] = snowlight_admin_field( __( '移动端 HTTPS 地址（可选）', 'snowlight' ), 'image_url', '', 'snowlight_gallery_external_url', __( '留空沿用桌面端地址。', 'snowlight' ) );
    return $out;
}
function snowlight_admin_fields( $tab ) {
    $f = 'snowlight_admin_field';
    switch ( $tab ) {
        case 'identity':
            $out = array(
                'site_icon' => $f( __( '站点图标', 'snowlight' ), 'media', 0, 'snowlight_admin_sanitize_site_icon', __( '浏览器标签与设备快捷方式使用的 WordPress 原生图标。建议选择至少 512×512 的正方形图片。', 'snowlight' ) ),
                'snowlight_use_site_icon_as_logo' => $f( __( '自动继承站点图标', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '未单独设置站点标志时使用 WordPress 原生站点图标；关闭后留空显示站点名称。', 'snowlight' ) ),
                'custom_logo' => $f( __( '站点标志', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id', __( '阅读岛中的站点标志。留空时默认继承站点图标。', 'snowlight' ) ),
            );
            if ( ! current_user_can( 'manage_options' ) ) unset( $out['site_icon'] );
            return $out;
        case 'home':
            $out = array(
                'snowlight_hero_display' => $f( __( '头图展示模式', 'snowlight' ), 'select', 'auto', 'snowlight_sanitize_hero_display', '', array( 'auto'=>__( '自动精选文章', 'snowlight' ), 'branding'=>__( '站点封面', 'snowlight' ) ) ),
                'snowlight_hero_style' => $f( __( '头图样式', 'snowlight' ), 'select', 'classic', 'snowlight_hero_sanitize_style', '', snowlight_hero_get_style_choices() ),
                'snowlight_hero_editorial_background' => $f( __( '编辑式背景底色（可选）', 'snowlight' ), 'text', '', 'snowlight_sanitize_editorial_background', __( '仅在编辑式左右分栏头图生效。留空沿用站点配色；输入 #RRGGBB，文字、按钮与阅读岛会自动调整对比度。', 'snowlight' ) ),
                'snowlight_hero_image' => $f( __( '自定义头图', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id', __( '选择媒体库中的图片。留空则使用现有首页自动配图。', 'snowlight' ) ),
                'snowlight_hero_title' => $f( __( '头图短标题', 'snowlight' ), 'text', '', 'sanitize_text_field' ),
                'snowlight_hero_subtitle' => $f( __( '头图副标题 / 导语（可选）', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_subtitle_text' ),
                'snowlight_hero_cta_url' => $f( __( '头图链接 URL（可选）', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_url' ),
                'snowlight_hero_cta_label' => $f( __( '头图按钮文案（可选）', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_short_text' ),
                'snowlight_pagination_mode' => $f( __( '首页分页样式', 'snowlight' ), 'select', 'numeric', 'snowlight_sanitize_pagination_mode', '', array( 'numeric'=>__( '数字分页（默认）', 'snowlight' ), 'load_more'=>__( '“更早的文章”按钮（无刷新追加）', 'snowlight' ) ) ),
                'snowlight_hero_slide_count' => $f( __( '轮播张数（3–5 张）', 'snowlight' ), 'select', SNOWLIGHT_HERO_SLIDES_MIN, 'snowlight_hero_sanitize_slide_count', '', array(3=>'3',4=>'4',5=>'5') ),
                'snowlight_hero_slideshow_autoplay' => $f( __( '启用自动轮播', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox' ),
                'snowlight_hero_slideshow_interval' => $f( __( '自动切换间隔（秒）', 'snowlight' ), 'number', SNOWLIGHT_HERO_INTERVAL_DEFAULT, 'snowlight_hero_sanitize_interval', __( '可设置 4–15 秒。', 'snowlight' ), array(4,15) ),
            );
            $out = array_slice($out,0,2,true) + snowlight_admin_gallery_fields('hero') + array_slice($out,2,null,true);
            for ( $i=1; $i<=5; ++$i ) {
                foreach(snowlight_admin_gallery_fields('hero_slide_'.$i,false) as $key=>$spec) { $spec['slide']=$i; $out[$key]=$spec; }
                foreach ( array(
                    'image'=>array( __( '图片', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id' ),
                    'badge'=>array( __( '标签', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_short_text' ),
                    'title'=>array( __( '标题', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_title_text' ),
                    'subtitle'=>array( __( '副标题', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_subtitle_text' ),
                    'link'=>array( __( '跳转链接', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_url' ),
                ) as $key=>$def ) {
                    $spec=$f($def[0],$def[1],$def[2],$def[3]);$spec['slide']=$i;
                    $out["snowlight_hero_slide_{$i}_{$key}"]=$spec;
                }
            }
            return $out;
        case 'appearance':
            return array(
                'snowlight_palette' => $f( __( '站点配色', 'snowlight' ), 'select', 'snow', 'snowlight_sanitize_palette', __( '预设同时适配浅色和深色显示；不会改变访客的明暗模式选择。', 'snowlight' ), snowlight_palette_choices() ),
                'snowlight_palette_accent' => $f( __( '自定义强调色（可选）', 'snowlight' ), 'text', '', 'snowlight_sanitize_palette_accent', __( '输入 #RRGGBB，留空沿用配色预设。颜色将自动调整饱和度与明暗对比，以保持阅读清晰。', 'snowlight' ) ),
            ) + snowlight_admin_gallery_fields('wallpaper') + array(
                'snowlight_registered_avatar_source' => $f( __( '头像来源', 'snowlight' ), 'select', 'prefer_local', 'snowlight_sanitize_registered_avatar_source', __( '默认优先本站头像，未设置时使用 WordPress 原生头像（通常为 Gravatar，遵循已有插件）。仅原生模式不使用主题内置本站头像；仅本站模式不发送外部头像请求。评论也遵循该设置。', 'snowlight' ), array( 'prefer_local'=>__('本站头像优先（默认）','snowlight'), 'gravatar'=>__('仅 WordPress 原生头像','snowlight'), 'local'=>__('仅本站头像','snowlight') ) ),
                'snowlight_show_front_admin_bar' => $f( __( '显示前台管理工具栏', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '默认隐藏网站顶部的 WordPress 管理工具栏；后台和用户原生权限不受影响。', 'snowlight' ) ),
                'snowlight_wallpaper_id' => $f( __( '站点背景壁纸', 'snowlight' ), 'media', 0, 'snowlight_sanitize_wallpaper_id', __( '从媒体库选择 JPEG、PNG、WebP 或 AVIF 图片（不支持 SVG 与 GIF）。', 'snowlight' ) ),
                'snowlight_wallpaper_intensity' => $f( __( '壁纸显色强度', 'snowlight' ), 'select', 'subtle', 'snowlight_sanitize_wallpaper_intensity', '', array( 'subtle'=>__( '柔和', 'snowlight' ), 'medium'=>__( '适中', 'snowlight' ), 'strong'=>__( '鲜明', 'snowlight' ) ) ),
                'snowlight_footer_logo_id' => $f( __( '页脚图标', 'snowlight' ), 'media', 0, 'snowlight_sanitize_footer_logo_id', __( '从媒体库选择或上传图片（PNG、JPG、WebP、GIF、AVIF）；留空使用默认雪花。', 'snowlight' ) ),
                'snowlight_footer_content' => $f( __( '页脚自定义内容', 'snowlight' ), 'richtext', '', 'snowlight_sanitize_footer_content', __( '适合版权、站点声明、合作伙伴、链接或图标。可自由留空；支持基本排版和媒体库图片，不支持脚本或嵌入。', 'snowlight' ) ),
                'snowlight_footer_note' => $f( __( '页脚备注', 'snowlight' ), 'textarea', '', 'snowlight_sanitize_footer_note', __( '可选纯文本备注。支持换行，不支持 HTML；留空则不显示。', 'snowlight' ) ),
            );
        case 'reading':
            return array(
                'snowlight_reader_display' => $f( __( '显示阅读量', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '在文章卡片及正文显示累计阅读量。关闭显示不会删除数据。', 'snowlight' ) ),
                'snowlight_reader_tracking' => $f( __( '启用访问统计', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '每篇文章每个浏览器每日最多计一次；关闭统计后保留累计阅读量。不记录原始 IP 或永久标识。', 'snowlight' ) ),
                'snowlight_reader_provider' => $f( __( '统计来源', 'snowlight' ), 'select', 'local', 'snowlight_sanitize_reader_provider', __( '前台仅显示站内累计阅读量，不累计 Google Analytics 报表数据。', 'snowlight' ), array( 'local'=>__( '站内去重', 'snowlight' ), 'ga4'=>'Google Analytics 4', 'both'=>__( '站内去重 + Google Analytics 4', 'snowlight' ) ) ),
                'snowlight_ga4_id' => $f( __( 'Google Analytics 4 衡量 ID', 'snowlight' ), 'text', '', 'snowlight_sanitize_ga4_id', __( '填写 G- 开头的衡量 ID。仅访客在页脚同意后加载 Google 统计；不读取 Google 报表到公开阅读量。', 'snowlight' ) ),
                'snowlight_reader_dwell' => $f( __( '阅读停留时间限制', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '仅作用于站内去重。开启后需累计可见约12秒；默认关闭，打开可见文章即计数。两种方式均每日去重。', 'snowlight' ) ),
                'snowlight_article_auto_toc' => $f( __( '自动生成文章目录', 'snowlight' ), 'check', true, 'snowlight_sanitize_article_auto_toc', __( '文章包含至少 4 个可用标题时显示目录。', 'snowlight' ) ),
                'snowlight_image_viewer_enabled' => $f( __( '图片查看器', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '点击普通文章图片可查看大图，支持缩放、键盘和触屏。不会接管滑块。', 'snowlight' ) ),
            );
        case 'comments':
            return array(
                'snowlight_comment_show_avatar' => $f( __( '显示头像', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox', __( '还需在 WordPress 的“设置 → 讨论”中启用头像。', 'snowlight' ) ),
                'snowlight_comment_show_browser' => $f( __( '显示浏览器类别', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox' ),
                'snowlight_comment_show_os' => $f( __( '显示操作系统类别', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox', __( '仅显示粗略类别，不展示 IP、地理位置或详细设备型号。', 'snowlight' ) ),
            );
        case 'performance':
            return array(
                'snowlight_cdn_mode' => $f( __( '静态资源加速（可选）', 'snowlight' ), 'select', 'local', 'snowlight_sanitize_cdn_mode', __( '默认仅本站加载。仅对通过发布 SHA-256 校验的非关键增强资源启用；核心首屏样式与脚本、后台、登录页和用户内容始终保留本站。加载失败或 SRI 不匹配时自动回退本站。jsDelivr 虽有近中国节点，但不保证大陆各运营商稳定可用。', 'snowlight' ), snowlight_cdn_mode_choices() ),
                'snowlight_cdn_custom_base' => $f( __( '自定义静态 CDN 前缀', 'snowlight' ), 'text', '', 'snowlight_sanitize_cdn_custom_base', __( '仅在选择“自定义 HTTPS 静态前缀”时生效。须为公网 HTTPS 地址（如 https://static.example.com/wp-content/themes/snowlight），仍仅分发经校验的非关键静态资源并启用 SRI 与本站回退。', 'snowlight' ) ),
            );
    }
    return array();
}

function snowlight_admin_sanitize_site_icon( $value ) {
    $id = snowlight_hero_sanitize_attachment_id( $value );
    if ( ! $id ) return 0;
    $meta = wp_get_attachment_metadata( $id );
    if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) || (int) $meta['width'] < 512 || (int) $meta['width'] !== (int) $meta['height'] ) return 0;
    return $id;
}

function snowlight_admin_get_value( $key, $spec ) {
    if ( 'snowlight_registered_avatar_source' === $key ) return snowlight_sanitize_registered_avatar_source( get_theme_mod( $key, $spec['default'] ) );
    return 'site_icon' === $key ? get_option( 'site_icon', 0 ) : get_theme_mod( $key, $spec['default'] );
}
function snowlight_admin_page_url( $tab = 'overview' ) {
    return add_query_arg( array( 'page'=>'snowlight-settings', 'tab'=>$tab ), admin_url( 'themes.php' ) );
}
function snowlight_admin_field_context_label( $spec ) {
    return isset( $spec['slide'] )
        ? sprintf( __( '幻灯片 %1$d：%2$s', 'snowlight' ), $spec['slide'], $spec['label'] )
        : $spec['label'];
}

function snowlight_admin_save() {
    if ( ! current_user_can( 'edit_theme_options' ) ) wp_die( esc_html__( 'You do not have permission to edit theme options.' ), '', array( 'response'=>403 ) );
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( esc_html__( 'Invalid request.' ), '', array( 'response'=>405 ) );
    check_admin_referer('snowlight_admin_save');
    $tab = snowlight_admin_tab( isset($_POST['sl_tab']) ? wp_unslash($_POST['sl_tab']) : '' );
    $fields = snowlight_admin_fields( $tab );
    $submitted = isset($_POST['sl_settings']) && is_array($_POST['sl_settings']) ? wp_unslash($_POST['sl_settings']) : array();
    $reset = isset($_POST['sl_reset'],$_POST['sl_confirm_reset']) && '1' === $_POST['sl_reset'] && '1' === $_POST['sl_confirm_reset'] && 'identity' !== $tab;
    if ( isset($_POST['sl_reset']) && !$reset ) { wp_safe_redirect(add_query_arg('sl_notice','confirm',snowlight_admin_page_url($tab))); exit; }
    $invalid_fields = array();
    $submitted_wp_source = ( 'appearance' === $tab && isset( $submitted['snowlight_wallpaper_source'] ) && is_string( $submitted['snowlight_wallpaper_source'] ) )
        ? snowlight_wallpaper_sanitize_source( $submitted['snowlight_wallpaper_source'] )
        : snowlight_wallpaper_get_source();
    $inactive_wp_keys = array( 'snowlight_wallpaper_id', 'snowlight_wallpaper_gallery_ids', 'snowlight_wallpaper_external_url', 'snowlight_wallpaper_external_mobile_url' );
    foreach ( $fields as $key=>$spec ) {
        if ($reset) { remove_theme_mod($key); continue; }
        if (! array_key_exists($key,$submitted)) continue;
        $raw=$submitted[$key];
        if (!is_string($raw)) { $invalid_fields[] = $key; continue; }
        if ( 'appearance' === $tab && 'follow_hero' === $submitted_wp_source && in_array( $key, $inactive_wp_keys, true ) ) {
            $current_val = snowlight_admin_get_value( $key, $spec );
            if ( (string) $raw === (string) $current_val ) {
                continue;
            }
        }
        if ('select'===$spec['type'] && !array_key_exists($raw,$spec['choices'])) { $invalid_fields[] = $key; continue; }
        if ('check'===$spec['type'] && !in_array($raw,array('0','1'),true)) { $invalid_fields[] = $key; continue; }
        if ('number'===$spec['type'] && (!preg_match('/^\d+$/D',$raw) || (int)$raw<$spec['choices'][0] || (int)$raw>$spec['choices'][1])) { $invalid_fields[] = $key; continue; }
        if ('media'===$spec['type'] && !preg_match('/^\d+$/D',$raw)) { $invalid_fields[] = $key; continue; }
        if (!is_callable($spec['sanitize'])) { $invalid_fields[] = $key; continue; }
        $value=call_user_func($spec['sanitize'],$raw);
        if ('gallery'===$spec['type'] && null===$value) { $invalid_fields[] = $key; continue; }
        if ('richtext'===$spec['type'] && strlen($raw)>12000) { $invalid_fields[] = $key; continue; }
        if ('image_url'===$spec['type'] && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('snowlight_hero_sanitize_url'===$spec['sanitize'] && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('snowlight_sanitize_palette_accent'===$spec['sanitize'] && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('snowlight_sanitize_editorial_background'===$spec['sanitize'] && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('media'===$spec['type'] && (int)$raw>0 && !(int)$value) { $invalid_fields[] = $key; continue; }
        if ('snowlight_ga4_id'===$key && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('snowlight_cdn_custom_base'===$key && ''!==trim($raw) && ''===$value) { $invalid_fields[] = $key; continue; }
        if ('site_icon'===$key) update_option('site_icon',(int)$value);
        else set_theme_mod($key,$value);
    }
    if ('home'===$tab) snowlight_gallery_reindex('hero');
    if ('appearance'===$tab) snowlight_gallery_reindex('wallpaper');
    $redirect_args = array( 'sl_notice' => ! empty( $invalid_fields ) ? 'partial' : ( $reset ? 'reset' : 'saved' ) );
    if ( ! empty( $invalid_fields ) ) {
        $redirect_args['sl_invalid'] = implode( ',', array_slice( array_unique( $invalid_fields ), 0, 20 ) );
    }
    wp_safe_redirect( add_query_arg( $redirect_args, snowlight_admin_page_url( $tab ) ) );
    exit;
}
add_action('admin_post_snowlight_admin_save','snowlight_admin_save');

add_action('admin_menu',static function(){
    add_theme_page( __( 'SnowLight 设置', 'snowlight' ), __( 'SnowLight', 'snowlight' ), 'edit_theme_options', 'snowlight-settings', 'snowlight_admin_render' );
});
add_action('admin_enqueue_scripts',static function($hook) {
    if ('appearance_page_snowlight-settings' !== $hook) return;
    $tab=snowlight_admin_tab(isset($_GET['tab'])?wp_unslash($_GET['tab']):'overview');
    $css='assets/css/admin-settings.css';$js='assets/js/admin-settings.js';
    wp_enqueue_style('snowlight-settings-admin',get_template_directory_uri().'/'.$css,array(),snowlight_asset_version(get_template_directory().'/'.$css,'1.0'));
    if (in_array($tab,array('identity','home','showcase','appearance'),true) && current_user_can('upload_files')) wp_enqueue_media();
    wp_enqueue_script('snowlight-settings-admin',get_template_directory_uri().'/'.$js,array(),snowlight_asset_version(get_template_directory().'/'.$js,'1.0'),true);
    wp_localize_script('snowlight-settings-admin','snowlightAdminI18n',array('choose'=>__('选择图片','snowlight'),'select'=>__('使用此图片','snowlight'),'empty'=>__('未选择图片','snowlight'),'galleryChoose'=>__('多选媒体库图片','snowlight'),'galleryCount'=>__('已选择 %d 张','snowlight'),'galleryLimit'=>__('最多选择 60 张图片。','snowlight'),'iconInvalid'=>__('站点图标需为至少 512×512 的正方形图片。','snowlight')));
    if ('showcase'===$tab) {
        $sc_js='assets/js/admin-showcase.js';
        wp_enqueue_script('snowlight-showcase-admin',get_template_directory_uri().'/'.$sc_js,array('snowlight-settings-admin'),snowlight_asset_version(get_template_directory().'/'.$sc_js,'1.0'),true);
        wp_localize_script('snowlight-showcase-admin','snowlightShowcaseAdminI18n',array(
            'chooseImage'=>__('选择图片','snowlight'),
            'useImage'=>__('使用此图片','snowlight'),
            'emptyImage'=>__('未选择图片','snowlight'),
            'unnamedSection'=>__('未命名展示区','snowlight'),
            'unnamedCard'=>__('未命名卡片','snowlight'),
            'enabled'=>__('已启用','snowlight'),
            'disabled'=>__('已停用','snowlight'),
            'posBefore'=>__('头图之后','snowlight'),
            'posAfter'=>__('文章之后','snowlight'),
            'sectionsCount'=>__('已配置 %1$d / %2$d 组','snowlight'),
            'cardsCount'=>__('%d 张卡片','snowlight'),
            'cardsLimit'=>__('（%1$d / %2$d）','snowlight'),
            'sectionAdded'=>__('已添加展示区。','snowlight'),
            'sectionDeleted'=>__('已移除展示区，保存后生效。','snowlight'),
            'sectionMoved'=>__('已调整展示区顺序。','snowlight'),
            'cardAdded'=>__('已添加卡片。','snowlight'),
            'cardDeleted'=>__('已移除卡片，保存后生效。','snowlight'),
            'cardMoved'=>__('已调整卡片顺序。','snowlight'),
        ));
    }
});

function snowlight_admin_render_field( $key, $spec, $is_invalid = false ) {
    $v=snowlight_admin_get_value($key,$spec);
    $id='sl-setting-'.$key;$name='sl_settings['.$key.']';
    $context = snowlight_admin_field_context_label( $spec );
    echo '<div class="sl-admin-field'.($is_invalid?' sl-admin-field--invalid':'').'" data-sl-setting="'.esc_attr($key).'"><div class="sl-admin-field-copy">';
    if (in_array($spec['type'],array('media','gallery'),true)) echo '<span class="sl-admin-label" id="'.esc_attr($id.'-label').'">'.esc_html($spec['label']).'</span>';
    else echo '<label for="'.esc_attr('richtext'===$spec['type']?'sl_footer_content':$id).'">'.esc_html($spec['label']).'</label>';
    if ($spec['description']) echo '<p id="'.esc_attr($id.'-help').'">'.esc_html($spec['description']).'</p>';
    echo '</div><div class="sl-admin-field-input">';
    $described = $spec['description'] ? ' aria-describedby="'.esc_attr($id.'-help').'"' : '';
    if (isset($spec['slide']) && 'media'!==$spec['type']) $described .= ' aria-label="'.esc_attr($context).'"';
    if ('check'===$spec['type']) {
        echo '<input type="hidden" name="'.esc_attr($name).'" value="0"><input class="sl-admin-toggle" type="checkbox" role="switch" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="1"'.checked((bool)$v,true,false).$described.'>';
    } elseif ('snowlight_hero_editorial_background'===$key) {
        $color=snowlight_sanitize_editorial_background($v);
        echo '<div class="sl-admin-palette-accent" data-sl-editorial-color><input type="text" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($color).'" placeholder="#26394A" maxlength="7" pattern="#[0-9A-Fa-f]{6}" data-sl-editorial-hex'.$described.'>';
        echo '<input type="color" value="'.esc_attr($color ?: '#26394a').'" data-sl-editorial-picker aria-label="'.esc_attr__('选择背景底色','snowlight').'">';
        echo '<button type="button" class="button" data-sl-editorial-clear>'.esc_html__('清除','snowlight').'</button></div>';
    } elseif ('snowlight_palette_accent'===$key) {
        $accent = snowlight_sanitize_palette_accent($v);
        $presets = snowlight_palette_presets();
        $default_accent = $presets[snowlight_sanitize_palette(get_theme_mod('snowlight_palette','snow'))]['light'][6];
        echo '<div class="sl-admin-palette-accent" data-sl-palette-accent><input type="text" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($accent).'" placeholder="#2D6C96" maxlength="7" pattern="#[0-9A-Fa-f]{6}" data-sl-palette-hex'.$described.'>';
        echo '<input type="color" value="'.esc_attr($accent ?: $default_accent).'" data-sl-palette-picker aria-label="'.esc_attr__('选择强调色','snowlight').'">';
        echo '<button type="button" class="button" data-sl-palette-clear>'.esc_html__('清除','snowlight').'</button></div>';
    } elseif ('select'===$spec['type']) {
        $is_palette = 'snowlight_palette'===$key;
        $presets = $is_palette ? snowlight_palette_presets() : array();
        echo '<select id="'.esc_attr($id).'" name="'.esc_attr($name).'"'.$described.'>';
        foreach($spec['choices'] as $k=>$label) {
            $attrs = '';
            if($is_palette && isset($presets[$k])) {
                foreach(array('light','dark') as $scheme) {
                    $colors=$presets[$k][$scheme];
                    $attrs .= ' data-sl-'.$scheme.'-bg="'.esc_attr($colors[0]).'" data-sl-'.$scheme.'-text="'.esc_attr($colors[3]).'" data-sl-'.$scheme.'-accent="'.esc_attr($colors[6]).'"';
                }
            }
            echo '<option value="'.esc_attr($k).'"'.selected((string)$v,(string)$k,false).$attrs.'>'.esc_html($label).'</option>';
        }
        echo '</select>';
        if($is_palette) {
            $chosen=$presets[snowlight_sanitize_palette($v)];
            echo '<p class="description sl-admin-palette-preview-title">'.esc_html__('预设配色预览','snowlight').'</p>';
            echo '<div class="sl-admin-palette-preview" data-sl-palette-preview role="group" aria-label="'.esc_attr__('预设配色预览','snowlight').'">';
            foreach(array('light'=>__('浅色预览','snowlight'),'dark'=>__('深色预览','snowlight')) as $scheme=>$preview_label) {
                $colors=$chosen[$scheme];
                echo '<div class="sl-admin-palette-swatch" data-sl-palette-swatch="'.esc_attr($scheme).'" style="background:'.esc_attr($colors[0]).';color:'.esc_attr($colors[3]).';border-color:'.esc_attr($colors[6]).'"><span data-sl-palette-dot style="background:'.esc_attr($colors[6]).'"></span><span>'.esc_html($preview_label).'</span></div>';
            }
            echo '</div><p class="description">'.esc_html__('自定义强调色将在保存后生效，并自动调整对比度；上方仅预览预设颜色。','snowlight').'</p>';
        }
    } elseif ('gallery'===$spec['type']) {
        $ids=array_filter(array_map('absint',explode(',',is_string($v)?$v:'')));
        echo '<div class="sl-admin-gallery" data-sl-gallery role="group" aria-labelledby="'.esc_attr($id.'-label').'"'.$described.'><input type="hidden" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr(implode(',',$ids)).'">';
        echo '<div class="sl-admin-gallery-preview" data-sl-gallery-preview>';
        foreach(array_slice($ids,0,8) as $image_id) { if ($preview=wp_get_attachment_image_url($image_id,'thumbnail')) echo '<img src="'.esc_url($preview).'" alt="">'; }
        echo '</div><p data-sl-gallery-count aria-live="polite">'.esc_html(sprintf(__('已选择 %d 张','snowlight'),count($ids))).'</p>';
        if(current_user_can('upload_files')) echo '<button type="button" class="button" data-sl-gallery-choose>'.esc_html__('多选媒体库图片','snowlight').'</button> ';
        echo '<button type="button" class="button" data-sl-gallery-clear>'.esc_html__('清空','snowlight').'</button></div>';
    } elseif ('media'===$spec['type']) {
        $attachment=absint($v);$preview=$attachment?wp_get_attachment_image_url($attachment,'thumbnail'):'';
        $fallback = 'custom_logo' === $key ? wp_get_attachment_image_url(snowlight_inherited_site_icon_id(),'thumbnail') : '';
        if (!$preview && $fallback) $preview = $fallback;
        echo '<div class="sl-admin-media" data-sl-media role="group" aria-labelledby="'.esc_attr($id.'-label').'"'.('site_icon'===$key?' data-sl-square="512"':'').($fallback?' data-sl-fallback="'.esc_url($fallback).'"':'').$described.'><input type="hidden" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($attachment).'">';
        echo '<div class="sl-admin-media-preview" data-sl-preview aria-live="polite">';
        if ($preview) echo '<img src="'.esc_url($preview).'" alt="">'; else echo '<span>'.esc_html__('未选择图片','snowlight').'</span>';
        echo '</div><div class="sl-admin-media-actions">';
        if(current_user_can('upload_files')) echo '<button type="button" class="button" data-sl-choose aria-label="'.esc_attr(sprintf(__('选择图片：%s','snowlight'),$context)).'">'.esc_html__('选择图片','snowlight').'</button>';
        echo '<button type="button" class="button" data-sl-remove aria-label="'.esc_attr(sprintf(__('移除：%s','snowlight'),$context)).'">'.esc_html__('移除','snowlight').'</button>';
        if('site_icon'===$key) echo '<a href="'.esc_url(add_query_arg('autofocus[section]','title_tagline',admin_url('customize.php'))).'">'.esc_html__('原生裁剪工具','snowlight').'</a>';
        echo '</div><p class="sl-admin-media-error" data-sl-media-error role="alert" hidden></p></div>';
    } elseif ('richtext'===$spec['type']) {
        wp_editor(is_string($v)?$v:'','sl_footer_content',array('textarea_name'=>$name,'textarea_rows'=>6,'media_buttons'=>current_user_can('upload_files'),'teeny'=>true,'quicktags'=>true,'tinymce'=>array('toolbar1'=>'bold italic link unlink bullist numlist undo redo','toolbar2'=>'')));
    } elseif ('textarea'===$spec['type']) {
        echo '<textarea rows="3" id="'.esc_attr($id).'" name="'.esc_attr($name).'"'.$described.'>'.esc_textarea(is_scalar($v)?$v:'').'</textarea>';
    } else {
        $num='number'===$spec['type'];echo '<input type="'.($num?'number':'text').'" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr(is_scalar($v)?$v:'').'"'.$described.($num?' min="'.esc_attr($spec['choices'][0]).'" max="'.esc_attr($spec['choices'][1]).'"':'').'>';
    }
    echo '</div></div>';
}

/**
 * Report published pages whose previous template is not available.
 * Only on the settings overview; never modify saved page assignments.
 */
function snowlight_admin_migration_check() {
    if ( ! current_user_can( 'edit_pages' ) ) return;
    $known = array_merge( array( '', 'default', 'page-archive.php', 'user/page-links.php' ), array_keys( wp_get_theme()->get_page_templates( null, 'page' ) ) );
    $pages = get_posts( array(
        'post_type' => 'page',
        'post_status' => 'publish',
        'posts_per_page' => 21,
        'orderby' => 'ID',
        'order' => 'ASC',
        'no_found_rows' => true,
        'update_post_term_cache' => false,
        'meta_query' => array( array( 'key' => '_wp_page_template', 'value' => $known, 'compare' => 'NOT IN' ) ),
    ) );
    if ( ! $pages ) return;
    $visible = array_filter( array_slice( $pages, 0, 20 ), static function ( $page ) { return current_user_can( 'edit_post', $page->ID ); } );
    if ( ! $visible ) return;
    echo '<section class="notice notice-warning inline sl-admin-migration"><h3>' . esc_html__( '旧页面模板检查', 'snowlight' ) . '</h3>';
    echo '<p>' . esc_html__( '以下已发布页面使用当前主题没有提供的模板。原正文仍可显示；请检查空白页面，必要时重新指定模板或补充内容。不会自动更改页面。', 'snowlight' ) . '</p><ul class="ul-disc">';
    foreach ( $visible as $page ) {
        $edit = get_edit_post_link( $page->ID, 'raw' );
        $title = get_the_title( $page );
        echo '<li>';
        if ( $edit ) echo '<a href="' . esc_url( $edit ) . '">' . esc_html( $title ?: '#' . $page->ID ) . '</a>';
        else echo esc_html( $title ?: '#' . $page->ID );
        echo ' <code>' . esc_html( get_page_template_slug( $page ) ) . '</code></li>';
    }
    echo '</ul>';
    if ( count( $pages ) > 20 ) echo '<p>' . esc_html__( '仅显示前 20 条，请在页面列表中继续检查。', 'snowlight' ) . '</p>';
    echo '</section>';
}

function snowlight_admin_render() {
    if (!current_user_can('edit_theme_options')) wp_die(esc_html__('You do not have permission to edit theme options.'));
    $tab=snowlight_admin_tab(isset($_GET['tab'])?wp_unslash($_GET['tab']):'overview');$tabs=snowlight_admin_tabs();$theme=wp_get_theme();
    $notice=isset($_GET['sl_notice'])&&is_string($_GET['sl_notice'])?sanitize_key(wp_unslash($_GET['sl_notice'])):'';
    $notices=array('saved'=>__('设置已保存。','snowlight'),'reset'=>__('当前分组已恢复默认值。','snowlight'),'partial'=>__('部分值无效，已保留原设置；其他有效值已保存。','snowlight'),'confirm'=>__('请先确认恢复当前分组。','snowlight'));
    $invalid_keys=array();
    $invalid_labels=array();
    if ('partial'===$notice && isset($_GET['sl_invalid']) && is_string($_GET['sl_invalid'])) {
        $tab_fields=snowlight_admin_fields($tab);
        foreach (explode(',',wp_unslash($_GET['sl_invalid'])) as $raw_key) {
            $clean_key=sanitize_key($raw_key);
            if (''!==$clean_key && isset($tab_fields[$clean_key]) && !in_array($clean_key,$invalid_keys,true)) {
                $invalid_keys[]=$clean_key;
                $invalid_labels[]=snowlight_admin_field_context_label($tab_fields[$clean_key]);
            }
        }
    }
    echo '<div class="wrap sl-admin"><header class="sl-admin-hero"><div><p class="sl-admin-kicker">SNOWLIGHT · WORDPRESS</p><h1>'.esc_html__('主题设置','snowlight').'</h1><p>'.esc_html__('把站点外观和阅读体验集中在这里。更改与 WordPress 原生自定义器自动同步。','snowlight').'</p></div><div class="sl-admin-version">'.esc_html($theme->get('Version')).'</div></header>';
    if(isset($notices[$notice])) {
        $warn=in_array($notice,array('partial','confirm'),true);
        echo '<div class="notice '.($warn?'notice-warning':'notice-success').' inline" role="'.($warn?'alert':'status').'"><p>'.esc_html($notices[$notice]).'</p>';
        if(!empty($invalid_labels))echo '<p><strong>'.esc_html(sprintf(__('无效设置项：%s','snowlight'),implode(__('、','snowlight'),$invalid_labels))).'</strong></p>';
        echo '</div>';
    }
    echo '<div class="sl-admin-shell"><nav class="sl-admin-nav" aria-label="'.esc_attr__('主题设置','snowlight').'">';
    foreach($tabs as $k=>$details)echo '<a href="'.esc_url(snowlight_admin_page_url($k)).'"'.($k===$tab?' aria-current="page"':'').'><span class="dashicons '.esc_attr($details[1]).'" aria-hidden="true"></span>'.esc_html($details[0]).'</a>';
    echo '</nav><div class="sl-admin-content"><h2>'.esc_html($tabs[$tab][0]).'</h2>';
    if('overview'===$tab){
        echo '<p class="description">'.esc_html__('从常用选项开始，所有设置保存至 WordPress 原有数据。','snowlight').'</p><div class="sl-admin-summary">';
        foreach(array(__('主题版本','snowlight')=>$theme->get('Version'),'WordPress'=>get_bloginfo('version'),'PHP'=>PHP_VERSION,__('站点语言','snowlight')=>get_locale()) as $label=>$value)echo '<div class="sl-admin-card"><span>'.esc_html($label).'</span><strong>'.esc_html($value).'</strong></div>';
        echo '</div>';
        snowlight_admin_migration_check();
        echo '<div class="sl-admin-shortcuts">';
        foreach($tabs as $k=>$details){if(in_array($k,array('overview','performance'),true))continue;echo '<a class="sl-admin-card" href="'.esc_url(snowlight_admin_page_url($k)).'"><span class="dashicons '.esc_attr($details[1]).'" aria-hidden="true"></span><strong>'.esc_html($details[0]).'</strong><span aria-hidden="true">→</span></a>';}
        echo '</div><div class="sl-admin-links"><a class="button" href="'.esc_url(admin_url('customize.php')).'">'.esc_html__('实时自定义','snowlight').'</a><a class="button" href="'.esc_url(home_url('/')).'" target="_blank" rel="noopener">'.esc_html__('查看站点','snowlight').'</a></div>';
    } elseif('showcase'===$tab){
        snowlight_showcase_admin_render();
    } elseif('ai'===$tab){
        snowlight_ai_admin_render();
    } elseif('updates'===$tab){
        snowlight_update_settings_render();
    } elseif('performance'===$tab){
        $cdn_status = function_exists( 'snowlight_cdn_status' ) ? snowlight_cdn_status() : array( 'mode' => 'local', 'active' => false, 'reason' => 'disabled', 'version' => '' );
        $cdn_reason_labels = array(
            'disabled'            => __( '仅本站（默认）', 'snowlight' ),
            'script_debug'        => __( '已回退本站（调试模式）', 'snowlight' ),
            'unreleased_version'  => __( '已回退本站（非正式版本）', 'snowlight' ),
            'dev_checkout'        => __( '已回退本站（开发目录）', 'snowlight' ),
            'invalid_custom_base' => __( '已回退本站（前缀未配置）', 'snowlight' ),
        );
        if ( ! empty( $cdn_status['active'] ) ) {
            $cdn_card_val = 'jsdelivr' === $cdn_status['mode']
                ? sprintf( /* translators: %s: theme release version. */ __( 'jsDelivr v%s', 'snowlight' ), $cdn_status['version'] )
                : __( '自定义 HTTPS 前缀', 'snowlight' );
        } else {
            $cdn_card_val = $cdn_reason_labels[ $cdn_status['reason'] ?? 'disabled' ] ?? __( '仅本站（默认）', 'snowlight' );
        }
        echo '<div class="sl-admin-summary">';
        foreach(array(__('静态资源','snowlight')=>(defined('SCRIPT_DEBUG')&&SCRIPT_DEBUG?__('调试模式','snowlight'):__('生产模式','snowlight')),__('静态 CDN','snowlight')=>$cdn_card_val,__('图片查看器','snowlight')=>get_theme_mod('snowlight_image_viewer_enabled',true)?__('开启','snowlight'):__('关闭','snowlight'),__('页面缓存','snowlight')=>(defined('WP_CACHE')&&WP_CACHE?__('已启用配置','snowlight'):__('未启用配置','snowlight')),__('运行环境','snowlight')=>'PHP '.PHP_VERSION) as $label=>$v)echo '<div class="sl-admin-card"><span>'.esc_html($label).'</span><strong>'.esc_html($v).'</strong></div>';
        echo '</div><p>'.esc_html__('主题按页面类型加载资源，图片查看器不预加载原图。下方可按需开启非关键静态资源的 CDN 加速，不会影响站点自身服务器或反向代理 CDN。','snowlight').'</p>';
        if(current_user_can('view_site_health_checks'))echo '<p><a class="button" href="'.esc_url(admin_url('site-health.php')).'">'.esc_html__('站点健康','snowlight').'</a></p>';
        echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="snowlight_admin_save"><input type="hidden" name="sl_tab" value="performance">';
        wp_nonce_field('snowlight_admin_save');
        foreach(snowlight_admin_fields('performance') as $key=>$spec){ snowlight_admin_render_field($key,$spec,in_array($key,$invalid_keys,true)); }
        echo '<div class="sl-admin-save"><button type="submit" class="button button-primary">'.esc_html__('保存更改','snowlight').'</button>';
        echo '<div class="sl-admin-reset"><label><input type="checkbox" name="sl_confirm_reset" value="1"> '.esc_html__('仅恢复当前分组','snowlight').'</label><button name="sl_reset" value="1" type="submit" class="button">'.esc_html__('恢复默认','snowlight').'</button></div>';
        echo '</div></form>';
    }else{
        if('appearance'===$tab && function_exists('snowlight_detect_external_avatar_provider')){
            $provider = snowlight_detect_external_avatar_provider();
            echo '<div class="sl-admin-identity"><div><strong>'.esc_html__('站内用户头像','snowlight').'</strong><p>';
            if (!empty($provider['detected'])) {
                echo esc_html(sprintf(/* translators: %s: detected avatar plugin or provider name. */ __('已检测到站内头像提供者（%s），主题不注册重复的资料页头像编辑入口，也不覆盖其值。','snowlight'), $provider['name']));
            } else {
                echo esc_html__('未检测到第三方头像插件。具备上传权限的用户可在 WordPress 个人资料页直接选择、裁剪或移除站内头像。','snowlight');
            }
            echo '</p></div>';
            if (empty($provider['detected'])) {
                echo '<a class="button" href="'.esc_url(admin_url('profile.php')).'">'.esc_html__('编辑个人资料头像','snowlight').'</a>';
            }
            echo '</div>';
        }
        if('identity'===$tab){
            echo '<div class="sl-admin-identity"><div><strong>'.esc_html(get_bloginfo('name')).'</strong><p>'.esc_html(get_bloginfo('description')).'</p></div>';
            if(current_user_can('manage_options'))echo '<a class="button" href="'.esc_url(admin_url('options-general.php')).'">'.esc_html__('常规设置','snowlight').'</a>';
            echo '</div><h3>'.esc_html__('原生导航菜单','snowlight').'</h3><div class="sl-admin-menu-list">';
            $locations=get_nav_menu_locations();
            foreach(get_registered_nav_menus() as $location=>$label){
                $m=isset($locations[$location])?wp_get_nav_menu_object($locations[$location]):false;
                echo '<div><span>'.esc_html($label).'</span><strong>'.esc_html($m?$m->name:__('未分配','snowlight')).'</strong></div>';
            }
            echo '</div><p><a class="button" href="'.esc_url(admin_url('nav-menus.php')).'">'.esc_html__('菜单','snowlight').'</a></p>';
        }
        if('comments'===$tab && current_user_can('manage_options'))echo '<p><a class="button" href="'.esc_url(admin_url('options-discussion.php')).'">'.esc_html__('讨论设置','snowlight').'</a></p>';
        echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="snowlight_admin_save"><input type="hidden" name="sl_tab" value="'.esc_attr($tab).'">';
        wp_nonce_field('snowlight_admin_save');
        if('home'===$tab)echo '<div class="sl-admin-form-toolbar"><button type="submit" class="button button-primary">'.esc_html__('保存更改','snowlight').'</button></div>';
        $slide=0;$carousel=false;
        $hero_style = snowlight_hero_get_style();
        $wallpaper_follow = snowlight_wallpaper_is_follow_mode_selected();
        foreach(snowlight_admin_fields($tab) as $key=>$spec){
            if('snowlight_hero_slide_count'===$key){
                $carousel=true;echo '<details class="sl-admin-carousel" id="sl-admin-carousel"'.('slideshow'===$hero_style?' open':'').'><summary>'.esc_html__('轮播公告配置（3–5 张）','snowlight').'</summary>';
            }
            if(isset($spec['slide']) && $spec['slide']!==$slide){
                if($slide)echo '</details>';
                $slide=$spec['slide'];echo '<details class="sl-admin-slide"><summary>'.esc_html(sprintf(__('幻灯片 %d','snowlight'),$slide)).'</summary>';
            }
            snowlight_admin_render_field($key,$spec,in_array($key,$invalid_keys,true));
            if('appearance'===$tab && 'snowlight_wallpaper_source'===$key){
                $wp_sync_active = __( '已开启全屏连贯模式：首页电影感全幅图与全站背景将共用同一张封面图，独立背景设置已保留但暂不生效。内页将跟随已明确配置的首页封面图源；若首页仅使用自动精选文章配图，内页保持默认纯色背景。', 'snowlight' );
                $wp_sync_slideshow = __( '模式互斥：当前首页头图样式为“公告 / 活动轮播”，与“跟随首页封面（全屏）”互斥。当前已安全回退为默认纯色背景，独立背景设置已保留但暂不生效。请前往“首页”切换为“电影感全幅图”，或在此改用独立背景图源。', 'snowlight' );
                $wp_sync_other = __( '提示：“跟随首页封面（全屏）”仅在首页头图样式为“电影感全幅图”时生效。当前已安全回退为默认纯色背景，独立背景设置已保留但暂不生效。请前往“首页”切换为“电影感全幅图”，或在此改用独立背景图源。', 'snowlight' );
                $wp_sync_msg = 'cinematic' === $hero_style ? $wp_sync_active : ( 'slideshow' === $hero_style ? $wp_sync_slideshow : $wp_sync_other );
                $wp_sync_warn = 'cinematic' !== $hero_style;
                echo '<div class="sl-admin-sync-note'.($wp_sync_warn?' sl-admin-sync-note--warn':'').'" data-sl-wallpaper-sync-note data-hero-style="'.esc_attr($hero_style).'" data-msg-active="'.esc_attr($wp_sync_active).'" data-msg-slideshow="'.esc_attr($wp_sync_slideshow).'" data-msg-other="'.esc_attr($wp_sync_other).'" role="'.($wp_sync_warn?'alert':'status').'"'.($wallpaper_follow?'':' hidden').'><p data-sl-sync-text>'.esc_html($wp_sync_msg).'</p><p><a href="'.esc_url(snowlight_admin_page_url('home')).'">'.esc_html__('前往首页设置','snowlight').'</a></p></div>';
            }
            if('home'===$tab && 'snowlight_hero_style'===$key){
                $home_sync_active = __( '外观当前已开启“跟随首页封面（全屏）”：首页电影感全幅图将与页面背景连贯共用同一张封面图。', 'snowlight' );
                $home_sync_slideshow = __( '模式互斥：外观当前设为“跟随首页封面（全屏）”，与“公告 / 活动轮播”互斥。使用轮播时全站背景将安全回退为默认纯色背景（独立背景设置保留但不生效），直到切回“电影感全幅图”或更改外观背景图源。', 'snowlight' );
                $home_sync_other = __( '提示：外观当前设为“跟随首页封面（全屏）”，仅在“电影感全幅图”下连贯生效；当前头图样式下全站背景将安全回退为默认纯色背景。', 'snowlight' );
                $home_sync_msg = 'cinematic' === $hero_style ? $home_sync_active : ( 'slideshow' === $hero_style ? $home_sync_slideshow : $home_sync_other );
                $home_sync_warn = 'cinematic' !== $hero_style;
                echo '<div class="sl-admin-sync-note'.($home_sync_warn?' sl-admin-sync-note--warn':'').'" data-sl-hero-sync-note data-wallpaper-follow="'.($wallpaper_follow?'1':'0').'" data-msg-active="'.esc_attr($home_sync_active).'" data-msg-slideshow="'.esc_attr($home_sync_slideshow).'" data-msg-other="'.esc_attr($home_sync_other).'" role="'.($home_sync_warn?'alert':'status').'"'.($wallpaper_follow?'':' hidden').'><p data-sl-sync-text>'.esc_html($home_sync_msg).'</p><p><a href="'.esc_url(snowlight_admin_page_url('appearance')).'">'.esc_html__('前往外观设置','snowlight').'</a></p></div>';
            }
        }
        if($slide)echo '</details>';
        if($carousel)echo '</details>';
        echo '<div class="sl-admin-save"><button type="submit" class="button button-primary">'.esc_html__('保存更改','snowlight').'</button>';
        if('identity'!==$tab)echo '<div class="sl-admin-reset"><label><input type="checkbox" name="sl_confirm_reset" value="1"> '.esc_html__('仅恢复当前分组','snowlight').'</label><button name="sl_reset" value="1" type="submit" class="button">'.esc_html__('恢复默认','snowlight').'</button></div>';
        echo '</div></form>';
    }
    echo '</div></div></div>';
}
