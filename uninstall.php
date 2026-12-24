<?php
/**
 * Uninstall KH Author Suite.
 *
 * Removes plugin options. Short story posts and their meta are left in place
 * so authors do not lose manuscripts if they delete the plugin by accident.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'kh_author_suite_settings' );
delete_option( 'kh_author_suite_stories_slug' );
