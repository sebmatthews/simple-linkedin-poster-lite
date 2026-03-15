<?php
/**
 * Uninstall routine for Simple LinkedIn Poster Lite.
 *
 * Removes all plugin options and post meta when the plugin is deleted
 * via the WordPress admin (Plugins > Delete). This does NOT run on deactivation.
 *
 * @package SimpleLinkedInPosterLite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// -------------------------------------------------------------------------
// Remove plugin options.
// -------------------------------------------------------------------------
$options = [
	'slpl_client_id',
	'slpl_client_secret',
	'slpl_access_token',
	'slpl_token_expires',
	'slpl_person_urn',
	'slpl_person_name',
	'slpl_auto_post_default',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

// -------------------------------------------------------------------------
// Remove all post meta created by the plugin.
// -------------------------------------------------------------------------
$meta_keys = [
	'_slpl_intro_text',
	'_slpl_auto_post',
	'_slpl_posted_at',
	'_slpl_last_error',
];

foreach ( $meta_keys as $key ) {
	delete_post_meta_by_key( $key );
}

// -------------------------------------------------------------------------
// Remove any transients.
// -------------------------------------------------------------------------
delete_transient( 'slpl_notice' );
