<?php
/**
 * Customer email: the product is back in stock.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications\Emails;

use AppWizards\BackInStockNotifications\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Appears under WooCommerce > Settings > Emails, so merchants edit subject and heading there.
 */
class BackInStock extends \WC_Email {

	/**
	 * Subscription row being sent.
	 *
	 * @var object|null
	 */
	public $subscription = null;

	/**
	 * Set up.
	 */
	public function __construct() {
		$this->id             = 'bisn_back_in_stock';
		$this->customer_email = true;
		$this->title          = __( 'Back in stock', 'appwizards-back-in-stock' );
		$this->description    = __( 'Sent to customers who asked to be told when a product is available again.', 'appwizards-back-in-stock' );
		$this->placeholders   = array(
			'{product_name}' => '',
		);
		parent::__construct();
	}

	/**
	 * Default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( '{product_name} is back in stock at {site_title}', 'appwizards-back-in-stock' );
	}

	/**
	 * Default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'It is back in stock', 'appwizards-back-in-stock' );
	}

	/**
	 * Send for one subscription.
	 *
	 * @param object      $subscription Row.
	 * @param \WC_Product $product      Product.
	 * @return bool Sent.
	 */
	public function trigger( $subscription, $product ) {
		$this->setup_locale();
		$this->subscription                   = $subscription;
		$this->object                         = $product;
		$this->recipient                      = $subscription->email;
		$this->placeholders['{product_name}'] = $product->get_name();
		$sent                                 = false;
		if ( $this->is_enabled() && $this->get_recipient() ) {
			$sent = (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		}
		$this->restore_locale();
		return $sent;
	}

	/**
	 * HTML body.
	 *
	 * @return string
	 */
	public function get_content_html() {
		$product = $this->object;
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		ob_start();
		do_action( 'woocommerce_email_header', $this->get_heading(), $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email template hook.
		$image = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
		?>
		<p><?php esc_html_e( 'Good news! An item you asked about is available again:', 'appwizards-back-in-stock' ); ?></p>
		<table cellspacing="0" cellpadding="0" style="width:100%;margin:0 0 24px;" role="presentation"><tr>
			<?php if ( $image ) : ?>
				<td style="width:96px;padding-right:16px;vertical-align:top;"><img src="<?php echo esc_url( $image ); ?>" width="96" alt="" style="display:block;border-radius:4px;" /></td>
			<?php endif; ?>
			<td style="vertical-align:top;">
				<p style="margin:0 0 6px;font-weight:bold;font-size:16px;"><?php echo esc_html( $product->get_name() ); ?></p>
				<p style="margin:0 0 12px;"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>" style="display:inline-block;padding:10px 18px;background:<?php echo esc_attr( get_option( 'woocommerce_email_base_color', '#7f54b3' ) ); ?>;color:#ffffff;text-decoration:none;border-radius:4px;font-weight:bold;"><?php esc_html_e( 'Buy it now', 'appwizards-back-in-stock' ); ?></a>
			</td>
		</tr></table>
		<p style="font-size:12px;color:#777;"><?php esc_html_e( 'Stock can sell out quickly, so we cannot hold it for you.', 'appwizards-back-in-stock' ); ?>
		<?php if ( $this->subscription ) : ?>
			<a href="<?php echo esc_url( Frontend::unsubscribe_url( $this->subscription ) ); ?>" style="color:#777;"><?php esc_html_e( 'Unsubscribe from this alert', 'appwizards-back-in-stock' ); ?></a>
		<?php endif; ?>
		</p>
		<?php
		$additional = $this->get_additional_content();
		if ( $additional ) {
			echo wp_kses_post( wpautop( wptexturize( $additional ) ) );
		}
		do_action( 'woocommerce_email_footer', $this ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email template hook.
		return ob_get_clean();
	}

	/**
	 * Plain text body.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		$product = $this->object;
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}
		$lines   = array();
		$lines[] = wp_strip_all_tags( $this->get_heading() );
		$lines[] = '';
		$lines[] = __( 'Good news! An item you asked about is available again:', 'appwizards-back-in-stock' );
		$lines[] = html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ) . ' - ' . html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
		$lines[] = $product->get_permalink();
		$lines[] = '';
		if ( $this->subscription ) {
			$lines[] = __( 'Unsubscribe from this alert:', 'appwizards-back-in-stock' ) . ' ' . Frontend::unsubscribe_url( $this->subscription );
		}
		return implode( "\n", $lines ) . "\n";
	}
}
