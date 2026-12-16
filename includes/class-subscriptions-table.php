<?php
/**
 * List table for subscriptions.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Subscriptions table.
 */
class SubscriptionsTable extends \WP_List_Table {

	/**
	 * Set up.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'subscription',
				'plural'   => 'subscriptions',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'email'      => __( 'Email', 'appwizards-back-in-stock' ),
			'product_id' => __( 'Product', 'appwizards-back-in-stock' ),
			'status'     => __( 'Status', 'appwizards-back-in-stock' ),
			'created_at' => __( 'Signed up', 'appwizards-back-in-stock' ),
			'sent_at'    => __( 'Emailed', 'appwizards-back-in-stock' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'email'      => array( 'email', false ),
			'status'     => array( 'status', false ),
			'created_at' => array( 'created_at', true ),
		);
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'waiting'      => __( 'Waiting', 'appwizards-back-in-stock' ),
			'sent'         => __( 'Emailed', 'appwizards-back-in-stock' ),
			'unsubscribed' => __( 'Unsubscribed', 'appwizards-back-in-stock' ),
		);
	}

	/**
	 * Status filter links.
	 *
	 * @return array
	 */
	protected function get_views() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$counts  = Store::status_counts();
		$base    = admin_url( 'admin.php?page=' . SubscriptionsScreen::PAGE );
		$views   = array(
			'all' => sprintf( '<a href="%s"%s>%s <span class="count">(%d)</span></a>', esc_url( $base ), '' === $current ? ' class="current"' : '', esc_html__( 'All', 'appwizards-back-in-stock' ), array_sum( $counts ) ),
		);
		foreach ( self::statuses() as $key => $label ) {
			$views[ $key ] = sprintf( '<a href="%s"%s>%s <span class="count">(%d)</span></a>', esc_url( add_query_arg( 'status', $key, $base ) ), $key === $current ? ' class="current"' : '', esc_html( $label ), isset( $counts[ $key ] ) ? $counts[ $key ] : 0 );
		}
		return $views;
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array( 'delete' => __( 'Delete', 'appwizards-back-in-stock' ) );
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$per_page = 20;
		$result   = Store::query(
			array(
				'status'   => isset( $_GET['status'] ) && isset( self::statuses()[ sanitize_key( wp_unslash( $_GET['status'] ) ) ] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '',
				'search'   => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
				'orderby'  => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'created_at',
				'order'    => isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc',
				'per_page' => $per_page,
				'page'     => $this->get_pagenum(),
			)
		);
		// phpcs:enable
		$this->items           = $result['rows'];
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Checkbox.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="subscription[]" value="' . (int) $item->id . '" />';
	}

	/**
	 * Default cell.
	 *
	 * @param object $item        Row.
	 * @param string $column_name Column.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'email':
				return esc_html( $item->email ) . ( $item->user_id ? ' <span class="description">(' . esc_html__( 'logged in', 'appwizards-back-in-stock' ) . ')</span>' : '' );
			case 'product_id':
				$product = wc_get_product( $item->product_id );
				if ( ! $product ) {
					return '<em>' . esc_html__( 'Deleted product', 'appwizards-back-in-stock' ) . '</em>';
				}
				$edit_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
				return '<a href="' . esc_url( get_edit_post_link( $edit_id ) ) . '">' . esc_html( $product->get_name() ) . '</a>';
			case 'status':
				$labels = self::statuses();
				return '<mark class="bisn-status bisn-status--' . esc_attr( $item->status ) . '">' . esc_html( isset( $labels[ $item->status ] ) ? $labels[ $item->status ] : $item->status ) . '</mark>';
			case 'created_at':
			case 'sent_at':
				if ( empty( $item->$column_name ) ) {
					return '&ndash;';
				}
				$ts = strtotime( $item->$column_name . ' UTC' );
				return esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) );
		}
		return '';
	}

	/**
	 * Empty state.
	 */
	public function no_items() {
		esc_html_e( 'No stock alerts yet. They appear here when customers sign up on out-of-stock products.', 'appwizards-back-in-stock' );
	}
}
