<?php
/**
 * Shop block: every Horseman product as a card on its own tinted stage,
 * with collection filters. Works without JavaScript (filters then stay
 * hidden and every card shows); <horseman-shop> adds the filtering.
 *
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
\Horseman\Blocks::enqueue();
wp_enqueue_style( 'horseman-shop' );

$horseman_per_page = max( 1, min( 96, (int) ( $attributes['perPage'] ?? 48 ) ) );
$horseman_paged    = max( 1, (int) get_query_var( 'paged' ) );
$horseman_query    = new WP_Query(
	array(
		'post_type'      => \Horseman\Products::POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => $horseman_per_page,
		'paged'          => $horseman_paged,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		),
		'no_found_rows'  => false,
	)
);
$horseman_heading = trim( (string) ( $attributes['heading'] ?? '' ) );
if ( '' === $horseman_heading ) {
	$horseman_heading = __( 'Shop', 'horseman' );
}

$horseman_cards       = array();
$horseman_collections = array();
foreach ( $horseman_query->posts as $horseman_post ) {
	$horseman_card                      = \Horseman\Product_View::card( (int) $horseman_post->ID );
	$horseman_card['id']                = (int) $horseman_post->ID;
	$horseman_card['key']               = sanitize_title( $horseman_card['collection'] );
	$horseman_cards[]                   = $horseman_card;
	if ( '' !== $horseman_card['key'] ) {
		$horseman_collections[ $horseman_card['key'] ] = $horseman_card['collection'];
	}
}
$horseman_total = (int) $horseman_query->found_posts;
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'horseman-shop-wrap' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<horseman-shop>
<section class="hm-shop" aria-labelledby="hm-shop-title">
	<header class="hm-shop__head">
		<p class="hm-shop__eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		<h1 class="hm-shop__title" id="hm-shop-title"><?php echo esc_html( $horseman_heading ); ?></h1>
		<p class="hm-shop__count" data-count
			data-one="<?php esc_attr_e( '1 product', 'horseman' ); ?>"
			data-many="<?php /* translators: %s: number of products */ esc_attr_e( '%s products', 'horseman' ); ?>">
			<?php
			/* translators: %s: number of products */
			echo esc_html( sprintf( _n( '%s product', '%s products', $horseman_total, 'horseman' ), number_format_i18n( $horseman_total ) ) );
			?>
		</p>
		<?php echo \Horseman\Blocks::currency_picker( 'hm-currency--shop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in currency_picker(). ?>
	</header>

	<?php if ( count( $horseman_collections ) > 1 ) : ?>
		<div class="hm-filters" role="group" aria-label="<?php esc_attr_e( 'Filter by collection', 'horseman' ); ?>" data-filters hidden>
			<button type="button" aria-pressed="true" data-filter=""><?php esc_html_e( 'All', 'horseman' ); ?></button>
			<?php foreach ( $horseman_collections as $horseman_key => $horseman_label ) : ?>
				<button type="button" aria-pressed="false" data-filter="<?php echo esc_attr( $horseman_key ); ?>"><?php echo esc_html( $horseman_label ); ?></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! $horseman_cards ) : ?>
		<p class="hm-shop__empty"><?php esc_html_e( 'No products yet.', 'horseman' ); ?></p>
	<?php else : ?>
		<ul class="hm-grid" role="list">
			<?php foreach ( $horseman_cards as $horseman_i => $horseman_c ) : ?>
				<?php
				$horseman_style = sprintf( 'view-transition-name:hm-stage-%d;', $horseman_c['id'] );
				if ( ! empty( $horseman_c['tint']['stage'] ) ) {
					$horseman_style .= sprintf( '--horseman-stage:%s;--horseman-ink:%s;', $horseman_c['tint']['stage'], $horseman_c['tint']['ink'] );
				}
				?>
				<li class="hm-card<?php echo 0 === $horseman_i ? ' hm-card--feature' : ''; ?>" data-collection="<?php echo esc_attr( $horseman_c['key'] ); ?>">
					<a class="hm-card__link" href="<?php echo esc_url( $horseman_c['url'] ); ?>">
						<div class="hm-card__stage" data-photo="<?php echo empty( $horseman_c['tint']['cutout'] ) ? 'print' : 'cutout'; ?>" style="<?php echo esc_attr( $horseman_style ); ?>">
							<span class="hm-card__word" aria-hidden="true" style="--hm-len:<?php echo (int) max( 4, mb_strlen( $horseman_c['name'] ) ); ?>"><?php echo esc_html( $horseman_c['name'] ); ?></span>
							<?php
							if ( $horseman_c['thumb'] ) {
								echo wp_get_attachment_image(
									$horseman_c['thumb'],
									'large',
									false,
									array(
										'class'    => 'hm-card__photo',
										'alt'      => '',
										'sizes'    => 0 === $horseman_i ? '(min-width: 960px) 50vw, 100vw' : '(min-width: 960px) 25vw, (min-width: 600px) 50vw, 100vw',
										'loading'  => $horseman_i < 4 ? 'eager' : 'lazy',
										'decoding' => 'async',
									)
								);
							}
							if ( $horseman_c['alt_photo'] && $horseman_c['alt_photo'] !== $horseman_c['thumb'] ) {
								echo wp_get_attachment_image(
									$horseman_c['alt_photo'],
									'large',
									false,
									array(
										'class'    => 'hm-card__photo hm-card__photo--alt',
										'alt'      => '',
										'sizes'    => '(min-width: 960px) 25vw, 100vw',
										'loading'  => 'lazy',
										'decoding' => 'async',
									)
								);
							}
							?>
						</div>
						<div class="hm-card__meta">
							<?php if ( '' !== $horseman_c['collection'] ) : ?>
								<p class="hm-card__collection"><?php echo esc_html( $horseman_c['collection'] ); ?></p>
							<?php endif; ?>
							<h2 class="hm-card__name"><?php echo esc_html( $horseman_c['name'] ); ?></h2>
							<?php if ( '' !== $horseman_c['price'] ) : ?>
								<p class="hm-card__price" data-hm-prices="<?php echo esc_attr( wp_json_encode( $horseman_c['prices'] ) ); ?>" data-hm-from="<?php esc_attr_e( 'From %s', 'horseman' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?>" data-hm-every="<?php echo esc_attr( $horseman_c['every'] ); ?>"><?php echo esc_html( $horseman_c['price'] ); ?></p>
							<?php endif; ?>
							<?php if ( $horseman_c['options'] ) : ?>
								<p class="hm-card__options"><?php echo esc_html( implode( ' · ', $horseman_c['options'] ) ); ?></p>
							<?php endif; ?>
						</div>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php
	if ( $horseman_query->max_num_pages > 1 ) {
		echo '<nav class="hm-pages" aria-label="' . esc_attr__( 'Shop pages', 'horseman' ) . '">';
		echo wp_kses_post(
			paginate_links(
				array(
					'total'     => $horseman_query->max_num_pages,
					'current'   => $horseman_paged,
					'prev_text' => __( 'Previous', 'horseman' ),
					'next_text' => __( 'Next', 'horseman' ),
				)
			)
		);
		echo '</nav>';
	}
	?>
	<p class="hm-visually-hidden" role="status" aria-live="polite" data-filter-status></p>
</section>
</horseman-shop>
</div>
<?php
wp_reset_postdata();
