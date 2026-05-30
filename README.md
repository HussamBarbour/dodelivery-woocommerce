# DoDelivery WooCommerce Integration

Integrates WooCommerce with the [DoDelivery.me](https://dodelivery.me) shipping service, allowing you to dispatch orders directly from your WooCommerce admin.

## Requirements

- WordPress 5.8+
- WooCommerce 6.0+
- PHP 7.4+
- A DoDelivery vendor account (API credentials)

## Installation

1. Upload the `dodelivery-woocommerce` folder to `/wp-content/plugins/`.
2. Activate the plugin through **Plugins → Installed Plugins**.
3. Go to **WooCommerce → Settings → DoDelivery Settings** and enter your credentials.

## Configuration

Navigate to **WooCommerce → Settings → DoDelivery Settings**.

### API Setup

| Field | Description |
|---|---|
| Base URL | Your DoDelivery API base URL (e.g. `https://uat.dodelivery.me/`) |
| Username | Your DoDelivery account username |
| Password | Your DoDelivery account password |
| Header Code | The `code` header value required by the API (e.g. `01200e`) |

Click **Test Connection** to verify your credentials. On success, an authentication token is saved automatically and the webhook endpoint is registered with DoDelivery.

### Pickup Address

The store location that DoDelivery drivers collect orders from.

| Field | Description |
|---|---|
| Pickup Name | Contact name at the pickup location |
| Pickup Phone | Contact phone number |
| Pickup Address | Full address text |
| Pickup Latitude | GPS latitude for precise routing |
| Pickup Longitude | GPS longitude for precise routing |

### Default Order Settings

| Field | Description |
|---|---|
| Default Vehicle Type | `Car` or `Bike` — used when placing orders with DoDelivery |

## Sending Orders to DoDelivery

Orders with status **Processing** or **Completed** can be dispatched to DoDelivery in two ways:

### From the Order List

A **Send to DoDelivery** button appears in the action column of each eligible order row. Click it to dispatch the order without opening the order detail page. The button changes to **Sent!** on success and the page reloads to reflect the updated state.

### From the Order Detail Page

Open any eligible order and use the **DoDelivery Action** meta box in the sidebar. Click **Send to DoDelivery** to dispatch the order. A success or error message is shown inline, and the page reloads on success.

Once an order has been sent, both entry points display the DoDelivery Order ID instead of the send button.

## Webhook

The plugin registers a REST endpoint to receive live status updates from DoDelivery:

```
POST /wp-json/dodelivery/v1/webhook
```

When DoDelivery sends a status update, the plugin:

1. Looks up the matching WooCommerce order by order number.
2. Adds an order note with the new delivery status.

The webhook URL is registered automatically when **Test Connection** succeeds. If you need to register it manually, use the DoDelivery API with the URL above.

## Authentication & Token Management

- The plugin authenticates with the DoDelivery API using username/password on first use and stores the bearer token in WordPress options.
- If a request returns `401 Unauthorized`, the token is deleted and re-authentication is attempted automatically before retrying the request.

## HPOS Compatibility

The plugin fully supports WooCommerce [High Performance Order Storage (HPOS)](https://woocommerce.com/document/high-performance-order-storage/). Both the order detail meta box and the order list action button work correctly with both the classic `shop_order` post type and the HPOS `woocommerce_page_wc-orders` screen.

## Changelog

### 1.0.0
- Initial release.
- API authentication with auto token refresh.
- Send orders from the order list and order detail page.
- Configurable pickup address and vehicle type.
- Webhook endpoint for live status updates.
- HPOS support.

## License

GPLv2 or later.
