<?php
/**
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
\Horseman\Blocks::enqueue();
$horseman_product_id = sanitize_text_field( (string) ( $attributes['productId'] ?? '' ) );
$horseman_layout     = in_array( $attributes['layout'] ?? 'full', array( 'full', 'compact' ), true ) ? $attributes['layout'] : 'full';
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<horseman-product product="<?php echo esc_attr( $horseman_product_id ); ?>" layout="<?php echo esc_attr( $horseman_layout ); ?>" <?php echo \Horseman\Blocks::element_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<p class="horseman-fallback"><?php esc_html_e( 'Loading product…', 'horseman' ); ?></p>
	</horseman-product>
</div>
