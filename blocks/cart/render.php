<?php
/**
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
\Horseman\Blocks::enqueue();
$horseman_checkout = ! empty( $attributes['showCheckoutButton'] ) ? 'true' : 'false';
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<horseman-cart checkout-button="<?php echo esc_attr( $horseman_checkout ); ?>" <?php echo \Horseman\Blocks::element_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<p class="horseman-fallback"><?php esc_html_e( 'Loading cart…', 'horseman' ); ?></p>
	</horseman-cart>
</div>
