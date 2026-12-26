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
        'home' => array( __( '首页与外观', 'snowlight' ), 'dashicons-admin-home' ),
        'reading' => array( __( '阅读', 'snowlight' ), 'dashicons-book-alt' ),
        'comments' => array( __( '评论', 'snowlight' ), 'dashicons-admin-comments' ),
        'performance' => array( __( '性能', 'snowlight' ), 'dashicons-performance' ),
    );
    if (current_user_can('manage_options')) $tabs['login'] = array( __( '登录设置', 'snowlight' ), 'dashicons-lock' );
    if (current_user_can('manage_options')) $tabs['ai'] = array( __('AI 功能','snowlight'), 'dashicons-format-aside' );
    if (snowlight_update_settings_access()) $tabs['updates'] = array( __('更新设置','snowlight'), 'dashicons-update' );
    if ( snowlight_backup_access() ) $tabs['backup'] = array( __( '备份与恢复', 'snowlight' ), 'dashicons-backup' );
    return $tabs;
}

function snowlight_admin_tab( $raw ) {
    if ( in_array( $raw, array( 'appearance', 'showcase' ), true ) ) return 'home';
    $tabs = snowlight_admin_tabs();
    return is_string( $raw ) && isset( $tabs[$raw] ) ? $raw : 'overview';
}

function snowlight_admin_field( $label, $type, $default, $sanitize, $description = '', $choices = array() ) {
    return compact( 'label', 'type', 'default', 'sanitize', 'description', 'choices' );
}

