<?php
/**
 * Plugin Name: Simple LinkedIn Poster Lite
 * Plugin URI:  https://sebmatthews.net/software-plugins/
 * Description: Push WordPress posts to your LinkedIn personal profile with a custom intro, featured image, and link.
 * Version:     1.0.0
 * Author:      Seb Matthews
 * Author URI:  https://sebmatthews.net/
 * Text Domain: simple-linkedin-poster-lite
 * License:     GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SLPL_VERSION',     '1.0.0' );
define( 'SLPL_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'SLPL_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'SLPL_PLUGIN_FILE', __FILE__ );

require_once SLPL_PLUGIN_DIR . 'includes/class-slpl-api.php';
require_once SLPL_PLUGIN_DIR . 'includes/class-slpl-settings.php';
require_once SLPL_PLUGIN_DIR . 'includes/class-slpl-meta-box.php';
require_once SLPL_PLUGIN_DIR . 'includes/class-slpl-poster.php';

/**
 * Initialise all plugin classes.
 */
function slpl_init(): void {
	new SLPL_Settings();
	new SLPL_Meta_Box();
	new SLPL_Poster();
}
add_action( 'plugins_loaded', 'slpl_init' );

/**
 * Register post meta fields so they are readable and writable
 * via the WordPress REST API (wp/v2/posts).
 *
 * Requires authentication with edit_posts capability
 * (e.g. an Application Password).
 */
function slpl_register_meta(): void {
	$common = [
		'object_subtype' => 'post',
		'single'         => true,
		'auth_callback'  => function () {
			return current_user_can( 'edit_posts' );
		},
	];

	register_post_meta( 'post', '_slpl_intro_text', array_merge( $common, [
		'type'        => 'string',
		'description' => 'LinkedIn intro text for Simple LinkedIn Poster Lite.',
		'show_in_rest' => true,
	] ) );

	register_post_meta( 'post', '_slpl_auto_post', array_merge( $common, [
		'type'        => 'string',
		'description' => 'Auto-post to LinkedIn on publish (1 or 0).',
		'show_in_rest' => true,
	] ) );
}
add_action( 'init', 'slpl_register_meta' );

/**
 * Add a Settings link to the plugin's row on the Plugins page.
 * Appears as: Settings | Deactivate
 */
function slpl_action_links( array $links ): array {
	$settings = '<a href="' . esc_url( admin_url( 'options-general.php?page=simple-linkedin-poster-lite' ) ) . '">' . esc_html__( 'Settings', 'simple-linkedin-poster-lite' ) . '</a>';
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'slpl_action_links' );
