<?php
/**
 * CLI protocol tests. vectors.json contains only public WebAuthn example data
 * from W3C Web Authentication Level 3, §16.4 and §16.6, transcribed to base64url.
 * https://www.w3.org/TR/webauthn-3/#sctn-test-vectors-none-es256-crossOrigin
 * https://www.w3.org/TR/webauthn-3/#sctn-test-vectors-none-es256-long-credential-id
 * Copyright © W3C®, https://www.w3.org/copyright/software-license-2023/
 * No account, secret, device, local HTTP service or external service required.
 */
namespace lbuchs\WebAuthn {
	// An existing plugin with the upstream namespace must remain untouched.
	class WebAuthn {}
}

namespace {
	use Snowlight\Passkeys\V220\WebAuthn\Attestation\AttestationObject;
	if ( PHP_SAPI !== 'cli' ) {
		exit;
	}
	define( 'ABSPATH', __DIR__ . '/' );
	require dirname( __DIR__, 2 ) . '/inc/passkey-protocol.php';
	$count = 0;
	function check( $ok, $label ) {
		global $count;
		if ( ! $ok ) {
			throw new RuntimeException( 'FAILED: ' . $label );
		}
		++$count;
		echo 'PASS ', $label, PHP_EOL;
	}
	function rejected( callable $callback, $label ) {
		try {
			$callback();
		} catch ( UnexpectedValueException $e ) {
			check( 'Invalid WebAuthn data.' === $e->getMessage() && ! $e->getPrevious(), $label );
			return;
		}
		throw new RuntimeException( 'Unexpected acceptance: ' . $label );
	}
	function encode( $value ) {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' );
	}
	if ( in_array( '--unavailable', $argv, true ) ) {
		check( ! snowlight_pk_library_ready(), 'disabled crypto capability fails closed' );
		exit;
	}
	$rp = 'example.org';
	$origin = 'https://example.org:19720';
	$nonce = encode( random_bytes( 32 ) );
	$handle = encode( random_bytes( 32 ) );
	$fixture = json_decode( file_get_contents( __DIR__ . '/vectors.json' ), true, 8, JSON_THROW_ON_ERROR );
	$id = $fixture['create']['credential_id'];
	check( snowlight_pk_library_ready(), 'library ready with plugin using original namespace' );
	$options = snowlight_pk_create_options( $rp, 'Example', 'Reader', '读者', $handle, $nonce, array( $id ) );
	check( $options['challenge'] === $nonce && $options['rp']['id'] === $rp && $options['user']['id'] === $handle
		&& $options['excludeCredentials'][0]['id'] === $id && 'none' === $options['attestation']
		&& 'required' === $options['authenticatorSelection']['residentKey'] && 'required' === $options['authenticatorSelection']['userVerification'],
		'creation options, UV, discoverability and exclusion' );
	$get = snowlight_pk_get_options( $rp, $nonce );
	check( $get['challenge'] === $nonce && $rp === $get['rpId'] && ! isset( $get['allowCredentials'] )
		&& 'required' === $get['userVerification'], 'account-free assertion options' );

	// Use the unmodified none attestation in a synthetic same-origin request.
	$client = array( 'type' => 'webauthn.create', 'challenge' => $nonce, 'origin' => $origin, 'crossOrigin' => false );
	$create = array( 'type' => 'public-key', 'id' => $id, 'rawId' => $id,
		'response' => array( 'clientDataJSON' => encode( json_encode( $client ) ), 'attestationObject' => $fixture['create']['attestationObject'], 'publicKeyAlgorithm' => -7 ),
		'clientExtensionResults' => array( 'credProps' => array( 'rk' => true ) ) );
	$registered = snowlight_pk_verify_create( $rp, $origin, $nonce, $create );
	check( $registered['id'] === $id && 0 === $registered['counter'] && openssl_pkey_get_public( $registered['public_key'] ), 'none registration, non-default HTTPS port' );
	$reg = static fn( $changes ) => snowlight_pk_verify_create( $rp, $origin, $nonce, array_replace_recursive( $create, $changes ) );
	foreach ( array(
		'wrong rawId' => array( 'rawId' => $nonce ),
		'different attested credential ID' => array( 'rawId' => $nonce, 'id' => $nonce ),
		'wrong type' => array( 'type' => 'password' ),
		'wrong algorithm metadata' => array( 'response' => array( 'publicKeyAlgorithm' => -257 ) ),
		'non-discoverable credential' => array( 'clientExtensionResults' => array( 'credProps' => array( 'rk' => false ) ) ),
		'oversize attestation' => array( 'response' => array( 'attestationObject' => encode( str_repeat( 'A', 4097 ) ) ) ),
		'malformed attestation' => array( 'response' => array( 'attestationObject' => $handle ) ),
		'malformed client data' => array( 'response' => array( 'clientDataJSON' => encode( '[]' ) ) ),
	) as $label => $changes ) {
		rejected( static fn() => $reg( $changes ), $label );
	}
	foreach ( array(
		'wrong port' => array( 'origin' => 'https://example.org' ),
		'wrong host' => array( 'origin' => 'https://www.example.org:19720' ),
		'insecure origin' => array( 'origin' => 'http://example.org:19720' ),
		'embedded' => array( 'crossOrigin' => true ),
		'unexpected top origin' => array( 'topOrigin' => 'https://example.org' ),
		'wrong challenge' => array( 'challenge' => $handle ),
		'wrong operation' => array( 'type' => 'webauthn.get' ),
	) as $label => $fields ) {
		$encoded = encode( json_encode( array_replace( $client, $fields ) ) );
		rejected( static fn() => $reg( array( 'response' => array( 'clientDataJSON' => $encoded ) ) ), $label );
	}
	$different = $create;
	$different['response']['clientDataJSON'] = encode( json_encode( array_replace( $client, array( 'origin' => 'https://example.net' ) ) ) );
	rejected( static fn() => snowlight_pk_verify_create( 'example.net', 'https://example.net', $nonce, $different ), 'RP ID hash' );

