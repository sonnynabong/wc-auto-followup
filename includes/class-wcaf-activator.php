<?php
/**
 * Plugin activation and deactivation handlers.
 *
 * @package WC_Auto_Followup
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCAF_Activator
 */
class WCAF_Activator {

	/**
	 * Cron hook name.
	 */
	const CRON_HOOK = 'wcaf_send_followup_emails';

	/**
	 * Initialize activator hooks.
	 */
	public static function init() {
		// Cron is scheduled on activation; no init needed for cron itself.
	}

	/**
	 * Run on plugin activation.
	 */
	public static function activate() {
		self::set_default_options();
		self::schedule_cron();
	}

	/**
	 * Run on plugin deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Set default plugin options.
	 */
	private static function set_default_options() {
		$defaults = array(
			'wcaf_payment_methods'   => array( 'bacs' ),
			'wcaf_reminder_schedule' => array(
				array(
					'delay_hours' => 24,
					'enabled'     => true,
					'subject'     => __( 'Reminder: Complete your bank transfer for order #{order_number}', 'wc-auto-followup' ),
					'heading'     => __( 'Payment reminder for your order', 'wc-auto-followup' ),
				),
				array(
					'delay_hours' => 72,
					'enabled'     => true,
					'subject'     => __( 'Second reminder: Your order is awaiting payment', 'wc-auto-followup' ),
					'heading'     => __( 'Second payment reminder', 'wc-auto-followup' ),
				),
				array(
					'delay_hours' => 168, // 7 days
					'enabled'     => true,
					'subject'     => __( 'Final reminder: Please complete your bank transfer', 'wc-auto-followup' ),
					'heading'     => __( 'Final payment reminder', 'wc-auto-followup' ),
				),
			),
		);

		foreach ( $defaults as $key => $value ) {
			if ( false === get_option( $key, false ) ) {
				add_option( $key, $value );
			}
		}
	}

	/**
	 * Schedule the daily cron event.
	 */
	private static function schedule_cron() {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}

		wp_schedule_event( time(), 'daily', self::CRON_HOOK );
	}
}
