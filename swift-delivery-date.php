<?php
/**
 * Plugin Name:       Swift Delivery Date for WooCommerce
 * Description:       Display accurate estimated delivery dates, visual shipping timelines, and live order cut-off countdowns on WooCommerce product pages.
 * Version:           1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * Author:            N M Tanim Rahman
 * Author URI:        https://github.com/tanimra75
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       swift-delivery-date-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WEDC_VERSION', '1.0' );
define( 'WEDC_PLUGIN_FILE', __FILE__ );
define( 'WEDC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WEDC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WEDC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Declare WooCommerce HPOS (Custom Order Tables) compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				WEDC_PLUGIN_FILE,
				true
			);
		}
	}
);

/**
 * Limit requirement notices to the Dashboard and Plugins screens.
 */
function wedc_is_notice_screen(): bool {
	if ( ! function_exists( 'get_current_screen' ) ) {
		return false;
	}

	$screen = get_current_screen();

	return $screen && in_array( $screen->id, array( 'dashboard', 'plugins' ), true );
}

/**
 * Show admin notice if WooCommerce is missing or inactive.
 */
function wedc_render_missing_woocommerce_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || ! wedc_is_notice_screen() ) {
		return;
	}

	printf(
		'<div class="notice notice-error is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Swift Delivery Date for WooCommerce:', 'swift-delivery-date-for-woocommerce' ),
		esc_html__( 'This plugin requires WooCommerce to be installed and active.', 'swift-delivery-date-for-woocommerce' )
	);
}

/**
 * Show admin notice if PHP version is below 7.4.
 */
function wedc_render_php_version_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) || ! wedc_is_notice_screen() ) {
		return;
	}

	printf(
		'<div class="notice notice-error is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Swift Delivery Date for WooCommerce:', 'swift-delivery-date-for-woocommerce' ),
		esc_html__( 'This plugin requires PHP version 7.4 or higher.', 'swift-delivery-date-for-woocommerce' )
	);
}

/**
 * Bootstrap the plugin after all active plugins are loaded.
 */
function wedc_bootstrap_plugin(): void {
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		add_action( 'admin_notices', 'wedc_render_php_version_notice' );
		return;
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wedc_render_missing_woocommerce_notice' );
		return;
	}

	require_once WEDC_PLUGIN_DIR . 'includes/class-plugin.php';
	\SwiftDeliveryDate\Plugin::instance();
}
add_action( 'plugins_loaded', 'wedc_bootstrap_plugin', 20 );