	// §16.6 has no UV on registration. It is rejected. Use only its published
	// verification key as an existing fixture for the separate signed assertion.
	$object = new AttestationObject( snowlight_pk_decode_bytes( $fixture['noUv'], 4096 ), array( 'none' ) );
	$auth = $object->getAuthenticatorData();
	$long_id = encode( $auth->getCredentialId() );
	check( 1023 === strlen( $auth->getCredentialId() ) && ! $auth->getUserVerified(), 'W3C 1023-byte ID fixture without registration UV' );
	rejected( static fn() => $reg( array( 'id' => $long_id, 'rawId' => $long_id, 'response' => array( 'attestationObject' => $fixture['noUv'] ) ) ), 'registration requires UV' );
	$known = array( 'id' => $long_id, 'handle' => $handle, 'public_key' => $auth->getPublicKeyPem(), 'counter' => 0 );
	$assertion = array( 'type' => 'public-key', 'id' => $long_id, 'rawId' => $long_id, 'response' => $fixture['get'] + array( 'userHandle' => $handle ) );
	$provided = json_decode( snowlight_pk_decode_bytes( $fixture['get']['clientDataJSON'], 4096 ), true );
	$verify = static fn( $patch = array(), $record = array() ) => snowlight_pk_verify_get( $rp, 'https://example.org', $provided['challenge'], array_replace_recursive( $assertion, $patch ), array_replace( $known, $record ) );
	check( 0 === $verify(), 'W3C signed ES256 assertion with UV and zero-to-zero counter' );
	foreach ( array(
		'wrong credential' => array( 'id' => $id, 'rawId' => $id ),
		'missing userHandle' => array( 'response' => array( 'userHandle' => null ) ),
		'different account handle' => array( 'response' => array( 'userHandle' => $nonce ) ),
		'wrong signature' => array( 'response' => array( 'signature' => $nonce ) ),
		'wrong RP or authenticator data' => array( 'response' => array( 'authenticatorData' => encode( str_repeat( "\0", 37 ) ) ) ),
		'malformed auth data' => array( 'response' => array( 'authenticatorData' => $nonce ) ),
	) as $label => $changes ) {
		rejected( static fn() => $verify( $changes ), $label );
	}
	rejected( static fn() => $verify( array(), array( 'counter' => 1 ) ), 'counter rollback' );
	rejected( static fn() => $verify( array(), array( 'public_key' => $registered['public_key'] ) ), 'unrelated public key' );
	foreach ( array( '', 'MQ==', 'M+', 'Mh', 'J', str_repeat( 'A', 1365 ), array() ) as $index => $invalid ) {
		rejected( static fn() => snowlight_pk_decode_bytes( $invalid, 1023 ), 'invalid encoding or length ' . $index );
	}
	// Native OpenSSL acts as a temporary test authenticator. No key is exported.
	$key = openssl_pkey_new( array( 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048 ) );
	$public = openssl_pkey_get_details( $key )['key'];
	$client_json = snowlight_pk_decode_bytes( $fixture['get']['clientDataJSON'], 4096 );
	$auth_data = snowlight_pk_decode_bytes( $fixture['get']['authenticatorData'], 2048 );
	$issue = static function ( $flags, $count ) use ( $key, $client_json, $auth_data ) {
		$bytes = substr( $auth_data, 0, 32 ) . chr( $flags ) . pack( 'N', $count );
		if ( ! openssl_sign( $bytes . hash( 'sha256', $client_json, true ), $sig, $key, OPENSSL_ALGO_SHA256 ) ) {
			throw new RuntimeException( 'Unable to generate test assertion.' );
		}
		return array( 'response' => array( 'authenticatorData' => encode( $bytes ), 'signature' => encode( $sig ) ) );
	};
	$record = array( 'public_key' => $public, 'counter' => 1 );
	$next = $issue( 0x05, 2 );
	check( 2 === $verify( $next, $record ), 'OpenSSL RS256 increasing counter' );
	rejected( static fn() => $verify( $next, array_replace( $record, array( 'counter' => 2 ) ) ), 'nonzero duplicate counter' );
	rejected( static fn() => $verify( $issue( 0x01, 2 ), $record ), 'valid signature without UV' );
	rejected( static fn() => $verify( $issue( 0x04, 2 ), $record ), 'valid signature without UP' );
	rejected( static fn() => $verify( $issue( 0x15, 2 ), $record ), 'backup state without eligibility' );
	unset( $key, $issue );
	echo $count, ' checks passed on PHP ', PHP_VERSION, PHP_EOL;
}
