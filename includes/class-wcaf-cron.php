<?php
/**
 * Cron handler for sending follow-up emails.
 *
 * @package WC_Auto_Followup
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCAF_Cron
 */
class WCAF_Cron {

	/**
	 * Meta key for tracking sent follow-ups.
	 */
	const META_FOLLOWUP_SENT = '_wcaf_followup_sent';

	/**
	 * Initialize cron hooks.
	 */
	public static function init() {
		add_action( WCAF_Activator::CRON_HOOK, array( __CLASS__, 'send_followup_emails' ) );
	}

	/**
	 * Process and send follow-up emails for eligible orders.
	 */
	public static function send_followup_emails() {
		$payment_methods = WCAF_Admin::get_payment_methods();
		$schedule        = WCAF_Admin::get_reminder_schedule();

		if ( empty( $payment_methods ) || empty( $schedule ) ) {
			return;
		}

		$orders = wc_get_orders(
			array(
				'status'   => 'wc-on-hold',
				'limit'    => 500,
				'orderby'  => 'date',
				'order'    => 'ASC',
				'return'   => 'objects',
			)
		);

		if ( empty( $orders ) ) {
			return;
		}

		$enabled = array_filter( $schedule, function ( $r ) {
			return ! empty( $r['enabled'] );
		} );
		if ( empty( $enabled ) ) {
			return;
		}
		$delays           = array_column( $enabled, 'delay_hours' );
		$min_delay_seconds = min( $delays ) * HOUR_IN_SECONDS;
		$cutoff_timestamp  = time() - $min_delay_seconds;

		foreach ( $orders as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}

			$payment_method = $order->get_payment_method();
			if ( ! in_array( $payment_method, $payment_methods, true ) ) {
				continue;
			}

			$order_date = $order->get_date_created();
			if ( ! $order_date ) {
				continue;
			}

			$order_timestamp = $order_date->getTimestamp();
			if ( $order_timestamp > $cutoff_timestamp ) {
				continue;
			}

			$sent_indices    = self::get_sent_followups( $order );
			$order_age_hours = ( time() - $order_timestamp ) / HOUR_IN_SECONDS;

			// Find the next reminder that is due and not yet sent.
			$index_to_send = null;
			foreach ( $schedule as $index => $reminder ) {
				if ( empty( $reminder['enabled'] ) ) {
					continue;
				}

				$delay_hours = isset( $reminder['delay_hours'] ) ? (int) $reminder['delay_hours'] : 24;
				if ( $order_age_hours < $delay_hours ) {
					continue;
				}

				if ( in_array( $index, $sent_indices, true ) ) {
					continue;
				}

				$index_to_send = $index;
				break; // Send only the next due reminder per run.
			}

			if ( null !== $index_to_send ) {
				$email = self::get_email_instance();
				if ( $email && $email->trigger( $order, $index_to_send ) ) {
					self::record_followup_sent( $order, $index_to_send );
				}
			}
		}
	}

	/**
	 * Get sent follow-up indices for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @return array List of indices already sent.
	 */
	private static function get_sent_followups( $order ) {
		$meta = $order->get_meta( self::META_FOLLOWUP_SENT );
		if ( empty( $meta ) ) {
			return array();
		}
		if ( is_array( $meta ) ) {
			return $meta;
		}
		$decoded = json_decode( $meta, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Record that a follow-up was sent for an order.
	 *
	 * @param WC_Order $order Order object.
	 * @param int     $index Reminder schedule index.
	 */
	private static function record_followup_sent( $order, $index ) {
		$sent = self::get_sent_followups( $order );
		$sent[] = $index;
		$order->update_meta_data( self::META_FOLLOWUP_SENT, $sent );
		$order->save();
	}

	/**
	 * Get the custom email instance.
	 *
	 * @return WC_Email|null
	 */
	private static function get_email_instance() {
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();
		$id    = 'wcaf_bank_order_followup';

		if ( isset( $emails[ $id ] ) ) {
			return $emails[ $id ];
		}

		return null;
	}
}
