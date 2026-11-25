=== Cartexa – Smart Cart for WooCommerce ===
Contributors: webtendhq, devhasib
Tags: woocommerce cart, side cart, ajax cart, sliding cart, mini cart
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 7.0
WC tested up to: 11.3


Smart AJAX side cart for WooCommerce with cross-sells, free shipping progress, coupons, save for later, and conversion tools.


== Description ==

**Cartexa – Smart Cart for WooCommerce** transforms the default WooCommerce shopping cart into a modern, convenient shopping experience with an AJAX-powered side cart, smart cart features, and product recommendations.

Instead of redirecting customers to the cart page after adding a product, Cartexa keeps them shopping with a smooth sliding cart drawer or centered popup. Customers can update quantities, remove products, apply coupons, save items for later, and discover relevant cross-sell products without leaving the current page.

Whether you run a fashion store, electronics shop, beauty store, or general WooCommerce business, Cartexa helps create a better shopping cart experience.

**12 Independent Modules. One Lightweight WooCommerce Cart Plugin.**

🎥 **See Cartexa in Action:**

https://youtu.be/5X_ZIH_6OtM?si=dFmSGuFozEJiP_FU

📖 [View Documentation](https://webtend.net/docs/cartexa-doc.html) | 🌐 [WebTend](https://webtend.net/)


= Why Choose Cartexa? =

* **AJAX Side Cart:** Let customers manage their shopping cart without page reloads.
* **Smart Cross-sells:** Display relevant WooCommerce cross-sell products inside the cart.
* **Flexible Cart Design:** Choose between a sliding drawer and a centered popup.
* **Free Shipping Progress:** Encourage customers to reach your free shipping threshold.
* **Built-in Coupon Box:** Apply and remove discount coupons directly inside the cart.
* **Save for Later:** Let shoppers save products and return to them later.
* **Conversion Tools:** Add trust badges, stock messages, and cart notifications.
* **Lightweight Performance:** Built with vanilla JavaScript and no jQuery dependency.

= 🛒 AJAX Side Cart & Cart Experience =

**Side Cart – Sliding Cart Drawer**

Replace the standard WooCommerce cart redirect with a responsive AJAX side cart. The cart drawer opens automatically when customers add products or manually through a cart icon.

Features include:

* Slide-in drawer from the left or right.
* Live cart quantity updates.
* AJAX product removal.
* Real-time subtotal and cart totals.
* Sale prices and savings badges.
* WooCommerce notices inside the drawer.
* Coupon discounts and final total display.
* Cart refresh when switching browser tabs.

**Style & Layout**

Customize the appearance of your WooCommerce side cart.

* Choose a sliding side drawer or centered popup.
* Adjust corner radius and button shape.
* Customize shadows and typography.
* Inherit fonts from your active theme or use system fonts.
* Enable full-width cart layout on mobile devices.
* Preview design changes in the admin panel.

**Floating Cart Button**

Keep a floating shopping cart accessible while customers browse your store.

* Fixed floating cart button.
* Live cart item count.
* Customizable screen position.
* Automatic visibility handling on cart and checkout pages.
* Optional activation.

**Mini Cart – Shortcode & Widget**

Add a WooCommerce cart icon anywhere on your website.

Use the shortcode:

[cartexa_cart_icon]

Or add the Cartexa Cart Icon widget to a supported widget area.

Choose from three cart icon styles: Bag, Basket, and Trolley.

**Navigation Menu Cart Icon**

Automatically add a cart icon to registered WordPress navigation menus without requiring a shortcode or widget.

= 🚀 Smart Cart & Conversion Modules =

**Cross-sell Slider – Product Recommendations**

Show relevant product recommendations directly inside the WooCommerce side cart.

Cartexa uses your existing WooCommerce product relationships:

* Cross-sell products first.
* Upsell products as a fallback.
* Related products as an optional fallback.

Customers can add recommended products with one click.

The recommendation system automatically skips products that are already in the cart, hidden products, and unavailable products.

This helps customers discover additional products while creating opportunities to increase average order value.

**Coupon Box – WooCommerce Coupons**

Allow customers to manage discount codes without leaving the cart drawer.

* Apply WooCommerce coupon codes.
* Remove applied coupons.
* Display discount information.
* Refresh cart totals after coupon changes.
* Show relevant WooCommerce notices.

**Save for Later**

Give customers a convenient way to save products instead of removing them permanently.

* Move products from cart to saved items.
* Restore saved products to the cart.
* Keep saved items for logged-in customers.
* Merge guest saved items when a guest customer logs in.

**Free Shipping Progress Bar**

Encourage customers to reach your WooCommerce free shipping threshold.

* Automatically detect the minimum order amount from the WooCommerce Free Shipping method.
* Support a custom shipping threshold.
* Display remaining spending amount.
* Update progress automatically when the cart changes.
* Customize progress messages with the `{amount}` placeholder.

**Trust Badges**

Display reassuring messages inside the cart drawer.

Available default messages:

* Secure Checkout.
* Easy Returns.
* Fast Shipping.
* 24/7 Support.

Includes two customizable text slots.

**Stock Scarcity Messages**

Display low-stock messages using actual WooCommerce inventory data.

* Configurable low-stock threshold.
* Dynamic stock quantity.
* Custom message template.
* `{qty}` placeholder support.

**Toast Notifications**

Display lightweight cart notifications when customers add products.

* Product thumbnail.
* Added-to-cart message.
* View Cart link.
* Configurable auto-dismiss duration.
* Four notification positions.

**Undo Remove Item**

Allow customers to restore accidentally removed cart items.

* Remove items instantly.
* Display an Undo notification.
* Restore items through WooCommerce cart functionality.
* Configurable undo countdown from 3 to 10 seconds.

= ⚡ Performance & Compatibility =

Cartexa is designed to provide a lightweight WooCommerce cart experience.

* No jQuery dependency.
* Pure vanilla JavaScript ES6 frontend.
* Independent, toggleable modules.
* Conditional CSS and JavaScript loading.
* Cart markup loaded only when required.
* Single AJAX request for complete cart state refresh.
* WooCommerce Cart and Checkout Blocks integration.
* HPOS compatibility declaration.
* Theme-friendly frontend implementation.

Disabled modules are designed to avoid unnecessary hooks and frontend assets.

= 🔧 Developer-Friendly Features =

Cartexa includes extension points for developers and agencies.

* PSR-4 namespaced PHP under `Cartexa\`.
* 25+ action and filter hooks.
* Theme template overrides.
* Public JavaScript API.
* Custom DOM events.
* Settings export and import.
* WooCommerce integration.
* Vanilla JavaScript frontend.

**Public JavaScript API**

```javascript
window.Cartexa.open();
window.Cartexa.close();
window.Cartexa.refresh();
window.Cartexa.getData();
```

**Custom DOM Events**

Examples include:

```javascript
cartexa:drawer:open
cartexa:cart:refreshed
```

**Theme Template Overrides**

Copy supported template files into:

```text
your-theme/cartexa-smart-cart/
```

Refer to the documentation for available hooks, filters, events, and template override instructions.

= 🛍️ Who Should Use Cartexa? =

Cartexa is suitable for:

* Fashion and clothing stores.
* Electronics and gadget stores.
* Beauty and cosmetics shops.
* Home and lifestyle stores.
* General WooCommerce stores.
* WooCommerce developers and agencies.

Improve your store's cart experience with a modern AJAX shopping cart and useful conversion tools.

== Installation ==

1. Install and activate WooCommerce.
2. Go to Plugins → Add New → Upload Plugin.
3. Upload `cartexa-smart-cart-for-woocommerce.zip`.
4. Click Install Now and activate Cartexa.
5. Open Cartexa from your WordPress admin dashboard.
6. Enable the cart modules you want to use.
7. Configure your side cart, floating cart, and conversion settings.

To display a cart icon in your header, use the `[cartexa_cart_icon]` shortcode, the Cartexa Cart Icon widget, or the Navigation Menu module.

== Frequently Asked Questions ==

= What is Cartexa for WooCommerce? =

Cartexa is a WooCommerce smart cart plugin that adds an AJAX-powered side cart, mini cart, floating cart, cross-sell recommendations, coupon management, and cart conversion features.

= Does Cartexa replace the default WooCommerce cart? =

Cartexa improves the default cart interaction by providing an AJAX side cart or popup. Customers can manage cart items without being redirected to another page.

= Does Cartexa require jQuery? =

No. Cartexa uses vanilla JavaScript ES6 and has no jQuery dependency. When jQuery is present, a small compatibility bridge listens to WooCommerce events where needed.

= Does Cartexa work with any WordPress theme? =

Cartexa is designed to work with standard-compliant WordPress themes. It injects its frontend interface through WordPress hooks instead of replacing WooCommerce templates. Theme-specific CSS conflicts may still require adjustments.

= Can I use a popup instead of a sliding cart drawer? =

Yes. Open Cartexa → Style & Layout and choose the Centered Popup layout. You can also customize corner radius, button shape, shadow, and typography.

= How do I add a WooCommerce cart icon to my header? =

You have three options:

1. Use `[cartexa_cart_icon]` in a shortcode-compatible location.
2. Add the Cartexa Cart Icon widget.
3. Enable the Nav Menu Cart Icon module.

= Does Cartexa support variable products? =

Yes. Customers can add a variable product after selecting a valid variation. Selected variation attributes are displayed in the cart drawer.

= How do cross-sell recommendations work? =

Cartexa uses WooCommerce product relationships. It first checks cross-sell products, then upsells, and optionally related products. Products already in the cart or unavailable products are skipped.

= Can customers apply coupons inside the side cart? =

Yes. The built-in Coupon Box allows customers to apply and remove WooCommerce coupon codes directly inside the drawer.

= Can customers save products for later? =

Yes. Customers can move products into a saved list and restore them later. Logged-in customers' saved items are retained, and guest items are merged when they log in.

= How does the free shipping progress bar work? =

Cartexa can automatically detect the minimum order amount configured in your WooCommerce Free Shipping method for the customer's shipping zone. Alternatively, you can configure a custom threshold.

= Does Cartexa support WooCommerce Cart and Checkout Blocks? =

Cartexa includes integration for WooCommerce Cart and Checkout Blocks, using Store API events and block page detection. Test compatibility with your specific WooCommerce and block configuration.

= Is Cartexa HPOS compatible? =

Cartexa declares compatibility with WooCommerce High-Performance Order Storage (HPOS). Its cart functionality uses WooCommerce cart APIs rather than directly querying order tables.

= Can I disable individual modules? =

Yes. Each supported module has an independent toggle in the Cartexa settings panel.

= Does deactivating Cartexa delete my settings? =

No. Plugin settings are preserved when you deactivate Cartexa. Deleting the plugin triggers its uninstall routine, which removes plugin data according to the uninstall implementation.

= Can I export settings to another website? =

Yes. Use the Export / Import section to download a JSON backup of your configuration and import it on another installation.

= Where can I find Cartexa documentation? =

Visit:

https://webtend.net/docs/cartexa-doc.html

== Screenshots ==

1. AJAX side cart drawer with product items, quantity controls, prices, savings badges, and trust badges.
2. Floating WooCommerce cart button with live item count and toast notification.
3. Smart cross-sell slider, free shipping progress bar, and coupon box.
4. Cartexa admin dashboard with organized settings navigation and module controls.
5. Cartexa conversion modules and configuration overview.

== Changelog ==

= 1.0.2 =
* Improved: Settings menu reorganized from 16 entries to 7 using sub-tabs and a card grid for sales modules.
* Improved: Sticky Save Changes bar for easier settings management.
* Tweak: Floating Cart is now disabled by default to reduce unnecessary asset loading.
* New: Cross-sell slider with one-click add-to-cart.
* New: Style & Layout settings with drawer and popup options, design customization, and live preview.
* Improved: Automatic free shipping threshold detection from WooCommerce shipping zones.
* Fixed: Admin styles and scripts not loading correctly on Cartexa settings pages.
* Fixed: Broken Side Cart settings markup and tab field visibility.
* Fixed: Undo Remove, Toast Notifications, and Nav Menu settings not being passed to frontend scripts.
* Fixed: Undo Remove now restores items through WooCommerce.
* Fixed: Save for Later and coupon actions refresh cart state correctly.
* Fixed: Expired AJAX security token handling.
* Fixed: Product names containing special characters being double-encoded.
* Fixed: Cart drawer markup and frontend asset loading conditions.
* Fixed: Theme button and input styling conflicts inside the drawer.
* Fixed: Incorrect add-to-cart notification behavior during cart refresh.
* Fixed: Cart icon enable/disable setting.
* Fixed: Uninstall cleanup for saved-for-later lists.

= 1.0.1 =
* New: Save for Later functionality.
* New: Coupon Box for applying and removing WooCommerce coupons.
* Fixed: Single product add-to-cart form submission.
* Improved: Variable product add-to-cart handling.
* Fixed: WooCommerce jQuery event compatibility bridge.
* Fixed: Frontend asset loading on pages using floating cart, navigation menu, or shortcode.
* Improved: Server-side quantity validation.
* Improved: WordPress.org plugin tags and product naming.

= 1.0.0 =
* Initial release.
* AJAX Side Cart Drawer.
* Floating Cart Button.
* Navigation Menu Cart Icon.
* Free Shipping Progress Bar.
* Trust Badges.
* Stock Scarcity Messages.
* Toast Notifications.
* Undo Remove Item.
* Cart savings and discount display.
* WooCommerce notices inside the drawer.
* Settings Export / Import.
* Cart refresh on browser tab focus.
* WooCommerce Blocks integration.
* HPOS compatibility declaration.
* PSR-4 namespaced PHP architecture.
* Developer hooks and filters.
* Public JavaScript API.
* Custom DOM events.
* Translation-ready interface.

== Upgrade Notice ==

= 1.0.2 =
Recommended update. Adds the cross-sell slider and customizable cart layouts, improves shipping progress detection, reorganizes settings, and fixes several cart interaction and frontend issues.

= 1.0.1 =
Adds Save for Later and Coupon Box functionality, with improvements to variable products and AJAX cart handling.

= 1.0.0 =
Initial release of Cartexa – Smart Cart for WooCommerce.