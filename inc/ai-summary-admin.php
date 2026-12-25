<?php
/** Provider configuration and asynchronous management, restricted to site administrators. */
if (!defined('ABSPATH')) exit;
function snowlight_ai_providers() {
    return array(
        'deepseek' => array( 'DeepSeek', 'https://api.deepseek.com/chat/completions' ),
        'openai' => array( 'OpenAI', 'https://api.openai.com/v1/chat/completions' ),
        'gemini' => array( 'Google Gemini', 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions' ),
        'openrouter' => array( 'OpenRouter', 'https://openrouter.ai/api/v1/chat/completions' ),
        'dashscope' => array( __( '阿里云百炼（中国）', 'snowlight' ), 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions' ),
        'custom' => array( __( '自定义', 'snowlight' ), '' ),
    );
}

// Bind sensitive actions to the configuration the administrator actually viewed.
function snowlight_ai_action_scope( $action ) {
    return 'snowlight_ai_' . $action . '_' . wp_hash( maybe_serialize( get_option( 'snowlight_ai_settings', array() ) ) );
}
function snowlight_ai_action_check( $action ) {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( '', '', array( 'response' => 403 ) );
    if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) wp_die( '', '', array( 'response' => 405 ) );
    check_admin_referer( snowlight_ai_action_scope( $action ) );
}
add_action( 'admin_post_snowlight_ai_delete', static function() {
    snowlight_ai_action_check( 'delete' );
    if ( defined( 'SNOWLIGHT_AI_API_KEY' ) || '1' !== ( $_POST['confirm'] ?? '' ) ) wp_die( '', '', array( 'response' => 403 ) );
    $saved = get_option( 'snowlight_ai_settings', array() );
    $notice = 'invalid';
    if ( is_array( $saved ) ) {
        unset( $saved['key'], $saved['key_cipher'] );
        if ( update_option( 'snowlight_ai_settings', $saved, false ) ) $notice = 'removed';
    }
    wp_safe_redirect( add_query_arg( 'sl_ai_notice', $notice, snowlight_admin_page_url( 'ai' ) ) );
    exit;
} );

function snowlight_ai_test_saved() {
    $failed = __( '模型连接失败', 'snowlight' );
    $config = snowlight_ai_config();
    $key = snowlight_ai_key( $config );
    if ( ! $key || ! $config['model'] || ! snowlight_ai_endpoint_shape( $config['endpoint'] ) ) {
        return array( false, __( '请先保存有效的地址、模型和密钥。', 'snowlight' ), 0 );
    }
    $lock = snowlight_ai_lock( 0 );
    $busy = array( false, __( '请稍后再测试，每 30 秒可测试一次。', 'snowlight' ), 0 );
    if ( ! $lock ) return $busy;
    try {
        if ( get_transient( 'snowlight_ai_test_wait' ) || ! set_transient( 'snowlight_ai_test_wait', 1, 30 ) ) return $busy;
        $url = snowlight_ai_endpoint( $config['endpoint'] );
        if ( ! $url ) return array( false, $failed, 0 );
        $response = wp_safe_remote_post( $url, array(
            'timeout' => 8, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 8192,
            'headers' => array( 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json' ),
            'body' => wp_json_encode( array(
                'model' => $config['model'], 'max_tokens' => 16,
                'messages' => array( array( 'role' => 'user', 'content' => 'Reply OK.' ) ),
            ) ),
        ) );
        if ( is_wp_error( $response ) ) {
            return array( false, 'timeout' === snowlight_update_check_error( $response ) ? __( '模型连接超时', 'snowlight' ) : $failed, 0 );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( wp_remote_retrieve_body( $response ), true );
        $message = $json['choices'][0]['message'] ?? null;
        $ok = $code >= 200 && $code < 300 && ! isset( $json['error'] ) && is_array( $message )
            && ( is_string( $message['content'] ?? null ) || is_string( $message['reasoning_content'] ?? null ) );
        return array( $ok, $ok ? __( '模型连接成功', 'snowlight' ) : $failed, $code );
    } finally {
        snowlight_ai_unlock( 0, $lock );
    }
}
add_action( 'admin_post_snowlight_ai_test', static function() {
    snowlight_ai_action_check( 'test' );
    $start = microtime( true );
    list( $ok, $message, $code ) = snowlight_ai_test_saved();
    wp_send_json( array(
        'ok' => $ok,
        'message' => $message . ( $code ? ' · HTTP ' . $code : '' ) . ' · ' . round( ( microtime( true ) - $start ) * 1000 ) . ' ms',
    ) );
} );

function snowlight_ai_admin_save() {
    if(!current_user_can('manage_options'))wp_die('','',array('response'=>403));
    if('POST'!==($_SERVER['REQUEST_METHOD']??''))wp_die('','',array('response'=>405));
    check_admin_referer('snowlight_ai_admin');
    $config=snowlight_ai_config();$msg='saved';
    $input=isset($_POST['sl_ai'])&&is_array($_POST['sl_ai'])?wp_unslash($_POST['sl_ai']):array();
    $v=static function($k,$d='')use($input){return isset($input[$k])&&is_string($input[$k])?trim($input[$k]):$d;};
    // The form always sends a 0/1 pair for each switch. Reject incomplete
    // submissions before changing generation preferences or credentials.
    foreach ( array( 'show', 'listing', 'annotation_show', 'auto', 'annotation_auto' ) as $key ) {
        if ( ! in_array( $input[$key] ?? null, array( '0', '1' ), true ) ) $msg = 'invalid';
    }
    foreach ( $input as $val ) if ( ! is_string( $val ) ) $msg = 'invalid';
    if ( '0' !== $v('remove_key','0') ) $msg='invalid';
    if ( 'invalid' === $msg ) {
        wp_safe_redirect( add_query_arg( 'sl_ai_notice', $msg, snowlight_admin_page_url('ai') ) );
        exit;
    }
    $url=$v('endpoint');
    // Shape check only; DNS/public-address validation happens in the worker.
    $valid_url=snowlight_ai_endpoint_shape($url);
    $provider=$v('provider','custom');
    $providers=snowlight_ai_providers();
    if (!isset($providers[$provider]) || ('custom'!==$provider && $providers[$provider][1]!==$url)) $valid_url='';
    $model=sanitize_text_field($v('model'));$prompt=snowlight_ai_prompt_value('prompt',$v('prompt',$config['prompt']));$aprompt=snowlight_ai_prompt_value('annotation_prompt',$v('annotation_prompt',$config['annotation_prompt']));
    $limit=$v('limit');$timeout=$v('timeout');
    // Count characters, not bytes, so CJK prompts match the browser maxlength hints.
    $len=static function($s){return function_exists('mb_strlen')?mb_strlen((string)$s,'UTF-8'):strlen((string)$s);};
    if(!$valid_url||!$model||$len($model)>150||!$prompt||$len($prompt)>6000||!$aprompt||$len($aprompt)>6000||!ctype_digit($limit)||(int)$limit<1000||(int)$limit>30000||!ctype_digit($timeout)||(int)$timeout<5||(int)$timeout>60) $msg='invalid';
    else {
        $next=array(
            'auto'=>'1'===$v('auto'),'annotation_auto'=>'1'===$v('annotation_auto'),'endpoint'=>$valid_url,'model'=>$model,'prompt'=>$prompt,'annotation_prompt'=>$aprompt,
            'limit'=>(int)$limit,'timeout'=>(int)$timeout,'exclude'=>implode(',',array_unique(array_filter(array_map('absint',preg_split('/[\s,，]+/u',$v('exclude'),-1,PREG_SPLIT_NO_EMPTY)?:array())))),'key_cipher'=>$config['key_cipher']??''
        );
        $legacy=!empty($config['key']);
        if ( $config['endpoint'] !== $valid_url && ( defined('SNOWLIGHT_AI_API_KEY') ||
            ( ( $legacy || !empty($config['key_cipher']) ) && (
                '' === $v('key') || hash_equals( snowlight_ai_key($config), $v('key') )
                || ( $legacy && hash_equals( (string) $config['key'], $v('key') ) )
            ) ) ) ) $msg='new_key';
        if(!defined('SNOWLIGHT_AI_API_KEY')) {
            if(''!==$v('key')){
                $key=$v('key');
                if(strlen($key)>1000||preg_match('/^[*•●·…]+$/u',$key)||preg_match('/[\s\x00-\x1f\x7f]/',$key))$msg='invalid_key';
                else {
                    $encrypted=snowlight_ai_encrypt_secret($key);
                    if(''===$encrypted||!hash_equals($key,snowlight_ai_decrypt_secret($encrypted)))$msg='encryption';
                    else {$next['key_cipher']=$encrypted;$legacy=false;}
                }
            }
        }
        // Never re-store an old plaintext key in a new settings write.
        if($legacy)$msg='encryption';
        if('saved'===$msg){
            update_option('snowlight_ai_settings',$next,false);
            set_theme_mod('snowlight_ai_summary_show','1'===$v('show'));
            set_theme_mod('snowlight_ai_summary_listing','1'===$v('listing'));
            set_theme_mod('snowlight_ai_annotation_show','1'===$v('annotation_show'));
        }
    }
    wp_safe_redirect(add_query_arg('sl_ai_notice',$msg,snowlight_admin_page_url('ai')));exit;
}
add_action('admin_post_snowlight_ai_admin','snowlight_ai_admin_save');

function snowlight_ai_admin_field($label,$key,$value,$type='text',$help='',$bounds=array()) {
    $id='sl-ai-'.$key;$name='sl_ai['.$key.']';
    $limits=array('endpoint'=>500,'model'=>150,'key'=>1000,'prompt'=>6000,'annotation_prompt'=>6000);
    $attrs=(isset($limits[$key])?' maxlength="'.(int)$limits[$key].'"':'').(in_array($key,array('endpoint','model'),true)?' required':'');
    echo '<div class="sl-admin-field"><div class="sl-admin-field-copy"><label for="'.esc_attr($id).'">'.esc_html($label).'</label>';
    if($help)echo '<p id="'.esc_attr($id.'-help').'">'.esc_html($help).'</p>';
    echo '</div><div class="sl-admin-field-input">';
    $a=$help?' aria-describedby="'.esc_attr($id.'-help').'"':'';
    if('password'===$type && !empty($bounds['stored']))$attrs.=' placeholder="••••••••"';
    if('check'===$type)echo '<input type="hidden" name="'.esc_attr($name).'" value="0"><input class="sl-admin-toggle" type="checkbox" role="switch" id="'.esc_attr($id).'" name="'.esc_attr($name).'" value="1"'.checked((bool)$value,true,false).$a.'>';
    elseif('textarea'===$type)echo '<textarea rows="6" id="'.esc_attr($id).'" name="'.esc_attr($name).'"'.$attrs.$a.'>'.esc_textarea($value).'</textarea>';
    else echo '<input id="'.esc_attr($id).'" name="'.esc_attr($name).'" type="'.esc_attr($type).'" value="'.esc_attr($value).'"'.$attrs.$a.('password'===$type?' autocomplete="new-password" autocapitalize="off" spellcheck="false"':'').('url'===$type?' inputmode="url" autocapitalize="off" spellcheck="false"':'').('number'===$type?' inputmode="numeric" min="'.esc_attr($bounds[0]).'" max="'.esc_attr($bounds[1]).'"':'').'>';
    if('textarea'===$type&&in_array($key,array('prompt','annotation_prompt'),true)){
        $defaults=snowlight_ai_defaults();
        echo '<p><button type="button" class="button" data-sl-ai-reset="'.esc_attr($id).'" data-sl-ai-default="'.esc_attr($defaults[$key]).'" aria-label="'.esc_attr(sprintf(__('%1$s：%2$s','snowlight'),__('恢复默认提示词','snowlight'),$label)).'">'.esc_html__('恢复默认提示词','snowlight').'</button></p>';
    }
    echo '</div></div>';
}
function snowlight_ai_admin_render() {
    if(!current_user_can('manage_options'))return;
    $config=snowlight_ai_config();
    $notice=isset($_GET['sl_ai_notice'])&&is_string($_GET['sl_ai_notice'])?sanitize_key(wp_unslash($_GET['sl_ai_notice'])):'';
    $messages=array('removed'=>__('密钥已移除。','snowlight'),'new_key'=>__('地址已更改，请先更换或移除旧密钥。','snowlight'),'saved'=>__('设置已保存。','snowlight'),'invalid'=>__('设置无效，已保留原值。','snowlight'),'invalid_key'=>__('API 密钥格式无效：不能包含空白或控制字符，且不超过 1000 字符。原设置未更改。','snowlight'),'encryption'=>__('无法安全加密密钥，原设置未更改。请配置 wp-config.php 中的加密常量。','snowlight'));
    if(isset($messages[$notice]))echo '<div class="notice '.(in_array($notice,array('saved','removed'),true)?'notice-success':'notice-warning').' inline" role="'.(in_array($notice,array('saved','removed'),true)?'status':'alert').'"><p>'.esc_html($messages[$notice]).'</p></div>';
    echo '<div class="sl-ai-toolbar"><p class="description">'.esc_html__('摘要与注解在后台异步生成。仅发送已发布、未加密文章的可见正文；兼容原有 Iro 元数据。','snowlight').'</p><div class="sl-admin-links sl-ai-links"><a class="button button-primary" href="'.esc_url(snowlight_ai_manage_url('summary')).'">'.esc_html__('AI 摘要管理','snowlight').'</a> <a class="button" href="'.esc_url(snowlight_ai_manage_url('annotation')).'">'.esc_html__('术语注解管理','snowlight').'</a></div></div>';
    echo '<form class="sl-ai-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="snowlight_ai_admin">';
    wp_nonce_field('snowlight_ai_admin');
    echo '<section class="sl-admin-group sl-ai-section"><h3 class="sl-admin-group-title">'.esc_html__('共用 API 服务配置','snowlight').'</h3>';
    $providers = snowlight_ai_providers();
    $selected = 'custom';
    foreach ( $providers as $slug => $item ) {
        if ( $item[1] === $config['endpoint'] ) $selected = $slug;
    }
    echo '<div class="sl-admin-field"><div class="sl-admin-field-copy"><label for="sl-ai-provider">' . esc_html__( '服务商', 'snowlight' ) . '</label>';
    echo '<p id="sl-ai-provider-help">' . esc_html__( '切换服务商或地址时，请输入新密钥或先删除旧密钥。模型名称需自行填写。', 'snowlight' ) . '</p></div>';
    echo '<div class="sl-admin-field-input"><select disabled id="sl-ai-provider" name="sl_ai[provider]" aria-describedby="sl-ai-provider-help">';
    foreach ( $providers as $slug => $item ) {
        echo '<option value="' . esc_attr( $slug ) . '" data-url="' . esc_attr( $item[1] ) . '"' . selected( $selected, $slug, false ) . '>' . esc_html( $item[0] ) . '</option>';
    }
    echo '</select></div></div>';
    snowlight_ai_admin_field(__('API 地址','snowlight'),'endpoint',$config['endpoint'],'url',__('填写 HTTPS 的 OpenAI 兼容 Chat Completions 完整地址。','snowlight'));
    snowlight_ai_admin_field(__('模型名称','snowlight'),'model',$config['model']);
    if(defined('SNOWLIGHT_AI_API_KEY'))echo '<div class="sl-admin-field sl-ai-const-key"><div class="sl-admin-field-copy"><span class="sl-admin-label">'.esc_html__('API 密钥','snowlight').'</span></div><div class="sl-admin-field-input"><p>'.esc_html__('API 密钥由 wp-config.php 的 SNOWLIGHT_AI_API_KEY 常量管理。','snowlight').'</p></div></div>';
    else {
        $stored=snowlight_ai_key($config);
        $help=$stored?__('已加密保存；留空保留现有密钥。','snowlight'):(!empty($config['key_cipher'])?__('现有密钥无法解密，请重新输入。','snowlight'):__('尚未设置。密钥只存于服务器端，不返回浏览器。','snowlight'));
        snowlight_ai_admin_field(__('API 密钥','snowlight'),'key','','password',$help,array('stored'=>!empty($config['key_cipher'])||!empty($config['key'])));
    }
    echo '<div class="sl-ai-actions" hidden><button type="button" id="sl-ai-test-btn" class="button" data-nonce="' . esc_attr( wp_create_nonce( snowlight_ai_action_scope( 'test' ) ) ) . '" data-busy="' . esc_attr__( '正在测试…', 'snowlight' ) . '" data-error="' . esc_attr__( '测试失败，请刷新页面后重试。', 'snowlight' ) . '">' . esc_html__( '测试 API', 'snowlight' ) . '</button>';
    if ( ! defined( 'SNOWLIGHT_AI_API_KEY' ) && ( ! empty( $config['key_cipher'] ) || ! empty( $config['key'] ) ) ) {
        echo '<button type="button" id="sl-ai-delete-btn" class="button" data-nonce="' . esc_attr( wp_create_nonce( snowlight_ai_action_scope( 'delete' ) ) ) . '" data-confirm="' . esc_attr__( '删除已保存的密钥？此操作无法撤销，未保存的更改也会丢失。', 'snowlight' ) . '">' . esc_html__( '移除已保存的密钥', 'snowlight' ) . '</button>';
    }
    echo '<span class="sl-ai-result" role="status" aria-live="polite">' . esc_html__( '只测试已保存的配置，不发送文章内容。', 'snowlight' ) . '</span></div>';

    echo '<div class="sl-ai-params">';
    snowlight_ai_admin_field(__('最多发送正文字符数','snowlight'),'limit',$config['limit'],'number','',array(1000,30000));
    snowlight_ai_admin_field(__('后台 API 超时秒数','snowlight'),'timeout',$config['timeout'],'number','',array(5,60));
    snowlight_ai_admin_field(__('排除文章 ID','snowlight'),'exclude',$config['exclude'],'text',__('以逗号隔开，排除的文章不会调用 API。','snowlight'));
    echo '</div></section>';
    echo '<section class="sl-admin-group sl-ai-section"><h3 class="sl-admin-group-title">'.esc_html__('AI 摘要','snowlight').'</h3>';
    snowlight_ai_admin_field(__('显示文章 AI 摘要','snowlight'),'show',get_theme_mod('snowlight_ai_summary_show',true),'check',__('有现成摘要时显示在正文前。','snowlight'));
    snowlight_ai_admin_field(__('首页使用 AI 摘要','snowlight'),'listing',get_theme_mod('snowlight_ai_summary_listing',true),'check',__('作者填写的原生摘要始终优先。','snowlight'));
    snowlight_ai_admin_field(__('发布或更新后自动生成','snowlight'),'auto',$config['auto'],'check',__('只在正文或标题变化时入队；保存不等待 API。默认关闭。','snowlight'));
    echo '</section>';
    echo '<section class="sl-admin-group sl-ai-section"><h3 class="sl-admin-group-title">'.esc_html__('AI 注解','snowlight').'</h3>';
    snowlight_ai_admin_field(__('显示术语注解','snowlight'),'annotation_show',get_theme_mod('snowlight_ai_annotation_show',true),'check',__('已有术语注解将以轻量点线及解释卡片呈现。','snowlight'));
    snowlight_ai_admin_field(__('自动生成注解','snowlight'),'annotation_auto',$config['annotation_auto'],'check',__('仅在文章内容变化后后台生成，可与摘要独立启用。','snowlight'));
    echo '</section>';
    echo '<details class="sl-admin-carousel sl-ai-prompts" data-sl-prompts><summary>'.esc_html__('编辑提示词','snowlight').'</summary>';
    echo '<p class="description">'.esc_html__('手动生成也会使用这些提示词。','snowlight').'</p>';
    snowlight_ai_admin_field(__('摘要提示词','snowlight'),'prompt',$config['prompt'],'textarea',__('内置提示词适用于一般文章，可按站点风格修改。恢复默认或清空后保存，只影响摘要；仍需输出纯文本。','snowlight'));
    snowlight_ai_admin_field(__('注解提示词','snowlight'),'annotation_prompt',$config['annotation_prompt'],'textarea',__('可自定义术语筛选、解释难度与语言。恢复默认或清空后保存，只影响注解；系统保留 JSON 格式要求。','snowlight'));
    echo '</details>';
    submit_button(__('保存更改','snowlight'));echo '</form>';
}
