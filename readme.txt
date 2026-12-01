=== Swift Delivery Date for WooCommerce ===
Contributors: tanim75
Tags: woocommerce, delivery date, estimated delivery, countdown timer, shipping timeline
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display accurate, cache-proof estimated delivery dates, 3-step visual shipping timelines, and live cut-off countdowns on WooCommerce product pages.

== Description ==

**Swift Delivery Date for WooCommerce** helps online stores boost conversion rates and reduce "When will my order arrive?" support messages by showing clear, trustworthy delivery estimates right on the product page.

Unlike bloated plugins that slow down your store or break with page caching, Swift Delivery Date uses a lightweight PHP date engine as the single source of truth, paired with scoped Vanilla CSS and zero build bloat.

= Key Features =

* **Accurate PHP Date Engine:** Uses `DateTimeImmutable` and your WordPress store timezone for accurate DST, leap-year, and business-day calculations.
* **Separate Processing & Transit Days:** Configure packing/dispatch business days separately from courier transit min/max days.
* **Daily Order Cut-off & Live Countdown:** Automatically shifts orders placed at or after your daily cut-off time to the next working day and shows a real-time ticking countdown.
* **Custom Weekend Days:** Skip Friday–Saturday, Saturday–Sunday, or any custom non-working days.
* **2 Modern Storefront Presets:** Switch between the **3-Step Visual Timeline** (Ordered → Dispatched → Est. Delivery) and the **Minimal Delivery Card**.
* **Split-Screen Admin Dashboard with Live Preview:** Customize colors, labels, and schedules with an instant side-by-side preview.
* **Cache Compatibility Mode:** Optional REST API sync (`/wp-json/wedc/v1/estimate`) with `Cache-Control: no-store` headers for WP Rocket, LiteSpeed, and Cloudflare users.
* **Variable Product & Stock Aware:** Automatically hides estimates on virtual, downloadable, out-of-stock, or backorder items and updates live when shoppers switch variations.
* **HPOS-Safe Order Delivery Snapshot:** Saves each order's estimated delivery window as immutable WooCommerce order metadata.
* **Shortcode Support:** Use `[swift_delivery_date]` anywhere inside Block Themes, Elementor, or page builders.

== Installation ==

1. Upload the `swift-delivery-date` folder to `/wp-content/plugins/`, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress (requires WooCommerce 8.0+).
3. Navigate to **WooCommerce → Swift Delivery** to configure processing days, transit days, cut-off time, weekends, and design presets.

== Frequently Asked Questions ==

= Does this work with full-page caching plugins like WP Rocket or LiteSpeed Cache? =
Yes. Enable **Cache Compatibility Mode** under **WooCommerce → Swift Delivery**. The plugin will fetch a fresh `no-store` estimate once on page load and fall back safely if offline.

= Is it compatible with WooCommerce High-Performance Order Storage (HPOS)? =
Yes. HPOS compatibility is explicitly declared and all order metadata uses the official WooCommerce CRUD API.

= Can I place the delivery card anywhere in a Block Theme or Elementor? =
Yes. Use the `[swift_delivery_date]` shortcode on any single product template.

== Changelog ==

= 1.0 =
* Initial release with PHP DateTimeImmutable engine, 3-Step Visual Timeline & Minimal presets, live countdown timer, split-screen admin live preview, HPOS-safe order snapshots, and optional REST API cache compatibility mode.