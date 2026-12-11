<?php
/**
 * Product block.
 *
 * layout "page": the whole product page, rendered here so it is complete
 * without JavaScript; the <horseman-product> element then adds live prices,
 * option switching and the cart. layout "full" or "compact": the element
 * draws a buy box from live data only.
 *
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
\Horseman\Blocks::enqueue();

$horseman_post_id    = (int) get_the_ID();
$horseman_product_id = sanitize_text_field( (string) ( $attributes['productId'] ?? '' ) );
if ( '' === $horseman_product_id && $horseman_post_id ) {
	$horseman_product_id = (string) get_post_meta( $horseman_post_id, \Horseman\Products::ID_META, true );
}
$horseman_layout = in_array( $attributes['layout'] ?? 'full', array( 'page', 'full', 'compact' ), true ) ? $attributes['layout'] : 'full';
$horseman_data   = 'page' === $horseman_layout ? \Horseman\Product_View::data( $horseman_post_id ) : null;

if ( ! $horseman_data ) :
	?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<horseman-product product="<?php echo esc_attr( $horseman_product_id ); ?>" layout="<?php echo esc_attr( 'page' === $horseman_layout ? 'full' : $horseman_layout ); ?>" <?php echo \Horseman\Blocks::element_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<p class="horseman-fallback"><?php esc_html_e( 'Loading product…', 'horseman' ); ?></p>
	</horseman-product>
</div>
	<?php
	return;
endif;

wp_enqueue_style( 'horseman-product-page' );

$horseman_d      = $horseman_data;
$horseman_images = $horseman_d['images'];
$horseman_style  = '';
if ( ! empty( $horseman_d['tint']['stage'] ) ) {
	$horseman_style = sprintf( '--horseman-stage:%s;--horseman-ink:%s;', $horseman_d['tint']['stage'], $horseman_d['tint']['ink'] );
}
$horseman_photo = empty( $horseman_d['tint']['cutout'] ) ? 'print' : 'cutout';
$horseman_price = \Horseman\Product_View::price_label( $horseman_d );
$horseman_desc  = trim( (string) get_post_field( 'post_content', $horseman_post_id ) );
$horseman_videos = (array) ( $horseman_d['videos'] ?? array() );
$horseman_shots  = count( $horseman_images );
$horseman_total  = $horseman_shots + count( $horseman_videos );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'horseman-page-wrap' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<horseman-product product="<?php echo esc_attr( $horseman_d['id'] ); ?>" layout="page" <?php echo \Horseman\Blocks::element_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<article class="hm-page" data-horseman-page data-photo="<?php echo esc_attr( $horseman_photo ); ?>" style="<?php echo esc_attr( $horseman_style ); ?>">

	<section class="hm-stage" style="<?php echo esc_attr( sprintf( 'view-transition-name:hm-stage-%d', $horseman_post_id ) ); ?>" aria-roledescription="<?php esc_attr_e( 'gallery', 'horseman' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Photos of %s', 'horseman' ), $horseman_d['name'] ) ); ?>">
		<p class="hm-stage__word" aria-hidden="true" style="--hm-len:<?php echo (int) max( 4, mb_strlen( $horseman_d['name'] ) ); ?>"><?php echo esc_html( $horseman_d['name'] ); ?></p>
		<div class="hm-stage__track" tabindex="0" role="group" aria-label="<?php esc_attr_e( 'Photos, scroll with the arrow keys', 'horseman' ); ?>">
			<?php foreach ( $horseman_images as $horseman_i => $horseman_img ) : ?>
				<figure class="hm-stage__slide" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'horseman' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: photo number, 2: number of photos */ __( '%1$d of %2$d', 'horseman' ), $horseman_i + 1, $horseman_total ) ); ?>" data-index="<?php echo (int) $horseman_i; ?>">
					<img src="<?php echo esc_url( $horseman_img['src'] ); ?>" srcset="<?php echo esc_attr( $horseman_img['srcset'] ); ?>" sizes="(min-width: 960px) 55vw, 100vw" alt="<?php echo esc_attr( $horseman_img['alt'] ); ?>" <?php echo 0 === $horseman_i ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
				</figure>
			<?php endforeach; ?>
			<?php foreach ( $horseman_videos as $horseman_i => $horseman_video ) : ?>
				<figure class="hm-stage__slide hm-stage__slide--video" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'horseman' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: number of slides */ __( 'Video, %1$d of %2$d', 'horseman' ), $horseman_shots + $horseman_i + 1, $horseman_total ) ); ?>" data-index="<?php echo (int) ( $horseman_shots + $horseman_i ); ?>">
					<button type="button" class="hm-video" data-horseman-video="<?php echo esc_url( $horseman_video['embed'] ); ?>" data-title="<?php echo esc_attr( sprintf( /* translators: %s: product name */ __( 'Video of %s', 'horseman' ), $horseman_d['name'] ) ); ?>">
						<?php if ( '' !== $horseman_video['poster'] ) : ?>
							<img src="<?php echo esc_url( $horseman_video['poster'] ); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
						<?php endif; ?>
						<span class="hm-video__play" aria-hidden="true"></span>
						<span class="hm-visually-hidden"><?php echo esc_html( sprintf( /* translators: %d: video number */ __( 'Play video %d', 'horseman' ), $horseman_i + 1 ) ); ?></span>
					</button>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php if ( $horseman_total > 1 ) : ?>
			<div class="hm-stage__thumbs" role="group" aria-label="<?php esc_attr_e( 'Choose a photo', 'horseman' ); ?>">
				<?php foreach ( $horseman_images as $horseman_i => $horseman_img ) : ?>
					<button type="button" class="hm-thumb" data-go="<?php echo (int) $horseman_i; ?>" <?php echo 0 === $horseman_i ? 'aria-current="true"' : ''; ?>>
						<img src="<?php echo esc_url( $horseman_img['thumb'] ); ?>" alt="" loading="lazy" decoding="async">
						<span class="hm-visually-hidden"><?php echo esc_html( sprintf( /* translators: %d: photo number */ __( 'Show photo %d', 'horseman' ), $horseman_i + 1 ) ); ?></span>
					</button>
				<?php endforeach; ?>
				<?php foreach ( $horseman_videos as $horseman_i => $horseman_video ) : ?>
					<button type="button" class="hm-thumb hm-thumb--video" data-go="<?php echo (int) ( $horseman_shots + $horseman_i ); ?>">
						<?php if ( '' !== $horseman_video['poster'] ) : ?>
							<img src="<?php echo esc_url( $horseman_video['poster'] ); ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
						<?php endif; ?>
						<span class="hm-visually-hidden"><?php echo esc_html( sprintf( /* translators: %d: video number */ __( 'Show video %d', 'horseman' ), $horseman_i + 1 ) ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<p class="hm-visually-hidden" role="status" aria-live="polite" data-stage-status></p>
		<?php endif; ?>
	</section>

	<section class="hm-buy" aria-labelledby="hm-title-<?php echo (int) $horseman_post_id; ?>">
		<div class="hm-buy__inner">
			<?php if ( '' !== $horseman_d['collection'] ) : ?>
				<p class="hm-eyebrow"><?php echo esc_html( $horseman_d['collection'] ); ?></p>
			<?php endif; ?>
			<h1 class="hm-title" id="hm-title-<?php echo (int) $horseman_post_id; ?>"><?php echo esc_html( $horseman_d['name'] ); ?></h1>
			<?php echo \Horseman\Blocks::currency_picker( 'hm-currency--page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in currency_picker(). ?>
			<p class="hm-price" data-price aria-live="polite">
				<span data-price-now><?php echo esc_html( $horseman_price ); ?></span>
				<s data-price-was hidden></s>
			</p>
			<?php if ( '' !== $horseman_d['summary'] ) : ?>
				<p class="hm-summary"><?php echo esc_html( $horseman_d['summary'] ); ?></p>
			<?php endif; ?>

			<form class="hm-form" data-buy
				data-label-add="<?php esc_attr_e( 'Add to cart', 'horseman' ); ?>"
				data-label-buy="<?php esc_attr_e( 'Buy now', 'horseman' ); ?>"
				data-label-paid="<?php esc_attr_e( 'Payment received. Thank you for your order!', 'horseman' ); ?>"
				data-label-pending="<?php esc_attr_e( 'Your payment is on its way. Bank transfers and mobile money can take a few minutes, and the store confirms your order when it arrives.', 'horseman' ); ?>"
				data-every="<?php echo esc_attr( \Horseman\Product_View::per( '%s', \Horseman\Product_View::recurring_of( $horseman_d ) ) ); ?>"
				data-label-not-sold="<?php esc_attr_e( 'Not sold in %s', 'horseman' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?>"
				data-label-choose="<?php esc_attr_e( 'Choose your options', 'horseman' ); ?>"
				data-label-unavailable="<?php esc_attr_e( 'Not available in this combination', 'horseman' ); ?>"
				data-label-na="<?php esc_attr_e( '(not available with your other choices)', 'horseman' ); ?>"
				data-label-soldout="<?php esc_attr_e( 'Sold out', 'horseman' ); ?>"
				data-label-from="<?php esc_attr_e( 'From %s', 'horseman' ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment ?>">
				<?php foreach ( $horseman_d['options'] as $horseman_oi => $horseman_opt ) : ?>
					<fieldset class="hm-option" data-option="<?php echo esc_attr( $horseman_opt['name'] ); ?>">
						<legend>
							<span class="hm-option__name"><?php echo esc_html( $horseman_opt['name'] ); ?></span>
							<span class="hm-option__value" data-chosen></span>
						</legend>
						<div class="hm-pills">
							<?php foreach ( $horseman_opt['values'] as $horseman_vi => $horseman_val ) : ?>
								<label class="hm-pill">
									<input type="radio" name="hm-opt-<?php echo (int) $horseman_oi; ?>" value="<?php echo esc_attr( $horseman_val ); ?>" <?php checked( 1 === count( $horseman_opt['values'] ) ); ?>>
									<span><?php echo esc_html( $horseman_val ); ?></span>
									<em class="hm-visually-hidden" data-na></em>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				<?php endforeach; ?>

				<div class="hm-actions">
					<div class="hm-qty" role="group" aria-label="<?php esc_attr_e( 'Quantity', 'horseman' ); ?>">
						<button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'One less', 'horseman' ); ?>">&minus;</button>
						<input type="number" name="quantity" value="1" min="1" inputmode="numeric" aria-label="<?php esc_attr_e( 'Quantity', 'horseman' ); ?>">
						<button type="button" data-step="1" aria-label="<?php esc_attr_e( 'One more', 'horseman' ); ?>">+</button>
					</div>
					<button type="button" class="hm-add" data-buynow>
						<span data-add-label><?php echo esc_html( $horseman_d['options'] ? __( 'Choose your options', 'horseman' ) : __( 'Buy now', 'horseman' ) ); ?></span>
						<span class="hm-add__price" data-add-price></span>
					</button>
				</div>
				<button type="submit" class="hm-buynow" data-add><?php esc_html_e( 'Add to cart', 'horseman' ); ?></button>
				<p class="hm-note" role="status" data-status></p>
			</form>

			<div class="hm-details">
				<?php if ( '' !== $horseman_desc ) : ?>
					<details open>
						<summary><?php esc_html_e( 'Description', 'horseman' ); ?></summary>
						<div class="hm-prose"><?php echo wp_kses_post( wpautop( $horseman_desc ) ); ?></div>
					</details>
				<?php endif; ?>
				<?php if ( $horseman_d['options'] ) : ?>
					<details>
						<summary><?php esc_html_e( 'Options', 'horseman' ); ?></summary>
						<dl class="hm-spec">
							<?php foreach ( $horseman_d['options'] as $horseman_opt ) : ?>
								<dt><?php echo esc_html( $horseman_opt['name'] ); ?></dt>
								<dd><?php echo esc_html( implode( ', ', $horseman_opt['values'] ) ); ?></dd>
							<?php endforeach; ?>
							<?php if ( $horseman_d['price_min'] !== $horseman_d['price_max'] ) : ?>
								<dt><?php esc_html_e( 'Price range', 'horseman' ); ?></dt>
								<dd><?php echo esc_html( sprintf( /* translators: 1: lowest price, 2: highest price */ __( '%1$s to %2$s', 'horseman' ), \Horseman\Product_View::money( $horseman_d['price_min'], $horseman_d['currency'] ), \Horseman\Product_View::money( $horseman_d['price_max'], $horseman_d['currency'] ) ) ); ?></dd>
							<?php endif; ?>
						</dl>
					</details>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<div class="hm-bar" data-bar hidden>
		<span class="hm-bar__name"><?php echo esc_html( $horseman_d['name'] ); ?></span>
		<span class="hm-bar__price" data-bar-price><?php echo esc_html( $horseman_price ); ?></span>
		<button type="button" class="hm-bar__add" data-bar-add><?php echo esc_html( $horseman_d['options'] ? __( 'Choose your options', 'horseman' ) : __( 'Buy now', 'horseman' ) ); ?></button>
	</div>

	<script type="application/json" data-horseman-snapshot><?php echo wp_json_encode( array_intersect_key( $horseman_d, array_flip( array( 'id', 'currency', 'price_min', 'price_max', 'base_price', 'base_prices', 'options', 'variants', 'images' ) ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?></script>
</article>
</horseman-product>
</div>
