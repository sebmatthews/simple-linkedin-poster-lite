<?php
/**
 * Settings page and OAuth callback handler.
 *
 * Adds Settings > Simple LinkedIn Poster Lite in the WP admin.
 * Handles the LinkedIn OAuth redirect and token exchange.
 *
 * @package SimpleLinkedInPosterLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SLPL_Settings {

	private string $page_slug = 'simple-linkedin-poster-lite';

	public function __construct() {
		add_action( 'admin_menu',    [ $this, 'add_menu' ] );
		add_action( 'admin_init',    [ $this, 'register_settings' ] );
		add_action( 'admin_init',    [ $this, 'handle_oauth_callback' ] );
		add_action( 'admin_notices', [ $this, 'admin_notices' ] );
	}

	// -------------------------------------------------------------------------
	// Menu
	// -------------------------------------------------------------------------

	public function add_menu(): void {
		add_options_page(
			esc_html__( 'Simple LinkedIn Poster Lite', 'simple-linkedin-poster-lite' ),
			esc_html__( 'Simple LinkedIn Poster Lite', 'simple-linkedin-poster-lite' ),
			'manage_options',
			$this->page_slug,
			[ $this, 'render_page' ]
		);
	}

	// -------------------------------------------------------------------------
	// Settings registration
	// -------------------------------------------------------------------------

	public function register_settings(): void {
		register_setting( 'slpl_settings_group', 'slpl_client_id',         [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'slpl_settings_group', 'slpl_client_secret',     [ 'sanitize_callback' => 'sanitize_text_field' ] );
		register_setting( 'slpl_settings_group', 'slpl_auto_post_default', [ 'sanitize_callback' => 'rest_sanitize_boolean' ] );
	}

	// -------------------------------------------------------------------------
	// OAuth callback
	// -------------------------------------------------------------------------

	public function handle_oauth_callback(): void {
		if ( ! isset( $_GET['page'], $_GET['code'] ) ) {
			return;
		}
		if ( $_GET['page'] !== $this->page_slug ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$state = sanitize_text_field( $_GET['state'] ?? '' );
		if ( ! wp_verify_nonce( $state, 'slpl_oauth_state' ) ) {
			set_transient( 'slpl_notice', [ 'type' => 'error', 'message' => 'OAuth state mismatch. Please try connecting again.' ], 60 );
			wp_safe_redirect( $this->settings_url() );
			exit;
		}

		$code   = sanitize_text_field( $_GET['code'] );
		$api    = new SLPL_API();
		$result = $api->exchange_code_for_token( $code, $this->redirect_uri() );

		if ( is_wp_error( $result ) ) {
			set_transient( 'slpl_notice', [ 'type' => 'error', 'message' => 'LinkedIn connection failed: ' . $result->get_error_message() ], 60 );
		} else {
			$name = get_option( 'slpl_person_name', 'your LinkedIn account' );
			set_transient( 'slpl_notice', [ 'type' => 'success', 'message' => 'Connected to LinkedIn as ' . esc_html( $name ) . '.' ], 60 );
		}

		wp_safe_redirect( $this->settings_url() );
		exit;
	}

	// -------------------------------------------------------------------------
	// Admin notices
	// -------------------------------------------------------------------------

	public function admin_notices(): void {
		$notice = get_transient( 'slpl_notice' );
		if ( ! $notice ) {
			return;
		}
		delete_transient( 'slpl_notice' );
		$class = ( 'error' === $notice['type'] ) ? 'notice-error' : 'notice-success';
		printf(
			'<div class="notice %s is-dismissible"><p>%s</p></div>',
			esc_attr( $class ),
			esc_html( $notice['message'] )
		);
	}

	// -------------------------------------------------------------------------
	// Settings page render
	// -------------------------------------------------------------------------

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$api       = new SLPL_API();
		$connected = $api->is_connected();
		$name      = get_option( 'slpl_person_name', '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Simple LinkedIn Poster Lite Settings', 'simple-linkedin-poster-lite' ); ?></h1>

			<!-- Connection status -->
			<div class="slpl-connection-status" style="margin: 16px 0; padding: 12px 16px; background: <?php echo $connected ? '#edfaee' : '#fef8ee'; ?>; border-left: 4px solid <?php echo $connected ? '#2ecc71' : '#f39c12'; ?>;">
				<?php if ( $connected ) : ?>
					<strong>&#10003; <?php esc_html_e( 'Connected', 'simple-linkedin-poster-lite' ); ?></strong>
					<?php esc_html_e( 'as', 'simple-linkedin-poster-lite' ); ?> <strong><?php echo esc_html( $name ); ?></strong>
					&nbsp;&mdash;&nbsp;
					<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'page' => $this->page_slug, 'slpl_disconnect' => '1' ], admin_url( 'options-general.php' ) ), 'slpl_disconnect' ) ); ?>"><?php esc_html_e( 'Disconnect', 'simple-linkedin-poster-lite' ); ?></a>
				<?php else : ?>
					<strong>&#9888; <?php esc_html_e( 'Not connected.', 'simple-linkedin-poster-lite' ); ?></strong>
					<?php esc_html_e( 'Enter your credentials below and click Connect to LinkedIn.', 'simple-linkedin-poster-lite' ); ?>
				<?php endif; ?>
			</div>

			<?php $this->maybe_disconnect(); ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'slpl_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="slpl_client_id"><?php esc_html_e( 'LinkedIn Client ID', 'simple-linkedin-poster-lite' ); ?></label></th>
						<td>
							<input type="text" id="slpl_client_id" name="slpl_client_id"
								value="<?php echo esc_attr( get_option( 'slpl_client_id', '' ) ); ?>"
								class="regular-text" autocomplete="off" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="slpl_client_secret"><?php esc_html_e( 'LinkedIn Client Secret', 'simple-linkedin-poster-lite' ); ?></label></th>
						<td>
							<input type="password" id="slpl_client_secret" name="slpl_client_secret"
								value="<?php echo esc_attr( get_option( 'slpl_client_secret', '' ) ); ?>"
								class="regular-text" autocomplete="off" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Redirect URI', 'simple-linkedin-poster-lite' ); ?></th>
						<td>
							<code><?php echo esc_html( $this->redirect_uri() ); ?></code>
							<p class="description">
								<?php
								printf(
									/* translators: %s: LinkedIn developers URL */
									esc_html__( 'Copy this exactly into the Authorized Redirect URLs field of your LinkedIn app at %s.', 'simple-linkedin-poster-lite' ),
									'<a href="https://www.linkedin.com/developers/apps" target="_blank">linkedin.com/developers/apps</a>'
								);
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Auto-post default', 'simple-linkedin-poster-lite' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="slpl_auto_post_default" value="1"
									<?php checked( 1, get_option( 'slpl_auto_post_default', 0 ) ); ?> />
								<?php esc_html_e( 'Pre-tick "Auto-post to LinkedIn" on new posts', 'simple-linkedin-poster-lite' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'You can override this per-post in the Simple LinkedIn Poster Lite meta box.', 'simple-linkedin-poster-lite' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( esc_html__( 'Save Settings', 'simple-linkedin-poster-lite' ) ); ?>
			</form>

			<?php if ( get_option( 'slpl_client_id' ) && get_option( 'slpl_client_secret' ) ) : ?>
				<hr />
				<h2><?php esc_html_e( 'LinkedIn Connection', 'simple-linkedin-poster-lite' ); ?></h2>
				<p>
					<a href="<?php echo esc_url( $api->get_auth_url( $this->redirect_uri() ) ); ?>" class="button button-primary">
						<?php echo $connected ? esc_html__( 'Re-connect LinkedIn', 'simple-linkedin-poster-lite' ) : esc_html__( 'Connect to LinkedIn', 'simple-linkedin-poster-lite' ); ?>
					</a>
				</p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Save your Client ID and Client Secret first to enable the Connect button.', 'simple-linkedin-poster-lite' ); ?></p>
			<?php endif; ?>

		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Disconnect
	// -------------------------------------------------------------------------

	private function maybe_disconnect(): void {
		if ( ! isset( $_GET['slpl_disconnect'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'slpl_disconnect' ) ) {
			return;
		}
		delete_option( 'slpl_access_token' );
		delete_option( 'slpl_token_expires' );
		delete_option( 'slpl_person_urn' );
		delete_option( 'slpl_person_name' );
		set_transient( 'slpl_notice', [ 'type' => 'success', 'message' => 'Disconnected from LinkedIn.' ], 60 );
		wp_safe_redirect( $this->settings_url() );
		exit;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	public function redirect_uri(): string {
		return admin_url( 'options-general.php?page=' . $this->page_slug );
	}

	private function settings_url(): string {
		return admin_url( 'options-general.php?page=' . $this->page_slug );
	}
}
