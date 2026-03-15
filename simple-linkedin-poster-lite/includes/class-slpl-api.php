<?php
/**
 * LinkedIn API wrapper.
 *
 * Handles OAuth token exchange, profile fetch, image upload, and post creation
 * using the LinkedIn versioned REST API.
 *
 * @package SimpleLinkedInPosterLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SLPL_API {

	const AUTH_URL    = 'https://www.linkedin.com/oauth/v2/authorization';
	const TOKEN_URL   = 'https://www.linkedin.com/oauth/v2/accessToken';
	const API_BASE    = 'https://api.linkedin.com';
	const API_VERSION = '202401';

	private string $client_id;
	private string $client_secret;
	private string $access_token;

	public function __construct() {
		$this->client_id     = get_option( 'slpl_client_id', '' );
		$this->client_secret = get_option( 'slpl_client_secret', '' );
		$this->access_token  = get_option( 'slpl_access_token', '' );
	}

	// -------------------------------------------------------------------------
	// OAuth
	// -------------------------------------------------------------------------

	/**
	 * Returns the LinkedIn authorisation URL to redirect the user to.
	 *
	 * @param string $redirect_uri
	 * @return string
	 */
	public function get_auth_url( string $redirect_uri ): string {
		$params = [
			'response_type' => 'code',
			'client_id'     => $this->client_id,
			'redirect_uri'  => $redirect_uri,
			'scope'         => 'openid profile w_member_social',
			'state'         => wp_create_nonce( 'slpl_oauth_state' ),
		];
		return self::AUTH_URL . '?' . http_build_query( $params );
	}

	/**
	 * Exchanges an authorisation code for an access token and stores it.
	 *
	 * @param string $code
	 * @param string $redirect_uri
	 * @return true|WP_Error
	 */
	public function exchange_code_for_token( string $code, string $redirect_uri ) {
		$response = wp_remote_post( self::TOKEN_URL, [
			'body' => [
				'grant_type'    => 'authorization_code',
				'code'          => $code,
				'redirect_uri'  => $redirect_uri,
				'client_id'     => $this->client_id,
				'client_secret' => $this->client_secret,
			],
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['access_token'] ) ) {
			$msg = $body['error_description'] ?? ( $body['message'] ?? 'Failed to retrieve access token.' );
			return new WP_Error( 'slpl_token_error', $msg );
		}

		update_option( 'slpl_access_token', $body['access_token'] );
		update_option( 'slpl_token_expires', time() + (int) ( $body['expires_in'] ?? 5184000 ) );
		$this->access_token = $body['access_token'];

		return $this->fetch_and_store_profile();
	}

	/**
	 * Fetches the LinkedIn profile and saves the person URN to options.
	 *
	 * @return true|WP_Error
	 */
	public function fetch_and_store_profile() {
		$response = wp_remote_get( self::API_BASE . '/v2/userinfo', [
			'headers' => $this->get_bearer_headers(),
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['sub'] ) ) {
			return new WP_Error( 'slpl_profile_error', 'Could not retrieve LinkedIn profile.' );
		}

		$person_urn = 'urn:li:person:' . $body['sub'];
		update_option( 'slpl_person_urn', $person_urn );
		update_option( 'slpl_person_name', trim( ( $body['given_name'] ?? '' ) . ' ' . ( $body['family_name'] ?? '' ) ) );

		return true;
	}

	// -------------------------------------------------------------------------
	// Image upload
	// -------------------------------------------------------------------------

	/**
	 * Uploads a local image file to LinkedIn and returns the image URN.
	 *
	 * @param string $image_path Absolute path to the (resized) image file.
	 * @return string|WP_Error  LinkedIn image URN on success.
	 */
	public function upload_image( string $image_path ) {
		$person_urn = get_option( 'slpl_person_urn', '' );

		// Step 1: Initialise the upload.
		$init_response = wp_remote_post(
			self::API_BASE . '/rest/images?action=initializeUpload',
			[
				'headers' => array_merge(
					$this->get_rest_headers(),
					[ 'Content-Type' => 'application/json' ]
				),
				'body'    => wp_json_encode( [
					'initializeUploadRequest' => [
						'owner' => $person_urn,
					],
				] ),
				'timeout' => 20,
			]
		);

		if ( is_wp_error( $init_response ) ) {
			return $init_response;
		}

		$init_body  = json_decode( wp_remote_retrieve_body( $init_response ), true );
		$upload_url = $init_body['value']['uploadUrl'] ?? null;
		$image_urn  = $init_body['value']['image']     ?? null;

		if ( ! $upload_url || ! $image_urn ) {
			return new WP_Error( 'slpl_image_init_error', 'LinkedIn did not return an upload URL.' );
		}

		// Step 2: Read image data using WP_Filesystem.
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		WP_Filesystem();
		global $wp_filesystem;

		$image_data = $wp_filesystem->get_contents( $image_path );
		if ( false === $image_data ) {
			return new WP_Error( 'slpl_image_read_error', 'Could not read image file: ' . $image_path );
		}

		// Step 3: PUT the binary image data.
		$upload_response = wp_remote_request( $upload_url, [
			'method'  => 'PUT',
			'headers' => [ 'Content-Type' => 'application/octet-stream' ],
			'body'    => $image_data,
			'timeout' => 60,
		] );

		if ( is_wp_error( $upload_response ) ) {
			return $upload_response;
		}

		$code = wp_remote_retrieve_response_code( $upload_response );
		if ( $code < 200 || $code > 299 ) {
			return new WP_Error( 'slpl_image_upload_error', 'Image upload failed (HTTP ' . $code . ').' );
		}

		return $image_urn;
	}

	// -------------------------------------------------------------------------
	// Post creation
	// -------------------------------------------------------------------------

	/**
	 * Creates a LinkedIn post with an article card (title + URL + optional thumbnail).
	 *
	 * @param string      $commentary    The intro text shown above the card.
	 * @param string      $article_url   Canonical URL of the blog post.
	 * @param string      $article_title Post title.
	 * @param string|null $image_urn     LinkedIn image URN, or null to omit thumbnail.
	 * @return true|WP_Error
	 */
	public function create_post( string $commentary, string $article_url, string $article_title, ?string $image_urn = null ) {
		$person_urn = get_option( 'slpl_person_urn', '' );

		$article = [
			'source' => $article_url,
			'title'  => $article_title,
		];
		if ( $image_urn ) {
			$article['thumbnail'] = $image_urn;
		}

		$payload = [
			'author'       => $person_urn,
			'commentary'   => $commentary,
			'visibility'   => 'PUBLIC',
			'distribution' => [
				'feedDistribution'               => 'MAIN_FEED',
				'targetEntities'                 => [],
				'thirdPartyDistributionChannels' => [],
			],
			'content'      => [
				'article' => $article,
			],
			'lifecycleState'            => 'PUBLISHED',
			'isReshareDisabledByAuthor' => false,
		];

		$response = wp_remote_post( self::API_BASE . '/rest/posts', [
			'headers' => array_merge(
				$this->get_rest_headers(),
				[ 'Content-Type' => 'application/json' ]
			),
			'body'    => wp_json_encode( $payload ),
			'timeout' => 30,
		] );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 201 === $code ) {
			return true;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$msg  = $body['message'] ?? ( $body['error'] ?? 'LinkedIn post failed (HTTP ' . $code . ').' );
		return new WP_Error( 'slpl_post_error', $msg );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Returns true if the plugin is connected to a LinkedIn account.
	 *
	 * @return bool
	 */
	public function is_connected(): bool {
		return ! empty( $this->access_token ) && ! empty( get_option( 'slpl_person_urn', '' ) );
	}

	/**
	 * @return array<string, string>
	 */
	private function get_bearer_headers(): array {
		return [
			'Authorization' => 'Bearer ' . $this->access_token,
		];
	}

	/**
	 * @return array<string, string>
	 */
	private function get_rest_headers(): array {
		return [
			'Authorization'             => 'Bearer ' . $this->access_token,
			'LinkedIn-Version'          => self::API_VERSION,
			'X-Restli-Protocol-Version' => '2.0.0',
		];
	}
}
