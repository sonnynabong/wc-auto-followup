<?php
/**
 * Plugin Name:       WooCommerce Bank Order Auto Follow-up
 * Plugin URI:        https://github.com/wc-auto-followup
 * Description:       Sends automated email follow-ups to customers with unpaid bank-to-bank orders.
 * Version:           1.0.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * WC requires at least: 5.0
 * WC tested up to:   9.0
 * Author:            WC Auto Follow-up
 * License:           GPL-2.0-or-later
 * Text Domain:       wc-auto-followup
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants
define( 'WCAF_VERSION', '1.0.0' );
define( 'WCAF_PLUGIN_FILE', __FILE__ );
define( 'WCAF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCAF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Check if WooCommerce is active.
 */
function wcaf_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Bootstrap the plugin.
 */
function wcaf_bootstrap() {
	if ( ! wcaf_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'wcaf_woocommerce_missing_notice' );
		return;
	}

	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-activator.php';
	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-cron.php';
	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-email.php';
	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-admin.php';

	WCAF_Activator::init();
	WCAF_Cron::init();
	WCAF_Email::init();
	WCAF_Admin::init();
}

/**
 * Admin notice when WooCommerce is not active.
 */
function wcaf_woocommerce_missing_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'WooCommerce Bank Order Auto Follow-up requires WooCommerce to be installed and active.', 'wc-auto-followup' );
	echo '</p></div>';
}

// Activation / deactivation hooks (must be in main file)
register_activation_hook( __FILE__, function () {
	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-activator.php';
	WCAF_Activator::activate();
} );
register_deactivation_hook( __FILE__, function () {
	require_once WCAF_PLUGIN_DIR . 'includes/class-wcaf-activator.php';
	WCAF_Activator::deactivate();
} );

add_action( 'plugins_loaded', 'wcaf_bootstrap', 20 );
