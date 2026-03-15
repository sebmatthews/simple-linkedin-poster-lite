<?php
/**
 * Post meta box for Simple LinkedIn Poster Lite.
 *
 * Adds a "Simple LinkedIn Poster Lite" panel to the standard WordPress post editor.
 * Works with Divi's backend editor (WP admin) — not available in Divi's
 * front-end visual builder, which is expected behaviour.
 *
 * @package SimpleLinkedInPosterLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SLPL_Meta_Box {

	public function __construct() {
		add_action( 'add_meta_boxes',        [ $this, 'register' ] );
		add_action( 'save_post',             [ $this, 'save' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
		add_action( 'wp_ajax_slpl_post_now', [ $this, 'ajax_post_now' ] );
	}

	// -------------------------------------------------------------------------
	// Registration
	// -------------------------------------------------------------------------

	public function register(): void {
		add_meta_box(
			'slpl_meta_box',
			esc_html__( 'Simple LinkedIn Poster Lite', 'simple-linkedin-poster-lite' ),
			[ $this, 'render' ],
			'post',
			'normal',
			'high'
		);
	}

	// -------------------------------------------------------------------------
	// Render
	// -------------------------------------------------------------------------

	public function render( WP_Post $post ): void {
		wp_nonce_field( 'slpl_meta_box_save', 'slpl_nonce' );

		$intro_text = get_post_meta( $post->ID, '_slpl_intro_text', true );
		$auto_post  = get_post_meta( $post->ID, '_slpl_auto_post', true );
		$posted_at  = get_post_meta( $post->ID, '_slpl_posted_at', true );
		$last_error = get_post_meta( $post->ID, '_slpl_last_error', true );

		// Default auto-post to site-wide setting for new posts.
		if ( '' === $auto_post && 'auto-draft' === $post->post_status ) {
			$auto_post = get_option( 'slpl_auto_post_default', 0 ) ? '1' : '0';
		}

		$api       = new SLPL_API();
		$connected = $api->is_connected();
		?>
		<div id="slpl-meta-box">

			<?php if ( ! $connected ) : ?>
				<p class="slpl-notice slpl-notice--warn">
					&#9888; <?php
					printf(
						/* translators: %s: settings page URL */
						esc_html__( 'LinkedIn is not connected. Go to %s to connect your account.', 'simple-linkedin-poster-lite' ),
						'<a href="' . esc_url( admin_url( 'options-general.php?page=simple-linkedin-poster-lite' ) ) . '">' . esc_html__( 'Settings &rsaquo; Simple LinkedIn Poster Lite', 'simple-linkedin-poster-lite' ) . '</a>'
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( $posted_at ) : ?>
				<p class="slpl-notice slpl-notice--success">
					&#10003; <?php
					printf(
						/* translators: %s: date and time of posting */
						esc_html__( 'Posted to LinkedIn on %s', 'simple-linkedin-poster-lite' ),
						esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $posted_at ) ) )
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( $last_error ) : ?>
				<p class="slpl-notice slpl-notice--error">
					&#10005; <?php
					printf(
						/* translators: %s: error message */
						esc_html__( 'Last attempt failed: %s', 'simple-linkedin-poster-lite' ),
						esc_html( $last_error )
					);
					?>
				</p>
			<?php endif; ?>

			<!-- Intro text -->
			<div class="slpl-field">
				<label for="slpl_intro_text"><strong><?php esc_html_e( 'LinkedIn intro text', 'simple-linkedin-poster-lite' ); ?></strong></label>
				<p class="description"><?php esc_html_e( 'This appears above the post title and link card on LinkedIn.', 'simple-linkedin-poster-lite' ); ?></p>
				<textarea
					id="slpl_intro_text"
					name="slpl_intro_text"
					rows="5"
					style="width:100%; margin-top:6px;"
					placeholder="<?php esc_attr_e( 'Write your LinkedIn intro here…', 'simple-linkedin-poster-lite' ); ?>"><?php echo esc_textarea( $intro_text ); ?></textarea>
				<p class="description" style="text-align:right; margin-top:2px;">
					<span id="slpl-char-count">0</span> <?php esc_html_e( 'characters', 'simple-linkedin-poster-lite' ); ?>
				</p>
			</div>

			<!-- Auto-post toggle -->
			<div class="slpl-field" style="margin-top:12px;">
				<label>
					<input type="checkbox" id="slpl_auto_post" name="slpl_auto_post" value="1"
						<?php checked( '1', $auto_post ); ?>
						<?php disabled( ! $connected ); ?> />
					<strong><?php esc_html_e( 'Auto-post to LinkedIn when published', 'simple-linkedin-poster-lite' ); ?></strong>
				</label>
				<p class="description"><?php esc_html_e( 'Only fires once, on first publish. Has no effect if already posted.', 'simple-linkedin-poster-lite' ); ?></p>
			</div>

			<!-- Manual post button -->
			<div class="slpl-field" style="margin-top:16px;">
				<?php
				$is_repost    = ! empty( $posted_at );
				$btn_label    = $is_repost
					? esc_html__( 'Re-post to LinkedIn', 'simple-linkedin-poster-lite' )
					: esc_html__( 'Post to LinkedIn Now', 'simple-linkedin-poster-lite' );
				$btn_class    = $is_repost ? 'button' : 'button button-primary';
				$posted_label = $is_repost
					? date_i18n( get_option( 'date_format' ) . ' \a\t ' . get_option( 'time_format' ), strtotime( $posted_at ) )
					: '';
				?>
				<button type="button" id="slpl-post-now"
					class="<?php echo esc_attr( $btn_class ); ?>"
					data-post-id="<?php echo esc_attr( $post->ID ); ?>"
					data-repost="<?php echo $is_repost ? 'true' : 'false'; ?>"
					data-posted-at="<?php echo esc_attr( $posted_label ); ?>"
					<?php disabled( ! $connected || 'publish' !== $post->post_status ); ?>>
					<?php echo esc_html( $btn_label ); ?>
				</button>
				<?php if ( 'publish' !== $post->post_status ) : ?>
					<span class="description">&nbsp;(<?php esc_html_e( 'publish the post first', 'simple-linkedin-poster-lite' ); ?>)</span>
				<?php endif; ?>
				<span id="slpl-post-result" style="margin-left:10px;"></span>
			</div>

		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Save meta
	// -------------------------------------------------------------------------

	public function save( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['slpl_nonce'] ) || ! wp_verify_nonce( $_POST['slpl_nonce'], 'slpl_meta_box_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( 'post' !== $post->post_type ) {
			return;
		}

		$intro_text = isset( $_POST['slpl_intro_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['slpl_intro_text'] ) ) : '';
		update_post_meta( $post_id, '_slpl_intro_text', $intro_text );

		$auto_post = isset( $_POST['slpl_auto_post'] ) ? '1' : '0';
		update_post_meta( $post_id, '_slpl_auto_post', $auto_post );
	}

	// -------------------------------------------------------------------------
	// AJAX: post now
	// -------------------------------------------------------------------------

	public function ajax_post_now(): void {
		check_ajax_referer( 'slpl_post_now', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( esc_html__( 'Insufficient permissions.', 'simple-linkedin-poster-lite' ) );
		}

		$post_id = (int) ( $_POST['post_id'] ?? 0 );
		if ( ! $post_id ) {
			wp_send_json_error( esc_html__( 'Invalid post ID.', 'simple-linkedin-poster-lite' ) );
		}

		$poster = new SLPL_Poster();
		$result = $poster->post_to_linkedin( $post_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		$posted_at_label = date_i18n(
			get_option( 'date_format' ) . ' \a\t ' . get_option( 'time_format' ),
			current_time( 'timestamp' )
		);

		wp_send_json_success( [
			'message'   => esc_html__( 'Posted successfully!', 'simple-linkedin-poster-lite' ),
			'posted_at' => $posted_at_label,
		] );
	}

	// -------------------------------------------------------------------------
	// Enqueue scripts / styles
	// -------------------------------------------------------------------------

	public function enqueue( string $hook ): void {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style(
			'slpl-admin',
			SLPL_PLUGIN_URL . 'assets/css/admin.css',
			[],
			SLPL_VERSION
		);

		wp_enqueue_script(
			'slpl-admin',
			SLPL_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery' ],
			SLPL_VERSION,
			true
		);

		wp_localize_script( 'slpl-admin', 'slplData', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'slpl_post_now' ),
		] );
	}
}
