<?php
/**
 * Uninstall: removes the plugin's data only when Reports › Settings › "Delete all reports, templates and settings"
 * is ticked (on each site of a network). The font cache is always removed: it can be rebuilt.
 *
 * @package Handover
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/** Cleans one site. */
function handover_uninstall_site() {
	global $wpdb;
	$uploads = wp_get_upload_dir();
	$cache   = empty( $uploads['basedir'] ) ? '' : $uploads['basedir'] . '/handover-cache';
	if ( $cache && is_dir( $cache ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( WP_Filesystem() ) {
			$GLOBALS['wp_filesystem']->delete( $cache, true );
		}
	}

	$settings = get_option( 'handover_settings' );
	if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
		return; // keep reports and templates
	}

	// Reports, templates and their meta and revisions, in batches.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall: bulk delete of the plugin's own rows
	do {
		$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'handover_report', 'handover_template' ) LIMIT 500" );
		if ( $ids ) {
			$ids  = array_map( 'intval', $ids );
			$in   = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			$revs = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_parent IN ( $in )", $ids ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in is only %d placeholders
			$all  = array_merge( $ids, array_map( 'intval', $revs ) );
			$in   = implode( ',', array_fill( 0, count( $all ), '%d' ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ( $in )", $all ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in is only %d placeholders
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID IN ( $in )", $all ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $in is only %d placeholders
		}
	} while ( $ids );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_handover_' ) . '%', $wpdb->esc_like( '_transient_timeout_handover_' ) . '%' ) );
	// phpcs:enable
	delete_option( 'handover_settings' );
	wp_cache_flush();
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $handover_site ) {
		switch_to_blog( $handover_site );
		handover_uninstall_site();
		restore_current_blog();
	}
} else {
	handover_uninstall_site();
}
