<?php
/**
 * Admin-only glue: action links, assets.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Admin integration.
 */
class Admin {

	/**
	 * Hook up.
	 */
	public function __construct() {
		add_filter( 'plugin_action_links_' . BISN_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'current_screen', array( $this, 'name_account_screen' ) );
	}

	/**
	 * Give the opt-in and licence screen a title. It is deliberately not in the menu, so WordPress
	 * has no title for it and logs a deprecation notice on PHP 8.1 and newer when it builds the page.
	 */
	public function name_account_screen() {
		global $title;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only compares the page being viewed.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( empty( $title ) && BISN_SLUG === $page ) {
			$title = __( 'Back in Stock Notifications', 'appwizards-back-in-stock' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress reads the page title from this global.
		}
	}

	/**
	 * Where the Pro version is sold.
	 *
	 * @param string $from Which link was used, for our own site statistics.
	 * @return string
	 */
	public static function pro_url( $from ) {
		return 'https://pluginwizards.com/plugins/back-in-stock-notifications/?utm_source=plugin&utm_medium=' . rawurlencode( $from );
	}

	/**
	 * Record when the plugin was first activated.
	 * Registered from the main plugin file; see register_activation_hook there.
	 */
	public static function on_activate() {
		if ( ! get_option( BISN_PREFIX . 'activated_at' ) ) {
			add_option( BISN_PREFIX . 'activated_at', time() );
		}
	}

	/**
	 * Settings URL for this plugin's tab.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=bisn' );
	}

	/**
	 * Add Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'appwizards-back-in-stock' ) . '</a>' );
		if ( ! bisn_is_pro() ) {
			$links[] = '<a href="' . esc_url( self::pro_url( 'action-link' ) ) . '" style="font-weight:600">' . esc_html__( 'Get Pro', 'appwizards-back-in-stock' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Load the admin CSS only on the Stock Alerts screen; every rule in it is scoped to that screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'bisn-subscriptions' ) ) {
			return;
		}
		wp_enqueue_style( 'appwizards-back-in-stock-admin', BISN_URL . 'assets/css/admin.css', array(), BISN_VERSION );
	}
}
