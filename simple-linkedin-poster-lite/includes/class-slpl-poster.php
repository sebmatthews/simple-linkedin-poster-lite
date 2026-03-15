<?php
/**
 * Orchestrates posting a WordPress post to LinkedIn.
 *
 * Handles:
 *  - Auto-post on first publish (via transition_post_status)
 *  - Image resize to LinkedIn-recommended dimensions (1200 × 627)
 *  - Image upload to LinkedIn
 *  - Post creation via SLPL_API
 *
 * @package SimpleLinkedInPosterLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SLPL_Poster {

	// LinkedIn-recommended article thumbnail dimensions.
	const IMAGE_WIDTH  = 1200;
	const IMAGE_HEIGHT = 627;

	public function __construct() {
		add_action( 'transition_post_status', [ $this, 'maybe_auto_post' ], 10, 3 );
	}

	// -------------------------------------------------------------------------
	// Auto-post hook
	// -------------------------------------------------------------------------

	/**
	 * Fires when a post status changes. Posts to LinkedIn if:
	 *  - The post just became 'publish' for the first time.
	 *  - The auto-post meta flag is set.
	 *  - The post has not already been posted.
	 *
	 * @param string  $new_status
	 * @param string  $old_status
	 * @param WP_Post $post
	 */
	public function maybe_auto_post( string $new_status, string $old_status, WP_Post $post ): void {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		if ( 'post' !== $post->post_type ) {
			return;
		}

		$auto_post = get_post_meta( $post->ID, '_slpl_auto_post', true );
		if ( '1' !== $auto_post ) {
			return;
		}

		// Don't double-post.
		if ( get_post_meta( $post->ID, '_slpl_posted_at', true ) ) {
			return;
		}

		$this->post_to_linkedin( $post->ID );
	}

	// -------------------------------------------------------------------------
	// Core posting logic
	// -------------------------------------------------------------------------

	/**
	 * Prepares and sends the LinkedIn post for a given WordPress post.
	 *
	 * @param int $post_id
	 * @return true|WP_Error
	 */
	public function post_to_linkedin( int $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'slpl_no_post', esc_html__( 'Post not found.', 'simple-linkedin-poster-lite' ) );
		}

		$api = new SLPL_API();
		if ( ! $api->is_connected() ) {
			return new WP_Error( 'slpl_not_connected', esc_html__( 'LinkedIn is not connected. Visit Settings > Simple LinkedIn Poster Lite.', 'simple-linkedin-poster-lite' ) );
		}

		$intro_text = get_post_meta( $post_id, '_slpl_intro_text', true );
		if ( empty( trim( $intro_text ) ) ) {
			return new WP_Error( 'slpl_no_intro', esc_html__( 'Please add a LinkedIn intro text before posting.', 'simple-linkedin-poster-lite' ) );
		}

		$article_url   = get_permalink( $post_id );
		$article_title = get_the_title( $post_id );

		// Attempt to upload the featured image.
		$image_urn  = null;
		$temp_image = null;

		$thumbnail_id = get_post_thumbnail_id( $post_id );
		if ( $thumbnail_id ) {
			$temp_image = $this->resize_image_for_linkedin( $thumbnail_id );
			if ( ! is_wp_error( $temp_image ) && $temp_image ) {
				$uploaded = $api->upload_image( $temp_image );
				if ( ! is_wp_error( $uploaded ) ) {
					$image_urn = $uploaded;
				}
				// Clean up temp file.
				wp_delete_file( $temp_image );
			}
		}

		// Create the LinkedIn post.
		$result = $api->create_post( $intro_text, $article_url, $article_title, $image_urn );

		if ( is_wp_error( $result ) ) {
			update_post_meta( $post_id, '_slpl_last_error', $result->get_error_message() );
			return $result;
		}

		// Record success.
		update_post_meta( $post_id, '_slpl_posted_at', current_time( 'mysql' ) );
		delete_post_meta( $post_id, '_slpl_last_error' );

		return true;
	}

	// -------------------------------------------------------------------------
	// Image resizing
	// -------------------------------------------------------------------------

	/**
	 * Resizes the featured image to 1200×627 (cropped) and saves it to a temp file.
	 *
	 * @param int $attachment_id
	 * @return string|WP_Error Absolute path to the temp resized image.
	 */
	private function resize_image_for_linkedin( int $attachment_id ) {
		$image_path = get_attached_file( $attachment_id );
		if ( ! $image_path || ! file_exists( $image_path ) ) {
			return new WP_Error( 'slpl_image_missing', esc_html__( 'Featured image file not found.', 'simple-linkedin-poster-lite' ) );
		}

		$editor = wp_get_image_editor( $image_path );
		if ( is_wp_error( $editor ) ) {
			return $editor;
		}

		$resize = $editor->resize( self::IMAGE_WIDTH, self::IMAGE_HEIGHT, true );
		if ( is_wp_error( $resize ) ) {
			return $resize;
		}

		$upload_dir = wp_upload_dir();
		$temp_path  = trailingslashit( $upload_dir['basedir'] ) . 'slpl-tmp-' . $attachment_id . '-' . time() . '.jpg';

		$saved = $editor->save( $temp_path, 'image/jpeg' );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return $saved['path'];
	}
}
