<?php
/**
 * Connection to the Horseman service. Nothing here runs until the merchant
 * saves their store keys, and the only outbound call is the one the merchant
 * starts with the "Test connection" button.
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Connection {

	const OPTION = 'horseman_connection';

	/**
	 * Saved connection values with safe defaults.
	 *
	 * @return array{api_base:string,store_id:string,publishable_key:string,secret_key:string,webhook_secret:string,currencies:string}
	 */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			array(
				'api_base'        => HORSEMAN_DEFAULT_API,
				'store_id'        => '',
				'publishable_key' => '',
				'secret_key'      => '',
				'webhook_secret'  => '',
				'currencies'      => '',
			)
		);
	}

	/**
	 * Currencies buyers can choose, main currency first. Empty when the store
	 * sells in one currency only.
	 *
	 * @return string[]
	 */
	public static function currencies(): array {
		return self::parse_currencies( self::get()['currencies'] );
	}

	/**
	 * Turn "usd, NGN eur" into array( 'USD', 'NGN', 'EUR' ).
	 *
	 * @return string[]
	 */
	public static function parse_currencies( string $raw ): array {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', strtoupper( $raw ) ) as $code ) {
			if ( preg_match( '/^[A-Z]{3}$/', $code ) && ! in_array( $code, $out, true ) ) {
				$out[] = $code;
			}
		}
		return array_slice( $out, 0, 40 );
	}

	public static function is_connected(): bool {
		$c = self::get();
		return '' !== $c['store_id'] && '' !== $c['publishable_key'];
	}

	/**
	 * Ask the service whether the saved keys work. Called only from the
	 * settings screen, after the merchant presses the button.
	 *
	 * @return true|\WP_Error
	 */
	public static function test() {
		$c = self::get();
		if ( '' === $c['secret_key'] || '' === $c['store_id'] ) {
			return new \WP_Error( 'horseman_missing_keys', __( 'Add your store ID and secret key first.', 'horseman' ) );
		}
		$response = wp_remote_get(
			trailingslashit( $c['api_base'] ) . 'v1/stores/' . rawurlencode( $c['store_id'] ),
			array(
				'timeout' => 10,
				'headers' => array(
					'Authorization'     => 'Bearer ' . $c['secret_key'],
					'Horseman-Version'  => '2027-01-15',
					'User-Agent'        => 'Horseman-WordPress/' . HORSEMAN_VERSION,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code */
			return new \WP_Error( 'horseman_bad_status', sprintf( __( 'The Horseman service answered with status %d. Check your keys.', 'horseman' ), $code ) );
		}
		return true;
	}

	/**
	 * Send a help request to Horseman support. Called only when an
	 * administrator presses "Send to Horseman" on the settings screen.
	 *
	 * @param array<string,string> $context What the site knows about itself.
	 * @return array{ticket:int,url:string}|\WP_Error
	 */
	public static function send_help( string $email, string $message, array $context ) {
		$c = self::get();
		if ( '' === $c['secret_key'] || '' === $c['store_id'] ) {
			return new \WP_Error( 'horseman_missing_keys', __( 'Add your store ID and secret key first, or email support@horsemn.com.', 'horseman' ) );
		}
		$response = wp_remote_post(
			trailingslashit( $c['api_base'] ) . 'v1/stores/' . rawurlencode( $c['store_id'] ) . '/support',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization'    => 'Bearer ' . $c['secret_key'],
					'Content-Type'     => 'application/json',
					'Horseman-Version' => '2027-01-15',
					'User-Agent'       => 'Horseman-WordPress/' . HORSEMAN_VERSION,
				),
				'body'    => wp_json_encode(
					array(
						'email'   => $email,
						'message' => $message,
						'context' => $context,
					)
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 201 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $body ) ) {
			$msg = is_array( $body ) && isset( $body['error']['message'] ) ? (string) $body['error']['message'] : __( 'The message could not be sent. Please email support@horsemn.com.', 'horseman' );
			return new \WP_Error( 'horseman_help_failed', $msg );
		}
		return array(
			'ticket' => (int) ( $body['ticket'] ?? 0 ),
			'url'    => (string) ( $body['url'] ?? '' ),
		);
	}
}
