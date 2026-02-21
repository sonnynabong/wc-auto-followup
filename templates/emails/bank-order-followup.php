<?php
/**
 * Bank order follow-up email template (HTML)
 *
 * @package WC_Auto_Followup
 * @var WC_Order $order
 * @var string $email_heading
 * @var string $additional_content
 * @var bool $sent_to_admin
 * @var bool $plain_text
 * @var WC_Email $email
 * @var int $reminder_index
 */

defined( 'ABSPATH' ) || exit;

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php if ( $order->get_billing_first_name() ) : ?>
	<p><?php printf( esc_html__( 'Hi %s,', 'wc-auto-followup' ), esc_html( $order->get_billing_first_name() ) ); ?></p>
<?php else : ?>
	<p><?php esc_html_e( 'Hi there,', 'wc-auto-followup' ); ?></p>
<?php endif; ?>

<p><?php esc_html_e( 'This is a friendly reminder that we are still awaiting your bank transfer for the following order. Please complete the payment at your earliest convenience.', 'wc-auto-followup' ); ?></p>

<?php
/*
 * @hooked WC_Emails::email_before_order_table() Output the order table intro
 */
do_action( 'woocommerce_email_before_order_table', $order, $sent_to_admin, $plain_text, $email );
?>

<h2><?php esc_html_e( 'Order details', 'wc-auto-followup' ); ?></h2>

<table class="td" cellspacing="0" cellpadding="6" style="width: 100%; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif; margin-bottom: 40px;">
	<thead>
		<tr>
			<th class="td" scope="col" style="text-align: left;"><?php esc_html_e( 'Order', 'woocommerce' ); ?></th>
			<th class="td" scope="col" style="text-align: left;"><?php esc_html_e( 'Date', 'woocommerce' ); ?></th>
			<th class="td" scope="col" style="text-align: left;"><?php esc_html_e( 'Total', 'woocommerce' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<tr>
			<td class="td" style="text-align: left;">
				<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
			</td>
			<td class="td" style="text-align: left;"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></td>
			<td class="td" style="text-align: left;"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
		</tr>
	</tbody>
</table>

<?php
/*
 * @hooked WC_Emails::order_details() Shows the order details table
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Gateway_BACS::email_instructions() Output BACS bank details and instructions
 * @hooked Other gateways may add their payment instructions
 */
do_action( 'woocommerce_email_after_order_table', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::order_meta() Shows order meta data
 */
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );

/*
 * @hooked WC_Emails::customer_details() Shows customer details
 */
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );
?>

<?php if ( $additional_content ) : ?>
	<div style="margin-top: 20px;">
		<?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?>
	</div>
<?php endif; ?>

<?php
/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
