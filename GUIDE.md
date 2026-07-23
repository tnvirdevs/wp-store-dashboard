# WP Store Dashboard

A Shopify-style analytics dashboard for WordPress and WooCommerce. Replaces the default WordPress dashboard with a clean, real-time overview of your store's performance â€” revenue, orders, traffic, and abandoned carts â€” all in one place.

---

## What This Plugin Does

Out of the box, WordPress gives you a cluttered dashboard full of widgets you never use. WP Store Dashboard replaces all of that with a focused, data-driven command center built specifically for store owners.

After installing this plugin your WordPress dashboard becomes a live analytics panel showing:

- **Revenue & Orders** â€” total revenue, order count, average order value, and a breakdown by status (completed, processing, pending, cancelled) for the last 24 hours, 7 days, or 30 days
- **Traffic** â€” visitor sessions, new vs returning visitors, and device breakdown (desktop / mobile / tablet) tracked either by the built-in PHP tracker or your Google Analytics 4 property
- **Abandoned Carts** â€” carts that were started but never checked out, total lost revenue, and recovery rate
- **Recent Orders table** â€” last 10 orders with customer name, amount, status, and a direct edit link
- **Charts** â€” a revenue + orders line chart and a traffic bar chart, both updating per the selected time period

The left sidebar and top admin bar stay exactly as they are. Only the dashboard home screen is replaced.

---

## Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher
- WooCommerce 7.0 or higher (for order and cart data)
- OpenSSL PHP extension (for GA4 credential encryption â€” usually enabled by default)

---

## Installation

**Option A â€” Upload via WordPress admin**

1. Download the `.zip` file
2. Go to `Plugins â†’ Add New â†’ Upload Plugin`
3. Select the zip file and click **Install Now**
4. Click **Activate Plugin**

**Option B â€” Manual via FTP**

1. Unzip the file
2. Upload the `wp-store-dashboard` folder to `/wp-content/plugins/`
3. Go to `Plugins` in your WordPress admin and activate it

That's it. Go to `Dashboard â†’ Home` and you will see the new store dashboard immediately.

---

## Configuration

Go to `Dashboard â†’ Dashboard Settings` after activation.

**Traffic Tracker**

Choose one of two modes:

| Mode | When to use |
|---|---|
| Built-in PHP Tracker | No third-party tools. Tracks visits via a lightweight JS beacon. GDPR-friendly (IPs are hashed, never stored raw). Works behind cache plugins. |
| Google Analytics 4 | If you already have GA4 set up. Enter your GA4 Property ID and paste your Service Account JSON key. The plugin reads data from the GA4 Data API â€” it does not inject any tracking script. |

You can switch between modes at any time without losing historical data.

**Other Settings**

| Setting | Default | Description |
|---|---|---|
| Exclude roles from tracking | Administrator | Logged-in users with these roles won't be counted as visitors |
| Bot filtering | On | Filters known crawlers and bots from traffic numbers |
| Abandoned cart timeout | 60 minutes | How long before an inactive cart is marked abandoned |
| Cache duration | 15 minutes | How long dashboard data is cached before a fresh DB query runs |
| Data retention | 90 days | Raw visit logs older than this are auto-deleted by a daily cron job |

---

## How the Tracker Works (PHP mode)

Cache plugins serve static HTML â€” a PHP tracker firing on page load would never run. This plugin handles that correctly:

1. A tiny async JS snippet (~400 bytes) is injected into the page footer
2. It fires after the page loads and POSTs to `/wp-json/wsd/v1/track`
3. Hits are queued in a WordPress option (no page-load DB writes)
4. A cron job runs every minute and batch-inserts queued hits to the database
5. IPs are one-way hashed with your WordPress AUTH_SALT before storage â€” the raw IP is never saved

This means the tracker adds zero latency to page loads and is fully compatible with WP Rocket, LiteSpeed Cache, W3 Total Cache, and Varnish.

---

## Database Tables

The plugin creates three tables on activation:

| Table | What it stores |
|---|---|
| `{prefix}_wsd_sessions` | One row per unique visitor session â€” device, browser, new vs returning |
| `{prefix}_wsd_visits` | Individual page hits â€” URL, referrer, timestamp |
| `{prefix}_wsd_abandoned_carts` | Cart records with status: active, abandoned, or recovered |

All tables are removed cleanly when the plugin is deleted (not just deactivated).

---

## REST API Endpoints

The dashboard fetches all data via WordPress REST API. All endpoints require `manage_options` or `manage_woocommerce` capability.

```
GET  /wp-json/wsd/v1/overview?period=7d
GET  /wp-json/wsd/v1/orders?period=7d
GET  /wp-json/wsd/v1/orders/chart?period=7d
GET  /wp-json/wsd/v1/orders/recent
GET  /wp-json/wsd/v1/traffic?period=7d
GET  /wp-json/wsd/v1/traffic/chart?period=7d
GET  /wp-json/wsd/v1/abandoned?period=7d
GET  /wp-json/wsd/v1/abandoned/recent
POST /wp-json/wsd/v1/cache/flush
```

Period options: `24h`, `7d`, `30d`

---

## Compatibility

- Works with WooCommerce HPOS (High Performance Order Storage) â€” uses `wc_get_orders()`, never raw DB table queries
- Compatible with WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, and Varnish
- Compatible with Wordfence, iThemes Security, Sucuri, and Solid Security
- Multisite compatible â€” tables are created per site using `$wpdb->prefix`
- No conflicts with Elementor, Rank Math, or other common plugins

---

## File Structure

```
wp-store-dashboard/
â”œâ”€â”€ wp-store-dashboard.php       Main plugin file, constants, boot
â”œâ”€â”€ uninstall.php                Drops tables and options on delete
â”œâ”€â”€ includes/
â”‚   â”œâ”€â”€ class-plugin.php         Orchestrator â€” wires all modules
â”‚   â”œâ”€â”€ core/                    Loader, Activator, Deactivator, Database
â”‚   â”œâ”€â”€ admin/                   Dashboard hijack, Settings page, Fields
â”‚   â”œâ”€â”€ tracking/                TrackerFactory, PHP tracker, GA4 tracker
â”‚   â”œâ”€â”€ analytics/               Orders, Traffic, AbandonedCart query classes
â”‚   â”œâ”€â”€ api/                     REST controllers for each endpoint
â”‚   â””â”€â”€ helpers/                 Security, Cache, DateHelper, FormatHelper
â”œâ”€â”€ templates/
â”‚   â”œâ”€â”€ dashboard.php            Dashboard HTML shell
â”‚   â””â”€â”€ settings.php             Settings page HTML
â””â”€â”€ assets/
    â”œâ”€â”€ css/dashboard.css        Premium dashboard styles
    â”œâ”€â”€ css/settings.css         Settings page styles
    â””â”€â”€ js/dashboard.js          REST fetch, Chart.js rendering, UI logic
```

---

## Uninstalling

Deactivate the plugin first, then delete it from `Plugins â†’ Installed Plugins`. Deleting the plugin removes all three database tables and every `wsd_*` option from `wp_options`. No leftover data.

---

## License

GPL v2 or later â€” https://www.gnu.org/licenses/gpl-2.0.html
