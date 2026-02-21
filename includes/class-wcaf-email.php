<?php
/**
 * Custom WooCommerce email for bank order follow-ups.
 *
 * @package WC_Auto_Followup
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCAF_Email
 */
class WCAF_Email extends WC_Email {

	/**
	 * Current reminder index for subject/heading.
	 *
	 * @var int
	 */
	protected $reminder_index = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id             = 'wcaf_bank_order_followup';
		$this->customer_email = true;
		$this->title          = __( 'Bank order payment reminder', 'wc-auto-followup' );
		$this->description    = __( 'Automated reminder emails for customers with unpaid bank transfer orders.', 'wc-auto-followup' );
		$this->template_html  = 'emails/bank-order-followup.php';
		$this->template_plain = 'emails/plain/bank-order-followup.php';
		$this->template_base  = WCAF_PLUGIN_DIR . 'templates/';
		$this->placeholders   = array(
			'{order_number}' => '',
			'{order_date}'   => '',
		);

		parent::__construct();
	}

	/**
	 * Get default subject.
	 *
	 * @return string
	 */
	public function get_default_subject() {
		return __( 'Reminder: Complete your bank transfer for order #{order_number}', 'wc-auto-followup' );
	}

	/**
	 * Get default heading.
	 *
	 * @return string
	 */
	public function get_default_heading() {
		return __( 'Payment reminder for your order', 'wc-auto-followup' );
	}

	/**
	 * Get subject for current reminder.
	 *
	 * @return string
	 */
	public function get_subject() {
		$schedule = WCAF_Admin::get_reminder_schedule();
		if ( isset( $schedule[ $this->reminder_index ]['subject'] ) && $schedule[ $this->reminder_index ]['subject'] ) {
			$this->subject = $schedule[ $this->reminder_index ]['subject'];
		} else {
			$this->subject = $this->get_default_subject();
		}
		return $this->format_string( $this->subject );
	}

	/**
	 * Get heading for current reminder.
	 *
	 * @return string
	 */
	public function get_heading() {
		$schedule = WCAF_Admin::get_reminder_schedule();
		if ( isset( $schedule[ $this->reminder_index ]['heading'] ) && $schedule[ $this->reminder_index ]['heading'] ) {
			$this->heading = $schedule[ $this->reminder_index ]['heading'];
		} else {
			$this->heading = $this->get_default_heading();
		}
		return $this->format_string( $this->heading );
	}

	/**
	 * Trigger the email.
	 *
	 * @param WC_Order $order          Order object.
	 * @param int     $reminder_index Schedule index for this reminder.
	 * @return bool Whether the email was sent.
	 */
	public function trigger( $order, $reminder_index = 0 ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		$this->object          = $order;
		$this->reminder_index  = (int) $reminder_index;
		$this->recipient       = $order->get_billing_email();
		$this->placeholders['{order_number}'] = $order->get_order_number();
		$this->placeholders['{order_date}']   = wc_format_datetime( $order->get_date_created() );

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return false;
		}

		$this->setup_locale();
		$sent = $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();

		return $sent;
	}

	/**
	 * Get content html.
	 *
	 * @return string
	 */
	public function get_content_html() {
		return wc_get_template_html(
			$this->template_html,
			array(
				'order'            => $this->object,
				'email_heading'    => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'    => false,
				'plain_text'       => false,
				'email'             => $this,
				'reminder_index'    => $this->reminder_index,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Get content plain.
	 *
	 * @return string
	 */
	public function get_content_plain() {
		return wc_get_template_html(
			$this->template_plain,
			array(
				'order'            => $this->object,
				'email_heading'    => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'    => false,
				'plain_text'       => true,
				'email'             => $this,
				'reminder_index'    => $this->reminder_index,
			),
			'',
			$this->template_base
		);
	}

	/**
	 * Initialize and register the email.
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_email_class' ) );
	}

	/**
	 * Add this email to WooCommerce email classes.
	 *
	 * @param array $email_classes Existing classes.
	 * @return array
	 */
	public static function add_email_class( $email_classes ) {
		$email_classes['WCAF_Email'] = new self();
		return $email_classes;
	}
}
