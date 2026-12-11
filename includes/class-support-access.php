<?php
/**
 * Support access: a code that only an administrator of this site can create.
 * While it is valid, Horseman support can read this site's import details
 * with it, and nothing else. It never logs anyone in, it expires by itself,
 * and the administrator can cancel it at any time.
 *
 * @package Horseman
 */

namespace Horseman;

defined( 'ABSPATH' ) || exit;

final class Support_Access {

	const OPTION = 'horseman_support_access';
	const DAYS   = 7;

	public static function init(): void {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_horseman_access', array( __CLASS__, 'handle' ) );
	}

	/**
	 * The saved access, or an empty array when there is none or it has expired.
	 *
	 * @return array{hash?:string,expires?:int,created?:int,by?:string,uses?:int,last?:int}
	 */
	public static function current(): array {
		$a = get_option( self::OPTION, array() );
		if ( ! is_array( $a ) || empty( $a['hash'] ) || (int) ( $a['expires'] ?? 0 ) < time() ) {
			return array();
		}
		return $a;
	}

	/**
	 * Make a new code. Only called from this site's admin screens, by an
	 * administrator. The code itself is shown once and only its hash is kept.
	 */
	public static function create(): string {
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$raw      = '';
		for ( $i = 0; $i < 20; $i++ ) {
			$raw .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		$code = 'HM-' . implode( '-', str_split( $raw, 5 ) );
		$user = wp_get_current_user();
		update_option(
			self::OPTION,
			array(
				'hash'    => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ),
				'expires' => time() + self::DAYS * DAY_IN_SECONDS,
				'created' => time(),
				'by'      => $user ? (string) $user->user_login : '',
				'uses'    => 0,
				'last'    => 0,
			),
			false
		);
		return $code;
	}

	public static function revoke(): void {
		delete_option( self::OPTION );
	}

	public static function address(): string {
		return rest_url( 'horseman/v1/support/diagnose' );
	}

