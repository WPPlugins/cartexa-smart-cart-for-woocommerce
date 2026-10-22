=== Cartexa – Smart Cart for WooCommerce ===
Contributors: webtendhq,devhasib
Tags: woocommerce cart, side cart, ajax cart, sliding cart, mini cart
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 7.0
WC tested up to: 9.9

AJAX side cart for WooCommerce with a sliding cart drawer, floating cart, free shipping bar, coupon box, and save for later. No jQuery.

== Description ==

**Cartexa – Smart Cart** replaces the default WooCommerce cart redirect with a smooth, instant AJAX experience that keeps shoppers on the page and moving toward checkout.

8 independent modules. One lightweight plugin. Works with any theme — No jQuery dependency, zero page reloads.

🎥 **See Cartexa in Action:**

https://youtu.be/5X_ZIH_6OtM?si=dFmSGuFozEJiP_FU

📖 [View Documentation](https://webtend.net/docs/cartexa-doc.html) | 🌐 [WebTend](https://webtend.net/)

= 🛒 Cart Modules =

**Side Cart (AJAX Drawer)**
A smooth slide-in drawer from the right or left edge. Opens on add-to-cart, icon click, or both. Live quantity controls, item removal, and real-time subtotal — all without a page reload. Shows sale prices, savings badges, and WooCommerce notices inside the drawer.

**Floating Cart Button**
A persistent floating action button (FAB) fixed to a corner of the screen. Live item count badge. Hides automatically on cart and checkout pages.

**Mini Cart — Shortcode + Widget**
Place `[cartexa_cart_icon]` anywhere with a shortcode, or add the Cartexa Cart Icon widget to any widget area. Three icon styles: Bag, Basket, Trolley.

**Nav Menu Cart Icon**
Automatically inject the cart icon into any registered WordPress navigation menu — no shortcode or widget needed.

= 🚀 Conversion Modules =

**Free Shipping Progress Bar**
Show customers exactly how close they are to qualifying for free shipping. Auto-detects your WooCommerce free shipping threshold. Custom messages with `{amount}` placeholder.

**Trust Badges**
Reassurance icons inside the drawer — Secure Checkout, Easy Returns, Fast Shipping, 24/7 Support — plus two custom text slots.

**Stock Scarcity Messages**
Low-stock warnings on cart items using real WooCommerce stock data. Configurable threshold and message template with `{qty}` placeholder.

**Toast Notifications**
Non-blocking "Added to cart!" notifications with product thumbnail and View Cart link. Auto-dismiss with configurable duration. Four position options.

**Undo Remove Item**
When a customer clicks the remove button, Cartexa delays the actual deletion and shows a countdown "Undo" toast. Configurable undo window (3–10 seconds).

= ⚡ Performance =

* **No jQuery dependency** — pure vanilla ES6 throughout
* **Module-level loading** — disabled modules register zero hooks and load zero assets
* **Smart enqueue** — CSS/JS load only on WooCommerce pages by default
* **Single AJAX call** — one request refreshes the entire cart state
* **WooCommerce Blocks** — Cart and Checkout Blocks compatible (Level 1 + Level 2 support)

= 🔧 Developer Features =

* PSR-4 namespaced PHP under `Cartexa\`
* 25+ action and filter hooks for extensibility
* Theme template overrides: copy to `{theme}/cartexa-smart-cart/`
* Public JS API: `window.Cartexa.open()`, `.close()`, `.refresh()`, `.getData()`
* Custom DOM events: `cartexa:drawer:open`, `cartexa:cart:refreshed`, and more
* HPOS (High-Performance Order Storage) compatibility declared
* Cart Refresh on Tab Focus — prevents stale cart data when switching browser tabs
* Export / Import settings — backup and copy configuration between sites

== Installation ==

1. Go to **Plugins → Add New → Upload Plugin**
2. Select `cartexa-smart-cart.zip` and click **Install Now**
3. Click **Activate Plugin**
4. Navigate to **Cartexa** in the WordPress admin sidebar
5. Enable the modules you want from the left sidebar navigation
6. Add `[cartexa_cart_icon]` to your header, or use the widget, or enable the Nav Menu module

== Frequently Asked Questions ==

= Does Cartexa work with my theme? =
Yes. Cartexa injects all frontend UI via `wp_footer` — it does not override any WooCommerce templates. Tested with Astra, Kadence, GeneratePress, OceanWP, Flatsome, Storefront, Divi, Blocksy, Hello Elementor, Bricks, and Twenty Twenty-Five.

= Does it require jQuery? =
No. The entire frontend codebase is pure vanilla JavaScript (ES6). There is zero jQuery dependency.

= How do I add the cart icon to my header? =
Three ways: (1) Shortcode `[cartexa_cart_icon]` in any shortcode-ready location. (2) The Cartexa Cart Icon widget in Appearance → Widgets. (3) Enable Settings → Nav Menu to auto-inject into your navigation menu.

= Can I enable all modules at once? =
Yes. Each module is independently toggleable and has zero overhead when disabled.

= Does it work with variable products? =
Yes. Variation attributes, images, and per-variation pricing all display correctly in the drawer and all modules.

= Is HPOS supported? =
Yes. Cartexa declares full High-Performance Order Storage compatibility. All cart operations use `WC()->cart` — no direct order table queries.

= Does it work with WooCommerce Cart and Checkout Blocks? =
Yes. Cartexa implements Level 1 (JS store API events) and Level 2 (Block page detection) support. The drawer, FAB, and Sticky Bar automatically adjust their behavior on Block-based cart and checkout pages.

= What happens to settings if I deactivate the plugin? =
Settings are preserved on deactivation. Only deleting the plugin triggers `uninstall.php` which removes all plugin data from the database.

= Can I export my settings to another site? =
Yes. Go to Cartexa → Export / Import in the admin panel to download a JSON backup of your settings or import them on another site.

== Screenshots ==

1. AJAX side cart drawer — items, quantity controls, sale prices, savings badges, and trust badges.
2. Floating cart button (FAB) with live badge count and add-to-cart toast notification.
3. Free shipping progress bar, coupon box, and trust badges — conversion modules.
4. Admin settings panel — left sidebar navigation with toggle controls.
5. All active modules overview.

== Changelog ==

= 1.0.1 =
* New: Save for Later — move cart items to a saved list and restore anytime
* New: Coupon Box — apply and remove WooCommerce coupon codes inside the drawer (free)
* Fix: Single product add-to-cart — `FormData(form, submitter)` now used so `add-to-cart=ID` is included in POST; WC error notices checked in response HTML (HTTP 200 alone is not sufficient)
* Fix: Variable products — listener no longer wired at init based on `.disabled` class; drawer correctly intercepts first valid variation selection
* Fix: Shop/archive pages — jQuery bridge installed so WooCommerce `$(body).trigger('added_to_cart')` reaches vanilla JS listeners; drawer opens on all page types
* Fix: Blog/page assets — force-load when Floating Cart, Nav Menu, or Shortcode module is active, preventing unstyled markup
* Fix: Server-side qty validation uses `get_max_purchase_quantity()` (respects sold-individually, backorders, third-party limits) and runs `woocommerce_update_cart_validation` filter before `set_quantity()`
* Tweak: Plugin name and tags updated for better WP.org search visibility
* Tweak: "Zero jQuery" corrected to "No jQuery dependency" — jQuery bridge used when present

= 1.0.0 =
* Initial release.
* 8 conversion modules: Side Cart Drawer, Floating Cart (FAB), Nav Menu Cart Icon, Free Shipping Bar, Trust Badges, Stock Scarcity Messages, Toast Notifications, Undo Remove.
* Show sale price and savings badge on cart items inside the drawer.
* WooCommerce notices displayed inside the drawer (error, success, info).
* Discount and final total rows in the drawer footer when coupons are applied.
* Export / Import settings as JSON — backup and copy between sites.
* Cart Refresh on Tab Focus — auto-syncs cart state when switching browser tabs.
* WooCommerce Blocks support — Level 1 (Store API events) and Level 2 (Block page detection).
* No jQuery dependency — pure vanilla ES6 throughout.
* HPOS and Cart/Checkout Blocks compatibility declared.
* PSR-4 namespaced PHP under Cartexa\, 25+ hooks, theme template overrides.
* Public JS API (window.Cartexa) and 8 custom DOM events.
* Translation-ready — .pot file included with 200+ strings.
* Left sidebar admin panel.

== Upgrade Notice ==

= 1.0.1 =
Adds Save for Later and free Coupon Box inside the drawer. Recommended update.



= 1.0.0 =
Initial release.
