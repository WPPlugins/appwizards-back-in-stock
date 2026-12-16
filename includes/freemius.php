<?php
/**
 * Freemius SDK loader: licensing, updates and the opt-in screen.
 *
 * The product id and public key come from shared/freemius.json (filled after
 * creating the product at https://dashboard.freemius.com) and are rendered
 * here by shared/bin/sync-freemius.sh. While they are empty the loader is
 * dormant and the plugin runs without licensing. The SDK itself lives in
 * vendor/freemius (a link to shared/freemius-sdk in the repo, copied into zips).
 *
 * Shared across all Plugin Wizards plugins from shared/template; change it there.
 *
 * @package AppWizards\BackInStockNotifications
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'bisn_fs' ) ) {
	/**
	 * Freemius instance, or null while the product is not configured.
	 *
	 * @return Freemius|null
	 */
	function bisn_fs() {
		global $bisn_fs;

		if ( ! isset( $bisn_fs ) ) {
			$id  = '43649';
			$key = 'pk_07f6bfb0c7a08943d21acd29e3b0b';
			$sdk = BISN_PATH . 'vendor/freemius/start.php';
			if ( '' === $id || '' === $key || ! is_readable( $sdk ) ) {
				$bisn_fs = null;
				return null;
			}
			require_once $sdk;

			$bisn_fs = fs_dynamic_init(
				array(
					'id'                  => $id,
					'slug'                => 'appwizards-back-in-stock',
					'premium_slug'        => 'back-in-stock-alerts-for-woocommerce-premium',
					'type'                => 'plugin',
					'public_key'          => $key,
					'is_premium'          => false,
					'premium_suffix'      => '',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'is_org_compliant'    => true,
					// No menu slug: the SDK keeps its opt-in and licence page off the menu
					// (admin.php?page=appwizards-back-in-stock) and sends the user to our settings afterwards.
					'menu'                => array(
						'first-path'  => 'admin.php?page=wc-settings&tab=bisn',
						'account'     => false,
						'contact'     => false,
						'support'     => false,
						'pricing'     => false,
						'addons'      => false,
						'affiliation' => false,
					),
				)
			);
		}

		return $bisn_fs;
	}

	/**
	 * Data removal on uninstall (respects the "Remove data" setting). WordPress
	 * runs it through Freemius's after_uninstall hook, or directly when the
	 * SDK is dormant.
	 */
	function bisn_fs_uninstall() {
		include BISN_PATH . 'includes/uninstall.php';
	}

	if ( bisn_fs() ) {
		// The SDK registers its own uninstall hook and fires this one from it.
		bisn_fs()->add_action( 'after_uninstall', 'bisn_fs_uninstall' );
		do_action( 'bisn_fs_loaded' );
	} else {
		register_uninstall_hook( BISN_FILE, 'bisn_fs_uninstall' );
	}
}
