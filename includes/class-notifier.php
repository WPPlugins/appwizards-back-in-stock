<?php
/**
 * Watches stock changes and sends alerts in batches through Action Scheduler.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Sending pipeline.
 */
class Notifier {

	const ACTION = 'bisn_send_batch';
	const GROUP  = 'bisn';

	/**
	 * Hook up.
	 */
	public function __construct() {
		add_filter( 'woocommerce_email_classes', array( $this, 'emails' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'stock_changed' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'stock_changed' ), 10, 3 );
		add_action( self::ACTION, array( $this, 'send_batch' ) );
	}

	/**
	 * Register emails with WooCommerce.
	 *
	 * @param array $emails Email classes.
	 * @return array
	 */
	public function emails( $emails ) {
		$emails['BISN_Back_In_Stock'] = new Emails\BackInStock();
		return $emails;
	}

	/**
	 * Queue sending when a product comes back in stock.
	 *
	 * @param int         $product_id Product id.
	 * @param string      $status     New stock status.
	 * @param \WC_Product $product    Product.
	 */
	public function stock_changed( $product_id, $status, $product = null ) {
		if ( 'instock' !== $status || 'yes' !== bisn_get_option( 'auto_send', 'yes' ) ) {
			return;
		}
		if ( Store::count_waiting( $product_id ) > 0 ) {
			self::queue( $product_id );
		}
	}

	/**
	 * Schedule a batch for a product unless one is already pending.
	 *
	 * @param int $product_id Product id.
	 * @return bool Queued.
	 */
	public static function queue( $product_id ) {
		if ( ! function_exists( 'as_enqueue_async_action' ) ) {
			return false;
		}
		$args = array( 'product_id' => (int) $product_id );
		if ( as_has_scheduled_action( self::ACTION, $args, self::GROUP ) ) {
			return false;
		}
		as_enqueue_async_action( self::ACTION, $args, self::GROUP );
		return true;
	}

	/**
	 * Send one batch; queue another if more remain.
	 *
	 * @param int $product_id Product id.
	 * @return int Emails sent.
	 */
	public function send_batch( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_in_stock() ) {
			return 0;
		}
		$size  = max( 1, (int) apply_filters( 'bisn_batch_size', 50 ) );
		$rows  = Store::waiting( $product_id, $size );
		$email = WC()->mailer()->emails['BISN_Back_In_Stock'] ?? null;
		if ( ! $email ) {
			return 0;
		}
		$sent = 0;
		foreach ( $rows as $row ) {
			// Mark first so a failure part-way never double-sends on retry.
			Store::set_status( $row->id, 'sent' );
			if ( $email->trigger( $row, $product ) ) {
				++$sent;
			}
		}
		if ( count( $rows ) === $size ) {
			self::queue( $product_id );
		}
		do_action( 'bisn_batch_sent', $product_id, $sent );
		return $sent;
	}
}
