<?php
/**
 * WooCommerce > Stock Alerts: subscriptions list and most-wanted products. The Pro version adds its own actions.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
class SubscriptionsScreen {

	const PAGE = 'bisn-subscriptions';

	/**
	 * Hook up.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 60 );
	}

	/**
	 * Submenu.
	 */
	public function menu() {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Stock Alerts', 'appwizards-back-in-stock' ),
			__( 'Stock Alerts', 'appwizards-back-in-stock' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render' )
		);
		add_action( 'load-' . $hook, array( $this, 'handle_bulk' ) );
	}

	/**
	 * Bulk delete before output.
	 */
	public function handle_bulk() {
		$table = new SubscriptionsTable();
		if ( 'delete' !== $table->current_action() ) {
			return;
		}
		check_admin_referer( 'bulk-' . $table->_args['plural'] );
		$ids     = isset( $_REQUEST['subscription'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['subscription'] ) ) : array();
		$deleted = Store::delete( $ids );
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'deleted' => $deleted ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Output.
	 */
	public function render() {
		$table = new SubscriptionsTable();
		$table->prepare_items();

		echo '<div class="wrap bisn-screen"><h1 class="wp-heading-inline">' . esc_html__( 'Stock Alerts', 'appwizards-back-in-stock' ) . '</h1>';
		/**
		 * Buttons next to the screen's title.
		 */
		do_action( 'bisn_screen_title_actions' );
		echo '<hr class="wp-header-end">';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['deleted'] ) ) {
			/* translators: %d: count */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d subscription deleted.', '%d subscriptions deleted.', absint( $_GET['deleted'] ), 'appwizards-back-in-stock' ), absint( $_GET['deleted'] ) ) ) . '</p></div>';
		}
		// phpcs:enable
		/**
		 * Notices under the screen's title.
		 */
		do_action( 'bisn_screen_notices' );

		$this->most_wanted();

		echo '<form method="get"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '" />';
		$table->views();
		$table->search_box( __( 'Search emails', 'appwizards-back-in-stock' ), 'bisn-search' );
		$table->display();
		echo '</form>';
		if ( ! bisn_is_pro() ) {
			$this->pro_note();
		}
		echo '</div>';
	}

	/**
	 * Products with the most people waiting.
	 */
	private function most_wanted() {
		$wanted = Store::most_wanted( 5 );
		if ( ! $wanted ) {
			return;
		}
		// The last column exists only when something offers an action for a product.
		$actions = has_action( 'bisn_most_wanted_actions' );
		echo '<h2>' . esc_html__( 'Most wanted', 'appwizards-back-in-stock' ) . '</h2><table class="widefat striped bisn-wanted"><thead><tr><th>' . esc_html__( 'Product', 'appwizards-back-in-stock' ) . '</th><th>' . esc_html__( 'Waiting', 'appwizards-back-in-stock' ) . '</th><th>' . esc_html__( 'Stock', 'appwizards-back-in-stock' ) . '</th>' . ( $actions ? '<th></th>' : '' ) . '</tr></thead><tbody>';
		foreach ( $wanted as $product_id => $count ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}
			$edit_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $edit_id ) ) . '">' . esc_html( $product->get_name() ) . '</a></td>';
			echo '<td>' . (int) $count . '</td>';
			echo '<td>' . ( $product->is_in_stock() ? '<mark class="instock">' . esc_html__( 'In stock', 'appwizards-back-in-stock' ) . '</mark>' : '<mark class="outofstock">' . esc_html__( 'Out of stock', 'appwizards-back-in-stock' ) . '</mark>' ) . '</td>';
			if ( $actions ) {
				echo '<td>';
				/**
				 * Actions for one product of the "Most wanted" list.
				 *
				 * @param int         $product_id Product or variation id.
				 * @param \WC_Product $product    The product.
				 */
				do_action( 'bisn_most_wanted_actions', $product_id, $product );
				echo '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * What the Pro version adds, shown once at the bottom of the screen in the free version.
	 */
	private function pro_note() {
		?>
		<div class="bisn-pro-note">
			<p><strong><?php esc_html_e( 'More in Pro', 'appwizards-back-in-stock' ); ?></strong></p>
			<ul>
				<li><?php esc_html_e( '"12 people are waiting for this" above the form, as social proof.', 'appwizards-back-in-stock' ); ?></li>
				<li><?php esc_html_e( 'An email to you on every signup, so you know what to restock first.', 'appwizards-back-in-stock' ); ?></li>
				<li><?php esc_html_e( 'Export every signup to CSV, for example for your newsletter tool.', 'appwizards-back-in-stock' ); ?></li>
				<li><?php esc_html_e( 'A "Send now" button for products that are back in stock, for when automatic sending is off.', 'appwizards-back-in-stock' ); ?></li>
			</ul>
			<p><a class="button" href="<?php echo esc_url( Admin::pro_url( 'stock-alerts-screen' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Back in Stock Notifications Pro', 'appwizards-back-in-stock' ); ?></a></p>
		</div>
		<?php
	}
}
