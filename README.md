# WooCommerce Bank Order Auto Follow-up

Sends automated email reminders to customers with unpaid bank-to-bank (BACS) orders. Configurable payment methods and multiple reminder schedules (e.g., 24h, 72h, 7 days).

## Requirements

- WordPress 5.0+
- WooCommerce 5.0+
- PHP 7.4+

## Installation

1. Copy the `wc-auto-followup` folder into `wp-content/plugins/`
2. Activate **WooCommerce Bank Order Auto Follow-up** under **Plugins**
3. Go to **WooCommerce → Bank Follow-ups** to configure
4. Enable the email in **WooCommerce → Settings → Emails** (Bank order payment reminder)

## Configuration

### Payment methods

Choose which payment gateways receive follow-up emails. Typically BACS and other bank transfer methods. Use the checkboxes to enable/disable each gateway.

### Reminder schedule

Define multiple reminders with:

- **Delay (hours)** – Hours after order creation before sending (e.g. 24, 72, 168 for 1 day, 3 days, 7 days)
- **Subject** – Email subject. Use `{order_number}` for the order number
- **Heading** – Email heading in the template

Default schedule:

| Delay | Subject |
|-------|---------|
| 24h   | Reminder: Complete your bank transfer for order #{order_number} |
| 72h   | Second reminder: Your order is awaiting payment |
| 7 days| Final reminder: Please complete your bank transfer |

## How it works

1. A daily WP-Cron job runs and checks for eligible orders
2. Orders must be **On hold** and use one of the selected payment methods
3. For each order, the plugin checks whether the next scheduled reminder is due
4. At most one reminder per order is sent per cron run
5. Sent reminders are stored in order meta to avoid duplicates

## Email content

The follow-up email includes:

- Order summary (number, date, total)
- Full order details via WooCommerce
- Bank details and instructions (for BACS) from your gateway
- Customer details section

## Development

```
wc-auto-followup/
├── wc-auto-followup.php          # Main plugin file
├── includes/
│   ├── class-wcaf-activator.php  # Activation/deactivation
│   ├── class-wcaf-admin.php      # Settings page
│   ├── class-wcaf-cron.php       # Cron handler
│   └── class-wcaf-email.php      # Custom WC_Email
├── templates/emails/             # Email templates
└── assets/                       # Admin assets
```

## License

GPL-2.0-or-later
