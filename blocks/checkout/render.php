<?php
/**
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
\Horseman\Blocks::enqueue();
$horseman_product_id = sanitize_text_field( (string) ( $attributes['productId'] ?? '' ) );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<horseman-checkout product="<?php echo esc_attr( $horseman_product_id ); ?>" <?php echo \Horseman\Blocks::element_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<p class="horseman-fallback"><?php esc_html_e( 'Loading checkout…', 'horseman' ); ?></p>
	</horseman-checkout>
</div>
