<?php
/** Provider configuration and asynchronous management, restricted to site administrators. */
if (!defined('ABSPATH')) exit;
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
    if ( isset( $input['remove_key'] ) && ( ! in_array( $input['remove_key'], array( '0', '1' ), true ) ||
        ( '1' === $input['remove_key'] && '' !== $v('key') ) ) ) $msg = 'invalid';
    if ( 'invalid' === $msg ) {
        wp_safe_redirect( add_query_arg( 'sl_ai_notice', $msg, snowlight_admin_page_url('ai') ) );
        exit;
    }
    $url=$v('endpoint');
    // Shape check only; DNS/public-address validation happens in the worker.
    $valid_url=snowlight_ai_endpoint_shape($url);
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
        if(!defined('SNOWLIGHT_AI_API_KEY')) {
            if('1'===$v('remove_key')){$next['key_cipher']='';$legacy=false;}
            elseif(''!==$v('key')){
                $key=$v('key');
                if(strlen($key)>1000||preg_match('/[\s\x00-\x1f\x7f]/',$key))$msg='invalid_key';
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
    $messages=array('saved'=>__('设置已保存。','snowlight'),'invalid'=>__('设置无效，已保留原值。','snowlight'),'invalid_key'=>__('API 密钥格式无效：不能包含空白或控制字符，且不超过 1000 字符。原设置未更改。','snowlight'),'encryption'=>__('无法安全加密密钥，原设置未更改。请配置 wp-config.php 中的加密常量。','snowlight'));
    if(isset($messages[$notice]))echo '<div class="notice '.('saved'===$notice?'notice-success':'notice-warning').' inline" role="'.('saved'===$notice?'status':'alert').'"><p>'.esc_html($messages[$notice]).'</p></div>';
    echo '<p class="description">'.esc_html__('摘要与注解在后台异步生成。仅发送已发布、未加密文章的可见正文；兼容原有 Iro 元数据。','snowlight').'</p><div class="sl-admin-links sl-ai-links"><a class="button button-primary" href="'.esc_url(snowlight_ai_manage_url('summary')).'">'.esc_html__('AI 摘要管理','snowlight').'</a> <a class="button" href="'.esc_url(snowlight_ai_manage_url('annotation')).'">'.esc_html__('术语注解管理','snowlight').'</a></div>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="snowlight_ai_admin">';
    wp_nonce_field('snowlight_ai_admin');
    echo '<h3>'.esc_html__('共用 API 服务配置','snowlight').'</h3>';
    echo '<p class="description">'.esc_html__('AI 摘要和术语注解共用 API 地址、模型及加密密钥。两项功能可分别启用、编辑提示词和生成内容。','snowlight').'</p>';
    snowlight_ai_admin_field(__('API 地址','snowlight'),'endpoint',$config['endpoint'],'url',__('填写 HTTPS 的 OpenAI 兼容 Chat Completions 完整地址。','snowlight'));
    snowlight_ai_admin_field(__('模型名称','snowlight'),'model',$config['model']);
    if(defined('SNOWLIGHT_AI_API_KEY'))echo '<p>'.esc_html__('API 密钥由 wp-config.php 的 SNOWLIGHT_AI_API_KEY 常量管理。','snowlight').'</p>';
    else {
        $stored=snowlight_ai_key($config);
        $help=$stored?__('已加密保存；留空保留现有密钥。','snowlight'):(!empty($config['key_cipher'])?__('现有密钥无法解密，请重新输入。','snowlight'):__('尚未设置。密钥只存于服务器端，不返回浏览器。','snowlight'));
        snowlight_ai_admin_field(__('API 密钥','snowlight'),'key','','password',$help);
        if($stored||!empty($config['key_cipher'])||!empty($config['key']))snowlight_ai_admin_field(__('移除已保存的密钥','snowlight'),'remove_key',false,'check');
        if(!snowlight_ai_encryption_ready())echo '<div class="notice notice-warning inline"><p>'.esc_html__('加密尚未就绪：请设置至少 32 字节的 SNOWLIGHT_AI_ENCRYPTION_KEY，或使用安全的 WordPress wp-config.php 密钥与盐值。不会明文保存新密钥。','snowlight').'</p></div>';
        if(!empty($config['key']))echo '<div class="notice notice-warning inline"><p>'.esc_html__('检测到旧版未加密密钥。请配置加密密钥以自动迁移，或手动移除后重新输入；旧密钥不会调用 API。','snowlight').'</p></div>';
        echo '<p class="description">'.esc_html__('认证加密的密钥材料只来自 wp-config.php。更换密钥或盐值后可能需要重新录入 API 密钥。','snowlight').'</p>';
    }
    snowlight_ai_admin_field(__('最多发送正文字符数','snowlight'),'limit',$config['limit'],'number','',array(1000,30000));
    snowlight_ai_admin_field(__('后台 API 超时秒数','snowlight'),'timeout',$config['timeout'],'number','',array(5,60));
    snowlight_ai_admin_field(__('排除文章 ID','snowlight'),'exclude',$config['exclude'],'text',__('以逗号隔开，排除的文章不会调用 API。','snowlight'));
    echo '<h3>'.esc_html__('AI 摘要','snowlight').'</h3>';
    snowlight_ai_admin_field(__('显示文章 AI 摘要','snowlight'),'show',get_theme_mod('snowlight_ai_summary_show',true),'check',__('有现成摘要时显示在正文前。','snowlight'));
    snowlight_ai_admin_field(__('首页使用 AI 摘要','snowlight'),'listing',get_theme_mod('snowlight_ai_summary_listing',true),'check',__('作者填写的原生摘要始终优先。','snowlight'));
    snowlight_ai_admin_field(__('发布或更新后自动生成','snowlight'),'auto',$config['auto'],'check',__('只在正文或标题变化时入队；保存不等待 API。默认关闭。','snowlight'));
    echo '<h3>'.esc_html__('术语注解','snowlight').'</h3>';
    snowlight_ai_admin_field(__('显示术语注解','snowlight'),'annotation_show',get_theme_mod('snowlight_ai_annotation_show',true),'check',__('已有术语注解将以轻量点线及解释卡片呈现。','snowlight'));
    snowlight_ai_admin_field(__('自动生成注解','snowlight'),'annotation_auto',$config['annotation_auto'],'check',__('仅在文章内容变化后后台生成，可与摘要独立启用。','snowlight'));
    echo '<details class="sl-admin-carousel" data-sl-prompts><summary>'.esc_html__('编辑提示词','snowlight').'</summary>';
    echo '<p class="description">'.esc_html__('手动生成也会使用这些提示词。','snowlight').'</p>';
    snowlight_ai_admin_field(__('摘要提示词','snowlight'),'prompt',$config['prompt'],'textarea',__('内置提示词适用于一般文章，可按站点风格修改。恢复默认或清空后保存，只影响摘要；仍需输出纯文本。','snowlight'));
    snowlight_ai_admin_field(__('注解提示词','snowlight'),'annotation_prompt',$config['annotation_prompt'],'textarea',__('可自定义术语筛选、解释难度与语言。恢复默认或清空后保存，只影响注解；系统保留 JSON 格式要求。','snowlight'));
    echo '</details>';
    submit_button(__('保存更改','snowlight'));echo '</form>';
}
