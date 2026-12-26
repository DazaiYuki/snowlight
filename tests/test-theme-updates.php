<?php
/**
 * Offline regression for the authenticated-shape GitHub update downloader.
 * Run: php tests/test-theme-updates.php
 * All HTTP calls use fixtures; no WordPress installation or credentials needed.
 */
declare(strict_types=1);
error_reporting(E_ALL);

$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/snowlight-updater-test-' . bin2hex(random_bytes(8));
mkdir($tmp . '/wp-admin/includes', 0700, true);
file_put_contents($tmp . '/wp-admin/includes/file.php', '<?php /* Fixture: wp_tempnam below. */');
define('ABSPATH', $tmp . '/');
define('HOUR_IN_SECONDS', 3600);
define('MINUTE_IN_SECONDS', 60);
register_shutdown_function(static function () use ($tmp) {
    foreach (glob($tmp . '/download-*') as $path) {
        unlink($path);
    }
    unlink($tmp . '/wp-admin/includes/file.php');
    rmdir($tmp . '/wp-admin/includes');
    rmdir($tmp . '/wp-admin');
    rmdir($tmp);
});

class WP_Error {
    private $code, $message, $data;
    public function __construct($code, $message, $data = null) {
        $this->code = $code; $this->message = $message; $this->data = $data;
    }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
    public function get_error_data() { return $this->data; }
}
class Theme_Upgrader {}
function __($message, $domain = '') { return $message; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function add_filter(...$args) {}
function add_action(...$args) {}
function apply_filters($name, $value) { return $value; }
function is_admin() { return $GLOBALS['admin']; }
function wp_doing_cron() { return false; }
function get_site_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function update_site_option($key, $value) { $GLOBALS['options'][$key] = $value; }
function get_site_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_site_transient($key, $value, $duration) { $GLOBALS['transients'][$key] = $value; }
function wp_parse_url($url) { return parse_url($url); }
function wp_get_theme($name) {
    return new class {
        public function get($key) { return '1.0.1'; }
    };
}
function wp_tempnam($name) { return tempnam($GLOBALS['tmp'], 'download-'); }
function wp_remote_retrieve_response_code($response) { return $response['response']['code']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_header($response, $header) { return $response['headers'][$header] ?? ''; }

function ensure($condition, $label) {
    if (!$condition) {
        throw new RuntimeException($label);
    }
}
function response($code, $body = '', $headers = []) {
    return ['response' => ['code' => $code], 'body' => $body, 'headers' => $headers];
}
function release_fixture($version = '1.2.0') {
    $url = snowlight_release_asset_url($version);
    return ['tag_name' => 'v' . $version, 'draft' => false, 'prerelease' => false, 'assets' => [
        ['name' => 'snowlight-php83-v' . $version . '.zip', 'browser_download_url' => $url, 'state' => 'uploaded', 'size' => strlen($GLOBALS['zip'])],
        ['name' => 'snowlight-php83-v' . $version . '.zip.sha256', 'browser_download_url' => $url . '.sha256', 'state' => 'uploaded', 'size' => 87],
    ]];
}
function wp_safe_remote_get($request, $args) {
    global $mode, $attempt, $api, $temps, $url, $zip, $requests;
    $requests[] = $request;
    ensure($args['redirection'] === 0, 'Automatic redirect must remain disabled.');
    if ($request === 'https://api.github.com/repos/DazaiYuki/SnowLight/releases/latest') {
        ++$api;
        ensure($args['limit_response_size'] === 262144, 'Metadata limit');
        if ($api === 2) {
            ensure(($args['headers']['Cache-Control'] ?? '') === 'no-cache', 'Retry metadata no-cache');
            if ($mode === 'meta-fail') return response(503);
            if ($mode === 'changed') return response(200, json_encode(release_fixture('1.2.1')));
        }
        return response(200, json_encode(release_fixture()));
    }
    if ($request === $url . '.sha256') {
        ++$attempt;
        ensure($args['limit_response_size'] === 1025, 'Checksum limit');
        if ($attempt === 2) ensure(($args['headers']['Cache-Control'] ?? '') === 'no-cache', 'Retry checksum no-cache');
        if ($mode === 'checksum-network') return new WP_Error('http_request_failed', 'private URL');
        if ($mode === 'checksum-bad') return response(200, 'invalid');
        return response(200, hash('sha256', $zip) . '  snowlight-php83-v1.2.0.zip' . "\n");
    }
    if ($request === $url) {
        ensure($args['stream'] === true && $args['limit_response_size'] === strlen($zip) + 1, 'ZIP streaming and limit');
        if ($attempt === 2) ensure(($args['headers']['Cache-Control'] ?? '') === 'no-cache', 'Retry ZIP no-cache');
        $temps[] = $args['filename'];
        if ($mode === 'redirect-repository') return response(302, '', ['location' => str_replace('/SnowLight/', '/other/', $url)]);
        if ($mode === 'redirect-query') return response(302, '', ['location' => $url . '?download=1']);
        if ($mode === 'redirect-confusing') return response(302, '', ['location' => 'https://release-assets.githubusercontent.com/\\other']);
        if ($mode === 'redirect') return response(302, '', ['location' => 'http://evil.invalid/private']);
        if ($mode === 'redirect-foreign') return response(302, '', ['location' => 'https://evil.invalid/private']);
        if ($mode === 'redirect-userinfo') return response(302, '', ['location' => 'https://user@release-assets.githubusercontent.com/private']);
        if ($mode === 'forbidden') return response(403);
        if ($mode === 'rate-limit') return response(429);
        if ($mode === 'http' || ($mode === 'http-once' && $attempt === 1)) return response(503);
        if ($mode === 'network' || (in_array($mode, ['network-once', 'meta-fail', 'changed'], true) && $attempt === 1)) {
            return new WP_Error('http_request_failed', 'private URL');
        }
        return response(302, '', ['location' => 'https://release-assets.githubusercontent.com/fixture']);
    }
    if ($request === 'https://release-assets.githubusercontent.com/fixture') {
        ensure($args['stream'] === true && $args['limit_response_size'] === strlen($zip) + 1, 'Redirect ZIP streaming and limit');
        if ($attempt === 2) ensure(($args['headers']['Cache-Control'] ?? '') === 'no-cache', 'Retry CDN no-cache');
        if ($mode === 'cdn-expired-once' && $attempt === 1) return response(403);
        if ($mode === 'partial' || ($mode === 'partial-once' && $attempt === 1)) {
            $bytes = substr($zip, 0, 5);
        } elseif ($mode === 'tamper' || ($mode === 'tamper-once' && $attempt === 1)) {
            $bytes = str_repeat('x', strlen($zip));
        } elseif ($mode === 'oversize') {
            $bytes = $zip . 'x';
        } else {
            $bytes = $zip;
        }
        file_put_contents($args['filename'], $bytes);
        return response(200);
    }
    throw new RuntimeException('Unexpected HTTP destination');
}

require $root . '/inc/theme-updates.php';
$zip = 'fixture bytes, only used by the mock download';
$url = snowlight_release_asset_url('1.2.0');
$admin = true;
$options = ['snowlight_github_updates' => '1'];
$transients = [];
$old = release_fixture();
foreach ($old['assets'] as &$asset) {
    foreach (['name', 'browser_download_url'] as $key) {
        $asset[$key] = str_replace('snowlight-php83-v', 'snowlight-v', $asset[$key]);
    }
}
unset($asset);
ensure(!snowlight_validate_release($old), 'Legacy package names must not cross PHP channels');
$transients['snowlight_github_release_v1'] = snowlight_validate_release(release_fixture());
$metadata = snowlight_theme_update_response(false, ['UpdateURI'=>'https://github.com/DazaiYuki/snowlight','Version'=>'1.0.1'], 'snowlight');
ensure($metadata['requires_php'] === '8.3' && $metadata['package'] === $url, 'Theme update PHP requirement and URL');
$rootUrl = 'https://github.com/DazaiYuki/SnowLight';
foreach (['DazaiYuki/snowlight', 'DazaiYuki/SnowLight', 'dazaiyuki/SNOWLIGHT'] as $repo) {
    $base = 'https://github.com/' . $repo;
    $package = str_replace($rootUrl, $base, $url);
    $release = release_fixture();
    foreach ($release['assets'] as $index => $item) {
        $release['assets'][$index]['browser_download_url'] = str_replace($rootUrl, $base, $item['browser_download_url']);
    }
    ensure(snowlight_validate_release($release) === $transients['snowlight_github_release_v1'], 'Case-compatible assets');
    ensure(snowlight_theme_update_response(false, ['UpdateURI'=>$base,'Version'=>'1.0.1'], 'snowlight') === $metadata, 'Case-compatible Update URI');
    $mode = 'normal'; $attempt = 0; $requests = []; $temps = [];
    $path = snowlight_verify_theme_download(false, $package, new Theme_Upgrader(), ['theme'=>'snowlight']);
    ensure(is_string($path) && file_get_contents($path) === $zip && $requests[0] === $url . '.sha256', 'Verified canonical download');
    unlink($path);
}
$requests = [];
$badUrls = [
    $url . '?download=1', $url . '#foo', $url . "\n", $url . '.sha256', [], false,
    str_replace('https:', 'http:', $url), str_replace('github.com', 'github.com.example', $url),
    str_replace('github.com', 'github.com:443', $url), str_replace('github.com', 'user@github.com', $url),
    str_replace('DazaiYuki/', 'DazaiYuki2/', $url), str_replace('/SnowLight/', '/SnowLight2/', $url),
    str_replace('/SnowLight/', '/%53nowLight/', $url), str_replace('/SnowLight/', '/SnowLight%2f/', $url),
    str_replace('/SnowLight/', '/SnowLight/../SnowLight/', $url), str_replace('/releases/', '/Releases/', $url),
    str_replace('/v1.', '/V1.', $url), str_replace('/v1.', '/v2.', $url), str_replace('.zip', '.ZIP', $url),
    str_replace('snowlight-php83', 'SnowLight-php83', $url),
];
foreach ($badUrls as $badUrl) {
    $bad = release_fixture();
    $bad['assets'][0]['browser_download_url'] = $badUrl;
    ensure(!snowlight_validate_release($bad), 'Invalid asset URL');
    $result = snowlight_verify_theme_download(false, $badUrl, new Theme_Upgrader(), ['theme'=>'snowlight']);
    ensure(is_wp_error($result) && $result->get_error_code() === 'snowlight_update_package', 'Invalid package URL');
}
ensure($requests === [], 'Invalid URLs must not trigger HTTP');
echo "PASS 3 repository spellings and " . count($badUrls) . " invalid URL variants\n";
$transients = [];
$cases = [
    'normal' => ['ok', 1, 1],
    'network-once' => ['ok', 2, 2],
    'http-once' => ['ok', 2, 2],
    'partial-once' => ['ok', 2, 2],
    'tamper-once' => ['ok', 2, 2],
    'cdn-expired-once' => ['ok', 2, 2],
    'network' => ['snowlight_update_network', 2, 2],
    'http' => ['snowlight_update_http', 2, 2],
    'partial' => ['snowlight_update_length', 2, 2],
    'tamper' => ['snowlight_update_integrity', 2, 2],
    'oversize' => ['snowlight_update_length', 2, 2],
    'checksum-network' => ['snowlight_update_network', 2, 2],
    'checksum-bad' => ['snowlight_update_checksum', 2, 2],
    'redirect-repository' => ['snowlight_update_redirect', 1, 1],
    'redirect-query' => ['snowlight_update_redirect', 1, 1],
    'redirect-confusing' => ['snowlight_update_redirect', 1, 1],
    'redirect' => ['snowlight_update_redirect', 1, 1],
    'redirect-foreign' => ['snowlight_update_redirect', 1, 1],
    'redirect-userinfo' => ['snowlight_update_redirect', 1, 1],
    'forbidden' => ['snowlight_update_http', 1, 1],
    'rate-limit' => ['snowlight_update_http', 1, 1],
    'meta-fail' => ['snowlight_update_network', 1, 2],
    'changed' => ['snowlight_update_release', 1, 2],
];
foreach ($cases as $mode => $expected) {
    $transients = []; $api = 0; $attempt = 0; $temps = []; $requests = [];
    $result = snowlight_verify_theme_download(false, $url, new Theme_Upgrader(), ['theme' => 'snowlight']);
    $actual = is_wp_error($result) ? $result->get_error_code() : 'ok';
    ensure([$actual, $attempt, $api] === $expected, $mode . ': wrong result or retry count');
    if ($actual === 'ok') {
        ensure(file_get_contents($result) === $zip, $mode . ': unverified bytes');
        unlink($result);
    } else {
        ensure(strpos($result->get_error_message(), 'private URL') === false, 'Raw transport details exposed');
    }
    ensure(glob($tmp . '/download-*') === [], $mode . ': temporary file leaked');
    echo "PASS $mode: $actual; attempts=$attempt metadata=$api\n";
}

$requests = []; $options['snowlight_github_updates'] = '0';
ensure(is_wp_error(snowlight_verify_theme_download(false, $url, new Theme_Upgrader(), ['theme' => 'snowlight'])), 'Disabled updater must refuse');
ensure($requests === [], 'Disabled updater must not fetch');
$options['snowlight_github_updates'] = '1';
ensure(is_wp_error(snowlight_verify_theme_download(false, 'https://evil.invalid/package.zip', new Theme_Upgrader(), ['theme' => 'snowlight'])), 'Untrusted package must refuse');
ensure(false === snowlight_verify_theme_download(false, $url, new Theme_Upgrader(), ['theme' => 'other']), 'Other themes unaffected');
$admin = false;
ensure(false === snowlight_latest_release(true) && $requests === [], 'Frontend must not fetch');
echo "PASS opt-out, arbitrary URL, other theme, frontend no-network\n";
echo 'All ' . (count($cases) + 4) . " updater regression scenarios passed.\n";
