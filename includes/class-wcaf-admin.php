<?php
/**
 * Admin settings page for Bank Order Follow-up.
 *
 * @package WC_Auto_Followup
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCAF_Admin
 */
class WCAF_Admin {

	/**
	 * Settings option name.
	 */
	const OPTION_PAYMENT_METHODS = 'wcaf_payment_methods';
	const OPTION_REMINDER_SCHEDULE = 'wcaf_reminder_schedule';

	/**
	 * Initialize admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Add admin menu under WooCommerce.
	 */
	public static function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Bank Follow-ups', 'wc-auto-followup' ),
			__( 'Bank Follow-ups', 'wc-auto-followup' ),
			'manage_woocommerce',
			'wcaf-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register settings.
	 */
	public static function register_settings() {
		register_setting(
			'wcaf_settings',
			self::OPTION_PAYMENT_METHODS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_payment_methods' ),
			)
		);

		register_setting(
			'wcaf_settings',
			self::OPTION_REMINDER_SCHEDULE,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_reminder_schedule' ),
			)
		);
	}

	/**
	 * Sanitize payment methods.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_payment_methods( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}
		return array_map( 'sanitize_text_field', array_filter( $input ) );
	}

	/**
	 * Sanitize reminder schedule.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_reminder_schedule( $input ) {
		if ( ! is_array( $input ) ) {
			return get_option( self::OPTION_REMINDER_SCHEDULE, array() );
		}

		$sanitized = array();
		foreach ( $input as $row ) {
			$delay = isset( $row['delay_hours'] ) ? absint( $row['delay_hours'] ) : 24;
			$sanitized[] = array(
				'delay_hours' => $delay,
				'enabled'     => ! empty( $row['enabled'] ),
				'subject'     => isset( $row['subject'] ) ? sanitize_text_field( $row['subject'] ) : '',
				'heading'     => isset( $row['heading'] ) ? sanitize_text_field( $row['heading'] ) : '',
			);
		}

		usort( $sanitized, function ( $a, $b ) {
			return $a['delay_hours'] - $b['delay_hours'];
		} );

		return $sanitized;
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'woocommerce_page_wcaf-settings' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'wcaf-admin',
			WCAF_PLUGIN_URL . 'assets/admin.css',
			array(),
			WCAF_VERSION
		);
	}

	/**
	 * Render settings page.
	 */
	public static function render_settings_page() {
		$payment_methods   = get_option( self::OPTION_PAYMENT_METHODS, array( 'bacs' ) );
		$reminder_schedule = get_option( self::OPTION_REMINDER_SCHEDULE, array() );
		$gateways          = WC()->payment_gateways()->get_available_payment_gateways();
		?>
		<div class="wrap wcaf-settings-wrap">
			<h1><?php esc_html_e( 'Bank Order Follow-up Settings', 'wc-auto-followup' ); ?></h1>
			<p class="wcaf-description">
				<?php esc_html_e( 'Send automated email reminders to customers who have placed orders via bank transfer but have not yet paid.', 'wc-auto-followup' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'wcaf_settings' ); ?>

				<table class="form-table">
					<tr>
						<th scope="row"><?php esc_html_e( 'Payment methods', 'wc-auto-followup' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Select payment methods to target', 'wc-auto-followup' ); ?></legend>
								<?php
								if ( empty( $gateways ) ) {
									echo '<p>' . esc_html__( 'No payment gateways available.', 'wc-auto-followup' ) . '</p>';
								} else {
									foreach ( $gateways as $id => $gateway ) {
										$checked = in_array( $id, $payment_methods, true ) ? ' checked' : '';
										echo '<label class="wcaf-check-label"><input type="checkbox" name="' . esc_attr( self::OPTION_PAYMENT_METHODS ) . '[]" value="' . esc_attr( $id ) . '"' . $checked . '> ';
										echo esc_html( $gateway->get_title() ) . ' (' . esc_html( $id ) . ')</label><br>';
									}
								}
								?>
							</fieldset>
							<p class="description">
								<?php esc_html_e( 'Select which payment methods should receive follow-up emails. Typically BACS and other bank transfer methods.', 'wc-auto-followup' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Reminder schedule', 'wc-auto-followup' ); ?></th>
						<td>
							<div class="wcaf-reminder-list">
								<?php
								if ( empty( $reminder_schedule ) ) {
									$reminder_schedule = array(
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
											'delay_hours' => 168,
											'enabled'     => true,
											'subject'     => __( 'Final reminder: Please complete your bank transfer', 'wc-auto-followup' ),
											'heading'     => __( 'Final payment reminder', 'wc-auto-followup' ),
										),
									);
								}
								foreach ( $reminder_schedule as $i => $reminder ) {
									self::render_reminder_row( $i, $reminder );
								}
								?>
							</div>
							<p class="description">
								<?php esc_html_e( 'Delay is in hours after order creation. Use placeholder {order_number} in subject/heading.', 'wc-auto-followup' ); ?>
							</p>
							<button type="button" class="button wcaf-add-reminder"><?php esc_html_e( 'Add reminder', 'wc-auto-followup' ); ?></button>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>

		<script>
		(function() {
			var template = <?php echo json_encode( self::get_reminder_row_template() ); ?>;
			document.querySelector('.wcaf-add-reminder').addEventListener('click', function() {
				var container = document.querySelector('.wcaf-reminder-list');
				var nextIndex = container.querySelectorAll('.wcaf-reminder-row').length;
				var html = template.replace(/\{\{INDEX\}\}/g, nextIndex);
				var div = document.createElement('div');
				div.className = 'wcaf-reminder-row';
				div.innerHTML = html;
				container.appendChild(div);
			});
		})();
		</script>
		<?php
	}

	/**
	 * Render a single reminder row.
	 *
	 * @param int   $index  Row index.
	 * @param array $reminder Reminder data.
	 */
	private static function render_reminder_row( $index, $reminder ) {
		$delay   = isset( $reminder['delay_hours'] ) ? (int) $reminder['delay_hours'] : 24;
		$enabled = ! empty( $reminder['enabled'] );
		$subject = isset( $reminder['subject'] ) ? $reminder['subject'] : '';
		$heading = isset( $reminder['heading'] ) ? $reminder['heading'] : '';
		?>
		<div class="wcaf-reminder-row">
			<div class="wcaf-reminder-fields">
				<label>
					<?php esc_html_e( 'Delay (hours)', 'wc-auto-followup' ); ?>
					<input type="number" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo (int) $index; ?>][delay_hours]" value="<?php echo esc_attr( $delay ); ?>" min="1" step="1">
				</label>
				<label>
					<input type="checkbox" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo (int) $index; ?>][enabled]" value="1" <?php checked( $enabled ); ?>>
					<?php esc_html_e( 'Enabled', 'wc-auto-followup' ); ?>
				</label>
			</div>
			<div class="wcaf-reminder-fields">
				<label>
					<?php esc_html_e( 'Subject', 'wc-auto-followup' ); ?>
					<input type="text" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo (int) $index; ?>][subject]" value="<?php echo esc_attr( $subject ); ?>" class="widefat">
				</label>
			</div>
			<div class="wcaf-reminder-fields">
				<label>
					<?php esc_html_e( 'Heading', 'wc-auto-followup' ); ?>
					<input type="text" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo (int) $index; ?>][heading]" value="<?php echo esc_attr( $heading ); ?>" class="widefat">
				</label>
			</div>
		</div>
		<?php
	}

	/**
	 * Get HTML template for a new reminder row (for JS).
	 *
	 * @return string
	 */
	private static function get_reminder_row_template() {
		$index = '{{INDEX}}';
		ob_start();
		?>
		<div class="wcaf-reminder-fields">
			<label>
				<?php esc_html_e( 'Delay (hours)', 'wc-auto-followup' ); ?>
				<input type="number" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo esc_attr( $index ); ?>][delay_hours]" value="24" min="1" step="1">
			</label>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo esc_attr( $index ); ?>][enabled]" value="1" checked>
				<?php esc_html_e( 'Enabled', 'wc-auto-followup' ); ?>
			</label>
		</div>
		<div class="wcaf-reminder-fields">
			<label>
				<?php esc_html_e( 'Subject', 'wc-auto-followup' ); ?>
				<input type="text" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo esc_attr( $index ); ?>][subject]" value="" class="widefat">
			</label>
		</div>
		<div class="wcaf-reminder-fields">
			<label>
				<?php esc_html_e( 'Heading', 'wc-auto-followup' ); ?>
				<input type="text" name="<?php echo esc_attr( self::OPTION_REMINDER_SCHEDULE ); ?>[<?php echo esc_attr( $index ); ?>][heading]" value="" class="widefat">
			</label>
		</div>
		<?php
		$html = ob_get_clean();
		// Placeholder for JS to replace with next index when adding rows
		return str_replace( '{{INDEX}}', '{{INDEX}}', $html );
	}

	/**
	 * Get payment methods option (helper for cron/email).
	 *
	 * @return array
	 */
	public static function get_payment_methods() {
		return get_option( self::OPTION_PAYMENT_METHODS, array( 'bacs' ) );
	}

	/**
	 * Get reminder schedule option (helper for cron/email).
	 *
	 * @return array
	 */
	public static function get_reminder_schedule() {
		return get_option( self::OPTION_REMINDER_SCHEDULE, array() );
	}
}