	public static function routes(): void {
		register_rest_route(
			'horseman/v1',
			'/support/diagnose',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'diagnose' ),
				'permission_callback' => array( __CLASS__, 'verify' ),
			)
		);
	}

	/**
	 * @return true|\WP_Error
	 */
	public static function verify( \WP_REST_Request $request ) {
		$denied = new \WP_Error( 'horseman_no_access', 'No valid support access code.', array( 'status' => 401 ) );
		// Ten wrong codes lock the door for fifteen minutes.
		$fails = (int) get_transient( 'horseman_access_fails' );
		if ( $fails >= 10 ) {
			return new \WP_Error( 'horseman_locked', 'Too many wrong codes. Try again later.', array( 'status' => 429 ) );
		}
		$a    = self::current();
		$code = (string) $request->get_header( 'horseman_support_code' );
		if ( ! $a || '' === $code || ! hash_equals( (string) $a['hash'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
			set_transient( 'horseman_access_fails', $fails + 1, 15 * MINUTE_IN_SECONDS );
			return $denied;
		}
		$a['uses'] = (int) ( $a['uses'] ?? 0 ) + 1;
		$a['last'] = time();
		update_option( self::OPTION, $a, false );
		return true;
	}

	/**
	 * What Horseman support can read: versions, whether the store keys are
	 * saved (never the keys), the WooCommerce products as the import reads
	 * them, and the last import report. No customers, orders or passwords.
	 */
	public static function diagnose(): \WP_REST_Response {
		$c       = Connection::get();
		$plugins = array();
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			$data      = function_exists( 'get_plugin_data' ) ? get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false ) : array();
			$plugins[] = trim( ( $data['Name'] ?? $file ) . ' ' . ( $data['Version'] ?? '' ) );
		}
		$out = array(
			'site'        => home_url( '/' ),
			'plugin'      => HORSEMAN_VERSION,
			'wordpress'   => get_bloginfo( 'version' ),
			'php'         => PHP_VERSION,
			'woocommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : null,
			'connection'  => array(
				'store_id'        => $c['store_id'],
				'service_address' => $c['api_base'],
				'secret_key'      => '' !== $c['secret_key'] ? 'saved' : 'missing',
				'sync_secret'     => '' !== $c['webhook_secret'] ? 'saved' : 'missing',
			),
			'last_import' => get_option( Woo_Import::REPORT, null ),
			'plugins'     => $plugins,
		);
		if ( Woo_Import::available() ) {
			$data             = Woo_Import::collect( true );
			$out['woo_check'] = array(
				'products' => array_map(
					static fn( $i ) => array(
						'id'         => $i['source_id'],
						'name'       => $i['name'],
						'published'  => $i['active'],
						'options'    => $i['options'],
						'variations' => count( $i['variants'] ),
						'unpriced'   => count( array_filter( $i['variants'], static fn( $v ) => '' === $v['price'] ) ),
						'photos'     => count( $i['images'] ),
					),
					$data['items']
				),
				'left_out' => $data['left_out'],
				'notes'    => $data['notes'],
			);
		}
		return new \WP_REST_Response( $out, 200 );
	}

	/** Create or cancel a code from the settings screen. */
	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'horseman' ), 403 );
		}
		check_admin_referer( 'horseman_access' );
		if ( isset( $_POST['horseman_revoke'] ) ) {
			self::revoke();
			set_transient( 'horseman_access_note_' . get_current_user_id(), array( 'revoked' => true ), 300 );
		} else {
			set_transient( 'horseman_access_note_' . get_current_user_id(), array( 'code' => self::create() ), 300 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . Settings::PAGE ) . '#horseman-access' );
		exit;
	}

	/** The Support access part of the settings screen. */
	public static function render(): void {
		$note = get_transient( 'horseman_access_note_' . get_current_user_id() );
		$note = is_array( $note ) ? $note : array();
		if ( $note ) {
			delete_transient( 'horseman_access_note_' . get_current_user_id() );
		}
		$a = self::current();
		?>
		<h2 id="horseman-access"><?php esc_html_e( 'Support access', 'horseman' ); ?></h2>
		<p><?php esc_html_e( 'You decide whether Horseman support can look at this site. Only an administrator of this site can create an access code, here on this screen. Horseman cannot create one, cannot extend one and cannot see anything on this site without one.', 'horseman' ); ?></p>
		<ul class="ul-disc">
			<li><?php esc_html_e( 'What a code lets support read: your WordPress, PHP, WooCommerce and plugin versions, whether your store keys are saved (never the keys themselves), your products as the import reads them, and the last import report.', 'horseman' ); ?></li>
			<li><?php esc_html_e( 'What it never gives: a login, your customers, your orders, your passwords, or any way to change this site.', 'horseman' ); ?></li>
			<li><?php echo esc_html( sprintf( /* translators: %d: number of days */ __( 'It stops working by itself after %d days, and the moment you press Cancel access.', 'horseman' ), self::DAYS ) ); ?></li>
		</ul>
		<?php if ( ! empty( $note['code'] ) ) : ?>
			<div class="notice notice-success inline"><p>
				<?php esc_html_e( 'Your support access code, shown this once:', 'horseman' ); ?>
				<code style="font-size:1.1em"><?php echo esc_html( $note['code'] ); ?></code><br>
				<?php esc_html_e( 'Give it to Horseman support yourself, in a reply to your help request. Or tick the box in the Get help form below: that makes a fresh code and sends it with your message.', 'horseman' ); ?>
			</p></div>
		<?php elseif ( ! empty( $note['revoked'] ) ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Access cancelled. The code no longer works.', 'horseman' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $a ) : ?>
			<p><strong><?php esc_html_e( 'A code is active.', 'horseman' ); ?></strong>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: user name, 2: date created, 3: date it expires, 4: number of times used */
						__( 'Created by %1$s on %2$s. It works until %3$s. Used %4$d times.', 'horseman' ),
						(string) ( $a['by'] ?? '' ),
						wp_date( get_option( 'date_format' ), (int) $a['created'] ),
						wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $a['expires'] ),
						(int) ( $a['uses'] ?? 0 )
					)
				);
				if ( ! empty( $a['last'] ) ) {
					echo ' ' . esc_html( sprintf( /* translators: %s: date and time */ __( 'Last used %s.', 'horseman' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $a['last'] ) ) );
				}
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'No code is active. Horseman support cannot read anything from this site.', 'horseman' ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="horseman_access">
			<?php wp_nonce_field( 'horseman_access' ); ?>
			<?php submit_button( $a ? __( 'Replace with a new code', 'horseman' ) : __( 'Create a support access code', 'horseman' ), 'secondary', 'submit', false ); ?>
			<?php if ( $a ) : ?>
				<?php submit_button( __( 'Cancel access', 'horseman' ), 'delete', 'horseman_revoke', false ); ?>
			<?php endif; ?>
		</form>
		<?php
	}
}
