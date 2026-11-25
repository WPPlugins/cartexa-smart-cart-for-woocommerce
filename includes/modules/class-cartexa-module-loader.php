<?php
/**
 * Module Loader.
 *
 * Central registry that boots all active feature modules
 * (Side Cart is handled by the core Frontend class).
 *
 * Each module is conditionally loaded — if a module is disabled
 * in settings, its class is never instantiated (zero overhead).
 *
 * Autoloader mapping:
 * Cartexa\Modules\ClassName → includes/modules/class-cartexa-module-classname.php
 * (Handled by cartexa_autoloader() in bootstrap — Modules sub-namespace.)
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Loader
 *
 * @since 1.0.0
 */
class Loader {

	/** @var Loader|null */
	private static ?Loader $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Boot all enabled modules.
	 * Each module checks its own enable setting internally —
	 * instantiating is cheap even when disabled.
	 *
	 * @return void
	 */
	private function boot(): void {
		// 2. Floating Cart Button.
		Floating_Cart::instance();

		// 3. Mini Cart — handled by core Shortcodes + Widget.
		// Nothing extra to boot here.

		// 4. Sticky Cart Bar.
		// 5. Popup Cart.
		// 6. Free Shipping Progress Bar.
		Shipping_Bar::instance();

		// 7. Coupon Box.
		// 8. Cross-Sell Products.
		// 9. Frequently Bought Together.
		// 10. Trust Badges.
		Trust_Badges::instance();

		// 11. Stock Scarcity Messages.
		Scarcity::instance();

		// 12. Sticky Checkout Button.
		// 13. Nav Menu Cart Icon.
		Nav_Menu::instance();

		// 14. Toast / Snackbar Notification.
		Toast::instance();

		// v1.0.1: Save for Later.
		Save_For_Later::instance()->hooks();

		// v1.0.2: Cross-sell slider.
		Cross_Sells::instance();

		/**
		 * Fires after all modules have been booted.
		 * Pro add-ons register their own modules here.
		 *
		 * @since 1.0.0
		 */
		do_action( 'cartexa_modules_loaded' );
	}
}
