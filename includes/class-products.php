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

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_filter( 'the_content', array( __CLASS__, 'append_block' ) );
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
