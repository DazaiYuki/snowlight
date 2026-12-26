<?php
/**
 * Stable release updates via WordPress core.
 *
 * @package Snowlight
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function snowlight_updates_enabled() {
	return (bool) apply_filters( 'snowlight_github_updates_enabled', '0' !== (string) get_site_option( 'snowlight_github_updates', '1' ) );
}

/** Only the fixed GitHub owner and repository are case-insensitive. */
function snowlight_normalize_repository_url( $url ) {
	if ( ! is_string( $url ) ) {
		return '';
	}
	return preg_replace( '#\Ahttps://github\.com/(?i:DazaiYuki/SnowLight)(?=/|\z)#', 'https://github.com/DazaiYuki/SnowLight', $url, 1 );
}

// Older clients advertise PHP 7.4 unconditionally. Keep their package names distinct.
function snowlight_release_asset_url( $version, $suffix = '' ) {
	return 'https://github.com/DazaiYuki/SnowLight/releases/download/v' . $version . '/snowlight-php83-v' . $version . '.zip' . $suffix;
}

/** Validate a stable release and its two published assets. */
function snowlight_validate_release( $data ) {
	if ( ! is_array( $data ) || ! isset( $data['tag_name'], $data['draft'], $data['prerelease'], $data['assets'] )
		|| false !== $data['draft'] || false !== $data['prerelease']
		|| ! is_string( $data['tag_name'] ) || ! preg_match( '/^v((?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*))$/D', $data['tag_name'], $matches )
		|| strlen( $data['tag_name'] ) > 40 || ! is_array( $data['assets'] ) ) {
		return false;
	}
	$version = $matches[1];
	$expected = array( 'snowlight-php83-v' . $version . '.zip' => snowlight_release_asset_url( $version ), 'snowlight-php83-v' . $version . '.zip.sha256' => snowlight_release_asset_url( $version, '.sha256' ) );
	$found = array();
	foreach ( $data['assets'] as $asset ) {
		if ( ! is_array( $asset ) || ! isset( $asset['name'], $asset['browser_download_url'], $asset['state'], $asset['size'] ) || ! is_string( $asset['name'] ) || ! isset( $expected[ $asset['name'] ] ) ) {
			continue;
		}
		$limit = substr( $asset['name'], -7 ) === '.sha256' ? 1024 : 64 * 1024 * 1024;
		if ( isset( $found[ $asset['name'] ] ) || $expected[ $asset['name'] ] !== snowlight_normalize_repository_url( $asset['browser_download_url'] ) || 'uploaded' !== $asset['state']
			|| ! is_int( $asset['size'] ) || $asset['size'] < 1 || $asset['size'] > $limit ) {
			return false;
		}
		$found[ $asset['name'] ] = $asset['size'];
	}
	return count( $found ) === 2 ? array( 'version' => $version, 'size' => $found['snowlight-php83-v' . $version . '.zip'] ) : false;
}

/** Cache and display only normalized public metadata and an enumerated outcome. */
function snowlight_update_check_history() {
	$record = get_site_option( 'snowlight_github_check_history_v1', array() );
	if ( ! is_array( $record ) ) {
		$record = array();
	}
	$version = $record['version'] ?? '';
	if ( ! is_string( $version ) || strlen( $version ) > 39 || ! preg_match( '/^(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)$/D', $version ) ) {
		$version = '';
	}
	$status = $record['status'] ?? 'unchecked';
	if ( ! in_array( $status, array( 'success', 'forbidden', 'rate_limit', 'timeout', 'network', 'format', 'http', 'not_found' ), true ) ) {
		$status = 'unchecked';
	}
	return array( 'version' => $version, 'status' => $status, 'checked_at' => max( 0, (int) ( $record['checked_at'] ?? 0 ) ) );
}

