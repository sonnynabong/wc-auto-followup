<?php
/**
 * Bank order follow-up email template (plain text)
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

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n";
echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

if ( $order->get_billing_first_name() ) {
	printf( esc_html__( 'Hi %s,', 'wc-auto-followup' ), esc_html( $order->get_billing_first_name() ) );
} else {
	esc_html_e( 'Hi there,', 'wc-auto-followup' );
}
echo "\n\n";

echo esc_html__( 'This is a friendly reminder that we are still awaiting your bank transfer for the following order. Please complete the payment at your earliest convenience.', 'wc-auto-followup' ) . "\n\n";

echo "----------------------------------------\n\n";

echo esc_html__( 'Order details', 'wc-auto-followup' ) . "\n\n";
echo sprintf( esc_html__( 'Order number: %s', 'wc-auto-followup' ), esc_html( $order->get_order_number() ) ) . "\n";
echo sprintf( esc_html__( 'Order date: %s', 'wc-auto-followup' ), esc_html( wc_format_datetime( $order->get_date_created() ) ) ) . "\n";
echo sprintf( esc_html__( 'Order total: %s', 'wc-auto-followup' ), wp_strip_all_tags( $order->get_formatted_order_total() ) ) . "\n\n";

/*
 * @hooked WC_Emails::order_details() Shows the order details table
 */
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );

echo "\n----------------------------------------\n\n";

/*
 * @hooked WC_Gateway_BACS::email_instructions() Output BACS bank details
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

echo "\n----------------------------------------\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
