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

function snowlight_release_asset_url( $version, $suffix = '' ) {
	return 'https://github.com/DazaiYuki/snowlight/releases/download/v' . $version . '/snowlight-v' . $version . '.zip' . $suffix;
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
	$expected = array( 'snowlight-v' . $version . '.zip' => snowlight_release_asset_url( $version ), 'snowlight-v' . $version . '.zip.sha256' => snowlight_release_asset_url( $version, '.sha256' ) );
	$found = array();
	foreach ( $data['assets'] as $asset ) {
		if ( ! is_array( $asset ) || ! isset( $asset['name'], $asset['browser_download_url'], $asset['state'], $asset['size'] ) || ! is_string( $asset['name'] ) || ! isset( $expected[ $asset['name'] ] ) ) {
			continue;
		}
		$limit = substr( $asset['name'], -7 ) === '.sha256' ? 1024 : 64 * 1024 * 1024;
		if ( isset( $found[ $asset['name'] ] ) || $expected[ $asset['name'] ] !== $asset['browser_download_url'] || 'uploaded' !== $asset['state']
			|| ! is_int( $asset['size'] ) || $asset['size'] < 1 || $asset['size'] > $limit ) {
			return false;
		}
		$found[ $asset['name'] ] = $asset['size'];
	}
	return count( $found ) === 2 ? array( 'version' => $version, 'size' => $found['snowlight-v' . $version . '.zip'] ) : false;
}

function snowlight_latest_release() {
	$cached = get_site_transient( 'snowlight_github_release_v1' );
	if ( false !== $cached ) {
		return is_array( $cached ) && isset( $cached['version'], $cached['size'] )
			&& is_string( $cached['version'] ) && preg_match( '/^(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)$/D', $cached['version'] )
			&& is_int( $cached['size'] ) && $cached['size'] > 0 && $cached['size'] <= 64 * 1024 * 1024 ? $cached : false;
	}
	$response = wp_safe_remote_get(
		'https://api.github.com/repos/DazaiYuki/snowlight/releases/latest',
		array( 'timeout' => 5, 'redirection' => 0, 'limit_response_size' => 262144,
			'headers' => array( 'Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'SnowLight-WordPress-Update' ) )
	);
	$release = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response )
		? snowlight_validate_release( json_decode( wp_remote_retrieve_body( $response ), true ) ) : false;
	set_site_transient( 'snowlight_github_release_v1', $release ?: 'unavailable', $release ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );
	return $release;
}
function snowlight_theme_update_response( $update, $theme, $stylesheet ) {
	if ( 'snowlight' !== $stylesheet || 'https://github.com/DazaiYuki/snowlight' !== ( $theme['UpdateURI'] ?? '' ) || ! isset( $theme['Version'] ) || ! snowlight_updates_enabled() ) {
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
		'url' => 'https://github.com/DazaiYuki/snowlight/releases/tag/v' . $version,
		'package' => snowlight_release_asset_url( $version ),
		'requires' => '6.0', 'requires_php' => '7.4' );
}
add_filter( 'update_themes_github.com', 'snowlight_theme_update_response', 10, 3 );

/** Fetch through an allowlisted HTTPS redirect chain. */
function snowlight_fetch_release_file( $url, $limit, $file = '' ) {
	for ( $hop = 0; $hop < 5; $hop++ ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || ( $parts['scheme'] ?? '' ) !== 'https' || ! in_array( $parts['host'] ?? '', array( 'github.com', 'release-assets.githubusercontent.com', 'objects.githubusercontent.com' ), true )
			|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return new WP_Error( 'snowlight_update_redirect', __( 'SnowLight update returned an unexpected download address.', 'snowlight' ) );
		}
		$args = array( 'timeout' => $file ? 60 : 10, 'redirection' => 0, 'limit_response_size' => $limit + 1, 'headers' => array( 'User-Agent' => 'SnowLight-WordPress-Update' ) );
		if ( $file ) {
			$args['stream'] = true;
			$args['filename'] = $file;
		}
		$response = wp_safe_remote_get( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			return $response;
		}
		if ( ! in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
			break;
		}
		$url = wp_remote_retrieve_header( $response, 'location' );
		if ( ! is_string( $url ) ) {
			break;
		}
	}
	return new WP_Error( 'snowlight_update_download', __( 'SnowLight could not download the release file.', 'snowlight' ) );
}

