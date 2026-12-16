<?php
/**
 * Plugin bootstrap.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class. Wires every component together.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get or create the instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {

		if ( ! Compat::woocommerce_ok() ) {
			add_action( 'admin_notices', array( Compat::class, 'missing_notice' ) );
			return;
		}

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );

		if ( is_admin() ) {
			new Admin();
		}

		$this->init_features();
	}

	/**
	 * Register the feature classes this plugin ships.
	 * Add one line per feature; keep features in includes/class-*.php.
	 */
	private function init_features() {
		Store::maybe_install();
		new Frontend();
		new Notifier();
		$this->init_pro();
		if ( is_admin() ) {
			new SubscriptionsScreen();
		}
		do_action( 'bisn_init', $this );
	}

	/**
	 * Pro features. The free version is built without them, so there this loads nothing.
	 */
	private function init_pro() {
		if ( ! bisn_fs() ) {
			return;
		}
	}


	/**
	 * Add our tab to WooCommerce > Settings.
	 *
	 * @param array $pages Settings page objects.
	 * @return array
	 */
	public function register_settings_page( $pages ) {
		$pages[] = new Settings();
		return $pages;
	}
}
