<?php
/**
 * Protocol boundary. The caller owns the exact site origin, account mapping,
 * short-lived single-use challenge, and atomic storage of credential counters.
 *
 * @package Snowlight
 */

use Snowlight\Passkeys\V220\WebAuthn\WebAuthn as Snowlight_WebAuthn;
use Snowlight\Passkeys\V220\WebAuthn\CBOR\CborDecoder as Snowlight_Cbor;

defined( 'ABSPATH' ) || exit;

function snowlight_pk_library_ready(): bool {
	static $ready = null;
	if ( null !== $ready ) {
		return $ready;
	}
	$ready = false;
	if ( PHP_VERSION_ID < 80300 || PHP_INT_SIZE < 8 || ! extension_loaded( 'openssl' ) ) {
		return false;
	}
	foreach ( array( 'openssl_open', 'openssl_verify', 'openssl_pkey_get_public', 'openssl_pkey_get_details', 'openssl_get_curve_names', 'openssl_get_md_methods', 'random_bytes', 'filter_var' ) as $function ) {
		if ( ! function_exists( $function ) ) {
			return false;
		}
	}
	if ( ! in_array( 'prime256v1', openssl_get_curve_names(), true ) ) {
		return false;
	}
	$root  = __DIR__ . '/vendor-webauthn/';
	$paths = array(
		'WebAuthn', 'WebAuthnException', 'Binary/ByteBuffer', 'CBOR/CborDecoder',
		'Attestation/AttestationObject', 'Attestation/AuthenticatorData',
		'Attestation/Format/FormatBase', 'Attestation/Format/None',
	);
	try {
		// Never autoload an unscoped copy from a plugin or use a partial installation.
		foreach ( $paths as $relative ) {
			$file  = $root . $relative . '.php';
			$class = 'Snowlight\\Passkeys\\V220\\WebAuthn\\' . str_replace( '/', '\\', $relative );
			if ( ! is_readable( $file ) || ( class_exists( $class, false ) && ( new ReflectionClass( $class ) )->getFileName() !== realpath( $file ) ) ) {
				return false;
			}
		}
		require_once $root . 'WebAuthn.php';
		new Snowlight_WebAuthn( 'SnowLight', 'localhost', array( 'none' ), true );
		$ready = true;
	} catch ( Throwable $ignored ) {
		return false;
	}
	return $ready;
}

/** Fail closed. Never relay parser, key or OpenSSL error text to a client. */
function snowlight_pk_require_valid( $valid ): void {
	if ( ! $valid ) {
		throw new UnexpectedValueException( 'Invalid WebAuthn data.' );
	}
}

/** Bound before allocating and reject padding, alternate encodings and unused bits. */
function snowlight_pk_decode_bytes( $value, int $max, int $min = 1 ): string {
	snowlight_pk_require_valid( is_string( $value ) && strlen( $value ) <= intdiv( $max * 4 + 2, 3 ) && preg_match( '/\A[A-Za-z0-9_-]+\z/', $value ) );
	$bytes = base64_decode( strtr( $value, '-_', '+/' ), true );
	snowlight_pk_require_valid( false !== $bytes && strlen( $bytes ) >= $min && strlen( $bytes ) <= $max
		&& hash_equals( rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ), $value ) );
	return $bytes;
}

function snowlight_pk_protocol_context( $rp, $challenge ): string {
	snowlight_pk_require_valid( snowlight_pk_library_ready() && is_string( $rp ) && strlen( $rp ) <= 253
		&& strtolower( $rp ) === $rp && ! str_ends_with( $rp, '.' )
		&& filter_var( $rp, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME ) && ! filter_var( $rp, FILTER_VALIDATE_IP ) );
	return snowlight_pk_decode_bytes( $challenge, 64, 16 );
}

