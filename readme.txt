=== Cartexa – Side Cart & Floating Cart for WooCommerce ===
Contributors: webtendhq,devhasib
Tags: woocommerce cart, side cart, ajax cart, sliding cart, mini cart
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 7.0
WC tested up to: 11.3

AJAX side cart for WooCommerce: sliding drawer or popup, cross-sell slider, free shipping bar, coupon box, save for later and more. No jQuery.

== Description ==

**Cartexa – Smart Cart** replaces the default WooCommerce cart redirect with a smooth, instant AJAX experience that keeps shoppers on the page and moving toward checkout.

12 independent modules. One lightweight plugin. Works with any theme — No jQuery dependency, zero page reloads.

🎥 **See Cartexa in Action:**

https://youtu.be/5X_ZIH_6OtM?si=dFmSGuFozEJiP_FU

📖 [View Documentation](https://webtend.net/docs/cartexa-doc.html) | 🌐 [WebTend](https://webtend.net/)

= 🛒 Cart Modules =

**Side Cart (AJAX Drawer)**
A smooth slide-in drawer from the right or left edge. Opens on add-to-cart, icon click, or both. Live quantity controls, item removal, and real-time subtotal — all without a page reload. Shows sale prices, savings badges, and WooCommerce notices inside the drawer.

**Style & Layout**
Choose a side drawer or a centered popup, then adjust corner radius, button shape, shadow and font (system or inherited from your theme) with a live preview. Full width on phones.

**Floating Cart Button**
A persistent floating action button (FAB) fixed to a corner of the screen (off by default — switch it on under Cartexa → Floating Cart). Live item count badge. Hides automatically on cart and checkout pages.

**Mini Cart — Shortcode + Widget**
Place `[cartexa_cart_icon]` anywhere with a shortcode, or add the Cartexa Cart Icon widget to any widget area. Three icon styles: Bag, Basket, Trolley.

**Block Theme Support — Cart Icon Block + Mini-Cart Block**
Using a block (Full Site Editing) theme? Add the **Cartexa Cart Icon** block to your header or any template, with a choice of icon, optional text label and the usual colour/spacing controls. If your header already uses the WooCommerce **Mini-Cart** block, Cartexa can make it open the Cartexa side cart instead (Cartexa → Cart Icon → "Use Cartexa for the WooCommerce Mini-Cart block"). Cart and Checkout block pages keep their normal behaviour.

**Nav Menu Cart Icon**
Automatically inject the cart icon into any registered WordPress navigation menu — no shortcode or widget needed.

= 🚀 Conversion Modules =

**Cross-sell Slider**
Recommends products inside the cart and adds them in one click. Uses the cross-sells you set on your products (then upsells, then optionally related products). Products already in the cart, out of stock or hidden are skipped.

**Coupon Box**
Let customers apply and remove WooCommerce coupon codes without leaving the drawer, with the discount shown instantly.

**Save for Later**
Shoppers move items out of the cart and bring them back later. Saved items are kept for logged-in customers and merged when a guest logs in.

**Free Shipping Progress Bar**
Show customers exactly how close they are to qualifying for free shipping. Reads the minimum order amount of your WooCommerce Free Shipping method for the shopper's zone (or use your own amount), and updates live as the cart changes. Custom messages with `{amount}` placeholder.

**Trust Badges**
Reassurance icons inside the drawer — Secure Checkout, Easy Returns, Fast Shipping, 24/7 Support — plus two custom text slots.

**Stock Scarcity Messages**
Low-stock warnings on cart items using real WooCommerce stock data. Configurable threshold and message template with `{qty}` placeholder.

**Toast Notifications**
Non-blocking "Added to cart!" notifications with product thumbnail and View Cart link. Auto-dismiss with configurable duration. Four position options.

**Undo Remove Item**
When a customer clicks the remove button, the item is removed and a countdown "Undo" toast appears; clicking Undo restores the item through WooCommerce. Configurable undo window (3–10 seconds).

= ⚡ Performance =

* **No jQuery dependency** — pure vanilla ES6 throughout
* **Module-level loading** — disabled modules register zero hooks and load zero assets
* **Smart enqueue** — CSS/JS and the drawer markup load only where needed: WooCommerce pages, or pages that use the floating cart, nav menu icon, shortcode or widget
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
2. Select `cartexa-smart-cart-for-woocommerce.zip` and click **Install Now**
3. Click **Activate Plugin**
4. Navigate to **Cartexa** in the WordPress admin sidebar
5. Enable the modules you want from the left sidebar navigation
6. Add `[cartexa_cart_icon]` to your header, or use the widget, or enable the Nav Menu module

== Frequently Asked Questions ==

= Does Cartexa work with my theme? =
Yes. Cartexa injects all frontend UI via `wp_footer` — it does not override any WooCommerce templates. Tested with a classic theme (Twenty Twenty-One) and a block theme (Twenty Twenty-Five); it is built to work with any standards-compliant theme. If a theme's own button styles affect the drawer, please let us know in the support forum.

= I use a block theme. How do I add the cart icon? =
Open the Site Editor, edit your header and insert the **Cartexa Cart Icon** block. If your header already contains the WooCommerce Mini-Cart block, leave it as it is: Cartexa makes it open the Cartexa side cart (you can switch this off under Cartexa → Cart Icon).

= Does it require jQuery? =
No. The entire frontend codebase is pure vanilla JavaScript (ES6). There is no jQuery dependency; if jQuery is present, Cartexa listens to WooCommerce's jQuery events through a small bridge.

= How do I add the cart icon to my header? =
Three ways: (1) Shortcode `[cartexa_cart_icon]` in any shortcode-ready location. (2) The Cartexa Cart Icon widget in Appearance → Widgets. (3) Enable Settings → Nav Menu to auto-inject into your navigation menu.

= Can I enable all modules at once? =
Yes. Each module is independently toggleable and has zero overhead when disabled.

= Does it work with variable products? =
Yes. The product page add-to-cart button works once a variation is chosen, and the chosen attributes are shown in the drawer.

= Can I use a popup instead of a side drawer? =
Yes. Go to Cartexa → Style & Layout and choose "Centered popup". Corner radius, button shape, shadow and font can be adjusted there too.

= Where do the cross-sell products come from? =
From the "Cross-sells" you set on a product (Product data → Linked products). If the cart items have none, upsells are used, and then related products if you leave that option on.

= Is HPOS supported? =
Yes. Cartexa declares full High-Performance Order Storage compatibility. All cart operations use `WC()->cart` — no direct order table queries.

= Does it work with WooCommerce Cart and Checkout Blocks? =
Yes. Cartexa implements Level 1 (JS store API events) and Level 2 (Block page detection) support. The drawer and floating button automatically adjust their behavior on Block-based cart and checkout pages.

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

= 1.0.3 =
* Improved: Settings menu reorganised from 16 entries to 7 (Side Cart, Floating Cart, Style & Layout, Sales Modules, Cart Icons, Notifications, Advanced & Tools) using sub-tabs and a card grid for the sales modules. The Save Changes button now sits in a sticky bar at the top right, so it is always visible. Old settings links keep working.
* New: **Cartexa Cart Icon** block for block themes and the Site Editor — icon style, optional label, colour and spacing controls, live item-count badge.
* New: WooCommerce **Mini-Cart block** integration — the Mini-Cart button in a block-theme header now opens the Cartexa side cart (setting: Cartexa → Cart Icon; on by default, not applied on Cart/Checkout block pages).
* New: Cartexa CSS/JS and the drawer now load on any page that shows the Cart Icon block or the Mini-Cart block, including headers built in the Site Editor.
* Improved: The Mini-Cart block badge stays in sync when items are changed inside the Cartexa drawer.
* Fix: The widget's "Show label" option never showed the label.

= 1.0.2 =
* Tweak: The floating cart button is now off by default, so Cartexa loads its CSS/JS only where it is needed.
* New: Cross-sell slider in the drawer with one-click add (cross-sells, then upsells, then optional related products).
* New: Style & Layout tab — side drawer or centered popup, corner radius, button shape, shadow, font, full width on mobile, and a live preview.
* New: Free shipping bar now really auto-detects the threshold from your WooCommerce Free Shipping method, and updates live when the cart changes.
* Fix: JavaScript syntax error that stopped the whole cart script from running.
* Fix: Plugin could trigger a fatal error on activation (Save for Later class was not loadable).
* Fix: Saving one settings tab reset the settings of every other tab.
* Fix: Admin stylesheet and script were never loaded on the Cartexa settings screens.
* Fix: The Side Cart settings screen printed broken markup and hid the other tabs' fields.
* Fix: Undo Remove, Toast notifications and Nav Menu settings were not passed to the script, so those features did nothing. Undo now restores the item through WooCommerce itself.
* Fix: Scarcity messages and the Save for Later button disappeared after the first cart update.
* Fix: Save for Later, coupon actions and the cart did not refresh the drawer after changes; the saved nonce was never renewed.
* Fix: Cart requests now retry once with a fresh security token when the token on a long-cached page has expired (previously the drawer stopped working until the page was reloaded).
* Fix: Product names containing characters such as "&" were shown double-encoded in the drawer.
* Fix: Drawer markup was printed on pages where its CSS/JS was not loaded; both now follow the same rule.
* Fix: Buttons and fields inside the drawer picked up button styles from some themes.
* Fix: The "Added to cart" notice appeared after every cart refresh and could cover the open drawer; it now shows only for a real add-to-cart when the drawer does not open by itself.
* Fix: The "Enable cart icon" setting had no effect; it now switches the shortcode and the widget.
* Fix: Uninstall now also removes saved-for-later lists.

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

= 1.0.3 =
Adds block-theme support: a Cartexa Cart Icon block and Mini-Cart block integration. On block themes, the header's Mini-Cart button now opens the Cartexa side cart (can be switched off under Cartexa → Cart Icon).

= 1.0.2 =
Important update: fixes a script error and a settings-saving bug, makes Undo Remove and Toast notifications work, and adds a cross-sell slider and a Style & Layout tab.

= 1.0.1 =
Adds Save for Later and free Coupon Box inside the drawer. Recommended update.



= 1.0.0 =
Initial release.
