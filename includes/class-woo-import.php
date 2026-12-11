<?php
/**
 * Import from WooCommerce: reads this site's WooCommerce products and sends
 * them to the Horseman store, after showing what will happen. WooCommerce and
 * its products are never changed.
 *
 * @package Horseman
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Woo_Import {

	/**
	 * Things noticed while reading products, for the seller to see.
	 *
	 * @var array<int,array{name:string,reason:string}>
	 */
	private static $notes = array();

	const PAGE  = 'horseman-woo-import';
	const MAP    = 'horseman_woo_map';
	const REPORT = 'horseman_woo_last_import';
	const BATCH = 100;
	const LIMIT = 1000;

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_horseman_woo_import', array( __CLASS__, 'handle' ) );
	}

	public static function available(): bool {
		return function_exists( 'wc_get_products' );
	}

	public static function menu(): void {
		if ( ! self::available() ) {
			return;
		}
		add_submenu_page(
			Settings::PAGE,
			__( 'Import from WooCommerce', 'horseman' ),
			__( 'Import from WooCommerce', 'horseman' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * One product in the shape the Horseman import expects.
	 *
	 * @param \WC_Product $p A simple or variable product.
	 * @return array<string,mixed>
	 */
	public static function item( $p ): array {
		$images = array();
		foreach ( array_merge( array( (int) $p->get_image_id() ), array_map( 'intval', (array) $p->get_gallery_image_ids() ) ) as $id ) {
			$url = $id ? wp_get_attachment_url( $id ) : '';
			if ( $url ) {
				$images[] = $url;
			}
		}
		$terms = get_the_terms( $p->get_id(), 'product_cat' );
		$cat   = '';
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( 'uncategorized' !== $term->slug ) {
					$cat = $term->name;
					break;
				}
			}
		}
		$item = array(
			'source_id'   => (string) $p->get_id(),
			'name'        => $p->get_name(),
			'slug'        => $p->get_slug(),
			'summary'     => wp_strip_all_tags( $p->get_short_description() ),
			'description' => trim( wp_strip_all_tags( str_replace( array( '</p>', '</li>', '<br>', '<br />' ), "\n", $p->get_description() ) ) ),
			'collection'  => $cat,
			'active'      => 'publish' === $p->get_status(),
			'currency'    => get_woocommerce_currency(),
			'images'      => $images,
			'options'     => array(),
			'variants'    => array(),
		);
		// Virtual and downloadable products do not ship. Weights go in the
		// store's WooCommerce unit; Horseman turns them into grams.
		$item['shipping_required'] = ! $p->is_virtual() && ! $p->is_downloadable();
		$item['weight_unit']       = (string) get_option( 'woocommerce_weight_unit', 'kg' );
		if ( ! $p->is_type( array( 'variable', 'variable-subscription' ) ) ) {
			$item['variants'][] = self::variant( $p, array() );
			return $item;
		}
		$item['shipping_required'] = false; // a variable product ships when any variation does

		// Attributes used for variations: display name and the values on offer.
		$labels = array();
		$offers = array();
		foreach ( $p->get_attributes() as $key => $attr ) {
			if ( ! $attr instanceof \WC_Product_Attribute || ! $attr->get_variation() ) {
				continue;
			}
			$values = array();
			if ( $attr->is_taxonomy() ) {
				foreach ( (array) $attr->get_terms() as $term ) {
					$values[ $term->slug ] = $term->name;
				}
				$labels[ $key ] = wc_attribute_label( $attr->get_name(), $p );
			} else {
				foreach ( (array) $attr->get_options() as $value ) {
					$values[ (string) $value ] = (string) $value;
				}
				$labels[ $key ] = $attr->get_name();
			}
			$offers[ $key ] = $values;
		}
		$used = array();
		foreach ( $p->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child || 'publish' !== $child->get_status() ) {
				continue;
			}
			// A variation set to "Any size" stands for every size.
			$combos = array( array() );
			foreach ( $offers as $key => $values ) {
				$picked = (string) ( $child->get_attributes()[ $key ] ?? '' );
				if ( '' !== $picked && ! isset( $values[ $picked ] ) ) {
					// WooCommerce matches a variation's value loosely: "Kinky Curly" on
					// the variation is "Kinky curly" on the product. Do the same, and
					// keep a value the product no longer lists instead of losing it.
					$found = '';
					foreach ( $values as $slug => $name ) {
						if ( sanitize_title( (string) $slug ) === sanitize_title( $picked ) || sanitize_title( $name ) === sanitize_title( $picked ) ) {
							$found = (string) $slug;
							break;
						}
					}
					if ( '' === $found ) {
						$offers[ $key ][ $picked ] = $picked;
						$values[ $picked ]         = $picked;
						$found                     = $picked;
						self::note( $p->get_name(), sprintf( /* translators: 1: option value, 2: option name */ __( 'a variation uses "%1$s", which is not in the list of %2$s choices on the product. We added it so nothing is lost. In WooCommerce, add it to the attributes of the product to keep things tidy.', 'horseman' ), $picked, $labels[ $key ] ) );
					} elseif ( (string) $values[ $found ] !== $picked && sanitize_title( (string) $values[ $found ] ) === sanitize_title( $picked ) ) {
						self::note( $p->get_name(), sprintf( /* translators: 1: value on the variation, 2: value on the product */ __( 'a variation spells a choice "%1$s" and the product spells it "%2$s". We used the spelling on the product.', 'horseman' ), $picked, (string) $values[ $found ] ) );
					}
					$picked = $found;
				}
				$names  = '' === $picked ? array_values( $values ) : array( $values[ $picked ] );
				if ( '' === $picked && count( $values ) > 1 ) {
					self::note( $p->get_name(), sprintf( /* translators: %s: option name */ __( 'a variation is set to "Any %s". Horseman needs one variation for each choice, so we made one for each, all at the same price.', 'horseman' ), $labels[ $key ] ) );
				}
				$next   = array();
				foreach ( $combos as $combo ) {
					foreach ( $names as $name ) {
						$next[] = $combo + array( $labels[ $key ] => $name );
					}
				}
				$combos = array_slice( $next, 0, 2000 );
			}
			if ( ! $child->is_virtual() && ! $child->is_downloadable() ) {
				$item['shipping_required'] = true;
			}
			foreach ( $combos as $combo ) {
				$item['variants'][] = self::variant( $child, $combo );
				foreach ( $combo as $label => $name ) {
					$used[ $label ][ $name ] = true;
				}
			}
		}
		foreach ( $offers as $key => $values ) {
			$kept = array_values( array_filter( array_values( $values ), static fn( $name ) => isset( $used[ $labels[ $key ] ][ $name ] ) ) );
			if ( $kept ) {
				$item['options'][] = array(
					'name'   => $labels[ $key ],
					'values' => $kept,
				);
			}
		}
		return $item;
	}

	/**
	 * @param \WC_Product          $p       A simple product or one variation.
	 * @param array<string,string> $options Option name to value.
	 * @return array<string,mixed>
	 */
	private static function variant( $p, array $options ): array {
		$image = $p->is_type( 'variation' ) && $p->get_image_id( 'edit' ) ? (string) wp_get_attachment_url( (int) $p->get_image_id( 'edit' ) ) : '';
		$out   = array(
			'options'    => (object) $options,
			'sku'        => (string) $p->get_sku(),
			'price'      => (string) $p->get_price(),
			'compare_at' => $p->is_on_sale() ? (string) $p->get_regular_price() : '',
			'stock'      => $p->managing_stock() && null !== $p->get_stock_quantity() ? (int) $p->get_stock_quantity() : null,
			'in_stock'   => (bool) $p->is_in_stock(),
			'image'      => $image,
			// A variation without its own weight has its product's.
			'weight'     => (string) $p->get_weight(),
		);
		// WooCommerce Subscriptions products carry their billing period as meta.
		$period = (string) $p->get_meta( '_subscription_period' );
		if ( in_array( $period, array( 'day', 'week', 'month', 'year' ), true ) ) {
			$out['recurring'] = array(
				'interval'       => $period,
				'interval_count' => max( 1, (int) $p->get_meta( '_subscription_period_interval' ) ),
			);
		}
		return $out;
	}

	private static function note( string $name, string $reason ): void {
		self::$notes[] = array(
			'name'   => $name,
			'reason' => $reason,
		);
	}

	/**
	 * Turn a failed request into words a shop owner can act on.
	 *
	 * @param \WP_Error|array<string,mixed> $response What wp_remote_post returned.
	 */
	private static function explain( $response ): string {
		if ( is_wp_error( $response ) ) {
			$msg = $response->get_error_message();
			if ( false !== stripos( $msg, 'timed out' ) || false !== stripos( $msg, 'timeout' ) ) {
				return __( 'Horseman took too long to answer, so nothing was imported. This is usually a slow moment on the network. Wait a minute and press the button again; products already imported are updated, never duplicated.', 'horseman' );
			}
			/* translators: %s: technical error message */
			return sprintf( __( 'This site could not reach Horseman, so nothing was imported. Your host may be blocking outgoing connections. The technical message is: %s', 'horseman' ), $msg );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$said = is_array( $body ) && isset( $body['error']['message'] ) ? (string) $body['error']['message'] : '';
		if ( 401 === $code || 403 === $code ) {
			return __( 'Horseman did not accept the secret key saved on this site, so nothing was imported. Copy the secret key again from the Developers page of your Horseman dashboard, save it on the Horseman settings screen, and press Test connection.', 'horseman' );
		}
		if ( 404 === $code ) {
			return __( 'Horseman does not know this store ID, so nothing was imported. Check the Store ID on the Horseman settings screen against the Developers page of your dashboard.', 'horseman' );
		}
		if ( 413 === $code ) {
			return __( 'This batch of products was too big to send. Please tell Horseman support with the Get help form; your products are safe and nothing was changed.', 'horseman' );
		}
		if ( $code >= 500 ) {
			return __( 'Horseman had a problem on its side, so the import stopped. Nothing is lost: wait a few minutes and run it again. If it keeps happening, use the Get help form on the Horseman settings screen.', 'horseman' );
		}
		/* translators: 1: HTTP status code, 2: message from Horseman */
		return sprintf( __( 'Horseman did not accept the import (status %1$d). %2$s', 'horseman' ), $code, $said );
	}

	/**
	 * Every WooCommerce product Horseman can take, and the ones it cannot.
	 *
	 * @param bool $drafts True to include drafts and private products too.
	 * @return array{items:array<int,array<string,mixed>>,left_out:array<int,array{name:string,reason:string}>,notes:array<int,array{name:string,reason:string}>}
	 */
	public static function collect( bool $drafts = false ): array {
		self::$notes = array();
		$items       = array();
		$left_out = array();
		$products = wc_get_products(
			array(
				'limit'   => self::LIMIT,
				'status'  => $drafts ? array( 'publish', 'draft', 'private' ) : array( 'publish' ),
				'orderby' => 'ID',
				'order'   => 'ASC',
			)
		);
		foreach ( $products as $p ) {
			if ( $p->is_type( array( 'simple', 'variable', 'subscription', 'variable-subscription' ) ) ) {
				$items[] = self::item( $p );
			} else {
				$left_out[] = array(
					'name'   => $p->get_name(),
					/* translators: %s: WooCommerce product type, such as grouped */
					'reason' => sprintf( __( '"%s" products are not imported', 'horseman' ), $p->get_type() ),
				);
			}
		}
		return array(
			'items'    => $items,
			'left_out' => $left_out,
			'notes'    => array_values( array_unique( self::$notes, SORT_REGULAR ) ),
		);
	}

	/**
	 * Send the products to Horseman in batches and add up the answers.
	 *
	 * @param array<int,array<string,mixed>> $items   Products from collect().
	 * @param bool                           $dry_run True to preview only.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function send( array $items, bool $dry_run ) {
		$c = Connection::get();
		if ( '' === $c['secret_key'] || '' === $c['store_id'] ) {
			return new \WP_Error( 'horseman_missing_keys', __( 'Add your store ID and secret key on the Horseman settings screen first.', 'horseman' ) );
		}
		$total = array(
			'created'  => 0,
			'updated'  => 0,
			'skipped'  => array(),
			'products' => array(),
			'warnings' => array(),
		);
		foreach ( array_chunk( $items, self::BATCH ) as $batch ) {
			$response = wp_remote_post(
				trailingslashit( $c['api_base'] ) . 'v1/stores/' . rawurlencode( $c['store_id'] ) . '/imports',
				array(
					'timeout' => 60,
					'headers' => array(
						'Authorization'    => 'Bearer ' . $c['secret_key'],
						'Content-Type'     => 'application/json',
						'Horseman-Version' => '2027-01-15',
						'User-Agent'       => 'Horseman-WordPress/' . HORSEMAN_VERSION,
					),
					'body'    => wp_json_encode(
						array(
							'source'   => 'woocommerce',
							'dry_run'  => $dry_run,
							'products' => $batch,
						)
					),
				)
			);
			$body = is_wp_error( $response ) ? null : json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $body ) ) {
				$msg = self::explain( $response );
				if ( $total['products'] ) {
					/* translators: %d: number of products */
					$msg .= ' ' . sprintf( __( '%d products had already gone through before it stopped; running it again picks up the rest.', 'horseman' ), count( $total['products'] ) );
				}
				return new \WP_Error( 'horseman_import_failed', $msg );
			}
			$total['created'] += (int) ( $body['created'] ?? 0 );
			$total['updated'] += (int) ( $body['updated'] ?? 0 );
			$total['skipped']  = array_merge( $total['skipped'], (array) ( $body['skipped'] ?? array() ) );
			$total['products'] = array_merge( $total['products'], (array) ( $body['products'] ?? array() ) );
			$total['warnings'] = array_merge( $total['warnings'], (array) ( $body['warnings'] ?? array() ) );
		}
		return $total;
	}

	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) || ! self::available() ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'horseman' ), 403 );
		}
		check_admin_referer( 'horseman_woo_import' );
		$run    = isset( $_POST['horseman_run'] );
		$drafts = isset( $_POST['horseman_drafts'] );
		$data   = self::collect( $drafts );
		$res    = self::send( $data['items'], ! $run );
		$note   = array(
			'run'      => $run,
			'drafts'   => $drafts,
			'left_out' => $data['left_out'],
			'notes'    => $data['notes'],
		);
		if ( is_wp_error( $res ) ) {
			$note['error'] = $res->get_error_message();
		} else {
			$note += $res;
			if ( $run ) {
				$map = get_option( self::MAP, array() );
				$map = is_array( $map ) ? $map : array();
				foreach ( $res['products'] as $row ) {
					if ( ! empty( $row['id'] ) && ! empty( $row['source_id'] ) ) {
						$map[ sanitize_text_field( (string) $row['id'] ) ] = (int) $row['source_id'];
					}
				}
				update_option( self::MAP, $map, false );
				// Products Horseman already sent back to this site get their photos now;
				// the rest get them when their update arrives.
				foreach ( array_keys( $map ) as $product_id ) {
					$post_id = Products::find_post( (string) $product_id );
					if ( $post_id ) {
						self::adopt_photos( $post_id, (string) $product_id );
					}
				}
			}
		}
		// Keep a short report of the last try, for the seller and, if they
		// grant access, for Horseman support.
		update_option(
			self::REPORT,
			array(
				'at'       => gmdate( 'c' ),
				'kind'     => $run ? 'import' : 'check',
				'error'    => (string) ( $note['error'] ?? '' ),
				'created'  => (int) ( $note['created'] ?? 0 ),
				'updated'  => (int) ( $note['updated'] ?? 0 ),
				'left_out' => array_merge( $data['left_out'], (array) ( $note['skipped'] ?? array() ) ),
				'warnings' => array_merge( $data['notes'], (array) ( $note['warnings'] ?? array() ) ),
			),
			false
		);
		set_transient( 'horseman_woo_import_' . get_current_user_id(), $note, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Give an imported Horseman product the photos its WooCommerce product
	 * already has in the media library. Photos the product already has are kept.
	 */
	public static function adopt_photos( int $post_id, string $product_id ): void {
		$map = get_option( self::MAP, array() );
		if ( ! self::available() || ! is_array( $map ) || empty( $map[ $product_id ] ) ) {
			return;
		}
		$woo = wc_get_product( (int) $map[ $product_id ] );
		if ( ! $woo ) {
			return;
		}
		if ( ! get_post_thumbnail_id( $post_id ) && $woo->get_image_id() ) {
			set_post_thumbnail( $post_id, (int) $woo->get_image_id() );
		}
		$snap = get_post_meta( $post_id, Product_View::SNAPSHOT_META, true );
		if ( ! is_array( $snap ) ) {
			return;
		}
		$changed = false;
		if ( empty( $snap['gallery'] ) && $woo->get_gallery_image_ids() ) {
			$snap['gallery'] = array_map( 'intval', (array) $woo->get_gallery_image_ids() );
			$changed         = true;
		}
		if ( $woo->is_type( array( 'variable', 'variable-subscription' ) ) ) {
			$by_options = array();
			foreach ( self::item( $woo )['variants'] as $n => $variant ) {
				$options = (array) $variant['options'];
				ksort( $options );
				$by_options[ wp_json_encode( $options ) ] = $variant['image'];
			}
			foreach ( (array) ( $snap['variants'] ?? array() ) as $i => $v ) {
				$options = (array) ( $v['options'] ?? array() );
				ksort( $options );
				$url = $by_options[ wp_json_encode( $options ) ] ?? '';
				$id  = $url ? attachment_url_to_postid( $url ) : 0;
				if ( $id && empty( $v['image'] ) ) {
					$snap['variants'][ $i ]['image'] = $id;
					$changed                         = true;
				}
			}
		}
		if ( $changed ) {
			update_post_meta( $post_id, Product_View::SNAPSHOT_META, $snap );
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$note = get_transient( 'horseman_woo_import_' . get_current_user_id() );
		$note = is_array( $note ) ? $note : array();
		if ( $note ) {
			delete_transient( 'horseman_woo_import_' . get_current_user_id() );
		}
		$counts   = wp_count_posts( 'product' );
		$count    = (int) ( $counts->publish ?? 0 );
		$hidden   = (int) ( $counts->draft ?? 0 ) + (int) ( $counts->private ?? 0 );
		$left_out = array_merge(
			(array) ( $note['left_out'] ?? array() ),
			array_map(
				static fn( $s ) => array(
					'name'   => (string) ( $s['name'] ?? '' ),
					'reason' => (string) ( $s['reason'] ?? '' ),
				),
				(array) ( $note['skipped'] ?? array() )
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import from WooCommerce', 'horseman' ); ?></h1>
			<p><?php esc_html_e( 'Copy your WooCommerce products into your Horseman store. WooCommerce and its products are not changed, so your shop keeps selling while you set up.', 'horseman' ); ?></p>

			<?php if ( ! empty( $note['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $note['error'] ); ?></p>
				<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Settings::PAGE ) . '#horseman-help' ); ?>"><?php esc_html_e( 'Ask Horseman support for help', 'horseman' ); ?></a></p></div>
			<?php elseif ( $note && ! empty( $note['run'] ) ) : ?>
				<div class="notice notice-success inline"><p>
					<?php echo esc_html( sprintf( /* translators: 1: products added, 2: products updated */ __( 'Done. %1$d added and %2$d updated in Horseman. They appear under Horseman products on this site within a minute.', 'horseman' ), (int) $note['created'], (int) $note['updated'] ) ); ?>
				</p></div>
			<?php elseif ( $note ) : ?>
				<h2><?php esc_html_e( 'Check before you import', 'horseman' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: 1: new products, 2: products to update */ __( '%1$d new products and %2$d to update. Nothing has been saved yet.', 'horseman' ), (int) $note['created'], (int) $note['updated'] ) ); ?></p>
				<table class="widefat striped" style="max-width:48rem">
					<thead><tr><th scope="col"><?php esc_html_e( 'Product', 'horseman' ); ?></th><th scope="col"><?php esc_html_e( 'Variations', 'horseman' ); ?></th><th scope="col"><?php esc_html_e( 'What happens', 'horseman' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( (array) $note['products'] as $row ) : ?>
						<tr><th scope="row"><?php echo esc_html( (string) ( $row['name'] ?? '' ) ); ?></th><td><?php echo (int) ( $row['variants'] ?? 0 ); ?></td><td><?php echo 'updated' === ( $row['action'] ?? '' ) ? esc_html__( 'Updated', 'horseman' ) : esc_html__( 'Added', 'horseman' ); ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-block:1rem">
					<input type="hidden" name="action" value="horseman_woo_import">
					<input type="hidden" name="horseman_run" value="1">
					<?php if ( ! empty( $note['drafts'] ) ) : ?>
						<input type="hidden" name="horseman_drafts" value="1">
					<?php endif; ?>
					<?php wp_nonce_field( 'horseman_woo_import' ); ?>
					<?php submit_button( sprintf( /* translators: %d: number of products */ __( 'Import %d products', 'horseman' ), count( (array) $note['products'] ) ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>

			<?php
			$look = array_merge( (array) ( $note['notes'] ?? array() ), (array) ( $note['warnings'] ?? array() ) );
			if ( $look ) :
				?>
				<h2><?php esc_html_e( 'Worth a look', 'horseman' ); ?></h2>
				<p><?php esc_html_e( 'These products come over, with something you may want to fix.', 'horseman' ); ?></p>
				<ul class="ul-disc">
					<?php foreach ( $look as $row ) : ?>
						<li><strong><?php echo esc_html( (string) ( $row['name'] ?? '' ) ); ?></strong>: <?php echo esc_html( (string) ( $row['reason'] ?? '' ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $left_out ) : ?>
				<h2><?php esc_html_e( 'Left out, and why', 'horseman' ); ?></h2>
				<ul class="ul-disc">
					<?php foreach ( $left_out as $row ) : ?>
						<li><strong><?php echo esc_html( $row['name'] ); ?></strong>: <?php echo esc_html( $row['reason'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! $note || ! empty( $note['run'] ) || ! empty( $note['error'] ) ) : ?>
				<h2><?php esc_html_e( 'What comes over', 'horseman' ); ?></h2>
				<p><?php esc_html_e( 'Simple and variable products, variations, regular and sale prices, SKUs, stock, the first category (as a collection), descriptions and photos. Published products only, unless you tick the box below. Photos stay in this site\'s media library. Running it again updates the same products and never makes duplicates.', 'horseman' ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: 1: published products, 2: drafts and private products */ __( 'This site has %1$d published WooCommerce products and %2$d drafts or private ones. Up to 1,000 are read at a time.', 'horseman' ), $count, $hidden ) ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="horseman_woo_import">
					<?php wp_nonce_field( 'horseman_woo_import' ); ?>
					<p><label><input type="checkbox" name="horseman_drafts" value="1"> <?php esc_html_e( 'Also bring over drafts and private products. They stay hidden in Horseman.', 'horseman' ); ?></label></p>
					<?php submit_button( __( 'Check my products', 'horseman' ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
