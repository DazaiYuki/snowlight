<?php
/** Separate paginated summary and annotation management, no synchronous provider calls. */
if(!defined('ABSPATH'))exit;
function snowlight_ai_manage_url($kind='summary',$args=array()){
    return add_query_arg(array_merge(array('page'=>'annotation'===$kind?'snowlight-ai-annotations':'snowlight-ai-summaries'),$args),admin_url('edit.php'));
}
add_action('admin_menu',static function(){
    add_submenu_page('edit.php',__('AI 摘要管理','snowlight'),__('AI 摘要管理','snowlight'),'manage_options','snowlight-ai-summaries',static function(){snowlight_ai_manage_render('summary');});
    add_submenu_page('edit.php',__('术语注解管理','snowlight'),__('术语注解管理','snowlight'),'manage_options','snowlight-ai-annotations',static function(){snowlight_ai_manage_render('annotation');});
});
/** Loads the small scoped stylesheet/script only on the two management screens. */
add_action('admin_enqueue_scripts',static function(){
    $page=isset($_GET['page'])&&is_string($_GET['page'])?sanitize_key(wp_unslash($_GET['page'])):'';
    if(!in_array($page,array('snowlight-ai-summaries','snowlight-ai-annotations'),true)||!current_user_can('manage_options'))return;
    $css='assets/css/admin-ai-manage.css';$js='assets/js/admin-ai-manage.js';
    wp_enqueue_style('snowlight-ai-manage-admin',get_template_directory_uri().'/'.$css,array(),snowlight_asset_version(get_template_directory().'/'.$css,'1.0'));
    wp_enqueue_script('snowlight-ai-manage-admin',get_template_directory_uri().'/'.$js,array(),snowlight_asset_version(get_template_directory().'/'.$js,'1.0'),true);
    wp_localize_script('snowlight-ai-manage-admin','snowlightAiManageI18n',array(
        'noMode'=>__('请先选择批量操作。','snowlight'),
        'noPosts'=>__('请至少选择一篇文章。','snowlight'),
        'tooMany'=>__('一次最多处理 30 篇文章。','snowlight'),
        'working'=>__('正在提交…','snowlight'),
    ));
});
function snowlight_ai_manage_spec($kind){
    return 'annotation'===$kind?array('data'=>'iro_chatgpt_annotations','hash'=>'_snowlight_ai_annotation_hash','state'=>'_snowlight_ai_annotation_state','queue'=>'snowlight_annotation_queue','status'=>'snowlight_annotation_status'):array('data'=>'ai_summon_excerpt','hash'=>'_snowlight_ai_summary_hash','state'=>'_snowlight_ai_state','queue'=>'snowlight_ai_queue','status'=>'snowlight_ai_status');
}
function snowlight_ai_manage_filters($source){
    $filter=isset($source['ai_filter'])&&is_string($source['ai_filter'])?sanitize_key(wp_unslash($source['ai_filter'])):'all';
    return array(
      'ai_filter'=>in_array($filter,array('all','missing','has','pending','failed'),true)?$filter:'all',
      's'=>isset($source['s'])&&is_string($source['s'])?sanitize_text_field(wp_unslash($source['s'])):'',
      'ai_order'=>isset($source['ai_order'])&&'asc'===$source['ai_order']?'asc':'desc',
      'paged'=>isset($source['paged'])&&is_scalar($source['paged'])?max(1,absint($source['paged'])):1
    );
}
function snowlight_ai_manage_has_current($post,$kind){
    if('annotation'===$kind){
        $h=get_post_meta($post->ID,'_snowlight_ai_annotation_hash',true);$s=get_post_meta($post->ID,'_snowlight_ai_annotation_state',true);
        if(is_string($h)&&''!==$h&&hash_equals($h,snowlight_ai_fingerprint($post))&&is_array($s)&&'ready'===($s['state']??''))return true;
        return (bool)snowlight_annotation_current($post);
    }
    return ''!==snowlight_ai_current_summary($post);
}
/** Plain, non-secret explanation for a stored worker error code. Provider bodies are never stored or shown. */
function snowlight_ai_manage_error_label($code){
    $code=is_string($code)?$code:'';
    $map=array(
        'config'=>__('API 配置不完整，请检查地址、模型和密钥。','snowlight'),
        'empty'=>__('文章没有可发送的可见正文。','snowlight'),
        'transport'=>__('无法连接 API 服务。','snowlight'),
        'retry'=>__('API 服务繁忙或限流，重试后仍失败。','snowlight'),
        'invalid_response'=>__('API 返回的内容无法使用。','snowlight'),
    );
    if(isset($map[$code]))return $map[$code];
    if(preg_match('/^http_([1-5][0-9]{2})$/D',$code,$m))return sprintf(__('API 返回 HTTP %s。','snowlight'),$m[1]);
    return __('生成失败。','snowlight');
}
function snowlight_ai_manage_title($post){
    $title=trim(wp_strip_all_tags(get_the_title($post)));
    return ''===$title?__('（无标题）','snowlight'):$title;
}
function snowlight_ai_manage_action(){
    if(!current_user_can('manage_options'))wp_die('','',array('response'=>403));
    if('POST'!==($_SERVER['REQUEST_METHOD']??''))wp_die('','',array('response'=>405));
    check_admin_referer('snowlight_ai_manage');
    $kind=isset($_POST['kind'])&&'annotation'===$_POST['kind']?'annotation':'summary';$spec=snowlight_ai_manage_spec($kind);
    $filters=snowlight_ai_manage_filters($_POST);$result='saved';$extra=array();
    $action=isset($_POST['sl_action'])&&is_string($_POST['sl_action'])?sanitize_key(wp_unslash($_POST['sl_action'])):'';
    if('bulk'===$action){
        $row=isset($_POST['single_post_id'])&&is_scalar($_POST['single_post_id'])?absint($_POST['single_post_id']):0;
        $ids=$row?array($row):($_POST['post_ids']??array());
        $mode=$row?'regenerate':(isset($_POST['bulk_mode'])&&is_string($_POST['bulk_mode'])?sanitize_key(wp_unslash($_POST['bulk_mode'])):'');
        if(!is_array($ids)){$result='invalid';}
        elseif(count($ids)>30){$result='toomany';}
        else{
            $ids=array_unique(array_filter(array_map(static function($v){return is_scalar($v)?absint($v):0;},$ids)));
            if(!$ids||''===$mode){$result='none';}
            elseif(!in_array($mode,array('missing','regenerate'),true)){$result='invalid';}
            else{
                $queued=0;$skipped=0;$delay=15;
                foreach($ids as $id){
                    $post=get_post($id);
                    if(!current_user_can('edit_post',$id)||!snowlight_ai_eligible($post,snowlight_ai_config(),$kind)||('missing'===$mode&&snowlight_ai_manage_has_current($post,$kind))){++$skipped;continue;}
                    if(call_user_func($spec['queue'],$post,true,$delay)){++$queued;$delay+=20;}else ++$skipped;
                }
                $result='bulk';$extra=array('queued'=>$queued,'skipped'=>$skipped);
            }
        }
    }elseif(in_array($action,array('edit','clear'),true)){
        $id=isset($_POST['post_id'])&&is_scalar($_POST['post_id'])?absint($_POST['post_id']):0;$post=get_post($id);
        if(!$post instanceof WP_Post||'post'!==$post->post_type||'publish'!==$post->post_status||$post->post_password||!current_user_can('edit_post',$id))$result='invalid';
        elseif('clear'===$action&&(!isset($_POST['confirm_clear'])||'1'!==$_POST['confirm_clear']))$result='confirm';
        else{
            $hash=snowlight_ai_fingerprint($post);
            if('clear'===$action){
                call_user_func($spec['status'],$id,$hash,'cleared');
                delete_post_meta($id,$spec['data']);delete_post_meta($id,$spec['hash']);
                $result='cleared';
            }else{
                if('annotation'===$kind){
                    $terms=isset($_POST['term'])&&is_array($_POST['term'])?array_slice(wp_unslash($_POST['term']),0,25,true):array();
                    $definitions=isset($_POST['definition'])&&is_array($_POST['definition'])?array_slice(wp_unslash($_POST['definition']),0,25,true):array();
                    $values=array();
                    foreach($terms as $i=>$term)if(is_string($term)&&is_string($definitions[$i]??null))$values[$term]=$definitions[$i];
                    $value=snowlight_annotation_clean($values,snowlight_ai_plain(snowlight_ai_visible_source($post->post_content),60000));
                }else $value=isset($_POST['summary_text'])&&is_string($_POST['summary_text'])?snowlight_ai_plain(wp_unslash($_POST['summary_text'])):'';
                if('annotation'!==$kind&&''===$value)$result='empty';
                else{
                    call_user_func($spec['status'],$id,$hash,'ready');
                    update_post_meta($id,$spec['data'],wp_slash($value));update_post_meta($id,$spec['hash'],$hash);
                }
            }
            clean_post_cache($id);
        }
    }else $result='invalid';
    wp_safe_redirect(snowlight_ai_manage_url($kind,array_merge($filters,$extra,array('sl_ai_notice'=>$result))));exit;
}
add_action('admin_post_snowlight_ai_manage','snowlight_ai_manage_action');
function snowlight_ai_manage_hidden($kind,$filters,$action){
    echo '<input type="hidden" name="action" value="snowlight_ai_manage"><input type="hidden" name="kind" value="'.esc_attr($kind).'"><input type="hidden" name="sl_action" value="'.esc_attr($action).'">';
    foreach($filters as $k=>$v)echo '<input type="hidden" name="'.esc_attr($k).'" value="'.esc_attr((string)$v).'">';
    wp_nonce_field('snowlight_ai_manage');
}
function snowlight_ai_manage_notice($class,$message){
    echo '<div class="notice '.esc_attr($class).'" role="'.('notice-warning'===$class||'notice-error'===$class?'alert':'status').'"><p>'.esc_html($message).'</p></div>';
}
function snowlight_ai_manage_render($kind){
    if(!current_user_can('manage_options'))wp_die('','',array('response'=>403));
    $annotation='annotation'===$kind;$spec=snowlight_ai_manage_spec($kind);$filters=snowlight_ai_manage_filters($_GET);
    $labels=array('all'=>__('全部文章','snowlight'),'missing'=>__('未生成','snowlight'),'has'=>__('有已存内容','snowlight'),'pending'=>__('排队或生成中','snowlight'),'failed'=>__('失败','snowlight'));
    $statuses=array('queued'=>__('排队中','snowlight'),'running'=>__('生成中','snowlight'),'ready'=>__('已生成','snowlight'),'failed'=>__('失败，可重新生成','snowlight'),'cleared'=>__('已清除','snowlight'));
    $title=$annotation?__('术语注解管理','snowlight'):__('AI 摘要管理','snowlight');
    echo '<div class="wrap sl-ai-manage"><h1 class="wp-heading-inline">'.esc_html($title).'</h1> <a class="page-title-action" href="'.esc_url(snowlight_admin_page_url('ai')).'">'.esc_html__('AI 设置','snowlight').'</a><hr class="wp-header-end"><p class="sl-ai-intro">'.esc_html__('选择已发布的文章，批量生成或重新生成。任务在后台分批执行，不阻塞管理页面。','snowlight').'</p>';
    $notice=isset($_GET['sl_ai_notice'])&&is_string($_GET['sl_ai_notice'])?sanitize_key(wp_unslash($_GET['sl_ai_notice'])):'';
    if('bulk'===$notice){
        $que=isset($_GET['queued'])&&is_scalar($_GET['queued'])?min(30,absint($_GET['queued'])):0;$sk=isset($_GET['skipped'])&&is_scalar($_GET['skipped'])?min(30,absint($_GET['skipped'])):0;
        snowlight_ai_manage_notice($que?'notice-info':'notice-warning',sprintf(__('已接受 %1$d 项（含已在队列中），跳过 %2$d 项。稍后刷新查看状态。','snowlight'),$que,$sk));
    }else{
        $notices=array(
            'saved'=>array('notice-success',__('设置已保存。','snowlight')),
            'cleared'=>array('notice-success',__('内容已清除。','snowlight')),
            'invalid'=>array('notice-warning',__('操作无效，已保留原内容。','snowlight')),
            'empty'=>array('notice-warning',__('摘要不能为空，已保留原内容。如需移除请使用“清除”。','snowlight')),
            'confirm'=>array('notice-warning',__('请先勾选“确认清除”。','snowlight')),
            'none'=>array('notice-warning',__('请先选择文章和批量操作。','snowlight')),
            'toomany'=>array('notice-warning',__('一次最多处理 30 篇文章。','snowlight')),
        );
        if(isset($notices[$notice]))snowlight_ai_manage_notice($notices[$notice][0],$notices[$notice][1]);
    }
    $config=snowlight_ai_config();
    if(!snowlight_ai_key($config))snowlight_ai_manage_notice('notice-warning',__('API 密钥尚未就绪；仍可编辑或清除现有内容。','snowlight'));
    $edit=isset($_GET['edit_id'])&&is_scalar($_GET['edit_id'])?absint($_GET['edit_id']):0;
    if($edit){
        $post=current_user_can('edit_post',$edit)?get_post($edit):null;
        if($post instanceof WP_Post&&'post'===$post->post_type&&'publish'===$post->post_status&&!$post->post_password){
            $form_action=esc_url(admin_url('admin-post.php'));
            echo '<section class="card sl-ai-edit" aria-labelledby="sl-ai-edit-title"><h2 id="sl-ai-edit-title">'.esc_html(snowlight_ai_manage_title($post)).'</h2><p><a href="'.esc_url(snowlight_ai_manage_url($kind,$filters)).'">&larr; '.esc_html__('返回列表','snowlight').'</a></p>';
            echo '<form method="post" action="'.$form_action.'">';snowlight_ai_manage_hidden($kind,$filters,'edit');echo '<input type="hidden" name="post_id" value="'.esc_attr((string)$edit).'">';
            if($annotation){
                $vals=snowlight_annotation_clean(get_post_meta($edit,$spec['data'],true));
                $rows=array();foreach($vals as $term=>$definition)$rows[]=array($term,$definition);
                while(count($rows)<min(20,count($vals)+5))$rows[]=array('','');
                echo '<p>'.esc_html__('术语必须出现在文章可见正文。清空词条可移除，最多 20 个。','snowlight').'</p><div class="sl-ai-table-wrap"><table class="widefat striped sl-ai-annotation-table"><thead><tr><th scope="col">'.esc_html__('术语','snowlight').'</th><th scope="col">'.esc_html__('解释','snowlight').'</th></tr></thead><tbody>';
                foreach($rows as $i=>$row)echo '<tr><td><input type="text" name="term['.esc_attr($i).']" value="'.esc_attr($row[0]).'" maxlength="64" aria-label="'.esc_attr(sprintf(__('术语 %d','snowlight'),$i+1)).'"></td><td><textarea name="definition['.esc_attr($i).']" rows="2" maxlength="400" aria-label="'.esc_attr(sprintf(__('解释 %d','snowlight'),$i+1)).'">'.esc_textarea($row[1]).'</textarea></td></tr>';
                echo '</tbody></table></div>';
            }else echo '<p><label for="sl-ai-summary-text">'.esc_html__('摘要正文','snowlight').'</label></p><textarea id="sl-ai-summary-text" name="summary_text" rows="6" maxlength="1600" class="large-text">'.esc_textarea(snowlight_ai_plain(get_post_meta($edit,$spec['data'],true))).'</textarea>';
            submit_button(__('保存更改','snowlight'));echo '</form><form method="post" action="'.$form_action.'" class="sl-ai-clear">';snowlight_ai_manage_hidden($kind,$filters,'clear');
            echo '<input type="hidden" name="post_id" value="'.esc_attr((string)$edit).'"><label><input type="checkbox" name="confirm_clear" value="1" required> '.esc_html__('确认清除','snowlight').'</label> <button type="submit" class="button button-link-delete">'.esc_html__('清除','snowlight').'</button></form></section>';
        }else snowlight_ai_manage_notice('notice-warning',__('操作无效，已保留原内容。','snowlight'));
    }
    $qargs=array('post_type'=>'post','post_status'=>'publish','has_password'=>false,'posts_per_page'=>30,'paged'=>$filters['paged'],'orderby'=>'date','order'=>strtoupper($filters['ai_order']),'s'=>$filters['s'],'ignore_sticky_posts'=>true,'update_post_term_cache'=>false);
    if('missing'===$filters['ai_filter'])$qargs['meta_query']=array('relation'=>'OR',array('key'=>$spec['data'],'compare'=>'NOT EXISTS'),array('key'=>$spec['data'],'value'=>'','compare'=>'='),array('key'=>$spec['data'],'value'=>'a:0:{}','compare'=>'='));
    elseif('has'===$filters['ai_filter'])$qargs['meta_query']=array('relation'=>'AND',array('key'=>$spec['data'],'compare'=>'EXISTS'),array('key'=>$spec['data'],'value'=>'','compare'=>'!='),array('key'=>$spec['data'],'value'=>'a:0:{}','compare'=>'!='));
    elseif('pending'===$filters['ai_filter'])$qargs['meta_query']=array('relation'=>'OR',array('key'=>$spec['state'],'value'=>'s:5:"state";s:6:"queued";','compare'=>'LIKE'),array('key'=>$spec['state'],'value'=>'s:5:"state";s:7:"running";','compare'=>'LIKE'));
    elseif('failed'===$filters['ai_filter'])$qargs['meta_query']=array(array('key'=>$spec['state'],'value'=>'s:5:"state";s:6:"failed";','compare'=>'LIKE'));
    $q=new WP_Query($qargs);
    echo '<form method="get" action="'.esc_url(admin_url('edit.php')).'" class="sl-ai-filters"><input type="hidden" name="page" value="'.esc_attr($annotation?'snowlight-ai-annotations':'snowlight-ai-summaries').'"><label for="sl-ai-status">'.esc_html__('生成状态','snowlight').'</label> <select id="sl-ai-status" name="ai_filter">';
    foreach($labels as $k=>$label)echo '<option value="'.esc_attr($k).'"'.selected($filters['ai_filter'],$k,false).'>'.esc_html($label).'</option>';
    echo '</select><label class="screen-reader-text" for="sl-ai-order">'.esc_html__('文章排序','snowlight').'</label><select id="sl-ai-order" name="ai_order"><option value="desc"'.selected($filters['ai_order'],'desc',false).'>'.esc_html__('最新优先','snowlight').'</option><option value="asc"'.selected($filters['ai_order'],'asc',false).'>'.esc_html__('最早优先','snowlight').'</option></select><label class="screen-reader-text" for="sl-ai-search">'.esc_html__('搜索文章','snowlight').'</label><input type="search" id="sl-ai-search" name="s" value="'.esc_attr($filters['s']).'" placeholder="'.esc_attr__('搜索文章','snowlight').'"><button type="submit" class="button">'.esc_html__('筛选','snowlight').'</button></form>';
    echo '<form method="post" id="sl-ai-bulk-form" action="'.esc_url(admin_url('admin-post.php')).'">';snowlight_ai_manage_hidden($kind,$filters,'bulk');
    echo '<div class="tablenav top"><div class="alignleft actions bulkactions"><label for="sl-bulk-mode" class="screen-reader-text">'.esc_html__('批量操作','snowlight').'</label><select id="sl-bulk-mode" name="bulk_mode"><option value="">'.esc_html__('批量操作','snowlight').'</option><option value="missing">'.esc_html__('生成缺失或过期内容','snowlight').'</option><option value="regenerate">'.esc_html__('重新生成所选文章','snowlight').'</option></select> <button class="button action" type="submit">'.esc_html__('应用','snowlight').'</button></div><div class="tablenav-pages"><span class="displaying-num">'.esc_html(sprintf(__('%s 篇','snowlight'),number_format_i18n($q->found_posts))).'</span></div></div>';
    echo '<p class="sl-ai-form-error" id="sl-ai-form-error" role="alert" hidden></p>';
    $head='<th scope="col" class="manage-column column-title column-primary">'.esc_html__('文章','snowlight').'</th><th scope="col" class="manage-column column-status">'.esc_html__('内容 / 状态','snowlight').'</th><th scope="col" class="manage-column column-actions">'.esc_html__('操作','snowlight').'</th>';
    echo '<table class="wp-list-table widefat fixed striped table-view-list posts sl-ai-list"><thead><tr><td class="manage-column column-cb check-column"><input type="checkbox" id="cb-select-all-1" aria-label="'.esc_attr__('选择本页所有文章','snowlight').'"></td>'.$head.'</tr></thead><tbody id="the-list">';
    foreach($q->posts as $post){
        if(!current_user_can('edit_post',$post->ID))continue;
        $state=get_post_meta($post->ID,$spec['state'],true);$h=snowlight_ai_fingerprint($post);
        $current_state=is_array($state)&&($state['hash']??'')===$h?($state['state']??''):'';
        $raw=get_post_meta($post->ID,$spec['data'],true);
        $content=$annotation?snowlight_annotation_clean($raw):snowlight_ai_plain($raw);
        $old_hash=get_post_meta($post->ID,$spec['hash'],true);
        $stale=is_string($old_hash)&&''!==$old_hash&&!hash_equals($old_hash,$h);
        $label=$statuses[$current_state]??($stale?__('旧内容（文章已更新）','snowlight'):($content?__('已有内容','snowlight'):__('尚未生成','snowlight')));
        $badge=isset($statuses[$current_state])?sanitize_html_class((string)$current_state):($stale?'stale':($content?'has':'none'));
        $eligible=snowlight_ai_eligible($post,$config,$kind);$post_title=snowlight_ai_manage_title($post);
        echo '<tr><th scope="row" class="check-column"><input type="checkbox" name="post_ids[]" value="'.esc_attr((string)$post->ID).'" aria-label="'.esc_attr($post_title).'"'.(!$eligible?' disabled':'').'></th><td class="title column-title column-primary"><strong><a href="'.esc_url(get_edit_post_link($post->ID)).'">'.esc_html($post_title).'</a></strong><div class="sl-ai-meta">#'.esc_html((string)$post->ID).' · '.esc_html(get_the_date('',$post)).'</div><button type="button" class="toggle-row"><span class="screen-reader-text">'.esc_html__('显示更多细节','snowlight').'</span></button></td><td class="column-status" data-colname="'.esc_attr__('内容 / 状态','snowlight').'"><span class="sl-ai-status sl-ai-status--'.esc_attr($badge).'">'.esc_html($label).'</span>';
        if(!$eligible)echo '<small class="sl-ai-note">'.esc_html__('排除或不符合生成条件','snowlight').'</small>';
        if('failed'===$current_state){
            $code=is_array($state)&&is_string($state['error']??null)&&preg_match('/^[a-z0-9_]{1,40}$/D',$state['error'])?$state['error']:'';
            echo '<small class="sl-ai-note sl-ai-note--error">'.esc_html(snowlight_ai_manage_error_label($code)).($code?' <code>'.esc_html($code).'</code>':'').'</small>';
        }
        if($annotation&&$content)echo '<p class="sl-ai-preview">'.esc_html(implode('、',array_slice(array_keys($content),0,4))).(count($content)>4?'…':'').'</p>';
        elseif(!$annotation&&$content)echo '<p class="sl-ai-preview">'.esc_html(wp_html_excerpt($content,100,'…')).'</p>';
        echo '</td><td class="column-actions" data-colname="'.esc_attr__('操作','snowlight').'"><button type="submit" name="single_post_id" value="'.esc_attr((string)$post->ID).'" class="button" aria-label="'.esc_attr(sprintf(__('生成：%s','snowlight'),$post_title)).'"'.(!$eligible?' disabled':'').'>'.esc_html__('生成','snowlight').'</button> <a class="button" href="'.esc_url(snowlight_ai_manage_url($kind,array_merge($filters,array('edit_id'=>$post->ID)))).'" aria-label="'.esc_attr(sprintf(__('编辑：%s','snowlight'),$post_title)).'">'.esc_html__('编辑','snowlight').'</a></td></tr>';
    }
    if(!$q->posts)echo '<tr class="no-items"><td class="colspanchange" colspan="4">'.esc_html__('没有匹配的文章。','snowlight').'</td></tr>';
    echo '</tbody><tfoot><tr><td class="manage-column column-cb check-column"><input id="cb-select-all-2" type="checkbox" aria-label="'.esc_attr__('选择本页所有文章','snowlight').'"></td>'.$head.'</tr></tfoot></table></form>';
    if($q->max_num_pages>1){
        $base=str_replace('999999','%#%',snowlight_ai_manage_url($kind,array_merge($filters,array('paged'=>999999))));
        $links = paginate_links( array(
            'base'      => $base,
            'format'    => '',
            'current'   => $filters['paged'],
            'total'     => $q->max_num_pages,
            'prev_text' => '<span class="screen-reader-text">' . esc_html__( '上一页', 'snowlight' ) . '</span>',
            'next_text' => '<span class="screen-reader-text">' . esc_html__( '下一页', 'snowlight' ) . '</span>',
        ) );
        echo '<div class="tablenav bottom"><div class="tablenav-pages"><nav class="sl-ai-pagination" aria-label="' . esc_attr__( '分页', 'snowlight' ) . '">' . wp_kses_post( $links ) . '</nav></div></div>';
    }
    echo '</div>';
}