function snowlight_update_check_error( $response ) {
	if ( is_wp_error( $response ) ) {
		// Keep the underlying transport error private; only its category is recorded.
		return preg_match( '/(?:curl error 28|timed?\s*out|timeout|超时|超時|タイムアウト)/iu', $response->get_error_message() ) ? 'timeout' : 'network';
	}
	$code = wp_remote_retrieve_response_code( $response );
	if ( 403 === $code ) {
		return 'forbidden';
	}
	if ( 429 === $code ) {
		return 'rate_limit';
	}
	if ( 404 === $code ) {
		return 'not_found';
	}
	return 200 === $code ? 'format' : 'http';
}

function snowlight_valid_cached_release( $cached ) {
	return is_array( $cached ) && isset( $cached['version'], $cached['size'] )
		&& is_string( $cached['version'] ) && strlen( $cached['version'] ) <= 39
		&& preg_match( '/^(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)$/D', $cached['version'] )
		&& is_int( $cached['size'] ) && $cached['size'] > 0 && $cached['size'] <= 64 * 1024 * 1024;
}

function snowlight_latest_release( $force = false ) {
	if ( ! snowlight_updates_enabled() || ( ! is_admin() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) ) {
		return false;
	}
	$cached = get_site_transient( 'snowlight_github_release_v1' );
	if ( ! $force && false !== $cached ) {
		return snowlight_valid_cached_release( $cached ) ? $cached : false;
	}
	$response = wp_safe_remote_get(
		'https://api.github.com/repos/DazaiYuki/SnowLight/releases/latest',
		array( 'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 262144,
			'headers' => array_merge( array( 'Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'SnowLight-WordPress-Update' ), $force ? array( 'Cache-Control' => 'no-cache', 'Pragma' => 'no-cache' ) : array() ) )
	);
	$release = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response )
		? snowlight_validate_release( json_decode( wp_remote_retrieve_body( $response ), true ) ) : false;
	$record = snowlight_update_check_history();
	$record['checked_at'] = time();
	$record['status'] = $release ? 'success' : snowlight_update_check_error( $response );
	if ( $release ) {
		$record['version'] = $release['version'];
	}
	update_site_option( 'snowlight_github_check_history_v1', $record );
	set_site_transient( 'snowlight_github_release_v1', $release ?: 'unavailable', $release ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );
	return $release;
}
function snowlight_theme_update_response( $update, $theme, $stylesheet ) {
	if ( version_compare( PHP_VERSION, '8.3', '<' ) || 'snowlight' !== $stylesheet || 'https://github.com/DazaiYuki/SnowLight' !== snowlight_normalize_repository_url( $theme['UpdateURI'] ?? '' ) || ! isset( $theme['Version'] ) || ! snowlight_updates_enabled() ) {
		return $update;
	}
	// Do not initiate GitHub traffic on public requests.
	if ( ! is_admin() && ! wp_doing_cron() && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return $update;
	}
	$release = snowlight_latest_release();
	if ( ! $release ) {
		return $update;
	}
	$version = $release['version'];
	return array( 'theme' => 'snowlight', 'version' => $version,
		'url' => 'https://github.com/DazaiYuki/SnowLight/releases/tag/v' . $version,
		'package' => snowlight_release_asset_url( $version ),
		'requires' => '6.0', 'requires_php' => '8.3' );
}
add_filter( 'update_themes_github.com', 'snowlight_theme_update_response', 10, 3 );

/** Fetch through an allowlisted HTTPS redirect chain. Never reveal signed URLs. */
function snowlight_fetch_release_file( $url, $limit, $file = '', $fresh = false ) {
	$asset_url = snowlight_normalize_repository_url( $url );
	for ( $hop = 0; $hop < 5; $hop++ ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ( $parts['scheme'] ?? '' ) !== 'https' || ! in_array( $parts['host'] ?? '', array( 'github.com', 'release-assets.githubusercontent.com', 'objects.githubusercontent.com' ), true )
			|| ( 'github.com' === $parts['host'] && snowlight_normalize_repository_url( $url ) !== $asset_url )
			|| preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) || isset( $parts['fragment'] )
			|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return new WP_Error( 'snowlight_update_redirect', __( 'SnowLight 更新返回了非预期的下载地址。', 'snowlight' ) );
		}
		$headers = array( 'User-Agent' => 'SnowLight-WordPress-Update' );
		if ( $fresh ) {
			$headers['Cache-Control'] = 'no-cache';
			$headers['Pragma'] = 'no-cache';
		}
		$args = array( 'timeout' => $file ? 60 : 10, 'redirection' => 0, 'limit_response_size' => $limit + 1, 'headers' => $headers );
		if ( $file ) {
			$args['stream'] = true;
			$args['filename'] = $file;
		}
		$response = wp_safe_remote_get( $url, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'snowlight_update_network', __( '下载 SnowLight 发布文件时网络连接失败或超时，请检查服务器网络后重试。', 'snowlight' ), array( 'retry' => true ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			return $response;
		}
		if ( ! in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
			// A CDN signed URL can expire while cached; retry from the canonical URL,
			// never the failed signed URL. Do not immediately retry API rate limits.
			$retry = in_array( $code, array( 408, 500, 502, 503, 504 ), true )
				|| ( 'github.com' !== $parts['host'] && in_array( $code, array( 403, 404 ), true ) );
			return new WP_Error( 'snowlight_update_http', sprintf( __( '下载 SnowLight 发布文件时服务器返回 HTTP %d，请稍后重试。', 'snowlight' ), $code ), array( 'retry' => $retry ) );
		}
		$url = wp_remote_retrieve_header( $response, 'location' );
		if ( ! is_string( $url ) ) {
			break;
		}
	}
	return new WP_Error( 'snowlight_update_redirect', __( 'SnowLight 更新返回了非预期的下载地址。', 'snowlight' ) );
}

/** Each attempt downloads the checksum and a new temporary ZIP; nothing unverified escapes. */
function snowlight_download_verified_release( $package, $release, $fresh = false ) {
	$checksum = snowlight_fetch_release_file( $package . '.sha256', 1024, '', $fresh );
	if ( is_wp_error( $checksum ) ) {
		return $checksum;
	}
	$body = wp_remote_retrieve_body( $checksum );
	if ( ! preg_match( '/^([a-f0-9]{64})  snowlight-php83-v' . preg_quote( $release['version'], '/' ) . '\\.zip\\r?\\n?$/D', $body, $hash ) ) {
		return new WP_Error( 'snowlight_update_checksum', __( 'SnowLight 发布校验值缺失或格式无效。', 'snowlight' ), array( 'retry' => true ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'snowlight-update.zip' );
	if ( ! $tmp ) {
		return new WP_Error( 'snowlight_update_temp', __( 'WordPress 无法创建临时文件。', 'snowlight' ) );
	}
	$result = snowlight_fetch_release_file( $package, $release['size'], $tmp, $fresh );
	clearstatcache( true, $tmp );
	if ( ! is_wp_error( $result ) && ( ! is_file( $tmp ) || @filesize( $tmp ) !== $release['size'] ) ) {
		$result = new WP_Error( 'snowlight_update_length', __( 'SnowLight 发布文件长度与官方记录不一致，可能下载不完整。', 'snowlight' ), array( 'retry' => true ) );
	}
	if ( ! is_wp_error( $result ) ) {
		$actual = @hash_file( 'sha256', $tmp );
		if ( ! is_string( $actual ) ) {
			$result = new WP_Error( 'snowlight_update_temp', __( 'WordPress 无法读取临时文件，请检查服务器磁盘和权限。', 'snowlight' ) );
		} elseif ( ! hash_equals( $hash[1], $actual ) ) {
			$result = new WP_Error( 'snowlight_update_integrity', __( 'SnowLight 发布文件未通过 SHA-256 校验。', 'snowlight' ), array( 'retry' => true ) );
		}
	}
	if ( is_wp_error( $result ) ) {
		@unlink( $tmp );
		return $result;
	}
	return $tmp;
}

function snowlight_verify_theme_download( $reply, $package, $upgrader, $extra ) {
	if ( 'snowlight' !== ( $extra['theme'] ?? '' ) || ! ( $upgrader instanceof Theme_Upgrader ) ) {
		return $reply;
	}
	if ( false !== $reply ) {
		return $reply;
	}
	$package = snowlight_normalize_repository_url( $package );
	if ( version_compare( PHP_VERSION, '8.3', '<' ) || ! snowlight_updates_enabled() || ! preg_match( '#^https://github\\.com/DazaiYuki/SnowLight/releases/download/v((?:0|[1-9][0-9]*)\\.(?:0|[1-9][0-9]*)\\.(?:0|[1-9][0-9]*))/snowlight-php83-v\\1\\.zip$#D', $package, $matches ) ) {
		return new WP_Error( 'snowlight_update_package', __( 'SnowLight 更新已关闭，或安装包地址无效。', 'snowlight' ) );
	}
	$release = snowlight_latest_release();
	if ( ! $release || $release['version'] !== $matches[1] || ! version_compare( $release['version'], wp_get_theme( 'snowlight' )->get( 'Version' ), '>' ) ) {
		return new WP_Error( 'snowlight_update_release', __( 'SnowLight 发布版本已变化或暂不可用，请重新检查更新。', 'snowlight' ) );
	}
	$result = snowlight_download_verified_release( $package, $release );
	if ( ! is_wp_error( $result ) || empty( $result->get_error_data()['retry'] ) ) {
		return $result;
	}
	// One retry only: revalidate current official metadata and keep the original
	// requested version. Never fall through to the unverified core downloader.
	$fresh_release = snowlight_latest_release( true );
	if ( ! $fresh_release ) {
		return $result;
	}
	if ( $fresh_release['version'] !== $release['version'] || ! version_compare( $fresh_release['version'], wp_get_theme( 'snowlight' )->get( 'Version' ), '>' ) ) {
		return new WP_Error( 'snowlight_update_release', __( 'SnowLight 发布版本已变化或暂不可用，请重新检查更新。', 'snowlight' ) );
	}
	return snowlight_download_verified_release( $package, $fresh_release, true );
}
add_filter( 'upgrader_pre_download', 'snowlight_verify_theme_download', 10, 4 );

/** Site-level screen; multisite network options remain restricted to super admins. */
function snowlight_update_settings_access() {
	return current_user_can( 'edit_theme_options' ) && current_user_can( 'update_themes' );
}

function snowlight_update_settings_url() {
	return add_query_arg( array( 'page' => 'snowlight-settings', 'tab' => 'updates' ), admin_url( 'themes.php' ) );
}

/** Redirect old bookmarks without registering a duplicate appearance menu. */
function snowlight_update_settings_legacy_redirect() {
	global $pagenow;
	if ( 'themes.php' !== $pagenow || ! isset( $_GET['page'] ) || 'snowlight-updates' !== $_GET['page'] ) {
		return;
	}
	if ( ! snowlight_update_settings_access() ) {
		wp_die( esc_html__( '您没有更新主题的权限。', 'snowlight' ), '', array( 'response' => 403 ) );
	}
	wp_safe_redirect( snowlight_update_settings_url() );
	exit;
}
add_action( 'admin_init', 'snowlight_update_settings_legacy_redirect' );

function snowlight_update_settings_apply( $action, $enabled = false ) {
	if ( 'save' === $action ) {
		$previous = snowlight_updates_enabled();
		update_site_option( 'snowlight_github_updates', $enabled ? '1' : '0' );
		if ( $previous !== snowlight_updates_enabled() ) {
			delete_site_transient( 'snowlight_github_release_v1' );
			delete_site_transient( 'update_themes' );
		}
		return 'saved';
	}
	if ( ! snowlight_updates_enabled() ) {
		return 'disabled';
	}
	// Manual checks are explicit and bypass the normal 6h/30m cache exactly once.
	$release = snowlight_latest_release( true );
	delete_site_transient( 'update_themes' );
	if ( $release ) {
		wp_update_themes();
	}
	return $release ? 'checked' : 'failed';
}

function snowlight_update_settings_post() {
	if ( ! snowlight_update_settings_access() ) {
		wp_die( esc_html__( '您没有更新主题的权限。', 'snowlight' ), '', array( 'response' => 403 ) );
	}
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'Invalid request.' ), '', array( 'response' => 405 ) );
	}
	check_admin_referer( 'snowlight_updates_configure' );
	$action = isset( $_POST['snowlight_updates_action'] ) && is_string( $_POST['snowlight_updates_action'] ) ? sanitize_key( wp_unslash( $_POST['snowlight_updates_action'] ) ) : '';
	if ( ! in_array( $action, array( 'save', 'check' ), true ) || ( isset( $_POST['snowlight_github_updates'] ) && '1' !== $_POST['snowlight_github_updates'] ) ) {
		wp_die( esc_html__( 'Invalid request.' ), '', array( 'response' => 400 ) );
	}
	$notice = snowlight_update_settings_apply( $action, isset( $_POST['snowlight_github_updates'] ) );
	wp_safe_redirect( add_query_arg( 'sl_update_notice', $notice, snowlight_update_settings_url() ) );
	exit;
}
add_action( 'admin_post_snowlight_update_settings', 'snowlight_update_settings_post' );

