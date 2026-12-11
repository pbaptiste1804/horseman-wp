<?php
/**
 * Plugin Name:       Horseman
 * Plugin URI:        https://horsemn.com
 * Description:       The headless commerce engine. Product, cart and checkout blocks for your store, powered by the Horseman service. 0% platform fees.
 * Version:           0.5.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            GatorGeeks
 * Author URI:        https://gatorgeeks.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       horseman
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'HORSEMAN_VERSION', '0.5.0' );
define( 'HORSEMAN_FILE', __FILE__ );
define( 'HORSEMAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HORSEMAN_URL', plugin_dir_url( __FILE__ ) );
define( 'HORSEMAN_DEFAULT_API', 'https://api.horsemn.com' );

require_once HORSEMAN_DIR . 'includes/class-settings.php';
require_once HORSEMAN_DIR . 'includes/class-connection.php';
require_once HORSEMAN_DIR . 'includes/class-blocks.php';
require_once HORSEMAN_DIR . 'includes/class-products.php';
require_once HORSEMAN_DIR . 'includes/class-product-view.php';
require_once HORSEMAN_DIR . 'includes/class-sync.php';
require_once HORSEMAN_DIR . 'includes/class-woo-import.php';
require_once HORSEMAN_DIR . 'includes/class-support-access.php';

add_action(
	'plugins_loaded',
	static function () {
		Horseman\Settings::init();
		Horseman\Blocks::init();
		Horseman\Products::init();
		Horseman\Product_View::init();
		Horseman\Sync::init();
		Horseman\Woo_Import::init();
		Horseman\Support_Access::init();
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		Horseman\Products::register_post_type();
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		flush_rewrite_rules();
	}
);