function snowlight_admin_gallery_fields( $scope, $allow_gallery = true ) {
    $choices = array(
        'media'    => __( '固定图片', 'snowlight' ),
        'external' => __( '外部地址', 'snowlight' ),
    );
    if ( $allow_gallery ) {
        $choices = array(
            'media'    => $choices['media'],
            'gallery'  => __( '图库', 'snowlight' ),
            'external' => $choices['external'],
        );
    }
    $source_label    = __( '图片来源', 'snowlight' );
    $source_desc     = '';
    $source_sanitize = 'snowlight_gallery_source';
    $gallery_sanitize = 'snowlight_gallery_csv_hero';
    $gallery_desc    = __( '从媒体库多选，最多60张（支持 JPEG、PNG、WebP、AVIF、GIF）。横图和竖图会智能匹配设备。', 'snowlight' );
    if ( 'hero' === $scope ) {
        $source_label = __( '图片来源', 'snowlight' );
        $source_desc  = __( '选好图片后，两种模式都会优先使用这张图和站点文字。', 'snowlight' );
    } elseif ( 'wallpaper' === $scope ) {
        $source_label     = __( '全站背景图源', 'snowlight' );
        $source_desc      = __( '选择独立背景，或沿用首页的电影感封面。', 'snowlight' );
        $choices['follow_hero'] = __( '跟随封面（全屏）', 'snowlight' );
        $choices['follow_hero_compact'] = __( '跟随封面（半屏）', 'snowlight' );
        $source_sanitize  = 'snowlight_wallpaper_sanitize_source';
        $gallery_sanitize = 'snowlight_gallery_csv_wallpaper';
        $gallery_desc     = __( '从媒体库多选，最多60张（支持 JPEG、PNG、WebP、AVIF，不支持 SVG 与 GIF）。横图和竖图会智能匹配设备。', 'snowlight' );
    }
    $prefix = 'snowlight_' . $scope . '_';
    $out = array(
        $prefix . 'source' => snowlight_admin_field( $source_label, 'select', 'media', $source_sanitize, $source_desc, $choices ),
    );
    if ( $allow_gallery ) {
        $out[ $prefix . 'gallery_ids' ] = snowlight_admin_field( __( '图库', 'snowlight' ), 'gallery', '', $gallery_sanitize, $gallery_desc );
    }
    $out[ $prefix . 'external_url' ] = snowlight_admin_field( __( '桌面端 HTTPS 图片 / API 地址', 'snowlight' ), 'image_url', '', 'snowlight_gallery_external_url', __( '由访客浏览器加载，会向外部服务发起请求。', 'snowlight' ) );
    $out[ $prefix . 'external_mobile_url' ] = snowlight_admin_field( __( '移动端 HTTPS 地址（可选）', 'snowlight' ), 'image_url', '', 'snowlight_gallery_external_url', __( '留空沿用桌面端地址。', 'snowlight' ) );
    return $out;
}
function snowlight_admin_fields( $tab ) {
    $f = 'snowlight_admin_field';
    switch ( $tab ) {
        case 'login':
            if ( ! current_user_can( 'manage_options' ) ) return array();
            $choice = static function ( $title, $default, $options, $hint = '' ) use ( $f ) {
                $clean = static function ( $value ) use ( $options, $default ) {
                    return is_string( $value ) && isset( $options[ $value ] ) ? $value : $default;
                };
                return $f( $title, 'select', $default, $clean, $hint, $options );
            };
            return array(
                'snowlight_login_design' => $choice( __( '登录页外观', 'snowlight' ), 'snowlight', array(
                    'snowlight' => 'SnowLight', 'native' => __( 'WordPress 原生', 'snowlight' ),
                ) ),
                'snowlight_login_logo' => $choice( __( '登录页标志', 'snowlight' ), 'site', array(
                    'site' => __( '站点标志或图标', 'snowlight' ), 'media' => __( '自选图片', 'snowlight' ), 'wordpress' => 'WordPress',
                ) ),
                'snowlight_login_logo_id' => $f( __( '标志图片', 'snowlight' ), 'media', 0, 'snowlight_login_logo_id' ),
                'snowlight_login_background' => $choice( __( '登录页背景', 'snowlight' ), 'hero', array(
                    'hero' => __( '沿用首页封面', 'snowlight' ), 'media' => __( '固定图片', 'snowlight' ),
                    'gallery' => __( '图库随机', 'snowlight' ), 'external' => __( '外部地址', 'snowlight' ), 'none' => __( '无背景图', 'snowlight' ),
                ), __( '首页使用轮播时，每次打开登录页只选一张。', 'snowlight' ) ),
                'snowlight_login_image' => $f( __( '背景图片', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id' ),
                'snowlight_login_gallery_ids' => $f( __( '图库', 'snowlight' ), 'gallery', '', 'snowlight_gallery_csv_hero' ),
                'snowlight_login_external_url' => $f( __( 'HTTPS 图片地址', 'snowlight' ), 'image_url', '', 'snowlight_gallery_external_url', __( '由访客浏览器加载，会向外部服务发起请求。', 'snowlight' ) ),
                'snowlight_passkeys' => $f( __( '通行密钥', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox',
                    __( '用户可在个人资料中添加，登录时通过设备验证。密码登录始终可用。', 'snowlight' ) ),
                'snowlight_passkey_username' => $f( __( '先输入用户名或邮箱', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox',
                    __( '关闭后，可直接在设备上选择已绑定的通行密钥。密码登录仍需用户名或邮箱。', 'snowlight' ) ),
                'snowlight_login_method' => $choice( __( '默认登录方式', 'snowlight' ), 'passkey', array(
                    'passkey' => __( '通行密钥', 'snowlight' ), 'password' => __( '密码', 'snowlight' ),
                ) ),
                'snowlight_login_captcha_mode' => $f( __( '登录人机验证', 'snowlight' ), 'select', 'off', 'snowlight_captcha_mode_sanitize',
                    __( '同时用于密码和通行密钥登录，与评论验证分开。内置验证可拦截简单脚本，Turnstile 会连接 Cloudflare。', 'snowlight' ),
                    snowlight_captcha_fields()['snowlight_captcha_mode']['choices'] ),
                'snowlight_login_site_key' => $f( __( '登录页站点公钥', 'snowlight' ), 'text', '', 'snowlight_turnstile_key_shape',
                    __( '请填写登录页的 Turnstile 密钥。保存后，请保持后台登录，在隐私窗口测试。', 'snowlight' ) ),
            );
        case 'identity':
            $out = array(
                'site_icon' => $f( __( '站点图标', 'snowlight' ), 'media', 0, 'snowlight_admin_sanitize_site_icon', __( '浏览器标签与设备快捷方式使用的 WordPress 原生图标。建议选择至少 512×512 的正方形图片。', 'snowlight' ) ),
                'snowlight_use_site_icon_as_logo' => $f( __( '站点标志', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox' ),
                'custom_logo' => $f( __( '站点标志', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id', __( '自定义标志优先。未选图片时，默认使用站点图标；没有图标时显示站点名称。', 'snowlight' ) ),
                'snowlight_home_share_image' => $f( __( '首页 SEO 预览图', 'snowlight' ), 'media', 0, 'snowlight_sanitize_home_share_image', __( '只用于首页分享，与封面和背景无关。启用 SEO 插件时请在插件中设置。Google 会自行选择预览图。', 'snowlight' ) ),
            );
            if ( ! current_user_can( 'manage_options' ) ) unset( $out['site_icon'] );
            return $out;
        case 'home':
            $out = array(
                'snowlight_hero_display' => $f(
                    __( '封面内容', 'snowlight' ),
                    'select',
                    'auto',
                    'snowlight_sanitize_hero_display',
                    __( '首页显示最新文章时，自动精选会展示首篇有特色图片的公开文章。选「站点封面」可改用站点名称和副标题。', 'snowlight' ),
                    array(
                        'auto'     => __( '自动精选文章', 'snowlight' ),
                        'branding' => __( '站点封面', 'snowlight' ),
                    )
                ),
                'snowlight_hero_style' => $f(
                    __( '图文排列', 'snowlight' ),
                    'select',
                    'classic',
                    'snowlight_hero_sanitize_style',
                    __( '经典版在图片上显示标题，电影感全幅图将文字居中，编辑分栏式把图文分开。要展示多张图片，请选轮播。', 'snowlight' ),
                    snowlight_hero_get_style_choices()
                ),
                'snowlight_hero_editorial_background' => $f(
                    __( '分栏背景色', 'snowlight' ),
                    'text',
                    '',
                    'snowlight_sanitize_editorial_background',
                    __( '留空沿用站点配色，也可输入十六进制色值，如 #26394A。', 'snowlight' )
                ),
            );
            $hero_gallery = snowlight_admin_gallery_fields( 'hero' );
            $out['snowlight_hero_source'] = $hero_gallery['snowlight_hero_source'];
            $out['snowlight_hero_image'] = $f(
                __( '封面图', 'snowlight' ),
                'media',
                0,
                'snowlight_hero_sanitize_attachment_id',
                __( '留空时，主题会尝试使用文章的特色图片。', 'snowlight' )
            );
            foreach ( array( 'snowlight_hero_gallery_ids', 'snowlight_hero_external_url', 'snowlight_hero_external_mobile_url' ) as $g_key ) {
                if ( isset( $hero_gallery[ $g_key ] ) ) {
                    $out[ $g_key ] = $hero_gallery[ $g_key ];
                }
                if ( 'snowlight_hero_gallery_ids' === $g_key ) {
                    $out['snowlight_hero_playback'] = $f(
                        __( '图库切换方式', 'snowlight' ),
                        'select',
                        'random',
                        'snowlight_gallery_playback',
                        __( '同方向的图片至少有两张时才会切换。跟随封面的背景同步切换。开启减少动态效果后暂停轮播。', 'snowlight' ),
                        array(
                            'random' => __( '每次刷新随机', 'snowlight' ),
                            'timed'  => __( '定时切换，每 30 秒', 'snowlight' ),
                        )
                    );
                }
            }
            $out['snowlight_hero_slide_count'] = $f(
                __( '轮播张数（3–5 张）', 'snowlight' ),
                'select',
                SNOWLIGHT_HERO_SLIDES_MIN,
                'snowlight_hero_sanitize_slide_count',
                __( '每张图片可单独设置文字和链接。没有可用的幻灯片时，改用单图封面。', 'snowlight' ),
                array( 3 => '3', 4 => '4', 5 => '5' )
            );
            $out['snowlight_hero_slideshow_autoplay'] = $f(
                __( '自动轮播', 'snowlight' ),
                'check',
                true,
                'snowlight_hero_sanitize_checkbox',
                __( '鼠标悬停、键盘聚焦或系统要求减少动态效果时暂停。', 'snowlight' )
            );
            $out['snowlight_hero_slideshow_interval'] = $f(
                __( '自动切换间隔（秒）', 'snowlight' ),
                'number',
                SNOWLIGHT_HERO_INTERVAL_DEFAULT,
                'snowlight_hero_sanitize_interval',
                __( '可设置 4–15 秒。', 'snowlight' ),
                array( 4, 15 )
            );
            for ( $i = 1; $i <= SNOWLIGHT_HERO_SLIDES_MAX; ++$i ) {
                $slide_gallery = snowlight_admin_gallery_fields( 'hero_slide_' . $i, false );
                if ( isset( $slide_gallery[ "snowlight_hero_slide_{$i}_source" ] ) ) {
                    $spec = $slide_gallery[ "snowlight_hero_slide_{$i}_source" ];
                    $spec['slide'] = $i;
                    $out[ "snowlight_hero_slide_{$i}_source" ] = $spec;
                }
                $img_spec = $f( __( '图片', 'snowlight' ), 'media', 0, 'snowlight_hero_sanitize_attachment_id' );
                $img_spec['slide'] = $i;
                $out[ "snowlight_hero_slide_{$i}_image" ] = $img_spec;
                foreach ( array( 'external_url', 'external_mobile_url' ) as $sg_suffix ) {
                    $sg_key = "snowlight_hero_slide_{$i}_{$sg_suffix}";
                    if ( isset( $slide_gallery[ $sg_key ] ) ) {
                        $spec = $slide_gallery[ $sg_key ];
                        $spec['slide'] = $i;
                        $out[ $sg_key ] = $spec;
                    }
                }
                foreach ( array(
                    'badge'    => array( __( '标签（可选）', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_short_text' ),
                    'title'    => array( __( '标题', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_title_text' ),
                    'subtitle' => array( __( '副标题（可选）', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_subtitle_text' ),
                    'link'     => array( __( '链接地址', 'snowlight' ), 'text', '', 'snowlight_hero_sanitize_url' ),
                ) as $key => $def ) {
                    $spec = $f( $def[0], $def[1], $def[2], $def[3] );
                    $spec['slide'] = $i;
                    $out[ "snowlight_hero_slide_{$i}_{$key}" ] = $spec;
                }
            }
            $out['snowlight_hero_show_text'] = $f(
                __( '显示封面文字', 'snowlight' ),
                'check',
                true,
                'snowlight_hero_sanitize_checkbox',
                __( '关闭后只显示图片，文字和按钮设置会保留。轮播仍可切换。', 'snowlight' )
            );
            $out['snowlight_hero_title'] = $f(
                __( '封面标题', 'snowlight' ),
                'text',
                '',
                'sanitize_text_field',
                __( '留空使用站点名称。自动精选文章时，这行文字会显示在文章标题上方。', 'snowlight' )
            );
            $out['snowlight_hero_subtitle'] = $f(
                __( '封面副标题', 'snowlight' ),
                'text',
                '',
                'snowlight_hero_sanitize_subtitle_text',
                __( '留空使用站点副标题。精选文章使用文章摘要。', 'snowlight' )
            );
            $out['snowlight_hero_cta_url'] = $f(
                __( '链接地址', 'snowlight' ),
                'text',
                '',
                'snowlight_hero_sanitize_url',
                __( '可填网页地址或站内路径。精选文章会直接链接到文章。', 'snowlight' )
            );
            $out['snowlight_hero_cta_label'] = $f(
                __( '按钮文字', 'snowlight' ),
                'text',
                '',
                'snowlight_hero_sanitize_short_text',
                __( '留空时，点击封面标题即可打开链接。', 'snowlight' )
            );
            $out['snowlight_pagination_mode'] = $f(
                __( '翻页方式', 'snowlight' ),
                'select',
                'numeric',
                'snowlight_sanitize_pagination_mode',
                '',
                array(
                    'numeric'   => __( '数字分页（默认）', 'snowlight' ),
                    'load_more' => __( '“更早的文章”按钮（无刷新追加）', 'snowlight' ),
                )
            );
            return $out + snowlight_admin_fields( 'appearance' );
        case 'appearance':
            $wallpaper_gallery = snowlight_admin_gallery_fields( 'wallpaper' );
            $appearance = array(
                'snowlight_palette' => $f( __( '站点配色', 'snowlight' ), 'select', 'snow', 'snowlight_sanitize_palette', __( '预设同时适配浅色和深色显示；不会改变访客的明暗模式选择。', 'snowlight' ), snowlight_palette_choices() ),
                'snowlight_palette_accent' => $f( __( '自定义强调色（可选）', 'snowlight' ), 'text', '', 'snowlight_sanitize_palette_accent', __( '输入 #RRGGBB，留空沿用配色预设。颜色将自动调整饱和度与明暗对比，以保持阅读清晰。', 'snowlight' ) ),
                'snowlight_glass_strength' => $f(
                    __( '毛玻璃强度', 'snowlight' ),
                    'select',
                    'medium',
                    'snowlight_sanitize_glass_strength',
                    __( '控制手机导航、卡片标签和工具按钮的透明与模糊程度。', 'snowlight' ),
                    array(
                        'off'    => __( '关闭（纯色）', 'snowlight' ),
                        'light'  => __( '轻柔', 'snowlight' ),
                        'medium' => __( '适中（默认）', 'snowlight' ),
                        'high'   => __( '增强', 'snowlight' ),
                    )
                ),
            );
            foreach ( $wallpaper_gallery as $w_key => $w_spec ) {
                $appearance[ $w_key ] = $w_spec;
                if ( 'snowlight_wallpaper_gallery_ids' === $w_key ) {
                    $appearance['snowlight_wallpaper_playback'] = $f(
                        __( '图库切换方式', 'snowlight' ),
                        'select',
                        'random',
                        'snowlight_gallery_playback',
                        __( '同方向的图片至少有两张时才会切换。开启减少动态效果后暂停轮播。', 'snowlight' ),
                        array(
                            'random' => __( '每次刷新随机', 'snowlight' ),
                            'timed'  => __( '定时切换，每 30 秒', 'snowlight' ),
                        )
                    );
                }
            }
            return $appearance + array(
                'snowlight_wallpaper_id' => $f( __( '站点背景壁纸', 'snowlight' ), 'media', 0, 'snowlight_sanitize_wallpaper_id', __( '从媒体库选择 JPEG、PNG、WebP 或 AVIF 图片（不支持 SVG 与 GIF）。', 'snowlight' ) ),
                'snowlight_wallpaper_fit' => $f(
                    __( '背景图片显示方式', 'snowlight' ), 'select', 'cover', 'snowlight_wallpaper_fit',
                    __( '填充会裁切边缘，适应保留整张图，平铺适合小图案。', 'snowlight' ),
                    array(
                        'cover'   => __( '填充', 'snowlight' ),
                        'contain' => __( '适应', 'snowlight' ),
                        'tile'    => __( '平铺', 'snowlight' ),
                    )
                ),
                'snowlight_wallpaper_motion' => $f(
                    __( '背景滚动方式', 'snowlight' ), 'select', 'fixed', 'snowlight_wallpaper_motion',
                    __( '固定时背景不动，随页面滚动时图片会移出视口。', 'snowlight' ),
                    array(
                        'fixed'  => __( '固定在屏幕', 'snowlight' ),
                        'scroll' => __( '随页面滚动', 'snowlight' ),
                    )
                ),
                'snowlight_wallpaper_filter' => $f(
                    __( '背景图片滤镜', 'snowlight' ), 'select', 'none', 'snowlight_wallpaper_filter',
                    __( '只改变背景图片。跟随封面时也用于封面图，不影响文字和按钮。', 'snowlight' ),
                    array(
                        'none'  => __( '无滤镜', 'snowlight' ),
                        'light' => __( '柔光（12%）', 'snowlight' ),
                        'dim'   => __( '压暗（18%）', 'snowlight' ),
                        'dots'  => __( '细点', 'snowlight' ),
                        'scanlines' => __( '水平扫描线', 'snowlight' ),
                        'grid'      => __( '方格', 'snowlight' ),
                        'diagonal'  => __( '斜纹', 'snowlight' ),
                        'vignette'  => __( '暗角', 'snowlight' ),
                    )
                ),
                'snowlight_wallpaper_intensity' => $f( __( '壁纸显色强度', 'snowlight' ), 'select', 'subtle', 'snowlight_sanitize_wallpaper_intensity', '', array( 'subtle'=>__( '柔和', 'snowlight' ), 'medium'=>__( '适中', 'snowlight' ), 'strong'=>__( '鲜明', 'snowlight' ) ) ),
                'snowlight_hide_guest_login' => $f( __( '对未登录访客隐藏登录入口', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '隐藏顶部导航中的账户按钮。已登录用户仍可使用账户菜单，登录地址不变。', 'snowlight' ) ),
                'snowlight_registered_avatar_source' => $f( __( '头像来源', 'snowlight' ), 'select', 'prefer_local', 'snowlight_sanitize_registered_avatar_source', __( '默认优先本站头像，未设置时使用 WordPress 原生头像（通常为 Gravatar，遵循已有插件）。仅原生模式不使用主题内置本站头像；仅本站模式不发送外部头像请求。评论也遵循该设置。', 'snowlight' ), array( 'prefer_local'=>__('本站头像优先（默认）','snowlight'), 'gravatar'=>__('仅 WordPress 原生头像','snowlight'), 'local'=>__('仅本站头像','snowlight') ) ),
                'snowlight_show_front_admin_bar' => $f( __( '显示前台管理工具栏', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '默认隐藏网站顶部的 WordPress 管理工具栏；后台和用户原生权限不受影响。', 'snowlight' ) ),
                'snowlight_footer_logo_id' => $f( __( '页脚图标', 'snowlight' ), 'media', 0, 'snowlight_sanitize_footer_logo_id', __( '从媒体库选择或上传图片（PNG、JPG、WebP、GIF、AVIF）；留空使用默认雪花。', 'snowlight' ) ),
                'snowlight_footer_content' => $f( __( '页脚自定义内容', 'snowlight' ), 'richtext', '', 'snowlight_sanitize_footer_content', __( '适合版权、站点声明、合作伙伴、链接或图标。可自由留空；支持基本排版和媒体库图片，不支持脚本或嵌入。', 'snowlight' ) ),
                'snowlight_footer_note' => $f( __( '页脚备注', 'snowlight' ), 'textarea', '', 'snowlight_sanitize_footer_note', __( '可选纯文本备注。支持换行，不支持 HTML；留空则不显示。', 'snowlight' ) ),
            );
        case 'reading':
            return array(
                'snowlight_reader_display' => $f( __( '显示阅读量', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '在文章卡片及正文显示累计阅读量。关闭显示不会删除数据。', 'snowlight' ) ),
                'snowlight_reader_tracking' => $f( __( '启用访问统计', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '站内统计每篇文章每天每个浏览器只计一次。关闭统计会保留原有阅读量。', 'snowlight' ) ),
                'snowlight_reader_provider' => $f( __( '统计来源', 'snowlight' ), 'select', 'local', 'snowlight_sanitize_reader_provider', __( '前台仅显示站内累计阅读量，不累计 Google Analytics 报表数据。', 'snowlight' ), array( 'local'=>__( '站内去重', 'snowlight' ), 'ga4'=>'Google Analytics 4', 'both'=>__( '站内去重 + Google Analytics 4', 'snowlight' ) ) ),
                'snowlight_ga4_id' => $f( __( 'Google Analytics 4 衡量 ID', 'snowlight' ), 'text', '', 'snowlight_sanitize_ga4_id', __( '填写 G- 开头的衡量 ID。仅访客在页脚同意后加载 Google 统计；不读取 Google 报表到公开阅读量。', 'snowlight' ) ),
                'snowlight_reader_dwell' => $f( __( '阅读停留时间限制', 'snowlight' ), 'check', false, 'snowlight_hero_sanitize_checkbox', __( '仅作用于站内去重。开启后需累计可见约12秒；默认关闭，打开可见文章即计数。两种方式均每日去重。', 'snowlight' ) ),
                'snowlight_article_auto_toc' => $f( __( '自动生成文章目录', 'snowlight' ), 'check', true, 'snowlight_sanitize_article_auto_toc', __( '文章包含至少 4 个可用标题时显示目录。', 'snowlight' ) ),
                'snowlight_toc_side' => $f( __( '宽屏目录位置', 'snowlight' ), 'select', 'right', 'snowlight_sanitize_toc_side', __( '仅在正文两侧有足够空间时生效。', 'snowlight' ), array( 'right' => __( '正文右侧', 'snowlight' ), 'left' => __( '正文左侧', 'snowlight' ) ) ),
                'snowlight_post_author_box' => $f( __( '文末作者信息', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '在评论和相邻文章之前显示作者的公开资料。', 'snowlight' ) ),
                'snowlight_image_viewer_enabled' => $f( __( '图片查看器', 'snowlight' ), 'check', true, 'snowlight_hero_sanitize_checkbox', __( '点击普通文章图片可查看大图，支持缩放、键盘和触屏。不会接管滑块。', 'snowlight' ) ),
            );
        case 'comments':
            return array(
                'snowlight_comment_show_avatar' => $f( __( '显示头像', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox', __( '还需在 WordPress 的“设置 → 讨论”中启用头像。', 'snowlight' ) ),
                'snowlight_comment_show_browser' => $f( __( '显示浏览器类别', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox' ),
                'snowlight_comment_show_os' => $f( __( '显示操作系统类别', 'snowlight' ), 'check', true, 'snowlight_sanitize_comment_device_checkbox', __( '仅显示粗略类别，不展示 IP、地理位置或详细设备型号。', 'snowlight' ) ),
            ) + snowlight_captcha_fields();
        case 'performance':
            return array(
                'snowlight_cdn_mode' => $f( __( '静态资源加速（可选）', 'snowlight' ), 'select', 'local', 'snowlight_sanitize_cdn_mode', __( '默认从本站加载。仅加速已校验的非关键资源，加载失败会回退本站。加速效果取决于访客网络和 CDN 节点，可随时切回本站。', 'snowlight' ), snowlight_cdn_mode_choices() ),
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
    if ( 'snowlight_glass_strength' === $key ) return snowlight_sanitize_glass_strength( get_theme_mod( $key, $spec['default'] ) );
    return 'site_icon' === $key ? get_option( 'site_icon', 0 ) : get_theme_mod( $key, $spec['default'] );
}
function snowlight_admin_page_url( $tab = 'overview' ) {
    if ( in_array( $tab, array( 'showcase', 'appearance' ), true ) ) {
        return snowlight_admin_page_url( 'home' ) . '#sl-' . $tab;
    }
    return add_query_arg( array( 'page'=>'snowlight-settings', 'tab'=>$tab ), admin_url( 'themes.php' ) );
}
function snowlight_admin_field_context_label( $spec ) {
    return isset( $spec['slide'] )
        ? sprintf( __( '幻灯片 %1$d：%2$s', 'snowlight' ), $spec['slide'], $spec['label'] )
        : $spec['label'];
}

/**
 * An option is active when any branch matches. Each branch is a set of
 * simultaneous requirements. The browser reads the same rules as the saver.
 * '*' means a non-empty field, including a selected media attachment.
 */
function snowlight_admin_field_rules( $tab ) {
    if ( 'login' === $tab ) {
        $design = array( 'snowlight_login_design' => 'snowlight' );
        return array(
            'snowlight_login_logo' => array( $design ),
            'snowlight_login_logo_id' => array( $design + array( 'snowlight_login_logo' => 'media' ) ),
            'snowlight_login_background' => array( $design ),
            'snowlight_login_image' => array( $design + array( 'snowlight_login_background' => 'media' ) ),
            'snowlight_login_gallery_ids' => array( $design + array( 'snowlight_login_background' => 'gallery' ) ),
            'snowlight_login_external_url' => array( $design + array( 'snowlight_login_background' => 'external' ) ),
            'snowlight_login_method' => array( array( 'snowlight_passkeys' => '1' ) ),
            'snowlight_passkey_username' => array( array( 'snowlight_passkeys' => '1' ) ),
            'snowlight_login_site_key' => array( array( 'snowlight_login_captcha_mode' => 'turnstile' ) ),
            'snowlight_login_secret' => array( array( 'snowlight_login_captcha_mode' => 'turnstile' ) ),
        );
    }
    if ( 'reading' === $tab ) {
        $on = array( 'snowlight_reader_tracking' => '1' );
        return array(
            'snowlight_toc_side'        => array( array( 'snowlight_article_auto_toc' => '1' ) ),
            'snowlight_reader_provider' => array( $on ),
            'snowlight_reader_dwell'    => array( $on + array( 'snowlight_reader_provider' => array( 'local', 'both' ) ) ),
            'snowlight_ga4_id'          => array( $on + array( 'snowlight_reader_provider' => array( 'ga4', 'both' ) ) ),
        );
    }
    if ( 'performance' === $tab ) {
        return array( 'snowlight_cdn_custom_base' => array( array( 'snowlight_cdn_mode' => 'custom' ) ) );
    }
    if ( 'identity' === $tab ) {
        return array( 'snowlight_use_site_icon_as_logo' => array( array( 'custom_logo' => '0' ) ) );
    }
    if ( 'comments' === $tab ) {
        $rules = get_option( 'show_avatars' ) ? array() : array( 'snowlight_comment_show_avatar' => array() );
        $turnstile = array( array( 'snowlight_captcha_mode' => 'turnstile' ) );
        return $rules + array(
            'snowlight_turnstile_site_key' => $turnstile,
            'snowlight_turnstile_secret' => $turnstile,
            'snowlight_captcha_skip_logged_in' => array( array( 'snowlight_captcha_mode' => array( 'click', 'math', 'turnstile' ) ) ),
        );
    }
    if ( 'appearance' === $tab ) {
        $source = 'snowlight_wallpaper_source';
        $rules = array(
            'snowlight_wallpaper_id'                  => array( array( $source => 'media' ) ),
            'snowlight_wallpaper_gallery_ids'         => array( array( $source => 'gallery' ) ),
            'snowlight_wallpaper_playback'            => array( array( $source => 'gallery', 'snowlight_wallpaper_gallery_ids' => 'multiple' ) ),
            'snowlight_wallpaper_external_url'        => array( array( $source => 'external' ) ),
            'snowlight_wallpaper_external_mobile_url' => array( array( $source => 'external' ) ),
            'snowlight_wallpaper_intensity'           => array(
                array( $source => 'media', 'snowlight_wallpaper_id' => '*' ),
                array( $source => 'gallery', 'snowlight_wallpaper_gallery_ids' => '*' ),
                array( $source => 'external', 'snowlight_wallpaper_external_url' => '*' ),
            ),
        );
        // Use the submitted layout and source for both PHP validation and live disclosure.
        $follow = array(
            $source => array( 'follow_hero', 'follow_hero_compact' ),
            'snowlight_hero_style' => 'cinematic',
        );
        if ( 'posts' === get_option( 'show_on_front' ) ) {
            $rules['snowlight_wallpaper_intensity'][] = $follow;
        } else {
            foreach ( array( 'media' => 'image', 'gallery' => 'gallery_ids', 'external' => 'external_url' ) as $kind => $suffix ) {
                $rules['snowlight_wallpaper_intensity'][] = $follow + array(
                    'snowlight_hero_source' => $kind, 'snowlight_hero_' . $suffix => '*',
                );
            }
        }
        $rules['snowlight_wallpaper_filter'] = $rules['snowlight_wallpaper_intensity'];
        $rules['snowlight_wallpaper_fit']    = $rules['snowlight_wallpaper_intensity'];
        $rules['snowlight_wallpaper_motion'] = $rules['snowlight_wallpaper_intensity'];
        if ( ! get_option( 'show_avatars' ) ) {
            $rules['snowlight_registered_avatar_source'] = array();
        }
        return $rules;
    }
    if ( 'home' !== $tab ) return array();

    $style   = 'snowlight_hero_style';
    $source  = 'snowlight_hero_source';
    $single  = array( $style => array( 'classic', 'cinematic', 'editorial' ) );
    $slides  = array( $style => 'slideshow' );
    $copy    = array( 'snowlight_hero_show_text' => '1' );
    $large   = $copy + array( $style => array( 'cinematic', 'editorial' ) );
    $rules   = array(
        'snowlight_hero_editorial_background' => array( array( $style => 'editorial' ) ),
        'snowlight_hero_source'               => array( $single ),
        'snowlight_hero_image'                => array( $single + array( $source => 'media' ) ),
        'snowlight_hero_gallery_ids'          => array( $single + array( $source => 'gallery' ) ),
        'snowlight_hero_playback'             => array( $single + array( $source => 'gallery', 'snowlight_hero_gallery_ids' => 'multiple' ) ),
        'snowlight_hero_external_url'         => array( $single + array( $source => 'external' ) ),
        'snowlight_hero_external_mobile_url'  => array( $single + array( $source => 'external' ) ),
        'snowlight_hero_slide_count'          => array( $slides ),
        'snowlight_hero_slideshow_autoplay'   => array( $slides ),
        'snowlight_hero_slideshow_interval'   => array( $slides + array( 'snowlight_hero_slideshow_autoplay' => '1' ) ),
        'snowlight_hero_title'                => array( $single + $copy ),
    );
    // A featured article supplies its own excerpt and permalink. Explicit
    // pictures take precedence, regardless of the saved display preference.
    $rules['snowlight_hero_display'] = array();
    $manual = array( $large );
    if ( 'posts' === get_option( 'show_on_front' ) ) {
        foreach ( array( 'media' => 'image', 'gallery' => 'gallery_ids', 'external' => 'external_url' ) as $kind => $suffix ) {
            $rules['snowlight_hero_display'][] = $single + $copy + array( $source => $kind, 'snowlight_hero_' . $suffix => array( '0', '' ) );
        }
        $manual = array(
            $large + array( 'snowlight_hero_display' => 'branding' ),
            $large + array( $source => 'media', 'snowlight_hero_image' => '*' ),
            $large + array( $source => 'gallery', 'snowlight_hero_gallery_ids' => '*' ),
            $large + array( $source => 'external', 'snowlight_hero_external_url' => '*' ),
        );
    }
    $rules['snowlight_hero_subtitle'] = $rules['snowlight_hero_cta_url'] = $manual;
    foreach ( $manual as $branch ) {
        $rules['snowlight_hero_cta_label'][] = $branch + array( 'snowlight_hero_cta_url' => '*' );
    }
    for ( $i = 1; $i <= SNOWLIGHT_HERO_SLIDES_MAX; ++$i ) {
        $base = "snowlight_hero_slide_{$i}_";
        $slot = $slides + array( 'snowlight_hero_slide_count' => array_map( 'strval', range( max( SNOWLIGHT_HERO_SLIDES_MIN, $i ), SNOWLIGHT_HERO_SLIDES_MAX ) ) );
        $rules[ $base . 'source' ] = array( $slot );
        $rules[ $base . 'image' ] = array( $slot + array( $base . 'source' => 'media' ) );
        foreach ( array( 'external_url', 'external_mobile_url' ) as $name ) {
            $rules[ $base . $name ] = array( $slot + array( $base . 'source' => 'external' ) );
        }
        foreach ( array( 'badge', 'title', 'subtitle', 'link' ) as $name ) {
            $rules[ $base . $name ] = array( $slot + $copy );
        }
    }
    return $rules + snowlight_admin_field_rules( 'appearance' );
}

/** A single wide/portrait pair shows one fixed image per screen type. */
function snowlight_admin_split_pair( $ids ) {
    return 2 === count( $ids ) && snowlight_gallery_orientation( $ids[0] ) !== snowlight_gallery_orientation( $ids[1] );
}

function snowlight_admin_field_active( $key, $rules, $values ) {
    if ( ! isset( $rules[ $key ] ) ) return true;
    foreach ( $rules[ $key ] as $branch ) {
        foreach ( $branch as $parent => $allowed ) {
            $value = $values[ $parent ] ?? null;
            if ( ! is_scalar( $value ) ) continue 2;
            $value = is_bool( $value ) ? (string) (int) $value : trim( (string) $value );
            if ( 'multiple' === $allowed ) {
                // A gallery must contain two candidates in at least one pool.
                if ( ! preg_match( '/^[1-9][0-9]*(?:,[1-9][0-9]*)+$/D', $value ) ) continue 2;
                $ids = array_values( array_unique( explode( ',', $value ) ) );
                if ( count( $ids ) < 2 || snowlight_admin_split_pair( $ids ) ) continue 2;
                continue;
            }
            if ( '*' === $allowed ? ( '' === $value || '0' === $value ) : ! in_array( $value, (array) $allowed, true ) ) continue 2;
        }
        return true;
    }
    return false;
}


/**
 * Reject stale or truncated forms before touching either settings store.
 * This marker detects concurrent edits. The WordPress nonce protects the POST.
 */
function snowlight_admin_home_revision() {
    $state = array( get_option( SNOWLIGHT_SHOWCASE_OPTION ), get_option( 'show_on_front' ), get_option( 'show_avatars' ) );
    foreach ( snowlight_admin_fields( 'home' ) as $name => $spec ) {
        $state[ $name ] = snowlight_admin_get_value( $name, $spec );
    }
    return wp_hash( serialize( $state ) );
}

function snowlight_admin_home_redirect( $notice, $invalid = array(), $showcase_error = false ) {
    $args = array( 'sl_notice' => $notice );
    if ( $invalid ) $args['sl_invalid'] = implode( ',', array_slice( $invalid, 0, 20 ) );
    if ( $showcase_error ) $args['sl_showcase_notice'] = 'error';
    wp_safe_redirect( add_query_arg( $args, snowlight_admin_page_url( 'home' ) ) . ( $showcase_error ? '#sl-showcase' : '' ) );
    exit;
}

function snowlight_admin_expire_home_cache() {
    if ( is_multisite() || ! is_callable( array( 'WPO_Page_Cache', 'instance' ) )
        || ! is_callable( array( 'WPO_Page_Cache', 'delete_homepage_cache' ) ) ) return;
    $cache = WPO_Page_Cache::instance();
    if ( is_callable( array( $cache, 'can_purge_cache' ) ) && $cache->can_purge_cache() ) {
        WPO_Page_Cache::delete_homepage_cache();
    }
}

/** Validate the complete page before saving. A reset has exactly one target. */
function snowlight_admin_save_home( $fields, $values, $changes, $reset ) {
    $scope = $reset ? ( $_POST['sl_reset_scope'] ?? '' ) : '';
    $appearance = snowlight_admin_fields( 'appearance' );
    if ( $reset && ! in_array( $scope, array( 'home', 'showcase', 'appearance' ), true ) ) {
        snowlight_admin_home_redirect( 'confirm' );
    }
    $current = snowlight_showcase_get_stored_config();
    $next = $current;
    if ( 'showcase' === $scope ) {
        $next['sections'] = array();
    } elseif ( ! $reset && '1' !== ( $_POST['sl_sc_unchanged'] ?? '' ) ) {
        $extracted = snowlight_showcase_extract_submitted_sections( wp_unslash( $_POST ), $current );
        $result = $extracted['ok']
            ? snowlight_showcase_validate_submission( $extracted['sections'], $current, true )
            : array( 'errors' => array( $extracted['error'] ) );
        if ( ! empty( $result['errors'] ) || ! empty( $result['rejected'] ) || ! isset( $result['config'] ) ) {
            set_transient( snowlight_showcase_feedback_transient_key(), array(
                'errors' => $result['errors'] ?? array(), 'invalid_ids' => $result['invalid_ids'] ?? array(),
            ), 120 );
            snowlight_admin_home_redirect( 'invalid', array(), true );
        }
        $next = $result['config'];
    }

    $changed = false;
    $failed = false;
    if ( $next !== $current ) {
        if ( empty( $next['sections'] ) ) delete_option( SNOWLIGHT_SHOWCASE_OPTION );
        else update_option( SNOWLIGHT_SHOWCASE_OPTION, $next, false );
        $failed = snowlight_showcase_get_stored_config() !== $next;
        $changed = ! $failed;
    }
    foreach ( $fields as $key => $spec ) {
        if ( $failed ) break;
        if ( $reset ) {
            if ( 'showcase' === $scope || ( 'appearance' === $scope ) !== isset( $appearance[ $key ] ) ) continue;
            $value = $spec['default'];
            remove_theme_mod( $key );
        } else {
            if ( ! array_key_exists( $key, $changes ) || $values[ $key ] === $changes[ $key ] ) continue;
            $value = $changes[ $key ];
            set_theme_mod( $key, $value );
        }
        $after = snowlight_admin_get_value( $key, $spec );
        $failed = $after !== $value;
        $changed = $changed || $values[ $key ] !== $after;
        if ( $values[ $key ] !== $after && in_array( $key, array( 'snowlight_hero_gallery_ids', 'snowlight_wallpaper_gallery_ids' ), true ) ) {
            snowlight_gallery_reindex( 'snowlight_hero_gallery_ids' === $key ? 'hero' : 'wallpaper' );
        }
    }
    if ( $failed ) snowlight_admin_home_redirect( 'write_error' );
    if ( $changed ) snowlight_admin_expire_home_cache();
    snowlight_admin_home_redirect( $reset ? 'reset' : ( $changed ? 'saved' : 'unchanged' ) );
}

function snowlight_admin_save() {
    if ( ! current_user_can( 'edit_theme_options' ) ) wp_die( esc_html__( 'You do not have permission to edit theme options.' ), '', array( 'response'=>403 ) );
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( esc_html__( 'Invalid request.' ), '', array( 'response'=>405 ) );
    check_admin_referer('snowlight_admin_save');
    $tab = snowlight_admin_tab( isset($_POST['sl_tab']) ? wp_unslash($_POST['sl_tab']) : '' );
    if ( 'home' === $tab ) {
        if ( '1' !== ( $_POST['sl_home_complete'] ?? '' ) || '1' !== ( $_POST['sl_showcase_form_complete'] ?? '' )
            || ! isset( $_POST['sl_settings'] ) || ! is_array( $_POST['sl_settings'] ) ) {
            snowlight_admin_home_redirect( 'invalid' );
        }
        if ( snowlight_admin_home_revision() !== ( $_POST['sl_home_revision'] ?? '' ) ) {
            snowlight_admin_home_redirect( 'stale' );
        }
    }
    $fields = snowlight_admin_fields( $tab );
    $submitted = isset($_POST['sl_settings']) && is_array($_POST['sl_settings']) ? wp_unslash($_POST['sl_settings']) : array();
    $reset = isset($_POST['sl_reset'],$_POST['sl_confirm_reset']) && '1' === $_POST['sl_reset'] && '1' === $_POST['sl_confirm_reset'] && 'identity' !== $tab;
    if ( isset($_POST['sl_reset']) && !$reset ) { wp_safe_redirect(add_query_arg('sl_notice','confirm',snowlight_admin_page_url($tab))); exit; }
    $invalid_fields = array();
    $rules = snowlight_admin_field_rules( $tab );
    $values = $changes = array();
    foreach ( $fields as $name => $field ) {
        $values[ $name ] = snowlight_admin_get_value( $name, $field );
    }
    if ( 'home' === $tab && $reset ) snowlight_admin_save_home( $fields, $values, array(), true );
    // Validate all inputs before deciding which branches are active. Never
    // let an invalid or inactive field overwrite the last usable setting.
    foreach ( $fields as $key=>$spec ) {
        if ($reset) { remove_theme_mod($key); continue; }
        if (! array_key_exists($key,$submitted)) continue;
        $raw=$submitted[$key];
        if (!is_string($raw)) { $invalid_fields[] = $key; continue; }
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
        $changes[ $key ] = $value;
    }
    if ( ! $reset ) {
        if ( 'login' === $tab && ! empty( $changes['snowlight_passkeys'] ) && snowlight_pk_unavailable() ) {
            $invalid_fields[] = 'snowlight_passkeys';
            unset( $changes['snowlight_passkeys'], $changes['snowlight_login_method'], $changes['snowlight_passkey_username'] );
        }
        $state = $changes + $values;
        foreach ( $invalid_fields as $bad_key ) $state[ $bad_key ] = null;
        // A tracking or CDN mode and its required identifier form one unit.
        $dependent = 'reading' === $tab ? 'snowlight_ga4_id' : 'snowlight_cdn_custom_base';
        if ( isset( $rules[ $dependent ] ) && snowlight_admin_field_active( $dependent, $rules, $state ) && empty( $state[ $dependent ] ) ) {
            $invalid_fields[] = $dependent;
            unset( $changes['snowlight_reader_tracking'], $changes['snowlight_reader_provider'], $changes['snowlight_cdn_mode'], $changes[ $dependent ], $changes['snowlight_reader_dwell'] );
        }
        $invalid_fields = array_values( array_unique( array_filter( $invalid_fields, static function( $name ) use ( $rules, $state ) {
            return snowlight_admin_field_active( $name, $rules, $state );
        } ) ) );
        if ( 'home' === $tab ) {
            if ( $invalid_fields ) snowlight_admin_home_redirect( 'invalid', $invalid_fields );
            foreach ( $changes as $key => $value ) {
                if ( ! snowlight_admin_field_active( $key, $rules, $state ) ) unset( $changes[ $key ] );
            }
            snowlight_admin_save_home( $fields, $values, $changes, false );
        }
        if ( 'login' === $tab ) {
            if ( isset( $submitted['snowlight_login_captcha_mode'] ) ) {
                try {
                    snowlight_login_captcha_save( $changes );
                } catch ( Throwable $error ) {
                    wp_safe_redirect( add_query_arg( 'sl_notice', 'login_check', snowlight_admin_page_url( 'login' ) ) );
                    exit;
                }
            }
            unset( $changes['snowlight_login_captcha_mode'], $changes['snowlight_login_site_key'] );
        }
        if ( 'comments' === $tab && current_user_can( 'manage_options' ) && isset( $submitted['snowlight_captcha_mode'] ) ) {
            try {
                snowlight_captcha_save( $changes );
                $changes = array_diff_key( $changes, snowlight_captcha_fields() );
            } catch ( Throwable $error ) {
                wp_safe_redirect( add_query_arg( 'sl_notice', 'turnstile', snowlight_admin_page_url( 'comments' ) ) );
                exit;
            }
        } elseif ( 'comments' === $tab ) {
            $changes = array_diff_key( $changes, snowlight_captcha_fields() );
        }
        foreach ( $changes as $key => $value ) {
            if ( ! snowlight_admin_field_active( $key, $rules, $state ) ) continue;
            if ( 'site_icon' === $key ) update_option( 'site_icon', (int) $value );
            else set_theme_mod( $key, $value );
        }
    }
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
add_action( 'load-appearance_page_snowlight-settings', static function() {
    $legacy = $_GET['tab'] ?? '';
    if ( in_array( $legacy, array( 'appearance', 'showcase' ), true ) ) {
        wp_safe_redirect( snowlight_admin_page_url( $legacy ) );
        exit;
    }
} );
add_action('admin_enqueue_scripts',static function($hook) {
    if ('appearance_page_snowlight-settings' !== $hook) return;
    $tab=snowlight_admin_tab(isset($_GET['tab'])?wp_unslash($_GET['tab']):'overview');
    $css='assets/css/admin-settings.css';$js='assets/js/admin-settings.js';
    wp_enqueue_style('snowlight-settings-admin',get_template_directory_uri().'/'.$css,array(),snowlight_asset_version(get_template_directory().'/'.$css,'1.0'));
    if (in_array($tab,array('identity','home','login'),true) && current_user_can('upload_files')) wp_enqueue_media();
    wp_enqueue_script('snowlight-settings-admin',get_template_directory_uri().'/'.$js,array(),snowlight_asset_version(get_template_directory().'/'.$js,'1.0'),true);
    wp_localize_script('snowlight-settings-admin','snowlightAdminI18n',array('rules'=>snowlight_admin_field_rules($tab),'choose'=>__('选择图片','snowlight'),'select'=>__('使用此图片','snowlight'),'empty'=>__('未选择图片','snowlight'),'galleryChoose'=>__('多选媒体库图片','snowlight'),'galleryCount'=>__('已选择 %d 张','snowlight'),'galleryLimit'=>__('最多选择 60 张图片。','snowlight'),'iconInvalid'=>__('站点图标需为至少 512×512 的正方形图片。','snowlight')));
    if ( 'backup' === $tab ) {
        foreach ( array( 'css', 'js' ) as $ext ) {
            $asset = 'assets/' . $ext . '/admin-backup.' . $ext;
            $url = get_template_directory_uri() . '/' . $asset;
            $version = snowlight_asset_version( get_template_directory() . '/' . $asset, '1.0' );
            if ( 'css' === $ext ) wp_enqueue_style( 'snowlight-backup', $url, array( 'snowlight-settings-admin' ), $version );
            else wp_enqueue_script( 'snowlight-backup', $url, array(), $version, true );
        }
    }
    if ('home'===$tab) {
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
    if ( $is_invalid ) $described .= ' aria-invalid="true"';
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
        $is_fit     = 'snowlight_wallpaper_fit'===$key;
        $presets = $is_palette ? snowlight_palette_presets() : array();
        if ( $is_fit ) {
            echo '<div class="sl-admin-fit-control">';
        }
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
        if ( $is_fit ) {
            $fit_preview = array_key_exists( (string) $v, $spec['choices'] ) ? (string) $v : 'cover';
            echo '<div class="sl-admin-fit-preview" data-sl-fit="'.esc_attr($fit_preview).'" aria-hidden="true"><span class="sl-admin-fit-frame"><span class="sl-admin-fit-art"></span></span></div></div>';
        }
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
        $ids = array_values( array_filter( array_map( 'absint', explode( ',', is_string( $v ) ? $v : '' ) ) ) );
        $split = snowlight_admin_split_pair( $ids );
        echo '<div class="sl-admin-gallery" data-sl-gallery data-sl-split-pair="'.esc_attr( $split ? implode( ',', $ids ) : '' ).'" role="group" aria-labelledby="'.esc_attr($id.'-label').'"'.$described.'><input type="hidden" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr(implode(',',$ids)).'">';
        echo '<div class="sl-admin-gallery-preview" data-sl-gallery-preview>';
        foreach(array_slice($ids,0,8) as $image_id) { if ($preview=wp_get_attachment_image_url($image_id,'thumbnail')) echo '<img src="'.esc_url($preview).'" alt="">'; }
        echo '</div><p data-sl-gallery-count aria-live="polite">'.esc_html(sprintf(__('已选择 %d 张','snowlight'),count($ids))).'</p>';
        echo '<p data-sl-split-note class="description" role="status"' . ( $split ? '' : ' hidden' ) . '>' . esc_html__( '窄屏显示竖图，宽屏显示横图。再加一张横图或竖图即可切换。', 'snowlight' ) . '</p>';
        if(current_user_can('upload_files')) echo '<button type="button" class="button" data-sl-gallery-choose>'.esc_html__('多选媒体库图片','snowlight').'</button> ';
        echo '<button type="button" class="button" data-sl-gallery-clear>'.esc_html__('清空','snowlight').'</button></div>';
    } elseif ('media'===$spec['type']) {
        $attachment=absint($v);$preview=$attachment?wp_get_attachment_image_url($attachment,'thumbnail'):'';
        $logo = 'custom_logo' === $key;
        $icon_preview = $logo ? wp_get_attachment_image_url( absint( get_option( 'site_icon' ) ), 'thumbnail' ) : '';
        $inherit = $logo && get_theme_mod( 'snowlight_use_site_icon_as_logo', true );
        $fallback = $inherit ? $icon_preview : '';
        if (!$preview && $fallback) $preview = $fallback;
        echo '<div class="sl-admin-media" data-sl-media role="group" aria-labelledby="'.esc_attr($id.'-label').'"'.('site_icon'===$key?' data-sl-square="512"':'').($fallback?' data-sl-fallback="'.esc_url($fallback).'"':'').$described.'><input type="hidden" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="'.esc_attr($attachment).'">';
        echo '<div class="sl-admin-media-preview" data-sl-preview aria-live="polite">';
        if ($preview) echo '<img src="'.esc_url($preview).'" alt="">'; elseif ($logo) echo '<span>'.esc_html(get_bloginfo('name')).'</span>'; else echo '<span>'.esc_html__('未选择图片','snowlight').'</span>';
        echo '</div><div class="sl-admin-media-actions">';
        if(current_user_can('upload_files')) echo '<button type="button" class="button" data-sl-choose aria-label="'.esc_attr(sprintf(__('选择图片：%s','snowlight'),$context)).'">'.esc_html__('选择图片','snowlight').'</button>';
        echo '<button type="button" class="button" data-sl-remove aria-label="'.esc_attr(sprintf(__('移除：%s','snowlight'),$context)).'">'.esc_html__('移除','snowlight').'</button>';
        if('site_icon'===$key) echo '<a href="'.esc_url(add_query_arg('autofocus[section]','title_tagline',admin_url('customize.php'))).'">'.esc_html__('原生裁剪工具','snowlight').'</a>';
        echo '</div><p class="sl-admin-media-error" data-sl-media-error role="alert" hidden></p></div>';
        if ( $logo ) {
            ?>
            <div data-sl-setting="snowlight_use_site_icon_as_logo" class="sl-logo-choice" data-icon="<?php echo esc_url( $icon_preview ); ?>" data-name="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
                <label for="sl-setting-snowlight_use_site_icon_as_logo"><?php esc_html_e( '未选择标志时', 'snowlight' ); ?></label>
                <select id="sl-setting-snowlight_use_site_icon_as_logo" name="sl_settings[snowlight_use_site_icon_as_logo]">
                    <option value="1" <?php selected( $inherit ); ?>><?php esc_html_e( '优先使用站点图标', 'snowlight' ); ?></option>
                    <option value="0" <?php selected( ! $inherit ); ?>><?php esc_html_e( '仅显示站点名称', 'snowlight' ); ?></option>
                </select>
            </div>
            <?php
        }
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

function snowlight_admin_render_home_fields( $fields, $invalid_keys ) {
    $hero_style       = snowlight_hero_get_style();
    $hero_show_text   = snowlight_hero_show_text();
    $wallpaper_follow = snowlight_wallpaper_is_follow_mode_selected();

    echo '<section class="sl-admin-group" data-sl-home-group="mode"><h3 class="sl-admin-group-title">' . esc_html__( '封面模式', 'snowlight' ) . '</h3>';
    snowlight_admin_render_field( 'snowlight_hero_display', $fields['snowlight_hero_display'], in_array( 'snowlight_hero_display', $invalid_keys, true ) );
    echo '</section>';

    echo '<section class="sl-admin-group" data-sl-home-group="layout"><h3 class="sl-admin-group-title">' . esc_html__( '封面布局', 'snowlight' ) . '</h3>';
    snowlight_admin_render_field( 'snowlight_hero_style', $fields['snowlight_hero_style'], in_array( 'snowlight_hero_style', $invalid_keys, true ) );
    snowlight_admin_render_field( 'snowlight_hero_editorial_background', $fields['snowlight_hero_editorial_background'], in_array( 'snowlight_hero_editorial_background', $invalid_keys, true ) );
    echo '</section>';

    echo '<section class="sl-admin-group" data-sl-home-group="images"><h3 class="sl-admin-group-title">' . esc_html__( '封面图片', 'snowlight' ) . '</h3>';
    foreach ( array( 'snowlight_hero_source', 'snowlight_hero_image', 'snowlight_hero_gallery_ids', 'snowlight_hero_playback', 'snowlight_hero_external_url', 'snowlight_hero_external_mobile_url' ) as $key ) {
        if ( isset( $fields[ $key ] ) ) {
            snowlight_admin_render_field( $key, $fields[ $key ], in_array( $key, $invalid_keys, true ) );
        }
    }
    $carousel_has_invalid = false;
    foreach ( $invalid_keys as $inv_key ) {
        if ( in_array( $inv_key, array( 'snowlight_hero_slide_count', 'snowlight_hero_slideshow_autoplay', 'snowlight_hero_slideshow_interval' ), true ) || 0 === strpos( $inv_key, 'snowlight_hero_slide_' ) ) {
            $carousel_has_invalid = true;
            break;
        }
    }
    echo '<details class="sl-admin-carousel" id="sl-admin-carousel"' . ( 'slideshow' === $hero_style || $carousel_has_invalid ? ' open' : '' ) . '><summary>' . esc_html__( '轮播设置（3–5 张）', 'snowlight' ) . '</summary>';
    foreach ( array( 'snowlight_hero_slide_count', 'snowlight_hero_slideshow_autoplay', 'snowlight_hero_slideshow_interval' ) as $key ) {
        if ( isset( $fields[ $key ] ) ) {
            snowlight_admin_render_field( $key, $fields[ $key ], in_array( $key, $invalid_keys, true ) );
        }
    }
    for ( $i = 1; $i <= SNOWLIGHT_HERO_SLIDES_MAX; ++$i ) {
        $slide_keys = array(
            "snowlight_hero_slide_{$i}_source",
            "snowlight_hero_slide_{$i}_image",
            "snowlight_hero_slide_{$i}_external_url",
            "snowlight_hero_slide_{$i}_external_mobile_url",
            "snowlight_hero_slide_{$i}_badge",
            "snowlight_hero_slide_{$i}_title",
            "snowlight_hero_slide_{$i}_subtitle",
            "snowlight_hero_slide_{$i}_link",
        );
        $slide_has_invalid = ! empty( array_intersect( $slide_keys, $invalid_keys ) );
        echo '<details class="sl-admin-slide" data-sl-slide-slot="' . (int) $i . '"' . ( $slide_has_invalid ? ' open' : '' ) . '><summary>' . esc_html( sprintf( __( '幻灯片 %d', 'snowlight' ), $i ) ) . '</summary>';
        foreach ( $slide_keys as $s_key ) {
            if ( isset( $fields[ $s_key ] ) ) {
                snowlight_admin_render_field( $s_key, $fields[ $s_key ], in_array( $s_key, $invalid_keys, true ) );
            }
        }
        echo '</details>';
    }
    echo '</details>';
    echo '</section>';

    snowlight_admin_render_background( $fields, $invalid_keys );
    echo '<section class="sl-admin-group" data-sl-home-group="copy"><h3 class="sl-admin-group-title">' . esc_html__( '封面文字和按钮', 'snowlight' ) . '</h3>';
    snowlight_admin_render_field( 'snowlight_hero_show_text', $fields['snowlight_hero_show_text'], in_array( 'snowlight_hero_show_text', $invalid_keys, true ) );
    echo '<p data-sl-auto-copy-note hidden>' . esc_html__( '自动精选文章使用文章摘要和原文链接。想自己填写副标题和按钮，请选择「站点封面」或指定图片。', 'snowlight' ) . '</p>';
    $show_slide_copy_note = ( 'slideshow' === $hero_style && $hero_show_text );
    echo '<div class="sl-admin-sync-note" data-sl-home-slideshow-copy-note' . ( $show_slide_copy_note ? '' : ' hidden' ) . '><p>' . esc_html__( '在「封面图片」中展开每张幻灯片，即可编辑文字和链接。', 'snowlight' ) . '</p></div>';
    foreach ( array( 'snowlight_hero_title', 'snowlight_hero_subtitle', 'snowlight_hero_cta_url', 'snowlight_hero_cta_label' ) as $key ) {
        if ( isset( $fields[ $key ] ) ) {
            snowlight_admin_render_field( $key, $fields[ $key ], in_array( $key, $invalid_keys, true ) );
        }
    }
    echo '</section>';

    echo '<section class="sl-admin-group" data-sl-home-group="posts"><h3 class="sl-admin-group-title">' . esc_html__( '文章列表', 'snowlight' ) . '</h3>';
    snowlight_admin_render_field( 'snowlight_pagination_mode', $fields['snowlight_pagination_mode'], in_array( 'snowlight_pagination_mode', $invalid_keys, true ) );
    echo '</section>';
}

function snowlight_admin_render_background( $fields, $invalid_keys ) {
    $hero_style = snowlight_hero_get_style();
    $wallpaper_follow = snowlight_wallpaper_is_follow_mode_selected();
    echo '<section class="sl-admin-group sl-jump" id="sl-background" tabindex="-1"><h3 class="sl-admin-group-title">' . esc_html__( '全站背景', 'snowlight' ) . '</h3>';
    foreach ( $fields as $key => $spec ) {
        if ( 0 !== strpos( $key, 'snowlight_wallpaper_' ) ) continue;
        snowlight_admin_render_field( $key, $spec, in_array( $key, $invalid_keys, true ) );
        if ( 'snowlight_wallpaper_source' === $key ) {
                    $wp_sync_active = __( '全屏占满首屏，半屏约占六成。全站沿用封面图片和图库切换方式。', 'snowlight' );
                    $wp_sync_slideshow = __( '仅电影感全幅图支持跟随。当前使用纯色背景，原设置已保留。', 'snowlight' );
                    $wp_sync_other = __( '仅电影感全幅图支持跟随。当前使用纯色背景，原设置已保留。', 'snowlight' );
                    $wp_sync_msg = 'cinematic' === $hero_style ? $wp_sync_active : ( 'slideshow' === $hero_style ? $wp_sync_slideshow : $wp_sync_other );
                    $wp_sync_warn = 'cinematic' !== $hero_style;
                    echo '<div class="sl-admin-sync-note'.($wp_sync_warn?' sl-admin-sync-note--warn':'').'" data-sl-wallpaper-sync-note data-hero-style="'.esc_attr($hero_style).'" data-msg-active="'.esc_attr($wp_sync_active).'" data-msg-slideshow="'.esc_attr($wp_sync_slideshow).'" data-msg-other="'.esc_attr($wp_sync_other).'" role="'.($wp_sync_warn?'alert':'status').'"'.($wallpaper_follow?'':' hidden').'><p data-sl-sync-text>'.esc_html($wp_sync_msg).'</p><p><a href="#sl-cover">'.esc_html__('封面布局','snowlight').'</a></p></div>';
        }
    }
    echo '</section>';
}

function snowlight_admin_render_home_page( $invalid_keys ) {
    $links = array(
        'cover' => __( '首页封面', 'snowlight' ),
        'background' => __( '全站背景', 'snowlight' ),
        'showcase' => __( '首页展示区', 'snowlight' ),
        'appearance' => __( '全站外观', 'snowlight' ),
    );
    echo '<input type="hidden" name="sl_home_revision" value="' . esc_attr( snowlight_admin_home_revision() ) . '">';
    echo '<div class="sl-home-tools"><nav aria-label="' . esc_attr__( '页内导航', 'snowlight' ) . '">';
    foreach ( $links as $id => $label ) {
        echo '<a href="#sl-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</a>';
    }
    echo '</nav><button type="submit" class="button button-primary">' . esc_html__( '保存更改', 'snowlight' ) . '</button></div>';
    echo '<div id="sl-cover" class="sl-jump" tabindex="-1">';
    snowlight_admin_render_home_fields( snowlight_admin_fields( 'home' ), $invalid_keys );
    echo '</div><section class="sl-page-part sl-jump" id="sl-showcase" tabindex="-1"><h3>' . esc_html( $links['showcase'] ) . '</h3>';
    snowlight_showcase_admin_render();
    echo '</section><section class="sl-page-part sl-jump" id="sl-appearance" tabindex="-1"><h3>' . esc_html( $links['appearance'] ) . '</h3>';
    foreach ( snowlight_admin_fields( 'appearance' ) as $key => $spec ) {
        if ( 0 === strpos( $key, 'snowlight_wallpaper_' ) ) continue;
        if ( 'snowlight_registered_avatar_source' === $key ) {
            if ( ! get_option( 'show_avatars' ) ) {
                echo '<p class="description">' . esc_html__( 'WordPress 已关闭头像显示。', 'snowlight' );
                if ( current_user_can( 'manage_options' ) ) echo ' <a href="'.esc_url( admin_url( 'options-discussion.php' ) ).'">'.esc_html__( '讨论设置', 'snowlight' ).'</a>';
                echo '</p>';
            }
            if(get_option('show_avatars') && function_exists('snowlight_detect_external_avatar_provider')){
                $provider = snowlight_detect_external_avatar_provider();
                echo '<div class="sl-admin-identity" data-sl-avatar-info><div><strong>'.esc_html__('站内用户头像','snowlight').'</strong><p>';
                if (!empty($provider['detected'])) {
                    echo esc_html(sprintf(/* translators: %s: detected avatar plugin or provider name. */ __('已检测到站内头像提供者（%s），主题不注册重复的资料页头像编辑入口，也不覆盖其值。','snowlight'), $provider['name']));
                } else {
                    echo esc_html__('未检测到第三方头像插件。具备上传权限的用户可在 WordPress 个人资料页直接选择、裁剪或移除站内头像。','snowlight');
                }
                echo '</p></div>';
                if (empty($provider['detected']) && current_user_can('upload_files')) {
                    echo '<a class="button" href="'.esc_url(admin_url('profile.php')).'">'.esc_html__('编辑个人资料头像','snowlight').'</a>';
                }
                echo '</div>';
            }
        }
        snowlight_admin_render_field( $key, $spec, in_array( $key, $invalid_keys, true ) );
    }
    echo '</section><input type="hidden" name="sl_home_complete" value="1">';
    ?>
    <details class="sl-home-reset">
        <summary><?php esc_html_e( '恢复默认', 'snowlight' ); ?></summary>
        <div class="sl-admin-reset">
            <select name="sl_reset_scope" aria-label="<?php esc_attr_e( '恢复范围', 'snowlight' ); ?>">
                <option value=""><?php esc_html_e( '选择要恢复的分组', 'snowlight' ); ?></option>
                <option value="home"><?php esc_html_e( '首页封面和文章列表', 'snowlight' ); ?></option>
                <option value="showcase"><?php esc_html_e( '清空所有首页展示区', 'snowlight' ); ?></option>
                <option value="appearance"><?php esc_html_e( '全站背景和外观', 'snowlight' ); ?></option>
            </select>
            <label><input type="checkbox" name="sl_confirm_reset" value="1"><?php esc_html_e( '仅恢复所选分组', 'snowlight' ); ?></label>
            <button name="sl_reset" value="1" type="submit" formnovalidate class="button"><?php esc_html_e( '恢复默认', 'snowlight' ); ?></button>
        </div>
    </details>
    <?php
}

function snowlight_admin_render() {
    if (!current_user_can('edit_theme_options')) wp_die(esc_html__('You do not have permission to edit theme options.'));
    $tab=snowlight_admin_tab(isset($_GET['tab'])?wp_unslash($_GET['tab']):'overview');$tabs=snowlight_admin_tabs();$theme=wp_get_theme();
    $notice=isset($_GET['sl_notice'])&&is_string($_GET['sl_notice'])?sanitize_key(wp_unslash($_GET['sl_notice'])):'';
    $notices=array('saved'=>__('设置已保存。','snowlight'),'reset'=>__('当前分组已恢复默认值。','snowlight'),'partial'=>__('部分值无效，已保留原设置；其他有效值已保存。','snowlight'),'confirm'=>__('请先确认恢复当前分组。','snowlight'));
    $notices += array(
        'login_check' => __( '登录设置未保存。请检查 Turnstile 公钥、私钥与站点安全密钥。', 'snowlight' ),
        'turnstile' => __( '未能保存评论验证设置。请检查公钥、私钥和 WordPress 安全密钥。', 'snowlight' ),
        'invalid' => __( '提交的数据无效，已保留原有设置。', 'snowlight' ),
        'stale' => __( '设置已在其他页面更改。请核对最新内容后再保存。', 'snowlight' ),
        'unchanged' => __( '设置没有变化。', 'snowlight' ),
        'write_error' => __( '部分设置未能写入，请核对当前值后重试。', 'snowlight' ),
    );
    $invalid_keys=array();
    $invalid_labels=array();
    if (in_array($notice,array('partial','invalid'),true) && isset($_GET['sl_invalid']) && is_string($_GET['sl_invalid'])) {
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
        $warn=in_array($notice,array('partial','confirm','invalid','stale','write_error','turnstile','login_check'),true);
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
    } elseif('ai'===$tab){
        snowlight_ai_admin_render();
    } elseif('backup'===$tab){
        snowlight_backup_render();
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
        echo '<div class="sl-admin-reset"><label><input type="checkbox" name="sl_confirm_reset" value="1"> '.esc_html__('仅恢复当前分组','snowlight').'</label><button name="sl_reset" value="1" type="submit" formnovalidate class="button">'.esc_html__('恢复默认','snowlight').'</button></div>';
        echo '</div></form>';
    }else{
        if ( 'comments' === $tab && ! get_option( 'show_avatars' ) ) {
            echo '<p class="description">' . esc_html__( 'WordPress 已关闭头像显示。', 'snowlight' );
            if ( current_user_can( 'manage_options' ) ) echo ' <a href="'.esc_url( admin_url( 'options-discussion.php' ) ).'">'.esc_html__( '讨论设置', 'snowlight' ).'</a>';
            echo '</p>';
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
        if('home'===$tab && 'page'===get_option('show_on_front') && !absint(get_option('page_on_front',0))){
            echo '<div class="sl-admin-sync-note sl-admin-sync-note--warn" role="status"><p>';
            if(current_user_can('manage_options')){
                printf(
                    /* translators: %s: link to WordPress Reading Settings. */
                    esc_html__('你选择了静态首页，但还没有指定页面。请到%s选择主页，或改为显示最新文章。','snowlight'),
                    '<a href="'.esc_url(admin_url('options-reading.php')).'">'.esc_html__('阅读设置','snowlight').'</a>'
                );
            } else {
                echo esc_html__('静态首页尚未指定页面。请联系管理员检查 WordPress 阅读设置。','snowlight');
            }
            echo '</p></div>';
        }
        if('comments'===$tab && current_user_can('manage_options'))echo '<p><a class="button" href="'.esc_url(admin_url('options-discussion.php')).'">'.esc_html__('讨论设置','snowlight').'</a></p>';
        echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="snowlight_admin_save"><input type="hidden" name="sl_tab" value="'.esc_attr($tab).'">';
        wp_nonce_field('snowlight_admin_save');
        if('home'===$tab){
            snowlight_admin_render_home_page( $invalid_keys );
        } else {
            foreach ( snowlight_admin_fields( $tab ) as $key => $spec ) {
                if ( 'snowlight_use_site_icon_as_logo' === $key ) continue;
                if ( 'snowlight_passkeys' === $key ) {
                    if ( is_admin() && current_user_can( 'manage_options' ) ) {
                        require_once __DIR__ . '/admin-wordfence.php';
                        snowlight_admin_wf_panel();
                    }
                    $reason = snowlight_pk_unavailable();
                    if ( $reason ) {
                        echo '<div class="notice notice-warning inline" role="status"><p>' . esc_html( $reason ) . '</p></div>';
                        // Keep the stored preference intact while the environment is incompatible.
                        continue;
                    }
                    if ( defined( 'WORDFENCE_VERSION' ) ) {
                        echo '<p class="description">' . esc_html__( 'Wordfence 仍负责登录安全。已绑定或必须使用双重验证、需要检查泄露密码的账号请用密码登录。Wordfence 开始全站密码预检时，主题通行密钥会自动暂停。', 'snowlight' ) . '</p>';
                    }
                }
                if ( in_array( $key, array( 'snowlight_login_method', 'snowlight_passkey_username' ), true ) && ! empty( $reason ) ) continue;
                snowlight_admin_render_field( $key, $spec, in_array( $key, $invalid_keys, true ) );
                if ( 'snowlight_turnstile_site_key' === $key ) snowlight_turnstile_admin_field();
                if ( 'snowlight_login_site_key' === $key ) snowlight_login_secret_field();
            }
            echo '<div class="sl-admin-save"><button type="submit" class="button button-primary">'.esc_html__('保存更改','snowlight').'</button>';
            if('identity'!==$tab)echo '<div class="sl-admin-reset"><label><input type="checkbox" name="sl_confirm_reset" value="1"> '.esc_html__('仅恢复当前分组','snowlight').'</label><button name="sl_reset" value="1" type="submit" formnovalidate class="button">'.esc_html__('恢复默认','snowlight').'</button></div>';
            echo '</div>';
        }
        echo '</form>';
    }
    echo '</div></div></div>';
}


function snowlight_sanitize_toc_side( $value ) {
    return 'left' === $value ? 'left' : 'right';
}
