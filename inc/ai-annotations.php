<?php
/** Native cached explanations with Iro metadata compatibility. */
if (!defined('ABSPATH')) exit;
function snowlight_annotation_clean($input,$visible=null) {
    if(!is_array($input))return array();
    $out=array();
    foreach($input as $raw_term=>$raw_definition){
        if(!is_string($raw_term)||!is_string($raw_definition))continue;
        $term=snowlight_ai_plain($raw_term,64);$definition=snowlight_ai_plain($raw_definition,400);
        if(''===$term||''===$definition||!preg_match('/[\p{L}\p{N}]/u',$term)||preg_match('/^[A-Za-z0-9]$/D',$term))continue;
        if(null!==$visible){
            $found=function_exists('mb_stripos')?mb_stripos($visible,$term,0,'UTF-8'):stripos($visible,$term);
            if(false===$found)continue;
        }
        $out[$term]=$definition;
        if(count($out)>=20)break;
    }
    return $out;
}
function snowlight_annotation_current($post){
    if(!$post instanceof WP_Post||'publish'!==$post->post_status||$post->post_password)return array();
    $raw=get_post_meta($post->ID,'iro_chatgpt_annotations',true);
    if(!is_array($raw)||!$raw)return array();
    $hash=get_post_meta($post->ID,'_snowlight_ai_annotation_hash',true);
    if(is_string($hash)&&''!==$hash&&!hash_equals($hash,snowlight_ai_fingerprint($post)))return array();
    $visible=snowlight_ai_plain(snowlight_ai_visible_source($post->post_content),60000);
    return snowlight_annotation_clean($raw,$visible);
}
function snowlight_annotation_display($post){
    static $cache=array();
    if(!snowlight_ai_allowed($post,'annotation',snowlight_ai_config()))return array();
    if(!isset($cache[$post->ID]))$cache[$post->ID]=snowlight_annotation_current($post);
    return $cache[$post->ID];
}
function snowlight_annotation_status($id,$hash,$state,$error='',$attempt=0){
    update_post_meta($id,'_snowlight_ai_annotation_state',array('hash'=>$hash,'state'=>$state,'error'=>$error,'attempt'=>(int)$attempt,'updated'=>time()));
}
function snowlight_annotation_queue($post,$manual=false,$delay=35){
    $config=snowlight_ai_config();
    if(!snowlight_ai_eligible($post,$config,'annotation')||(!$manual&&!snowlight_ai_auto_for($post,'annotation',$config))||!snowlight_ai_key($config)||!$config['endpoint']||!$config['model'])return false;
    $hash=snowlight_ai_fingerprint($post);$state=get_post_meta($post->ID,'_snowlight_ai_annotation_state',true);
    if(!$manual&&hash_equals($hash,(string)get_post_meta($post->ID,'_snowlight_ai_annotation_hash',true))&&is_array($state)&&'ready'===($state['state']??''))return true;
    if(snowlight_ai_queue_pending('snowlight_annotation_run',$post->ID,$hash,$state,snowlight_ai_auto_for($post,'annotation',$config))){
        if(!snowlight_ai_queue_active($state,$hash))snowlight_annotation_status($post->ID,$hash,'queued');
        return true;
    }
    $args=array((int)$post->ID,$hash,0,(bool)$manual);
    $scheduled=wp_schedule_single_event(time()+min(1800,max(10,absint($delay))),'snowlight_annotation_run',$args,true);
    if(is_wp_error($scheduled)||!$scheduled)return false;
    snowlight_annotation_status($post->ID,$hash,'queued');return true;
}
add_action('wp_after_insert_post',static function($post_id,$post,$update,$before){
    if ('post'!==$post->post_type || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $changed = snowlight_ai_mode_saved($post_id,'annotation');
    if(!$changed && $before instanceof WP_Post&&$before->post_status===$post->post_status&&$before->post_content===$post->post_content&&$before->post_title===$post->post_title&&$before->post_password===$post->post_password)return;
    snowlight_annotation_queue($post,false);
},11,4);
function snowlight_annotation_run($id,$hash,$attempt=0,$manual=false){
    if(!is_string($hash)||!preg_match('/^[0-9a-f]{64}$/D',$hash))return;
    $post=get_post(absint($id));$config=snowlight_ai_config();
    if(!snowlight_ai_eligible($post,$config,'annotation')||!hash_equals($hash,snowlight_ai_fingerprint($post))||(!$manual&&!snowlight_ai_auto_for($post,'annotation',$config)))return;
    $state=get_post_meta($id,'_snowlight_ai_annotation_state',true);
    if(!is_array($state)||($state['hash']??'')!==$hash||!in_array($state['state']??'',array('queued','running'),true))return;
    $token=snowlight_ai_lock($post->ID);
    if(''===$token){
        if($attempt<2)wp_schedule_single_event(time()+180,'snowlight_annotation_run',array((int)$id,$hash,$attempt+1,(bool)$manual));return;
    }
    try{
        // Recheck the job after acquiring the shared worker lock.
        clean_post_cache($id);$post=get_post($id);$config=snowlight_ai_config();
        $state=get_post_meta($id,'_snowlight_ai_annotation_state',true);
        if(!is_array($state)||($state['hash']??'')!==$hash||!in_array($state['state']??'',array('queued','running'),true)||!snowlight_ai_eligible($post,$config,'annotation')||!hash_equals($hash,snowlight_ai_fingerprint($post))||(!$manual&&!snowlight_ai_auto_for($post,'annotation',$config)))return;
        snowlight_annotation_status($id,$hash,'running','',$attempt);
        $result=snowlight_ai_provider_raw($post,$config,$config['annotation_prompt']."\n".'Return a single JSON object mapping terms appearing in the article to plain-text explanations. Return {} if none qualify. No other output.');
        clean_post_cache($id);$latest=get_post($id);$current=snowlight_ai_config();
        $state=get_post_meta($id,'_snowlight_ai_annotation_state',true);
        if(!is_array($state)||($state['hash']??'')!==$hash||'running'!==($state['state']??'')||!snowlight_ai_eligible($latest,$current,'annotation')||!hash_equals($hash,snowlight_ai_fingerprint($latest))||(!$manual&&!snowlight_ai_auto_for($latest,'annotation',$current)))return;
        if(!is_wp_error($result)){
            $raw=trim($result);
            if(preg_match('/^\\x60{3}(?:json)?\s*(.*?)\s*\\x60{3}$/is',$raw,$match))$raw=$match[1];
            $decoded=json_decode($raw,true);
            if(!is_array($decoded)||json_last_error()!==JSON_ERROR_NONE||!preg_match('/^\s*\{/',$raw))$result=new WP_Error('invalid_response');
            else $result=snowlight_annotation_clean($decoded,snowlight_ai_plain(snowlight_ai_visible_source($latest->post_content),60000));
        }
        if(is_wp_error($result)){
            $err=$result->get_error_code();
            if(in_array($err,array('transport','retry'),true)&&$attempt<2&&wp_schedule_single_event(time()+($attempt+1)*180,'snowlight_annotation_run',array((int)$id,$hash,$attempt+1,(bool)$manual)))snowlight_annotation_status($id,$hash,'queued',$err,$attempt+1);
            else snowlight_annotation_status($id,$hash,'failed',$err,$attempt);
            return;
        }
        update_post_meta($id,'iro_chatgpt_annotations',wp_slash($result));
        update_post_meta($id,'_snowlight_ai_annotation_hash',$hash);
        snowlight_annotation_status($id,$hash,'ready','',$attempt);clean_post_cache($id);
    }finally{snowlight_ai_unlock($id,$token);}
}
add_action('snowlight_annotation_run','snowlight_annotation_run',10,4);
add_action('wp_enqueue_scripts',static function(){
    if(is_admin()||!is_singular('post')||post_password_required()||!snowlight_annotation_display(get_queried_object()))return;
    $version=(string)wp_get_theme(get_template())->get('Version');
    snowlight_enqueue_optimized_style('snowlight-annotations','assets/css/annotations.css',array(),$version);
    snowlight_enqueue_optimized_script('snowlight-annotations','assets/js/annotations.js',array(),$version,array('in_footer'=>true,'strategy'=>'defer'));
    wp_localize_script('snowlight-annotations','snowlightAnnotationsI18n',array('prev'=>__('上一页','snowlight'),'next'=>__('下一页','snowlight'),'pages'=>__('注解分页','snowlight'),'close'=>__('关闭','snowlight'),'explanation'=>__('术语解释','snowlight')));
},28);
function snowlight_annotation_render(){
    $items=snowlight_annotation_display(get_post());
    if(!$items)return;
    echo '<details class="sl-annotations-glossary"><summary><span>'.esc_html__('术语注解','snowlight').'</span> <span class="sl-annotations-count">'.esc_html(number_format_i18n(count($items))).'</span></summary><dl>';
    foreach($items as $term=>$definition)echo '<dt>'.esc_html($term).'</dt><dd>'.esc_html($definition).'</dd>';
    echo '</dl></details>';
}
