<?php
/**
 * Subscription storage in a custom table.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Table: {prefix}bisn_subscriptions.
 */
class Store {

	const DB_VERSION = '1';

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bisn_subscriptions';
	}

	/**
	 * Create or upgrade the table when the stored schema version differs.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( 'bisn_db_version' ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				product_id bigint(20) unsigned NOT NULL,
				email varchar(190) NOT NULL,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				status varchar(20) NOT NULL DEFAULT 'waiting',
				token char(32) NOT NULL,
				created_at datetime NOT NULL,
				sent_at datetime NULL DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY product_status (product_id,status),
				KEY email (email),
				KEY token (token)
			) {$charset};"
		);
		update_option( 'bisn_db_version', self::DB_VERSION, false );
	}

	/**
	 * Add a subscription.
	 *
	 * @param int    $product_id Product or variation id.
	 * @param string $email      Email.
	 * @param int    $user_id    User id or 0.
	 * @return int|false New id.
	 */
	public static function add( $product_id, $email, $user_id = 0 ) {
		global $wpdb;
		$ok = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'product_id' => (int) $product_id,
				'email'      => strtolower( $email ),
				'user_id'    => (int) $user_id,
				'status'     => 'waiting',
				'token'      => wp_generate_password( 32, false, false ),
				'created_at' => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%d', '%s', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Whether an email already waits for a product.
	 *
	 * @param int    $product_id Product id.
	 * @param string $email      Email.
	 * @return bool
	 */
	public static function is_waiting( $product_id, $email ) {
		global $wpdb;
		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT id FROM %i WHERE product_id = %d AND email = %s AND status = 'waiting' LIMIT 1", self::table(), $product_id, strtolower( $email ) )
		);
	}

	/**
	 * Waiting subscriptions for a product.
	 *
	 * @param int $product_id Product id.
	 * @param int $limit      Max rows.
	 * @return object[]
	 */
	public static function waiting( $product_id, $limit = 50 ) {
		global $wpdb;
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM %i WHERE product_id = %d AND status = 'waiting' ORDER BY id ASC LIMIT %d", self::table(), $product_id, $limit )
		);
	}

	/**
	 * Number waiting for a product.
	 *
	 * @param int $product_id Product id.
	 * @return int
	 */
	public static function count_waiting( $product_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE product_id = %d AND status = 'waiting'", self::table(), $product_id )
		);
	}

	/**
	 * Set a subscription's status.
	 *
	 * @param int    $id     Id.
	 * @param string $status waiting, sent, unsubscribed.
	 */
	public static function set_status( $id, $status ) {
		global $wpdb;
		$data = array( 'status' => $status );
		if ( 'sent' === $status ) {
			$data['sent_at'] = current_time( 'mysql', true );
		}
		$wpdb->update( self::table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Find by unsubscribe token.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	public static function by_token( $token ) {
		global $wpdb;
		return $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare( "SELECT * FROM %i WHERE token = %s LIMIT 1", self::table(), $token )
		);
	}

	/**
	 * Delete rows.
	 *
	 * @param int[] $ids Ids.
	 * @return int Rows deleted.
	 */
	public static function delete( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return 0;
		}
		$deleted = 0;
		foreach ( $ids as $id ) {
			$deleted += (int) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return $deleted;
	}

	/**
	 * Paged list for the admin screen.
	 *
	 * @param array $args status, search, per_page, page, orderby, order.
	 * @return array rows, total.
	 */
	public static function query( $args ) {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array( self::table() );
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['product_id'] ) ) {
			$where[]  = 'product_id = %d';
			$params[] = (int) $args['product_id'];
		}
		if ( ! empty( $args['search'] ) ) {
			$where[]  = 'email LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}
		$where_sql = implode( ' AND ', $where );
		$orderby   = in_array( isset( $args['orderby'] ) ? $args['orderby'] : '', array( 'created_at', 'email', 'status', 'product_id' ), true ) ? $args['orderby'] : 'created_at';
		$order     = isset( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ? 'ASC' : 'DESC';
		$per_page  = max( 1, (int) ( isset( $args['per_page'] ) ? $args['per_page'] : 20 ) );
		$offset    = max( 0, ( (int) ( isset( $args['page'] ) ? $args['page'] : 1 ) - 1 ) * $per_page );

		// $where_sql holds only fixed fragments with placeholders; the column and direction are whitelisted above.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Values are passed as an array matching the placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", $params ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE {$where_sql} ORDER BY %i {$order}, id DESC LIMIT %d OFFSET %d", array_merge( $params, array( $orderby, $per_page, $offset ) ) ) );
		// phpcs:enable
		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}

	/**
	 * Counts per status.
	 *
	 * @return array status => count.
	 */
	public static function status_counts() {
		global $wpdb;
		$out = array(
			'waiting'      => 0,
			'sent'         => 0,
			'unsubscribed' => 0,
		);
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS n FROM %i GROUP BY status', self::table() ) ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out[ $row->status ] = (int) $row->n;
		}
		return $out;
	}

	/**
	 * Products with the most people waiting.
	 *
	 * @param int $limit Max products.
	 * @return array product_id => count.
	 */
	public static function most_wanted( $limit = 5 ) {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT product_id, COUNT(*) AS n FROM %i WHERE status = 'waiting' GROUP BY product_id ORDER BY n DESC LIMIT %d", self::table(), $limit ) ) as $row ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$out[ (int) $row->product_id ] = (int) $row->n;
		}
		return $out;
	}

	/**
	 * All rows for export.
	 *
	 * @param string $status Optional status filter.
	 * @return object[]
	 */
	public static function all( $status = '' ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return $status
			? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id ASC', self::table(), $status ) )
			: $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', self::table() ) );
		// phpcs:enable
	}
}
