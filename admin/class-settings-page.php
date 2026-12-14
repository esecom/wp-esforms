<?php
/**
 * Settings → esForms: connect, check and disconnect.
 *
 * @package ESEcom\Esforms
 */

namespace ESEcom\Esforms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connecting works like an OAuth login: the admin is sent to esForms, confirms
 * there and comes back with a one-time code, which is exchanged server-side
 * for a read-only token.
 */
class Settings_Page {

	/** Page slug under Settings. */
	public const SLUG = 'esecom-esforms';

	/** How long a started connection stays valid, in seconds. */
	private const STATE_SECONDS = 600;

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_esecom_esforms_connect', array( self::class, 'connect' ) );
		add_action( 'admin_post_esecom_esforms_disconnect', array( self::class, 'disconnect' ) );
		add_filter( 'allowed_redirect_hosts', array( self::class, 'allowed_hosts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ESECOM_ESFORMS_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * Menu entry under Settings.
	 */
	public static function menu(): void {
		$hook = add_options_page(
			__( 'esForms', 'esecom-esforms' ),
			__( 'esForms', 'esecom-esforms' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( self::class, 'callback' ) );
		}
	}

	/**
	 * Link „Settings“ in the plugin list.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'esecom-esforms' ) ) );

		return $links;
	}

	/**
	 * Allow redirects to esForms.
	 *
	 * @param array $hosts Allowed hosts.
	 */
	public static function allowed_hosts( array $hosts ): array {
		$hosts[] = Connection::host();

		return $hosts;
	}

	/**
	 * Start connecting: remember a state and go to esForms.
	 */
	public static function connect(): void {
		self::guard( 'esecom_esforms_connect' );

		$state = wp_generate_password( 40, false, false );
		set_transient( self::state_key(), $state, self::STATE_SECONDS );

		$url = add_query_arg(
			array(
				'site'   => rawurlencode( home_url() ),
				'name'   => rawurlencode( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				'return' => rawurlencode( self::url( array( 'esforms_connect' => 1 ) ) ),
				'state'  => $state,
			),
			Connection::base_url() . '/wordpress/verbinden'
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Return from esForms with state and code (or error=cancelled).
	 * Runs on load of the settings page, before output.
	 */
	public static function callback(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the state from the transient protects this request.
		if ( empty( $_GET['esforms_connect'] ) ) {
			return;
		}

		$expected = get_transient( self::state_key() );
		$state    = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code     = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$error    = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		// phpcs:enable

		if ( ! current_user_can( 'manage_options' ) || ! is_string( $expected ) || '' === $state || ! hash_equals( $expected, $state ) ) {
			self::back( 'expired' );
		}

		delete_transient( self::state_key() );

		if ( 'cancelled' === $error || '' === $code ) {
			self::back( 'cancelled' );
		}

		$result = Client::exchange( $code );

		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key(), $result->get_error_message(), 60 );
			self::back( 'failed' );
		}

		Connection::save( $result['token'], $result['tenant'] );
		self::back( 'connected' );
	}

	/**
	 * Disconnect: tell esForms, forget the token in any case.
	 */
	public static function disconnect(): void {
		self::guard( 'esecom_esforms_disconnect' );

		if ( Connection::is_connected() ) {
			Client::disconnect();
		}

		Connection::forget();
		self::back( 'disconnected' );
	}

	/**
	 * The settings page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$problem = '';

		// Check the connection when the page is opened; a 401 forgets it (Client).
		if ( Connection::is_connected() ) {
			$check = Client::check();

			if ( is_wp_error( $check ) && 'disconnected' !== $check->get_error_code() ) {
				$problem = $check->get_error_message();
			}
		}

		$connected = Connection::is_connected();
		$service   = (string) wp_parse_url( Connection::base_url(), PHP_URL_HOST );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'esForms', 'esecom-esforms' ); ?></h1>

			<?php self::notice(); ?>

			<?php if ( '' !== $problem ) : ?>
				<div class="notice notice-warning"><p><?php echo esc_html( $problem ); ?></p></div>
			<?php endif; ?>

			<?php if ( $connected ) : ?>
				<h2><?php esc_html_e( 'Connected', 'esecom-esforms' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: name of the esForms customer, 2: host of esForms */
						esc_html__( 'This website is connected with the forms of %1$s on %2$s.', 'esecom-esforms' ),
						'<strong>' . esc_html( Connection::tenant() ) . '</strong>',
						esc_html( $service )
					);
					?>
				</p>
				<p><?php esc_html_e( 'Add the block „esForms Form“ to a page and pick a form in the sidebar. For page builders or the classic editor use the shortcode:', 'esecom-esforms' ); ?></p>
				<p><code>[esforms form="slug"]</code> <code>[esforms form="slug" mode="inline"]</code></p>
				<p><?php esc_html_e( 'The connection can only read the names of your forms. Answers and contacts stay in esForms.', 'esecom-esforms' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="esecom_esforms_disconnect">
					<?php wp_nonce_field( 'esecom_esforms_disconnect' ); ?>
					<?php submit_button( __( 'Disconnect', 'esecom-esforms' ), 'delete', 'submit', false ); ?>
					<a class="button" href="<?php echo esc_url( Connection::base_url() . '/forms' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open esForms', 'esecom-esforms' ); ?></a>
				</form>
			<?php else : ?>
				<h2><?php esc_html_e( 'Connect with esForms', 'esecom-esforms' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: host of esForms */
						esc_html__( 'You will be sent to %s. Log in there and confirm. Afterwards the block offers your forms for selection.', 'esecom-esforms' ),
						esc_html( $service )
					);
					?>
				</p>
				<p><?php esc_html_e( 'Only an admin of your esForms account can confirm. The website can only read the names of your forms.', 'esecom-esforms' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="esecom_esforms_connect">
					<?php wp_nonce_field( 'esecom_esforms_connect' ); ?>
					<?php submit_button( __( 'Connect with esForms', 'esecom-esforms' ), 'primary', 'submit', false ); ?>
				</form>
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to esForms */
						esc_html__( 'No esForms account yet? Learn more at %s.', 'esecom-esforms' ),
						'<a href="' . esc_url( Connection::base_url() ) . '" target="_blank" rel="noopener">' . esc_html( $service ) . '</a>'
					);
					?>
				</p>
				<p class="description"><?php esc_html_e( 'Without a connection you can still embed a form: enter its slug in the block or use the shortcode.', 'esecom-esforms' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Show the message after a redirect.
	 */
	private static function notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects a message.
		$status = isset( $_GET['esforms'] ) ? sanitize_key( wp_unslash( $_GET['esforms'] ) ) : '';

		$messages = array(
			'connected'    => array( 'success', __( 'Connected with esForms. You can now pick your forms in the block.', 'esecom-esforms' ) ),
			'disconnected' => array( 'success', __( 'Disconnected from esForms. Embedded forms stay visible.', 'esecom-esforms' ) ),
			'cancelled'    => array( 'warning', __( 'Connecting was cancelled in esForms.', 'esecom-esforms' ) ),
			'expired'      => array( 'error', __( 'Connecting has expired or was started in another window. Please start again.', 'esecom-esforms' ) ),
			'failed'       => array( 'error', (string) get_transient( self::notice_key() ) ),
		);

		if ( ! isset( $messages[ $status ] ) || '' === $messages[ $status ][1] ) {
			return;
		}

		delete_transient( self::notice_key() );
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $status ][0] ), esc_html( $messages[ $status ][1] ) );
	}

	/**
	 * Nonce and capability for admin-post actions.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( string $action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'esecom-esforms' ), 403 );
		}

		check_admin_referer( $action );
	}

	/**
	 * Back to the settings page with a message.
	 *
	 * @param string $status Message key.
	 */
	private static function back( string $status ): void {
		wp_safe_redirect( self::url( array( 'esforms' => $status ) ) );
		exit;
	}

	/**
	 * Address of the settings page.
	 *
	 * @param array $args Query arguments.
	 */
	private static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'options-general.php' ) );
	}

	/**
	 * State of the current user (connecting is bound to the user who started it).
	 */
	private static function state_key(): string {
		return 'esecom_esforms_state_' . get_current_user_id();
	}

	/**
	 * Error message of the current user.
	 */
	private static function notice_key(): string {
		return 'esecom_esforms_notice_' . get_current_user_id();
	}
}
