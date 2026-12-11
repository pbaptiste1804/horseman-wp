<?php
/**
 * Signed sync endpoint. Horseman calls POST /wp-json/horseman/v1/sync when a
 * product is created, changed or removed. The request body is signed with the
 * sync signing secret (HMAC SHA-256, header Horseman-Signature: t=<unix>,v1=<hex>).
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Sync {

	const TOLERANCE = 300; // Seconds a signature stays valid.

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes(): void {
		register_rest_route(
			'horseman/v1',
			'/sync',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => array( __CLASS__, 'verify' ),
			)
		);
	}

	/**
	 * @return true|\WP_Error
	 */
	public static function verify( \WP_REST_Request $request ) {
		$secret = Connection::get()['webhook_secret'];
		if ( '' === $secret ) {
			return new \WP_Error( 'horseman_not_configured', 'Sync is not configured.', array( 'status' => 503 ) );
		}
		$header = (string) $request->get_header( 'horseman_signature' );
		$parts  = array();
		foreach ( explode( ',', $header ) as $piece ) {
			$kv = explode( '=', trim( $piece ), 2 );
			if ( 2 === count( $kv ) ) {
				$parts[ $kv[0] ] = $kv[1];
			}
		}
		$time = isset( $parts['t'] ) ? (int) $parts['t'] : 0;
		$sig  = $parts['v1'] ?? '';
		if ( ! $time || '' === $sig || abs( time() - $time ) > self::TOLERANCE ) {
			return new \WP_Error( 'horseman_bad_signature', 'Signature missing or expired.', array( 'status' => 401 ) );
		}
		$expected = hash_hmac( 'sha256', $time . '.' . $request->get_body(), $secret );
		if ( ! hash_equals( $expected, $sig ) ) {
			return new \WP_Error( 'horseman_bad_signature', 'Signature does not match.', array( 'status' => 401 ) );
		}
		// Each signed request is accepted once. Remember its signature for the
		// whole window in which it could still pass the time check.
		$seen = 'horseman_sync_' . substr( $expected, 0, 40 );
		if ( false !== get_transient( $seen ) ) {
			return new \WP_Error( 'horseman_replayed', 'This request was already received.', array( 'status' => 409 ) );
		}
		set_transient( $seen, 1, 2 * self::TOLERANCE );
		return true;
	}

	/**
	 * The signed JSON body, and nothing else: values from the query string
	 * are not covered by the signature, so they are never read.
	 */
	private static function body( \WP_REST_Request $request ): array {
		$body = json_decode( $request->get_body(), true );
		return is_array( $body ) ? $body : array();
	}

	/**
	 * Display copy of options and variants for the server-rendered product
	 * page. Prices here are for showing only; carts and checkout always
	 * re-price on Horseman.
	 */
	/**
	 * Prices in other currencies: array( 'NGN' => 3500000 ), minor units.
	 *
	 * @param mixed $raw Prices as sent by Horseman.
	 */
	private static function prices( $raw ): array {
		$out = array();
		foreach ( (array) $raw as $code => $amount ) {
			$code = strtoupper( (string) $code );
			if ( preg_match( '/^[A-Z]{3}$/', $code ) && is_numeric( $amount ) && $amount >= 0 ) {
				$out[ $code ] = (int) $amount;
			}
		}
		return $out;
	}

	/**
	 * A subscription's interval: array( 'interval' => 'month', 'count' => 1 ), or null.
	 *
	 * @param mixed $raw Recurring as sent by Horseman.
	 */
	private static function recurring( $raw ): ?array {
		if ( ! is_array( $raw ) || ! in_array( $raw['interval'] ?? '', array( 'day', 'week', 'month', 'year' ), true ) ) {
			return null;
		}
		return array(
			'interval' => $raw['interval'],
			'count'    => max( 1, min( 52, (int) ( $raw['interval_count'] ?? 1 ) ) ),
		);
	}

	/**
	 * Video links from Horseman: only YouTube, Vimeo and Cloudflare Stream
	 * players, and only still pictures from those same services.
	 *
	 * @param mixed $raw Videos as sent by Horseman.
	 */
	private static function videos( $raw ): array {
		$players = '#^https://(www\.youtube-nocookie\.com/embed/|player\.vimeo\.com/video/|iframe\.videodelivery\.net/|customer-[a-z0-9]+\.cloudflarestream\.com/)#';
		$posters = '#^https://(i\.ytimg\.com/vi/|videodelivery\.net/|customer-[a-z0-9]+\.cloudflarestream\.com/)#';
		$out     = array();
		foreach ( array_slice( (array) $raw, 0, 6 ) as $v ) {
			$embed = esc_url_raw( (string) ( $v['embed_url'] ?? '' ), array( 'https' ) );
			if ( ! is_array( $v ) || ! preg_match( $players, $embed ) ) {
				continue;
			}
			$poster = esc_url_raw( (string) ( $v['poster'] ?? '' ), array( 'https' ) );
			$out[]  = array(
				'provider' => sanitize_key( (string) ( $v['provider'] ?? '' ) ),
				'embed'    => $embed,
				'poster'   => preg_match( $posters, $poster ) ? $poster : '',
			);
		}
		return $out;
	}

	private static function snapshot( array $product, int $post_id = 0 ): array {
		// Photos live in the WordPress media library. Keep the gallery and the
		// per-variant photos this post already has; the engine sends image URLs only.
		$old       = $post_id ? get_post_meta( $post_id, Product_View::SNAPSHOT_META, true ) : array();
		$old       = is_array( $old ) ? $old : array();
		$old_image = array();
		foreach ( (array) ( $old['variants'] ?? array() ) as $ov ) {
			if ( ! empty( $ov['id'] ) && ! empty( $ov['image'] ) ) {
				$old_image[ (string) $ov['id'] ] = (int) $ov['image'];
			}
		}
		$options = array();
		foreach ( (array) ( $product['options'] ?? array() ) as $o ) {
			$options[] = array(
				'name'   => sanitize_text_field( (string) ( $o['name'] ?? '' ) ),
				'values' => array_map( 'sanitize_text_field', array_map( 'strval', (array) ( $o['values'] ?? array() ) ) ),
			);
		}
		$variants = array();
		foreach ( (array) ( $product['variants'] ?? array() ) as $v ) {
			$opts = array();
			foreach ( (array) ( $v['options'] ?? array() ) as $k => $val ) {
				$opts[ sanitize_text_field( (string) $k ) ] = sanitize_text_field( (string) $val );
			}
			$variants[] = array(
				'id'               => sanitize_text_field( (string) ( $v['id'] ?? '' ) ),
				'options'          => $opts,
				'price'            => isset( $v['price'] ) ? (int) $v['price'] : null,
				'compare_at_price' => isset( $v['compare_at_price'] ) ? (int) $v['compare_at_price'] : null,
				'prices'           => self::prices( $v['prices'] ?? array() ),
				'recurring'        => self::recurring( $v['recurring'] ?? null ),
				'in_stock'         => false !== ( $v['in_stock'] ?? true ),
				'image'            => $old_image[ sanitize_text_field( (string) ( $v['id'] ?? '' ) ) ] ?? 0,
			);
		}
		return array(
			'currency'   => sanitize_key( (string) ( $product['currency'] ?? 'usd' ) ),
			'collection' => sanitize_text_field( (string) ( $product['collection'] ?? '' ) ),
			'price'      => isset( $product['price'] ) ? (int) $product['price'] : '',
			'prices'     => self::prices( $product['prices'] ?? array() ),
			'options'    => $options,
			'variants'   => $variants,
			'gallery'    => array_map( 'intval', (array) ( $old['gallery'] ?? array() ) ),
			'videos'     => self::videos( $product['videos'] ?? array() ),
		);
	}

	public static function handle( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = self::body( $request );
		$event   = (string) ( $body['type'] ?? '' );
		$product = $body['product'] ?? null;
		if ( ! is_array( $product ) || empty( $product['id'] ) ) {
			return new \WP_REST_Response( array( 'error' => 'product.id is required' ), 400 );
		}
		$product_id = sanitize_text_field( (string) $product['id'] );
		$post_id    = Products::find_post( $product_id );

		if ( 'product.deleted' === $event ) {
			if ( $post_id ) {
				wp_trash_post( $post_id );
			}
			return new \WP_REST_Response( array( 'ok' => true ), 200 );
		}

		$postarr = array(
			'ID'           => $post_id,
			'post_type'    => Products::POST_TYPE,
			'post_status'  => ! empty( $product['active'] ) ? 'publish' : 'draft',
			'post_title'   => sanitize_text_field( (string) ( $product['name'] ?? '' ) ),
			'post_name'    => sanitize_title( (string) ( $product['slug'] ?? $product['name'] ?? $product_id ) ),
			'post_excerpt' => sanitize_textarea_field( (string) ( $product['summary'] ?? '' ) ),
			'meta_input'   => array(
				Products::ID_META      => $product_id,
				Products::LISTING_META => array(
					'price_min'     => isset( $product['price_min'] ) ? (int) $product['price_min'] : '',
					'price_max'     => isset( $product['price_max'] ) ? (int) $product['price_max'] : '',
					'currency'      => sanitize_key( (string) ( $product['currency'] ?? 'usd' ) ),
					'variant_count' => (int) ( $product['variant_count'] ?? 0 ),
				),
				Product_View::SNAPSHOT_META => self::snapshot( $product, $post_id ),
			),
		);
		$result  = $post_id ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true );
		if ( is_wp_error( $result ) ) {
			return new \WP_REST_Response( array( 'error' => $result->get_error_message() ), 500 );
		}
		Woo_Import::adopt_photos( (int) $result, $product_id );
		return new \WP_REST_Response( array( 'ok' => true, 'post_id' => (int) $result ), 200 );
	}
}
