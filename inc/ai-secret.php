<?php
/** Server-only authenticated storage of Snowlight provider credentials. */
if (!defined('ABSPATH')) exit;

function snowlight_ai_encryption_key() {
    // Never derive encryption material from database-stored wp_salt() fallbacks.
    $parts=array();
    if(defined('SNOWLIGHT_AI_ENCRYPTION_KEY')) {
        $secret=(string)SNOWLIGHT_AI_ENCRYPTION_KEY;
        if(strlen($secret)<32 || preg_match('/put your unique phrase here/i',$secret))return '';
        $parts[]=$secret;
    } else {
        foreach(array('AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT') as $constant) {
            if(defined($constant)) {
                $secret=(string)constant($constant);
                if(strlen($secret)>=32 && !preg_match('/put your unique phrase here/i',$secret))$parts[]=$secret;
            }
        }
        if(count(array_unique($parts))<2)return '';
    }
    return function_exists('hash_hkdf') ? hash_hkdf('sha256',implode("\0",$parts),32,'snowlight-ai-provider-key:v1') : '';
}
function snowlight_ai_encryption_ready() {
    if(''===snowlight_ai_encryption_key())return false;
    return function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt') || (function_exists('openssl_encrypt') && in_array('aes-256-gcm',openssl_get_cipher_methods(),true));
}
function snowlight_ai_encrypt_secret($plain) {
    $key=snowlight_ai_encryption_key();
    if(!is_string($plain)||''===$plain||''===$key||strlen($plain)>1000||preg_match('/[\s\x00-\x1f\x7f]/',$plain))return '';
    $aad='snowlight-ai-provider-key:v1';
    try {
        if(function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt')) {
            $nonce=random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
            $cipher=sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain,$aad,$nonce,$key);
            return 'sl1.xc20p.'.base64_encode($nonce.$cipher);
        }
        if(function_exists('openssl_encrypt')&&in_array('aes-256-gcm',openssl_get_cipher_methods(),true)){
            $nonce=random_bytes(12);$tag='';
            $cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,$aad,16);
            return is_string($cipher)&&strlen($tag)===16 ? 'sl1.a256gcm.'.base64_encode($nonce.$tag.$cipher) : '';
        }
    } catch(Throwable $e) { return ''; }
    return '';
}
function snowlight_ai_decrypt_secret($encoded) {
    if(!is_string($encoded)||strlen($encoded)>2200)return '';
    $parts=explode('.',$encoded,3);
    if(count($parts)!==3||$parts[0]!=='sl1')return '';
    $key=snowlight_ai_encryption_key();$raw=base64_decode($parts[2],true);
    if(''===$key||false===$raw)return '';
    $aad='snowlight-ai-provider-key:v1';
    try{
        if('xc20p'===$parts[1]&&function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt')&&strlen($raw)>40) {
            $nonce=substr($raw,0,24);$plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw,24),$aad,$nonce,$key);
        }elseif('a256gcm'===$parts[1]&&function_exists('openssl_decrypt')&&strlen($raw)>28) {
            $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),$aad);
        }else return '';
        return is_string($plain)&&strlen($plain)<=1000&&!preg_match('/[\s\x00-\x1f\x7f]/',$plain)?$plain:'';
    }catch(Throwable $e){return '';}
}
function snowlight_ai_migrate_secret() {
    if(!current_user_can('manage_options')||wp_doing_ajax()||wp_doing_cron())return;
    $saved=get_option('snowlight_ai_settings',array());
    if(!is_array($saved)||!array_key_exists('key',$saved)||!is_string($saved['key']))return;
    if(''=== (string)$saved['key']) {
        unset($saved['key']);update_option('snowlight_ai_settings',$saved,false);return;
    }
    // Preserve inaccessible legacy data rather than silently overwrite it. No worker uses plaintext.
    $encrypted=snowlight_ai_encrypt_secret((string)$saved['key']);
    if(''!==$encrypted && hash_equals((string)$saved['key'],snowlight_ai_decrypt_secret($encrypted))) {
        $saved['key_cipher']=$encrypted;unset($saved['key']);update_option('snowlight_ai_settings',$saved,false);
    }
}
add_action('admin_init','snowlight_ai_migrate_secret');
