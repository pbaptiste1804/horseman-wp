<?php
/**
 * Currency picker block. Prints nothing when the store sells in one currency.
 *
 * @var array $attributes Block attributes.
 */
defined( 'ABSPATH' ) || exit;
$horseman_picker = \Horseman\Blocks::currency_picker();
if ( '' === $horseman_picker ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<?php echo $horseman_picker; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in currency_picker(). ?>
</div>