/** Already encoded for PublicKeyCredential.parseCreationOptionsFromJSON(). */
function snowlight_pk_create_options( $rp, $name, $username, $display, $handle, $challenge, $exclude ): array {
	snowlight_pk_protocol_context( $rp, $challenge );
	snowlight_pk_decode_bytes( $handle, 64 );
	foreach ( array( $name, $username, $display ) as $text ) {
		snowlight_pk_require_valid( is_string( $text ) && strlen( $text ) <= 1024 && '' !== trim( $text ) && preg_match( '//u', $text ) );
	}
	snowlight_pk_require_valid( is_array( $exclude ) && count( $exclude ) <= 64 );
	$existing = array();
	foreach ( $exclude as $id ) {
		snowlight_pk_decode_bytes( $id, 1023 );
		$existing[] = array( 'type' => 'public-key', 'id' => $id );
	}
	return array(
		'rp'                     => array( 'id' => $rp, 'name' => $name ),
		'user'                   => array( 'id' => $handle, 'name' => $username, 'displayName' => $display ),
		'challenge'              => $challenge,
		'timeout'                => 60000,
		'pubKeyCredParams'       => array(
			array( 'type' => 'public-key', 'alg' => -7 ),
			array( 'type' => 'public-key', 'alg' => -257 ),
		),
		'authenticatorSelection' => array( 'residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'required' ),
		'attestation'            => 'none',
		'extensions'             => array( 'credProps' => true ),
		'excludeCredentials'     => $existing,
	);
}

function snowlight_pk_get_options( $rp, $challenge ): array {
	snowlight_pk_protocol_context( $rp, $challenge );
	return array( 'rpId' => $rp, 'challenge' => $challenge, 'timeout' => 60000, 'userVerification' => 'required' );
}

/** Exact origin, including a non-default HTTPS port. No suffix matching or embedding. */
function snowlight_pk_protocol_client( $rp, $origin, $challenge, $credential, $operation ): array {
	$nonce = snowlight_pk_protocol_context( $rp, $challenge );
	snowlight_pk_require_valid( is_string( $origin ) && strlen( $origin ) <= 268
		&& preg_match( '#\Ahttps://' . preg_quote( $rp, '#' ) . '(?::([1-9][0-9]{0,4}))?\z#', $origin, $parts )
		&& ( ! isset( $parts[1] ) || ( 443 !== (int) $parts[1] && (int) $parts[1] <= 65535 ) ) );
	snowlight_pk_require_valid( is_array( $credential ) && 'public-key' === ( $credential['type'] ?? null )
		&& is_array( $credential['response'] ?? null ) );
	$id       = $credential['id'] ?? '';
	$binary   = snowlight_pk_decode_bytes( $id, 1023 );
	$response = $credential['response'];
	snowlight_pk_require_valid( $id === ( $credential['rawId'] ?? null ) );
	$json   = snowlight_pk_decode_bytes( $response['clientDataJSON'] ?? null, 4096 );
	$client = json_decode( $json, false, 8 );
	snowlight_pk_require_valid( is_object( $client ) && $operation === ( $client->type ?? null )
		&& $origin === ( $client->origin ?? null ) && $challenge === ( $client->challenge ?? null )
		&& ( ! property_exists( $client, 'crossOrigin' ) || false === $client->crossOrigin )
		&& ! property_exists( $client, 'topOrigin' ) );
	return array( $binary, $response, $json, $nonce );
}

/** Limit key types to the algorithms offered to the authenticator. */
function snowlight_pk_protocol_algorithm( $pem ): int {
	snowlight_pk_require_valid( is_string( $pem ) && strlen( $pem ) <= 1024 && str_starts_with( $pem, '-----BEGIN PUBLIC KEY-----' ) );
	$key = openssl_pkey_get_public( $pem );
	snowlight_pk_require_valid( false !== $key );
	$info = openssl_pkey_get_details( $key );
	if ( OPENSSL_KEYTYPE_EC === ( $info['type'] ?? null ) && 'prime256v1' === ( $info['ec']['curve_name'] ?? null ) ) {
		return -7;
	}
	snowlight_pk_require_valid( OPENSSL_KEYTYPE_RSA === ( $info['type'] ?? null ) && 2048 === $info['bits'] );
	return -257;
}

/** Convert malformed input warnings in this call only. Restore the site's handler. */
function snowlight_pk_protocol_run( callable $verify ) {
	set_error_handler( static function () {
		throw new UnexpectedValueException( 'Invalid WebAuthn data.' );
	}, E_WARNING | E_NOTICE );
	try {
		return $verify();
	} catch ( Throwable $ignored ) {
		throw new UnexpectedValueException( 'Invalid WebAuthn data.' );
	} finally {
		restore_error_handler();
	}
}

function snowlight_pk_verify_create( $rp, $origin, $challenge, $credential ): array {
	return snowlight_pk_protocol_run( static function () use ( $rp, $origin, $challenge, $credential ) {
		list( $id, $response, $json, $nonce ) = snowlight_pk_protocol_client( $rp, $origin, $challenge, $credential, 'webauthn.create' );
		$attestation = snowlight_pk_decode_bytes( $response['attestationObject'] ?? null, 4096 );
		// The library handles CBOR, COSE and attestation. Require an empty none statement.
		$object = Snowlight_Cbor::decode( $attestation );
		snowlight_pk_require_valid( 'none' === ( $object['fmt'] ?? null ) && array() === ( $object['attStmt'] ?? null ) );
		$library = new Snowlight_WebAuthn( 'SnowLight', $rp, array( 'none' ), true );
		$result  = $library->processCreate( $json, $attestation, $nonce, true, true );
		snowlight_pk_require_valid( hash_equals( $result->credentialId, $id ) && ( ! $result->isBackedUp || $result->isBackupEligible ) );
		$algorithm = snowlight_pk_protocol_algorithm( $result->credentialPublicKey );
		if ( array_key_exists( 'publicKeyAlgorithm', $response ) ) {
			snowlight_pk_require_valid( $algorithm === $response['publicKeyAlgorithm'] );
		}
		if ( isset( $credential['clientExtensionResults']['credProps']['rk'] ) ) {
			snowlight_pk_require_valid( true === $credential['clientExtensionResults']['credProps']['rk'] );
		}
		return array( 'id' => $credential['id'], 'public_key' => $result->credentialPublicKey, 'counter' => $result->signatureCounter ?? 0 );
	} );
}

function snowlight_pk_verify_get( $rp, $origin, $challenge, $credential, $record ): int {
	return snowlight_pk_protocol_run( static function () use ( $rp, $origin, $challenge, $credential, $record ) {
		list( $id, $response, $json, $nonce ) = snowlight_pk_protocol_client( $rp, $origin, $challenge, $credential, 'webauthn.get' );
		snowlight_pk_require_valid( is_array( $record ) && hash_equals( snowlight_pk_decode_bytes( $record['id'] ?? null, 1023 ), $id )
			&& hash_equals( snowlight_pk_decode_bytes( $record['handle'] ?? null, 64 ), snowlight_pk_decode_bytes( $response['userHandle'] ?? null, 64 ) ) );
		$counter = $record['counter'] ?? null;
		snowlight_pk_require_valid( is_int( $counter ) && $counter >= 0 && $counter <= 4294967295 );
		snowlight_pk_protocol_algorithm( $record['public_key'] ?? null );
		$auth      = snowlight_pk_decode_bytes( $response['authenticatorData'] ?? null, 2048, 37 );
		$signature = snowlight_pk_decode_bytes( $response['signature'] ?? null, 512 );
		// Assertions have no attested credential data. BS implies BE.
		$flags = ord( $auth[32] );
		snowlight_pk_require_valid( ! ( $flags & 0x40 ) && ( ! ( $flags & 0x10 ) || ( $flags & 0x08 ) )
			&& ( ( $flags & 0x80 ) ? strlen( $auth ) > 37 : strlen( $auth ) === 37 ) );
		$library = new Snowlight_WebAuthn( 'SnowLight', $rp, array( 'none' ), true );
		snowlight_pk_require_valid( true === $library->processGet( $json, $auth, $signature, $record['public_key'], $nonce, $counter, true, true ) );
		// processGet accepts only increasing counters or zero on both sides.
		return $library->getSignatureCounter() ?? 0;
	} );
}
