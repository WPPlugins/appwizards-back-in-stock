<?php
/**
 * Settings tab under WooCommerce > Settings > Stock Alerts.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Form wording, sending and display options.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Set id and label, then let WooCommerce wire the tab.
	 */
	public function __construct() {
		$this->id    = 'bisn';
		$this->label = __( 'Stock Alerts', 'appwizards-back-in-stock' );
		parent::__construct();
	}

	/**
	 * Sections.
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array( '' => __( 'General', 'appwizards-back-in-stock' ) );
	}

	/**
	 * General section.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$emails_url = admin_url( 'admin.php?page=wc-settings&tab=email&section=bisn_back_in_stock' );
		$fields     = array(
			array(
				'title' => __( 'Back in stock notifications', 'appwizards-back-in-stock' ),
				'type'  => 'title',
				/* translators: %s: link to the email settings */
				'desc'  => sprintf( __( 'Out-of-stock products and variations show a form where customers leave their email. Edit the email itself under %s.', 'appwizards-back-in-stock' ), '<a href="' . esc_url( $emails_url ) . '">' . esc_html__( 'WooCommerce > Settings > Emails > Back in stock', 'appwizards-back-in-stock' ) . '</a>' ),
				'id'    => BISN_PREFIX . 'general',
			),
			array(
				'title'   => __( 'Enable', 'appwizards-back-in-stock' ),
				'desc'    => __( 'Show the signup form on out-of-stock products.', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'enabled',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Send automatically', 'appwizards-back-in-stock' ),
				'desc'    => __( 'Email everyone waiting as soon as the product is back in stock.', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'auto_send',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Form title', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'form_title',
				'type'    => 'text',
				'css'     => 'width:100%;max-width:400px',
				'default' => __( 'Email me when it is back in stock', 'appwizards-back-in-stock' ),
			),
			array(
				'title'   => __( 'Button text', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'button_text',
				'type'    => 'text',
				'default' => __( 'Notify me', 'appwizards-back-in-stock' ),
			),
			array(
				'title'   => __( 'Success message', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'success_message',
				'type'    => 'text',
				'css'     => 'width:100%;max-width:400px',
				'default' => __( 'Thanks! We will email you when it is back in stock.', 'appwizards-back-in-stock' ),
			),
			array(
				'title'       => __( 'Consent checkbox', 'appwizards-back-in-stock' ),
				'desc'        => __( 'Text for a required consent checkbox, e.g. for GDPR. Leave empty for no checkbox. Links are allowed.', 'appwizards-back-in-stock' ),
				'id'          => BISN_PREFIX . 'consent_text',
				'type'        => 'textarea',
				'css'         => 'width:100%;max-width:400px;height:70px',
				'default'     => '',
				'placeholder' => __( 'I agree to receive an email when this product is back in stock.', 'appwizards-back-in-stock' ),
			),
			array(
				'title'   => __( 'Remove data on uninstall', 'appwizards-back-in-stock' ),
				'desc'    => __( 'Delete all settings and every subscription when the plugin is deleted.', 'appwizards-back-in-stock' ),
				'id'      => BISN_PREFIX . 'remove_data',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => BISN_PREFIX . 'general',
			),
		);
		/**
		 * The fields of WooCommerce > Settings > Stock Alerts.
		 *
		 * @param array $fields Field definitions, in the WooCommerce settings format.
		 */
		return apply_filters( 'bisn_settings_fields', $fields );
	}
}
