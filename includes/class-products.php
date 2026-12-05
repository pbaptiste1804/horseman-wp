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
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'summary' ) );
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
				$tint  = Product_View::tint( $post_id );
				$style = ! empty( $tint['stage'] ) ? sprintf( '--horseman-stage:%s;--horseman-ink:%s', $tint['stage'], $tint['ink'] ) : '';
				printf(
					'<a class="hm-card-stage" data-photo="%s" href="%s" style="%s" tabindex="-1" aria-hidden="true"><span class="hm-card-word">%s</span>%s</a>',
					empty( $tint['cutout'] ) ? 'print' : 'cutout',
					esc_url( get_permalink( $post_id ) ),
					esc_attr( $style ),
					esc_html( get_the_title( $post_id ) ),
					get_the_post_thumbnail( $post_id, 'medium', array( 'alt' => '' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				);
				break;
			case 'horseman_price':
				echo esc_html( self::price_range( $listing ) );
				break;
			case 'horseman_variants':
				$count = (int) ( $listing['variant_count'] ?? 0 );
				$snap  = get_post_meta( $post_id, Product_View::SNAPSHOT_META, true );
				$chips = array();
				foreach ( (array) ( is_array( $snap ) ? ( $snap['options'] ?? array() ) : array() ) as $o ) {
					$n = count( (array) ( $o['values'] ?? array() ) );
					if ( $n ) {
						/* translators: 1: number of choices, 2: option name, for example 10 Length */
						$chips[] = sprintf( __( '%1$s %2$s', 'horseman' ), number_format_i18n( $n ), $o['name'] );
					}
				}
				if ( $count ) {
					/* translators: %s: number of variations */
					$chips[] = sprintf( _n( '%s variation', '%s variations', $count, 'horseman' ), number_format_i18n( $count ) );
				}
				if ( ! $chips ) {
					$chips[] = __( 'Single item', 'horseman' );
				}
				echo '<ul class="hm-chips">';
				foreach ( $chips as $chip ) {
					echo '<li>' . esc_html( $chip ) . '</li>';
				}
				echo '</ul>';
				break;
		}
	}

	public static function price_range( array $listing ): string {
		if ( ! isset( $listing['price_min'] ) || '' === $listing['price_min'] ) {
			return '—';
		}
		$currency = strtoupper( (string) ( $listing['currency'] ?? 'USD' ) );
		$fmt      = static function ( $minor ) use ( $currency ): string {
			$value  = Product_View::major( (int) $minor, $currency );
			$amount = number_format_i18n( $value, floor( $value ) === $value && in_array( $currency, Product_View::ZERO_DECIMAL, true ) ? 0 : 2 );
			return 'USD' === $currency ? '$' . $amount : $amount . ' ' . $currency;
		};
		$min = (int) $listing['price_min'];
		$max = (int) ( $listing['price_max'] ?? $min );
		return $min === $max ? $fmt( $min ) : $fmt( $min ) . ' – ' . $fmt( $max );
	}

	private static function is_list_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'edit' === $screen->base && self::POST_TYPE === $screen->post_type;
	}

	public static function admin_assets(): void {
		if ( self::is_list_screen() ) {
			wp_enqueue_style( 'horseman-admin-products', HORSEMAN_URL . 'assets/css/admin-products.css', array(), Blocks::ver( 'assets/css/admin-products.css' ) );
		}
	}

	/** One line above the grid: how big the catalog is and where it is managed. */
	public static function summary(): void {
		if ( ! self::is_list_screen() ) {
			return;
		}
		$ids      = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$variants = 0;
		$low      = null;
		$high     = null;
		foreach ( $ids as $id ) {
			$l         = get_post_meta( $id, self::LISTING_META, true );
			$l         = is_array( $l ) ? $l : array();
			$variants += (int) ( $l['variant_count'] ?? 0 );
			if ( isset( $l['price_min'] ) && '' !== $l['price_min'] ) {
				$low  = null === $low ? (int) $l['price_min'] : min( $low, (int) $l['price_min'] );
				$high = null === $high ? (int) $l['price_max'] : max( $high, (int) $l['price_max'] );
			}
		}
		?>
		<div class="hm-summary-strip">
			<dl>
				<div><dt><?php esc_html_e( 'Products', 'horseman' ); ?></dt><dd><?php echo esc_html( number_format_i18n( count( $ids ) ) ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Variations', 'horseman' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $variants ) ); ?></dd></div>
				<?php if ( null !== $low ) : ?>
					<div><dt><?php esc_html_e( 'Prices', 'horseman' ); ?></dt><dd><?php echo esc_html( self::price_range( array( 'price_min' => $low, 'price_max' => $high ) ) ); ?></dd></div>
				<?php endif; ?>
			</dl>
			<p><?php esc_html_e( 'Products, prices and stock are managed in Horseman and kept in sync here.', 'horseman' ); ?></p>
		</div>
		<?php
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
