<?php
/**
 * Plugin Name:       Appwizards Back in Stock Alerts for WooCommerce
 * Plugin URI:        https://pluginwizards.com/plugins/back-in-stock-notifications/
 * Description:       Let customers sign up to be emailed when an out-of-stock product or variation is available again.
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Plugin Wizards
 * Author URI:        https://pluginwizards.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       appwizards-back-in-stock
 * WC requires at least: 9.0
 * WC tested up to:   11.2
 *
 * @package AppWizards\BackInStockNotifications
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'bisn_fs' ) ) {
	// The other copy of this plugin (free or Pro) is already running. This copy registers itself with it
	// and stops here: when the Pro copy is activated, the free copy is then switched off automatically.
	if ( bisn_fs() ) {
		bisn_fs()->set_basename( false, __FILE__ );
	}
	return;
}

define( 'BISN_VERSION', '1.1.0' );
define( 'BISN_FILE', __FILE__ );
define( 'BISN_PATH', plugin_dir_path( __FILE__ ) );
define( 'BISN_URL', plugin_dir_url( __FILE__ ) );
define( 'BISN_BASENAME', plugin_basename( __FILE__ ) );
define( 'BISN_SLUG', 'appwizards-back-in-stock' );
define( 'BISN_PREFIX', 'bisn_' ); // Option and hook prefix.

// Freemius (licensing, updates, opt-in) must load before anything else.
require_once BISN_PATH . 'includes/freemius.php';

/**
 * Autoload classes from /includes.
 * AppWizards\BackInStockNotifications\Foo\BarBaz => includes/foo/class-bar-baz.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'AppWizards\BackInStockNotifications\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$name     = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', $name ) );
		$dir      = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file     = BISN_PATH . 'includes/' . $dir . 'class-' . $name . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

require_once BISN_PATH . 'includes/functions.php';

// Activation must be registered at file scope: plugins_loaded has already fired when WordPress activates a plugin.
register_activation_hook( __FILE__, array( 'AppWizards\BackInStockNotifications\\Admin', 'on_activate' ) );

// Declare WooCommerce feature compatibility as early as possible.
add_action( 'before_woocommerce_init', array( 'AppWizards\BackInStockNotifications\\Compat', 'declare' ) );

// Boot once all plugins are loaded so WooCommerce is available.
add_action( 'plugins_loaded', array( 'AppWizards\BackInStockNotifications\\Plugin', 'instance' ), 20 );
