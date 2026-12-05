<?php
/**
 * Product, cart and checkout blocks. Each block prints a Horseman element;
 * the element is defined in assets/js/horseman-embed.js, which ships inside
 * this plugin and is loaded only on pages that use a Horseman block.
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Blocks {

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/** File-based version so caches pick up every change to an asset. */
	public static function ver( string $file ): string {
		$time = @filemtime( HORSEMAN_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return HORSEMAN_VERSION . ( $time ? '.' . $time : '' );
	}

	public static function register(): void {
		wp_register_script(
			'horseman-embed',
			HORSEMAN_URL . 'assets/js/horseman-embed.js',
			array(),
			self::ver( 'assets/js/horseman-embed.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script(
			'horseman-blocks-editor',
			HORSEMAN_URL . 'assets/js/blocks-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			HORSEMAN_VERSION,
			true
		);
		wp_set_script_translations( 'horseman-blocks-editor', 'horseman', HORSEMAN_DIR . 'languages' );
		wp_register_style( 'horseman-blocks', HORSEMAN_URL . 'assets/css/blocks.css', array(), self::ver( 'assets/css/blocks.css' ) );
		wp_register_style( 'horseman-shop', HORSEMAN_URL . 'assets/css/shop.css', array( 'horseman-blocks' ), self::ver( 'assets/css/shop.css' ) );
		wp_register_style( 'horseman-product-page', HORSEMAN_URL . 'assets/css/product-page.css', array( 'horseman-blocks' ), self::ver( 'assets/css/product-page.css' ) );

		foreach ( array( 'product', 'cart', 'checkout', 'shop', 'currency' ) as $name ) {
			register_block_type( HORSEMAN_DIR . 'blocks/' . $name );
		}
	}

	/**
	 * Attributes every Horseman element needs. Only public values: the
	 * publishable key is meant for browsers; the secret key never leaves PHP.
	 */
	public static function element_attributes(): string {
		$c = Connection::get();
		return sprintf(
			'store="%s" key="%s" api="%s" lang="%s" currencies="%s"',
			esc_attr( $c['store_id'] ),
			esc_attr( $c['publishable_key'] ),
			esc_attr( $c['api_base'] ),
			esc_attr( substr( get_locale(), 0, 2 ) ),
			esc_attr( implode( ' ', Connection::currencies() ) )
		);
	}

	/**
	 * A currency picker: a plain, labelled select that themes can style.
	 * Prints nothing when the store sells in one currency.
	 */
	public static function currency_picker( string $class = '' ): string {
		$list = Connection::currencies();
		if ( count( $list ) < 2 ) {
			return '';
		}
		self::enqueue();
		$id      = wp_unique_id( 'hm-currency-' );
		$options = '';
		foreach ( $list as $code ) {
			$options .= sprintf( '<option value="%1$s">%2$s</option>', esc_attr( $code ), esc_html( self::currency_name( $code ) ) );
		}
		return sprintf(
			'<p class="hm-currency %1$s"><label for="%2$s">%3$s</label> <select id="%2$s" data-hm-currency>%4$s</select></p>',
			esc_attr( $class ),
			esc_attr( $id ),
			esc_html__( 'Currency', 'horseman' ),
			$options // Escaped above.
		);
	}

	/** The code; the browser adds the currency's name in the shopper's language. */
	public static function currency_name( string $code ): string {
		return $code;
	}

	public static function enqueue(): void {
		wp_enqueue_script( 'horseman-embed' );
		wp_enqueue_style( 'horseman-blocks' );
	}
}
