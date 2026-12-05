<?php
/**
 * Uninstall RudyQ SEO Fix
 *
 * Removes all plugin data: options, redirects, scan cache, and post meta.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Plugin options.
delete_option( 'rudyq_seo_fix_settings' );
delete_option( 'rudyq_seo_fix_last_scan' );
delete_option( 'rudyq_seo_fix_redirects' );

// Transients that may have been set.
delete_transient( 'rudyq_admin_notice' );

// Object cache keys used by the scanner (best-effort).
wp_cache_delete( 'rudyq_dup_titles', 'rudyq_seo_fix' );
wp_cache_delete( 'rudyq_dup_descriptions', 'rudyq_seo_fix' );

// Post meta written by this plugin.
$rudyq_seo_fix_meta_keys = array(
	'_rudyq_seo_title',
	'_rudyq_meta_description',
	'_rudyq_keyphrase',
	'_rudyq_schema_type',
);

global $wpdb;
foreach ( $rudyq_seo_fix_meta_keys as $rudyq_seo_fix_meta_key ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup
	$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => $rudyq_seo_fix_meta_key ) );
}

// Clear any leftover site options in multisite if present.
if ( is_multisite() ) {
	delete_site_option( 'rudyq_seo_fix_settings' );
	delete_site_option( 'rudyq_seo_fix_last_scan' );
	delete_site_option( 'rudyq_seo_fix_redirects' );
}
