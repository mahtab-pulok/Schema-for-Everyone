<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Saved data is removed only if "Delete all plugin data when the plugin is deleted"
 * is ticked in Settings > Schema for Everyone > Import/Export.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function sfe_uninstall_site() {
	if ( ! get_option( 'sfe_delete_data' ) ) {
		return;
	}
	foreach ( array( 'sfe_settings', 'sfe_archive_schemas', 'sfe_global_schemas', 'sfe_custom_templates', 'sfe_archive_global_off', 'sfe_delete_data' ) as $option ) {
		delete_option( $option );
	}
	foreach ( array( 'post', 'term', 'user' ) as $type ) {
		delete_metadata( $type, 0, '_sfe_schemas', '', true );
		delete_metadata( $type, 0, '_sfe_global_off', '', true );
	}
	delete_metadata( 'user', 0, 'sfe_conflict_dismissed', '', true );
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_sfe\\_tools\\_notice\\_%' OR option_name LIKE '\\_transient\\_timeout\\_sfe\\_tools\\_notice\\_%'" ); // phpcs:ignore WordPress.DB
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $sfe_blog_id ) {
		switch_to_blog( $sfe_blog_id );
		sfe_uninstall_site();
		restore_current_blog();
	}
} else {
	sfe_uninstall_site();
}