function snowlight_update_settings_status() {
	$record = snowlight_update_check_history();
	if ( 'unchecked' === $record['status'] ) {
		$cached = get_site_transient( 'snowlight_github_release_v1' );
		if ( snowlight_valid_cached_release( $cached ) ) {
			$record['version'] = $cached['version'];
			$record['status'] = 'success';
		} elseif ( 'unavailable' === $cached ) {
			$record['status'] = 'http';
		}
	}
	$record['current'] = wp_get_theme( 'snowlight' )->get( 'Version' );
	$record['enabled'] = snowlight_updates_enabled();
	if ( ! $record['enabled'] ) {
		$record['state'] = 'disabled';
	} elseif ( 'success' === $record['status'] && '' !== $record['version'] ) {
		$record['state'] = version_compare( $record['version'], $record['current'], '>' ) ? 'available' : 'latest';
	} else {
		$record['state'] = 'unchecked' === $record['status'] ? 'unchecked' : 'failed';
	}
	return $record;
}

function snowlight_update_settings_render() {
	if ( ! snowlight_update_settings_access() ) {
		wp_die( esc_html__( '您没有更新主题的权限。', 'snowlight' ), '', array( 'response' => 403 ) );
	}
	$info = snowlight_update_settings_status();
	$states = array(
		'disabled' => __( '已禁用', 'snowlight' ), 'available' => __( '有新版本', 'snowlight' ),
		'latest' => __( '已是最新版本', 'snowlight' ), 'unchecked' => __( '尚未检查', 'snowlight' ),
		'failed' => __( '查询失败', 'snowlight' ),
	);
	$issues = array(
		'forbidden' => __( 'GitHub 拒绝请求（HTTP 403），可能达到请求频率限制。', 'snowlight' ),
		'rate_limit' => __( 'GitHub 请求频率受限（HTTP 429），请稍后重试。', 'snowlight' ),
		'timeout' => __( '连接 GitHub 超时，请稍后重试。', 'snowlight' ),
		'network' => __( '暂时无法连接 GitHub，请检查服务器网络。', 'snowlight' ),
		'format' => __( '无法核实 GitHub 上的稳定版或安装包。请稍后重新检查，或到官方发布页核对版本和校验文件。', 'snowlight' ),
		'not_found' => __( '未找到公开稳定版本（HTTP 404）。', 'snowlight' ),
		'http' => __( 'GitHub 暂时无法提供版本信息，请稍后重试。', 'snowlight' ),
	);
	$notice = isset( $_GET['sl_update_notice'] ) && is_string( $_GET['sl_update_notice'] ) ? sanitize_key( wp_unslash( $_GET['sl_update_notice'] ) ) : '';
	$messages = array( 'saved' => __( '更新设置已保存。', 'snowlight' ), 'checked' => __( '已完成 GitHub 版本检查。', 'snowlight' ), 'failed' => __( '本次检查未成功，未更改已安装版本。', 'snowlight' ), 'disabled' => __( '请先启用版本检查并保存设置。', 'snowlight' ) );
	?>
	<p class="description"><?php esc_html_e( '仅检查 SnowLight 的 GitHub 官方稳定版；安装与自动更新仍由 WordPress 管理。', 'snowlight' ); ?></p>
	<?php if ( isset( $messages[ $notice ] ) ) : ?>
	<div class="notice <?php echo in_array( $notice, array( 'failed', 'disabled' ), true ) ? 'notice-warning' : 'notice-success'; ?> inline" role="status"><p><?php echo esc_html( $messages[ $notice ] ); ?></p></div>
	<?php endif; ?>
	<div class="sl-admin-summary">
		<div class="sl-admin-card"><span><?php esc_html_e( '当前版本', 'snowlight' ); ?></span><strong><?php echo esc_html( $info['current'] ); ?></strong></div>
		<div class="sl-admin-card"><span><?php esc_html_e( '最近查到的稳定版', 'snowlight' ); ?></span><strong><?php echo esc_html( $info['version'] ?: '—' ); ?></strong></div>
		<div class="sl-admin-card"><span><?php esc_html_e( '检查状态', 'snowlight' ); ?></span><strong><?php echo esc_html( $states[ $info['state'] ] ); ?></strong></div>
	</div>
	<?php if ( $info['checked_at'] ) : ?><p class="description"><?php echo esc_html( sprintf( __( '上次检查：%s', 'snowlight' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $info['checked_at'] ) ) ); ?></p><?php endif; ?>
	<?php if ( 'failed' === $info['state'] && isset( $issues[ $info['status'] ] ) ) : ?><div class="notice notice-warning inline"><p><?php echo esc_html( $issues[ $info['status'] ] ); ?></p></div><?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="snowlight_update_settings">
		<?php wp_nonce_field( 'snowlight_updates_configure' ); ?>
		<div class="sl-admin-field">
			<div class="sl-admin-field-copy"><label for="sl-github-updates"><?php esc_html_e( '检查稳定版本更新', 'snowlight' ); ?></label><p><?php esc_html_e( '关闭后不再向 GitHub 查询 SnowLight 版本，也不会通过此更新源升级。', 'snowlight' ); ?></p></div>
			<div class="sl-admin-field-input"><label><input id="sl-github-updates" type="checkbox" name="snowlight_github_updates" value="1" <?php checked( $info['enabled'] ); ?>> <?php esc_html_e( '开启', 'snowlight' ); ?></label></div>
		</div>
		<div class="sl-admin-save"><button type="submit" class="button button-primary" name="snowlight_updates_action" value="save"><?php esc_html_e( '保存更改', 'snowlight' ); ?></button></div>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="snowlight_update_settings">
		<?php wp_nonce_field( 'snowlight_updates_configure' ); ?>
		<div class="sl-admin-links"><button type="submit" class="button" name="snowlight_updates_action" value="check" <?php disabled( ! $info['enabled'] ); ?>><?php esc_html_e( '检查更新', 'snowlight' ); ?></button>
			<a class="button" href="<?php echo esc_url( is_multisite() ? network_admin_url( 'update-core.php' ) : admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( '前往 WordPress 更新页', 'snowlight' ); ?></a></div>
		<p class="description"><?php esc_html_e( '检查更新不会下载安装；如有新版本，请在 WordPress 更新页安装。', 'snowlight' ); ?></p>
	</form>
	<?php
}
