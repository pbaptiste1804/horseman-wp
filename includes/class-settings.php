<?php
/**
 * Settings screen: Horseman > Connect. Uses the WordPress Settings API.
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Settings {

	const PAGE = 'horseman';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_action( 'admin_post_horseman_test', array( __CLASS__, 'handle_test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HORSEMAN_FILE ), array( __CLASS__, 'action_link' ) );
	}

	public static function menu(): void {
		add_menu_page(
			__( 'Horseman', 'horseman' ),
			__( 'Horseman', 'horseman' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' ),
			'dashicons-cart',
			56
		);
	}

	/**
	 * Suggested text for the site's privacy policy (Settings > Privacy > Policy Guide).
	 */
	public static function privacy_text(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Horseman runs this site\'s store as a service. Adjust this text to match how you use it.', 'horseman' ) . '</p>';
		$text .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'horseman' ) . ' </strong>';
		$text .= esc_html__( 'Our store is run by Horseman, a commerce service. When you view a product, add it to your cart or check out, your browser sends the items you chose and the address of the page to Horseman. Your browser also keeps a cart number on your device so your cart is still there when you come back; it is not used to track you. When you check out, you are sent to Stripe to pay. Stripe collects your payment details and your email and billing address under its own privacy policy, and shares your order details with us and with Horseman so we can fulfil your order. This site does not store your card details.', 'horseman' ) . '</p>';
		$text .= '<p>' . sprintf(
			/* translators: 1: Horseman privacy policy URL, 2: Stripe privacy policy URL */
			esc_html__( 'Horseman privacy policy: %1$s. Stripe privacy policy: %2$s.', 'horseman' ),
			'<a href="https://horsemn.com/privacy/">https://horsemn.com/privacy/</a>',
			'<a href="https://stripe.com/privacy">https://stripe.com/privacy</a>'
		) . '</p>';
		wp_add_privacy_policy_content( 'Horseman', wp_kses_post( $text ) );
	}

	public static function action_link( array $links ): array {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Connect', 'horseman' ) . '</a>' );
		return $links;
	}

	public static function register(): void {
		register_setting(
			'horseman',
			Connection::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'show_in_rest'      => false,
				'default'           => array(),
			)
		);
	}

	public static function sanitize( $input ): array {
		$old   = Connection::get();
		$input = is_array( $input ) ? $input : array();
		$api   = esc_url_raw( trim( (string) ( $input['api_base'] ?? '' ) ), array( 'https' ) );

		$clean = array(
			'api_base'        => '' !== $api ? untrailingslashit( $api ) : HORSEMAN_DEFAULT_API,
			'store_id'        => sanitize_text_field( (string) ( $input['store_id'] ?? '' ) ),
			'publishable_key' => sanitize_text_field( (string) ( $input['publishable_key'] ?? '' ) ),
			// Secret fields are never printed back; an empty box keeps the saved value.
			'secret_key'      => self::keep_or_replace( $input['secret_key'] ?? '', $old['secret_key'] ),
			'webhook_secret'  => self::keep_or_replace( $input['webhook_secret'] ?? '', $old['webhook_secret'] ),
		);
		return $clean;
	}

	private static function keep_or_replace( $new, string $old ): string {
		$new = sanitize_text_field( (string) $new );
		return '' === $new ? $old : $new;
	}

	public static function handle_test(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'horseman' ), 403 );
		}
		check_admin_referer( 'horseman_test' );
		$result = Connection::test();
		$status = true === $result ? 'ok' : 'fail';
		if ( true !== $result ) {
			set_transient( 'horseman_test_error_' . get_current_user_id(), $result->get_error_message(), 60 );
		}
		wp_safe_redirect( add_query_arg( 'horseman_test', $status, admin_url( 'admin.php?page=' . self::PAGE ) ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$c      = Connection::get();
		$test   = isset( $_GET['horseman_test'] ) ? sanitize_key( wp_unslash( $_GET['horseman_test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error  = get_transient( 'horseman_test_error_' . get_current_user_id() );
		$hook   = rest_url( 'horseman/v1/sync' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Horseman', 'horseman' ); ?></h1>
			<p><?php esc_html_e( 'Connect this site to your Horseman store. Payments go straight to your own Stripe account.', 'horseman' ); ?></p>

			<?php if ( 'ok' === $test ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Connected. Your store keys work.', 'horseman' ); ?></p></div>
			<?php elseif ( 'fail' === $test ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $error ? $error : __( 'The connection test failed.', 'horseman' ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'horseman' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="horseman-store-id"><?php esc_html_e( 'Store ID', 'horseman' ); ?></label></th>
						<td><input type="text" class="regular-text" id="horseman-store-id" name="<?php echo esc_attr( Connection::OPTION ); ?>[store_id]" value="<?php echo esc_attr( $c['store_id'] ); ?>" autocomplete="off"></td>
					</tr>
					<tr>
						<th scope="row"><label for="horseman-pk"><?php esc_html_e( 'Publishable key', 'horseman' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="horseman-pk" name="<?php echo esc_attr( Connection::OPTION ); ?>[publishable_key]" value="<?php echo esc_attr( $c['publishable_key'] ); ?>" autocomplete="off">
							<p class="description"><?php esc_html_e( 'Safe to show in the browser. Used by the checkout blocks.', 'horseman' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="horseman-sk"><?php esc_html_e( 'Secret key', 'horseman' ); ?></label></th>
						<td>
							<input type="password" class="regular-text" id="horseman-sk" name="<?php echo esc_attr( Connection::OPTION ); ?>[secret_key]" value="" autocomplete="new-password" placeholder="<?php echo '' !== $c['secret_key'] ? esc_attr__( 'Saved. Leave empty to keep it.', 'horseman' ) : ''; ?>">
							<p class="description"><?php esc_html_e( 'Stays on this server. Never sent to visitors.', 'horseman' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="horseman-wh"><?php esc_html_e( 'Sync signing secret', 'horseman' ); ?></label></th>
						<td>
							<input type="password" class="regular-text" id="horseman-wh" name="<?php echo esc_attr( Connection::OPTION ); ?>[webhook_secret]" value="" autocomplete="new-password" placeholder="<?php echo '' !== $c['webhook_secret'] ? esc_attr__( 'Saved. Leave empty to keep it.', 'horseman' ) : ''; ?>">
							<p class="description">
								<?php esc_html_e( 'Product updates from Horseman are signed with this secret. Sync address for your Horseman dashboard:', 'horseman' ); ?>
								<code><?php echo esc_html( $hook ); ?></code>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="horseman-api"><?php esc_html_e( 'Service address', 'horseman' ); ?></label></th>
						<td><input type="url" class="regular-text" id="horseman-api" name="<?php echo esc_attr( Connection::OPTION ); ?>[api_base]" value="<?php echo esc_attr( $c['api_base'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save', 'horseman' ) ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="horseman_test">
				<?php wp_nonce_field( 'horseman_test' ); ?>
				<?php submit_button( __( 'Test connection', 'horseman' ), 'secondary', 'submit', false ); ?>
			</form>

			<p><a href="https://app.horsemn.com" target="_blank" rel="noopener"><?php esc_html_e( 'Open your Horseman dashboard', 'horseman' ); ?></a></p>
		</div>
		<?php
	}
}
