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
	 * @return array{api_base:string,store_id:string,publishable_key:string,secret_key:string,webhook_secret:string}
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
			)
		);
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
}
