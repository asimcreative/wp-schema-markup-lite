<?php
/**
 * Uninstall: remove the plugin's settings and per-post toggles.
 *
 * FAQ blocks stay in post content; without the plugin they render nothing,
 * and the questions remain in the block attributes if it is installed again.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove data for the current site.
 *
 * @return void
 */
function wpsml_uninstall_site() {
	delete_option( 'wpsml_settings' );
	delete_post_meta_by_key( '_wpsml_disable' );
}

if ( is_multisite() ) {
	$wpsml_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wpsml_site_ids as $wpsml_site_id ) {
		switch_to_blog( (int) $wpsml_site_id );
		wpsml_uninstall_site();
		restore_current_blog();
	}
} else {
	wpsml_uninstall_site();
}
