<?php
/**
 * Remove plugin options when the user opted in to data removal.
 *
 * @package AppWizards\BackInStockNotifications
 * Runs from the uninstall hook (see includes/freemius.php), so there is no root uninstall.php.
 */

defined( 'ABSPATH' ) || exit;

if ( 'yes' !== get_option( 'bisn_remove_data' ) ) {
	return;
}

global $wpdb;
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'bisn_' ) . '%'
	)
);

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bisn_subscriptions" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
delete_option( 'bisn_db_version' );

wp_cache_flush();
