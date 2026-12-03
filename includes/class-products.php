<?php
/**
 * Thin product posts. Each Horseman product gets one WordPress post holding
 * only its title, slug and summary, so themes, sitemaps and SEO plugins see
 * it. Price, stock and variants always come live from Horseman. Posts are
 * written only by the signed sync endpoint (class-sync.php).
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Products {

	const POST_TYPE = 'horseman_product';
	const ID_META   = '_horseman_product_id';

	/**
	 * Display-only snapshot for the wp-admin list: price_min, price_max and
	 * currency (amounts in minor units) plus variant_count. Written by sync.
	 * Checkout never reads it; prices at checkout always come from Horseman.
	 */
	const LISTING_META = '_horseman_listing';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_block' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'admin_head-edit.php', array( __CLASS__, 'column_styles' ) );
	}

	public static function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$out['horseman_image'] = '<span class="screen-reader-text">' . esc_html__( 'Photo', 'horseman' ) . '</span>';
			}
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['horseman_price']    = esc_html__( 'Price', 'horseman' );
				$out['horseman_variants'] = esc_html__( 'Variations', 'horseman' );
			}
		}
		return $out;
	}

	public static function column( string $column, int $post_id ): void {
		$listing = get_post_meta( $post_id, self::LISTING_META, true );
		$listing = is_array( $listing ) ? $listing : array();
		switch ( $column ) {
			case 'horseman_image':
				echo get_the_post_thumbnail( $post_id, array( 48, 48 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'horseman_price':
				echo esc_html( self::price_range( $listing ) );
				break;
			case 'horseman_variants':
				$count = (int) ( $listing['variant_count'] ?? 0 );
				echo $count ? esc_html( number_format_i18n( $count ) ) : '&mdash;';
				break;
		}
	}

	public static function price_range( array $listing ): string {
		if ( ! isset( $listing['price_min'] ) || '' === $listing['price_min'] ) {
			return '—';
		}
		$currency = strtoupper( (string) ( $listing['currency'] ?? 'USD' ) );
		$fmt      = static function ( $minor ) use ( $currency ): string {
			$amount = number_format_i18n( ( (int) $minor ) / 100, 2 );
			return 'USD' === $currency ? '$' . $amount : $amount . ' ' . $currency;
		};
		$min = (int) $listing['price_min'];
		$max = (int) ( $listing['price_max'] ?? $min );
		return $min === $max ? $fmt( $min ) : $fmt( $min ) . ' – ' . $fmt( $max );
	}

	public static function column_styles(): void {
		if ( self::POST_TYPE !== get_current_screen()->post_type ) {
			return;
		}
		echo '<style>.column-horseman_image{width:56px}.column-horseman_image img{width:48px;height:48px;object-fit:cover;border-radius:4px}.column-horseman_price{width:14em}.column-horseman_variants{width:8em}</style>';
	}

	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Products', 'horseman' ),
					'singular_name' => __( 'Product', 'horseman' ),
				),
				'public'       => true,
				'has_archive'  => 'shop',
				'rewrite'      => array( 'slug' => 'product' ),
				'show_in_rest' => true,
				'show_in_menu' => Settings::PAGE,
				'supports'     => array( 'title', 'excerpt', 'thumbnail' ),
				// Products are managed in Horseman; WordPress only mirrors them.
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
		register_post_meta(
			self::POST_TYPE,
			self::ID_META,
			array(
				'type'         => 'string',
				'single'       => true,
				'show_in_rest' => false,
			)
		);
	}

	/**
	 * On a single product page, show the live product block under the summary
	 * unless the theme or editor already placed one.
	 */
	public static function append_block( string $content ): string {
		if ( ! is_singular( self::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( has_block( 'horseman/product' ) ) {
			return $content;
		}
		$product_id = (string) get_post_meta( get_the_ID(), self::ID_META, true );
		if ( '' === $product_id ) {
			return $content;
		}
		return $content . do_blocks( '<!-- wp:horseman/product ' . wp_json_encode( array( 'productId' => $product_id ) ) . ' /-->' );
	}

	public static function find_post( string $product_id ): int {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::ID_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $product_id,   // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}
}
