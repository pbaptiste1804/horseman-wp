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
		add_action( 'admin_post_horseman_help', array( __CLASS__, 'handle_help' ) );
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
		$text .= esc_html__( 'Our store is run by Horseman, a commerce service. When you view a product, add it to your cart or check out, your browser sends the items you chose and the address of the page to Horseman. Your browser also keeps a cart number and the currency you picked on your device so your cart is still there when you come back; they are not used to track you. When you check out, you pay on the page of our payment processor (Stripe, Paystack, Flutterwave, PayPal or Square). The processor collects your payment details and your email and billing address under its own privacy policy, and shares your order details with us and with Horseman so we can fulfil your order. This site does not store your card details.', 'horseman' ) . '</p>';
		$text .= '<p>' . sprintf(
			/* translators: 1: Horseman privacy policy URL, 2: Stripe privacy policy URL, 3: Paystack privacy policy URL, 4: PayPal privacy policy URL, 5: Flutterwave privacy policy URL, 6: Square privacy policy URL */
			esc_html__( 'Horseman privacy policy: %1$s. Stripe privacy policy: %2$s. Paystack privacy policy: %3$s. PayPal privacy policy: %4$s. Flutterwave privacy policy: %5$s. Square privacy policy: %6$s.', 'horseman' ),
			'<a href="https://horsemn.com/privacy/">https://horsemn.com/privacy/</a>',
			'<a href="https://stripe.com/privacy">https://stripe.com/privacy</a>',
			'<a href="https://paystack.com/privacy/merchant">https://paystack.com/privacy/merchant</a>',
			'<a href="https://www.paypal.com/myaccount/privacy/privacyhub">https://www.paypal.com/myaccount/privacy/privacyhub</a>',
			'<a href="https://flutterwave.com/us/privacy-policy">https://flutterwave.com/us/privacy-policy</a>',
			'<a href="https://squareup.com/us/en/legal/general/privacy">https://squareup.com/us/en/legal/general/privacy</a>'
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
			'currencies'      => implode( ' ', Connection::parse_currencies( (string) ( $input['currencies'] ?? '' ) ) ),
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

	/**
	 * Send the help form to Horseman, with what this site knows about itself
	 * attached so nobody has to look anything up.
	 */
	public static function handle_help(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'horseman' ), 403 );
		}
		check_admin_referer( 'horseman_help' );
		$message = isset( $_POST['horseman_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['horseman_message'] ) ) : '';
		$email   = isset( $_POST['horseman_email'] ) ? sanitize_email( wp_unslash( $_POST['horseman_email'] ) ) : '';
		$user    = get_current_user_id();
		if ( '' === trim( $message ) || ! is_email( $email ) ) {
			set_transient( 'horseman_help_' . $user, array( 'error' => __( 'Write your message and the email address we should answer.', 'horseman' ), 'message' => $message ), 300 );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) . '#horseman-help' );
			exit;
		}
		$theme   = wp_get_theme();
		// Only when the administrator ticked the box: make a fresh access code
		// and send it along. Nothing is created otherwise.
		$access = array();
		if ( isset( $_POST['horseman_grant_access'] ) ) {
			$access = array(
				'support_code'  => Support_Access::create(),
				'support_url'   => Support_Access::address(),
				'support_until' => gmdate( 'Y-m-d H:i', time() + Support_Access::DAYS * DAY_IN_SECONDS ) . ' UTC',
			);
		}
		$report  = get_option( Woo_Import::REPORT, array() );
		$context = $access + array(
			'last_import'    => is_array( $report ) && $report ? wp_json_encode( $report ) : '',
			'woocommerce'    => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			'site'           => home_url( '/' ),
			'plugin_version' => HORSEMAN_VERSION,
			'wordpress'      => get_bloginfo( 'version' ),
			'php'            => PHP_VERSION,
			'theme'          => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'last_test'      => (string) get_transient( 'horseman_test_error_' . $user ),
		);
		$result  = Connection::send_help( $email, $message, $context );
		if ( is_wp_error( $result ) ) {
			set_transient( 'horseman_help_' . $user, array( 'error' => $result->get_error_message(), 'message' => $message ), 300 );
		} else {
			set_transient( 'horseman_help_' . $user, array( 'sent' => $result['ticket'], 'url' => $result['url'], 'email' => $email ), 300 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) . '#horseman-help' );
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
			<p><?php esc_html_e( 'Connect this site to your Horseman store. Payments go straight to your own Stripe, Paystack, Flutterwave, PayPal or Square account.', 'horseman' ); ?></p>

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
						<th scope="row"><label for="horseman-currencies"><?php esc_html_e( 'Currencies buyers can choose', 'horseman' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="horseman-currencies" name="<?php echo esc_attr( Connection::OPTION ); ?>[currencies]" value="<?php echo esc_attr( $c['currencies'] ); ?>" placeholder="USD NGN EUR" aria-describedby="horseman-currencies-help" autocomplete="off" spellcheck="false">
							<p class="description" id="horseman-currencies-help"><?php esc_html_e( 'Three-letter codes separated by spaces, your main currency first. Give your products a price in each one in Horseman. Leave empty to sell in your main currency only.', 'horseman' ); ?></p>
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

			<?php
			$help = get_transient( 'horseman_help_' . get_current_user_id() );
			$help = is_array( $help ) ? $help : array();
			if ( $help ) {
				delete_transient( 'horseman_help_' . get_current_user_id() );
			}
			$prefill = $help['message'] ?? ( 'fail' === $test && $error ? sprintf( /* translators: %s: error message from the connection test */ __( "Test connection fails with: %s\n\n", 'horseman' ), $error ) : '' );
			$user    = wp_get_current_user();
			?>
			<?php Support_Access::render(); ?>

			<h2 id="horseman-help"><?php esc_html_e( 'Get help', 'horseman' ); ?></h2>
			<?php if ( ! empty( $help['sent'] ) ) : ?>
				<div class="notice notice-success inline"><p>
					<?php
					echo esc_html( sprintf( /* translators: 1: request number, 2: email address */ __( 'Sent. Request #%1$d is with a person at Horseman, and the answer will go to %2$s.', 'horseman' ), (int) $help['sent'], (string) $help['email'] ) );
					if ( ! empty( $help['url'] ) ) {
						echo ' <a href="' . esc_url( $help['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Follow it in your dashboard', 'horseman' ) . '</a>';
					}
					?>
				</p></div>
			<?php elseif ( ! empty( $help['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $help['error'] ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Write what you need. A person at Horseman reads every message. Your store, this site\'s WordPress, PHP, WooCommerce and plugin versions, any connection error and the last import report are attached for you.', 'horseman' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="horseman_help">
				<?php wp_nonce_field( 'horseman_help' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="horseman-message"><?php esc_html_e( 'Message', 'horseman' ); ?></label></th>
						<td><textarea id="horseman-message" name="horseman_message" rows="5" class="large-text" required><?php echo esc_textarea( (string) $prefill ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="horseman-email"><?php esc_html_e( 'Your email address', 'horseman' ); ?></label></th>
						<td>
							<input type="email" id="horseman-email" name="horseman_email" class="regular-text" required value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email" aria-describedby="horseman-email-help">
							<p class="description" id="horseman-email-help"><?php esc_html_e( 'Required. Support answers here, and uses it to find your store.', 'horseman' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Support access', 'horseman' ); ?></th>
						<td>
							<label><input type="checkbox" name="horseman_grant_access" value="1" aria-describedby="horseman-grant-help"> <?php esc_html_e( 'Create a support access code and send it with this message', 'horseman' ); ?></label>
							<p class="description" id="horseman-grant-help"><?php echo esc_html( sprintf( /* translators: %d: number of days */ __( 'Your choice, and off unless you tick it. The code lets Horseman support read the import details of this site for %d days: versions, your products as the import reads them, and the last import report. It is not a login and cannot change anything. Cancel it at any time under Support access above. Ticking this replaces any code you made earlier.', 'horseman' ), Support_Access::DAYS ) ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Send to Horseman', 'horseman' ), 'primary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}
}
