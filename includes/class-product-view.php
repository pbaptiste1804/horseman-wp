<?php
/**
 * Everything the product page needs, assembled on the server so the page is
 * complete before any JavaScript runs: gallery, options, variant prices from
 * the last sync, and a colour tint taken from the main photo.
 *
 * Also gives block themes a dedicated product template, so a product page
 * never shows blog parts such as "Written by" or "More posts".
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Product_View {

	/** Display snapshot written by sync: options, variants, gallery. */
	const SNAPSHOT_META = '_horseman_snapshot';

	/** Cached stage colours, keyed by the photo they came from. */
	const TINT_META = '_horseman_tint';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_templates' ), 20 );
	}

	/**
	 * Small data for a shop card: photos, tint, price range, option summary.
	 */
	public static function card( int $post_id ): array {
		$snap    = get_post_meta( $post_id, self::SNAPSHOT_META, true );
		$snap    = is_array( $snap ) ? $snap : array();
		$listing = get_post_meta( $post_id, Products::LISTING_META, true );
		$listing = is_array( $listing ) ? $listing : array();
		$opts    = array();
		foreach ( (array) ( $snap['options'] ?? array() ) as $o ) {
			$n = count( (array) ( $o['values'] ?? array() ) );
			if ( $n > 1 && ! empty( $o['name'] ) ) {
				/* translators: 1: number of choices, 2: option name, for example 10 Length */
				$opts[] = sprintf( __( '%1$s %2$s', 'horseman' ), number_format_i18n( $n ), $o['name'] );
			}
		}
		$currency = strtoupper( (string) ( $listing['currency'] ?? $snap['currency'] ?? 'USD' ) );
		$min      = isset( $listing['price_min'] ) && '' !== $listing['price_min'] ? (int) $listing['price_min'] : null;
		$max      = isset( $listing['price_max'] ) && '' !== $listing['price_max'] ? (int) $listing['price_max'] : $min;
		$price    = '';
		$rec      = null;
		foreach ( (array) ( $snap['variants'] ?? array() ) as $v ) {
			if ( ! empty( $v['recurring'] ) ) {
				$rec = $v['recurring'];
				break;
			}
		}
		if ( null !== $min ) {
			/* translators: %s: lowest price */
			$price = $min === $max ? self::money( $min, $currency ) : sprintf( __( 'From %s', 'horseman' ), self::money( $min, $currency ) );
			$price = self::per( $price, $rec );
		}
		$gallery = array_values( array_filter( array_map( 'intval', (array) ( $snap['gallery'] ?? array() ) ) ) );
		return array(
			'prices'     => self::price_ranges( $snap, $currency, $min, $max ),
			'every'      => $rec ? self::per( '%s', $rec ) : '',
			'name'       => get_the_title( $post_id ),
			'url'        => get_permalink( $post_id ),
			'thumb'      => (int) get_post_thumbnail_id( $post_id ),
			'alt_photo'  => $gallery[0] ?? 0,
			'tint'       => self::tint( $post_id ),
			'price'      => $price,
			'options'    => $opts,
			'collection' => (string) ( $snap['collection'] ?? '' ),
		);
	}

	/**
	 * Lowest and highest price per currency, for the shop cards to switch
	 * when a buyer picks another currency: array( 'USD' => array( 2500, 4000 ) ).
	 */
	private static function price_ranges( array $snap, string $currency, ?int $min, ?int $max ): array {
		$out = array();
		if ( null !== $min ) {
			$out[ $currency ] = array( $min, $max );
		}
		$rows = (array) ( $snap['variants'] ?? array() );
		if ( ! $rows && ! empty( $snap['prices'] ) ) {
			$rows = array( array( 'prices' => $snap['prices'] ) );
		}
		foreach ( $rows as $v ) {
			foreach ( (array) ( $v['prices'] ?? array() ) as $code => $amount ) {
				$amount = (int) $amount;
				if ( ! isset( $out[ $code ] ) ) {
					$out[ $code ] = array( $amount, $amount );
				} else {
					$out[ $code ] = array( min( $out[ $code ][0], $amount ), max( $out[ $code ][1], $amount ) );
				}
			}
		}
		return $out;
	}

	/**
	 * Block themes (WordPress 6.7+) get a product template made of the
	 * theme's own header and footer around the product block.
	 */
	public static function register_templates(): void {
		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}
		register_block_template(
			'horseman//single-horseman_product',
			array(
				'title'       => __( 'Horseman product', 'horseman' ),
				'description' => __( 'Product page for Horseman products.', 'horseman' ),
				'post_types'  => array( Products::POST_TYPE ),
				'content'     => '<!-- wp:template-part {"slug":"header"} /-->'
					. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} --><main class="wp-block-group">'
					. '<!-- wp:horseman/product {"layout":"page","align":"wide"} /-->'
					. '</main><!-- /wp:group -->'
					. '<!-- wp:template-part {"slug":"footer"} /-->',
			)
		);
		register_block_template(
			'horseman//archive-horseman_product',
			array(
				'title'       => __( 'Horseman shop', 'horseman' ),
				'description' => __( 'Shop page listing Horseman products.', 'horseman' ),
				'post_types'  => array( Products::POST_TYPE ),
				'content'     => '<!-- wp:template-part {"slug":"header"} /-->'
					. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} --><main class="wp-block-group">'
					. '<!-- wp:horseman/shop {"align":"wide"} /-->'
					. '</main><!-- /wp:group -->'
					. '<!-- wp:template-part {"slug":"footer"} /-->',
			)
		);
	}

	/**
	 * Data for one product post, in the shape render.php and the embed use.
	 *
	 * @return array|null Null when the post is not a Horseman product.
	 */
	public static function data( int $post_id ): ?array {
		$post = get_post( $post_id );
		if ( ! $post || Products::POST_TYPE !== $post->post_type ) {
			return null;
		}
		$snap = get_post_meta( $post_id, self::SNAPSHOT_META, true );
		$snap = is_array( $snap ) ? $snap : array();

		$currency = strtoupper( (string) ( $snap['currency'] ?? 'USD' ) );
		$options  = array();
		foreach ( (array) ( $snap['options'] ?? array() ) as $option ) {
			$values = array_values( array_filter( array_map( 'strval', (array) ( $option['values'] ?? array() ) ), 'strlen' ) );
			if ( ! empty( $option['name'] ) && $values ) {
				$options[] = array(
					'name'   => (string) $option['name'],
					'values' => $values,
				);
			}
		}

		// Gallery: main photo, extra photos, then any photo used only by a variant.
		$image_ids = array_merge(
			array( (int) get_post_thumbnail_id( $post_id ) ),
			array_map( 'intval', (array) ( $snap['gallery'] ?? array() ) ),
			array_map( static fn( $v ) => (int) ( $v['image'] ?? 0 ), (array) ( $snap['variants'] ?? array() ) )
		);
		$image_ids = array_values( array_unique( array_filter( $image_ids ) ) );
		$images    = array();
		foreach ( $image_ids as $id ) {
			$src = wp_get_attachment_image_url( $id, 'large' );
			if ( ! $src ) {
				continue;
			}
			$alt      = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
			$images[] = array(
				'id'     => $id,
				'src'    => $src,
				'srcset' => (string) wp_get_attachment_image_srcset( $id, 'large' ),
				'thumb'  => (string) wp_get_attachment_image_url( $id, 'thumbnail' ),
				'alt'    => '' !== $alt ? $alt : get_the_title( $post_id ),
			);
		}
		$index_of = array_flip( array_column( $images, 'id' ) );

		$valid = array();
		foreach ( $options as $option ) {
			$valid[ $option['name'] ] = array_flip( $option['values'] );
		}

		$variants = array();
		foreach ( (array) ( $snap['variants'] ?? array() ) as $v ) {
			// Skip variants that point at an option value the product no longer offers.
			foreach ( (array) ( $v['options'] ?? array() ) as $name => $value ) {
				if ( ! isset( $valid[ $name ][ (string) $value ] ) ) {
					continue 2;
				}
			}
			$price      = isset( $v['price'] ) && '' !== $v['price'] && null !== $v['price'] ? (int) $v['price'] : null;
			$variants[] = array(
				'id'       => (string) ( $v['id'] ?? '' ),
				'options'  => array_map( 'strval', (array) ( $v['options'] ?? array() ) ),
				'price'    => $price,
				'compare'  => ! empty( $v['compare_at_price'] ) ? (int) $v['compare_at_price'] : null,
				'prices'   => (object) array_map( 'intval', (array) ( $v['prices'] ?? array() ) ),
				'recurring' => is_array( $v['recurring'] ?? null ) ? $v['recurring'] : null,
				'in_stock' => null !== $price && false !== ( $v['in_stock'] ?? true ),
				'image'    => isset( $index_of[ (int) ( $v['image'] ?? 0 ) ] ) ? $index_of[ (int) $v['image'] ] : null,
			);
		}

		$prices = array_filter( array_column( $variants, 'price' ), static fn( $p ) => null !== $p );
		if ( ! $prices && isset( $snap['price'] ) && '' !== $snap['price'] ) {
			$prices = array( (int) $snap['price'] );
		}

		return array(
			'id'         => (string) get_post_meta( $post_id, Products::ID_META, true ),
			'name'       => get_the_title( $post_id ),
			'summary'    => (string) $post->post_excerpt,
			'collection' => (string) ( $snap['collection'] ?? '' ),
			'currency'   => $currency,
			'price_min'  => $prices ? min( $prices ) : null,
			'price_max'  => $prices ? max( $prices ) : null,
			'base_price' => isset( $snap['price'] ) && '' !== $snap['price'] ? (int) $snap['price'] : null,
			'base_prices' => (object) array_map( 'intval', (array) ( $snap['prices'] ?? array() ) ),
			'options'    => $options,
			'variants'   => $variants,
			'images'     => $images,
			'videos'     => array_values( array_filter( (array) ( $snap['videos'] ?? array() ), 'is_array' ) ),
			'tint'       => self::tint( $post_id ),
		);
	}

	/** Currencies without cents: the engine sends 15000 for 15,000 XAF. */
	const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'HUF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'TWD', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );

	/** Turn an amount in the currency's smallest unit into a decimal number. */
	public static function major( int $minor, string $currency ): float {
		return in_array( strtoupper( $currency ), self::ZERO_DECIMAL, true ) ? (float) $minor : $minor / 100;
	}

	/** Format minor units for display. The browser re-formats with Intl. */
	public static function money( ?int $minor, string $currency ): string {
		if ( null === $minor ) {
			return '';
		}
		$value   = self::major( $minor, $currency );
		$amount  = number_format_i18n( $value, floor( $value ) === $value ? 0 : 2 );
		$symbols = array(
			'USD' => '$',
			'EUR' => '€',
			'GBP' => '£',
			'NGN' => '₦',
			'GHS' => 'GH₵',
			'KES' => 'KSh ',
			'ZAR' => 'R',
		);
		return isset( $symbols[ $currency ] ) ? $symbols[ $currency ] . $amount : $amount . ' ' . $currency;
	}

	/**
	 * Add how often a subscription charges: "$15 / month", "$40 every 3 months".
	 */
	public static function per( string $price, ?array $recurring ): string {
		if ( ! $recurring || '' === $price ) {
			return $price;
		}
		$count = (int) ( $recurring['count'] ?? 1 );
		switch ( $recurring['interval'] ?? '' ) {
			case 'day':
				/* translators: 1: price, 2: number of days */
				return 1 === $count ? sprintf( __( '%s / day', 'horseman' ), $price ) : sprintf( _n( '%1$s every %2$d day', '%1$s every %2$d days', $count, 'horseman' ), $price, $count );
			case 'week':
				/* translators: 1: price, 2: number of weeks */
				return 1 === $count ? sprintf( __( '%s / week', 'horseman' ), $price ) : sprintf( _n( '%1$s every %2$d week', '%1$s every %2$d weeks', $count, 'horseman' ), $price, $count );
			case 'year':
				/* translators: 1: price, 2: number of years */
				return 1 === $count ? sprintf( __( '%s / year', 'horseman' ), $price ) : sprintf( _n( '%1$s every %2$d year', '%1$s every %2$d years', $count, 'horseman' ), $price, $count );
			default:
				/* translators: 1: price, 2: number of months */
				return 1 === $count ? sprintf( __( '%s / month', 'horseman' ), $price ) : sprintf( _n( '%1$s every %2$d month', '%1$s every %2$d months', $count, 'horseman' ), $price, $count );
		}
	}

	/** The subscription interval shared by the product's variants, if any. */
	public static function recurring_of( array $data ): ?array {
		foreach ( $data['variants'] as $v ) {
			if ( ! empty( $v['recurring'] ) ) {
				return $v['recurring'];
			}
		}
		return null;
	}

	public static function price_label( array $data ): string {
		if ( null === $data['price_min'] ) {
			return '';
		}
		$min = self::per( self::money( $data['price_min'], $data['currency'] ), self::recurring_of( $data ) );
		if ( $data['price_min'] === $data['price_max'] ) {
			return $min;
		}
		/* translators: %s: lowest price, for example $80 */
		return sprintf( __( 'From %s', 'horseman' ), $min );
	}

	/**
	 * Stage colours from the main photo: a light wash and a deep ink of the
	 * same hue. Near-grey photos (black hair on white, for example) get the
	 * warm default instead of a dull grey.
	 *
	 * @return array{stage?:string,ink?:string,cutout?:bool}
	 */
	public static function tint( int $post_id ): array {
		$thumb = (int) get_post_thumbnail_id( $post_id );
		if ( ! $thumb ) {
			return array();
		}
		$cached = get_post_meta( $post_id, self::TINT_META, true );
		if ( is_array( $cached ) && ( $cached['from'] ?? 0 ) === $thumb && array_key_exists( 'cutout', $cached ) ) {
			return array_intersect_key( $cached, array_flip( array( 'stage', 'ink', 'cutout' ) ) );
		}
		$tint = self::sample( $thumb );
		update_post_meta( $post_id, self::TINT_META, $tint + array( 'from' => $thumb ) );
		return $tint;
	}

	private static function sample( int $attachment_id ): array {
		$file = get_attached_file( $attachment_id );
		if ( ! $file || ! is_readable( $file ) || ! function_exists( 'imagecreatefromstring' ) ) {
			return array();
		}
		$src = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! $src ) {
			return array();
		}
		$n     = 24;
		$small = imagecreatetruecolor( $n, $n );
		imagecopyresampled( $small, $src, 0, 0, 0, 0, $n, $n, imagesx( $src ), imagesy( $src ) );
		// A photo on a white studio background can melt into the stage.
		$cutout = true;
		foreach ( array( array( 0, 0 ), array( $n - 1, 0 ), array( 0, $n - 1 ), array( $n - 1, $n - 1 ) ) as $corner ) {
			$c = imagecolorat( $small, $corner[0], $corner[1] );
			if ( min( ( $c >> 16 ) & 255, ( $c >> 8 ) & 255, $c & 255 ) < 236 ) {
				$cutout = false;
			}
		}
		$r = 0;
		$g = 0;
		$b = 0;
		$w = 0;
		for ( $x = 0; $x < $n; $x++ ) {
			for ( $y = 0; $y < $n; $y++ ) {
				$c  = imagecolorat( $small, $x, $y );
				$cr = ( $c >> 16 ) & 255;
				$cg = ( $c >> 8 ) & 255;
				$cb = $c & 255;
				$hi = max( $cr, $cg, $cb );
				$lo = min( $cr, $cg, $cb );
				if ( $lo > 232 ) {
					continue; // White studio background.
				}
				$weight = 1 + ( $hi - $lo ); // Favour coloured pixels.
				$r     += $cr * $weight;
				$g     += $cg * $weight;
				$b     += $cb * $weight;
				$w     += $weight;
			}
		}
		if ( ! $w ) {
			return array( 'cutout' => $cutout );
		}
		list( $h, $s ) = self::hsl( $r / $w, $g / $w, $b / $w );
		if ( $s < 0.14 ) {
			return array( 'cutout' => $cutout );
		}
		$s = min( $s, 0.55 );
		return array(
			'stage'  => sprintf( 'hsl(%d %d%% 93%%)', $h, round( $s * 70 ) ),
			'ink'    => sprintf( 'hsl(%d %d%% 20%%)', $h, round( $s * 100 ) ),
			'cutout' => $cutout,
		);
	}

	private static function hsl( float $r, float $g, float $b ): array {
		$r  /= 255;
		$g  /= 255;
		$b  /= 255;
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		$d   = $max - $min;
		if ( 0.0 === $d ) {
			return array( 0, 0.0 );
		}
		$s = $d / ( 1 - abs( 2 * $l - 1 ) );
		if ( $max === $r ) {
			$h = 60 * fmod( ( $g - $b ) / $d, 6 );
		} elseif ( $max === $g ) {
			$h = 60 * ( ( $b - $r ) / $d + 2 );
		} else {
			$h = 60 * ( ( $r - $g ) / $d + 4 );
		}
		return array( (int) round( $h < 0 ? $h + 360 : $h ), $s );
	}
}