function snowlight_verify_theme_download( $reply, $package, $upgrader, $extra ) {
	if ( 'snowlight' !== ( $extra['theme'] ?? '' ) || ! ( $upgrader instanceof Theme_Upgrader ) ) {
		return $reply;
	}
	if ( false !== $reply ) {
		return $reply;
	}
	if ( ! snowlight_updates_enabled() || ! is_string( $package ) || ! preg_match( '#^https://github\.com/DazaiYuki/snowlight/releases/download/v((?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*))/snowlight-v\1\.zip$#D', $package, $matches ) ) {
		return new WP_Error( 'snowlight_update_package', __( 'SnowLight update is disabled or the package address is invalid.', 'snowlight' ) );
	}
	$release = snowlight_latest_release();
	if ( ! $release || $release['version'] !== $matches[1] || ! version_compare( $release['version'], wp_get_theme( 'snowlight' )->get( 'Version' ), '>' ) ) {
		return new WP_Error( 'snowlight_update_release', __( 'SnowLight release has changed or is temporarily unavailable. Check for updates again.', 'snowlight' ) );
	}
	$checksum = snowlight_fetch_release_file( $package . '.sha256', 1024 );
	$body = is_wp_error( $checksum ) ? '' : wp_remote_retrieve_body( $checksum );
	if ( ! preg_match( '/^([a-f0-9]{64})  snowlight-v' . preg_quote( $release['version'], '/' ) . '\.zip\r?\n?$/D', $body, $hash ) ) {
		return new WP_Error( 'snowlight_update_checksum', __( 'SnowLight release checksum is missing or malformed.', 'snowlight' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$tmp = wp_tempnam( 'snowlight-update.zip' );
	if ( ! $tmp ) {
		return new WP_Error( 'snowlight_update_temp', __( 'WordPress could not create a temporary file.', 'snowlight' ) );
	}
	$result = snowlight_fetch_release_file( $package, $release['size'], $tmp );
	clearstatcache( true, $tmp );
	if ( is_wp_error( $result ) || filesize( $tmp ) !== $release['size'] || ! hash_equals( $hash[1], (string) hash_file( 'sha256', $tmp ) ) ) {
		@unlink( $tmp );
		return new WP_Error( 'snowlight_update_integrity', __( 'SnowLight release failed its SHA-256 verification.', 'snowlight' ) );
	}
	return $tmp;
}
add_filter( 'upgrader_pre_download', 'snowlight_verify_theme_download', 10, 4 );

function snowlight_updates_admin_menu() {
	add_theme_page( __( 'SnowLight Updates', 'snowlight' ), __( 'SnowLight Updates', 'snowlight' ), 'update_themes', 'snowlight-updates', 'snowlight_updates_admin_page' );
}
add_action( 'admin_menu', 'snowlight_updates_admin_menu' );

function snowlight_updates_admin_page() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( esc_html__( 'You do not have permission to update themes.', 'snowlight' ) );
	}
	if ( isset( $_POST['snowlight_updates_action'] ) ) {
		check_admin_referer( 'snowlight_updates_configure' );
		$action = sanitize_key( wp_unslash( $_POST['snowlight_updates_action'] ) );
		if ( 'save' === $action ) {
			update_site_option( 'snowlight_github_updates', isset( $_POST['snowlight_github_updates'] ) ? '1' : '0' );
		}
		delete_site_transient( 'snowlight_github_release_v1' );
		delete_site_transient( 'update_themes' );
		if ( 'check' === $action && snowlight_updates_enabled() ) {
			wp_update_themes();
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'SnowLight Updates', 'snowlight' ); ?></h1>
		<p><?php esc_html_e( 'Only official stable GitHub releases are checked. WordPress manages installation and optional automatic updates.', 'snowlight' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'snowlight_updates_configure' ); ?>
			<p><label><input type="checkbox" name="snowlight_github_updates" value="1" <?php checked( snowlight_updates_enabled() ); ?>> <?php esc_html_e( 'Check for stable releases', 'snowlight' ); ?></label></p>
			<p><button type="submit" class="button button-primary" name="snowlight_updates_action" value="save"><?php esc_html_e( 'Save Changes' ); ?></button>
			<button type="submit" class="button" name="snowlight_updates_action" value="check"><?php esc_html_e( 'Check Again' ); ?></button>
			<a class="button" href="<?php echo esc_url( self_admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'WordPress Updates', 'snowlight' ); ?></a></p>
		</form>
	</div>
	<?php
}
