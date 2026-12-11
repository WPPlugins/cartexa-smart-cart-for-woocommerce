<?php
/**
 * Plugin Name:       Cartexa – Side Cart & Floating Cart for WooCommerce
 * Plugin URI:        https://wordpress.org/plugins/cartexa-smart-cart-for-woocommerce/
 * Description:       Modern AJAX side cart for WooCommerce — slide-in drawer, floating cart button, free shipping bar, trust badges, scarcity messages & more. No jQuery dependency. Lightweight & conversion-focused.
 * Version:           1.0.3
 * Author:            WebTend
 * Author URI:        https://webtend.net/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cartexa-smart-cart-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 *
 * @package Cartexa
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'CARTEXA_VERSION' ) ) {
	return;
}

// ── Constants ──────────────────────────────────────────────────────────────
define( 'CARTEXA_VERSION',  '1.0.3' );
define( 'CARTEXA_FILE',     __FILE__ );
define( 'CARTEXA_PATH',     plugin_dir_path( __FILE__ ) );
define( 'CARTEXA_URL',      plugin_dir_url( __FILE__ ) );
define( 'CARTEXA_SLUG',     'cartexa-smart-cart' );
define( 'CARTEXA_BASENAME', plugin_basename( __FILE__ ) );
define( 'CARTEXA_MIN_PHP',  '7.4' );
define( 'CARTEXA_MIN_WP',   '6.5' );
define( 'CARTEXA_MIN_WC',   '7.0' );

// ── HPOS + Blocks Compatibility ────────────────────────────────────────────
add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

// ── PSR-4 Autoloader ───────────────────────────────────────────────────────
spl_autoload_register( static function ( string $class ): void {
	$prefix = 'Cartexa\\';
	$len    = strlen( $prefix );

	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative = substr( $class, $len );

	if ( strncmp( 'Admin\\', $relative, 6 ) === 0 ) {
		$slug = strtolower( str_replace( [ '_', '\\' ], '-', substr( $relative, 6 ) ) );
		$file = CARTEXA_PATH . 'admin/class-cartexa-admin-' . $slug . '.php';
	} elseif ( strncmp( 'Modules\\', $relative, 8 ) === 0 ) {
		$slug = strtolower( str_replace( [ '_', '\\' ], '-', substr( $relative, 8 ) ) );
		$file = CARTEXA_PATH . 'includes/modules/class-cartexa-module-' . $slug . '.php';
	} else {
		$slug = strtolower( str_replace( [ '_', '\\' ], '-', $relative ) );
		$file = CARTEXA_PATH . 'includes/class-cartexa-' . $slug . '.php';
	}

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

// ── Requirements ───────────────────────────────────────────────────────────
function cartexa_requirements_ok(): bool {
	if ( version_compare( PHP_VERSION, CARTEXA_MIN_PHP, '<' ) ) {
		return false;
	}
	if ( ! function_exists( 'WC' ) ) {
		return false;
	}
	if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, CARTEXA_MIN_WC, '<' ) ) {
		return false;
	}
	return true;
}

function cartexa_show_requirement_notices(): void {
	if ( version_compare( PHP_VERSION, CARTEXA_MIN_PHP, '<' ) ) {
		echo '<div class="notice notice-error"><p><strong>Cartexa:</strong> PHP ' . esc_html( CARTEXA_MIN_PHP ) . '+ required. Running PHP ' . esc_html( PHP_VERSION ) . '.</p></div>';
	}
	if ( ! function_exists( 'WC' ) ) {
		echo '<div class="notice notice-error"><p><strong>Cartexa:</strong> WooCommerce must be installed and active.</p></div>';
	}
}

// ── Bootstrap ──────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', static function (): void {
	if ( ! cartexa_requirements_ok() ) {
		add_action( 'admin_notices', 'cartexa_show_requirement_notices' );
		return;
	}
	\Cartexa\Core::instance();
}, 10 );

// ── Activation ─────────────────────────────────────────────────────────────
register_activation_hook( __FILE__, static function (): void {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	\Cartexa\Install::activate();
} );

// ── Deactivation ───────────────────────────────────────────────────────────
register_deactivation_hook( __FILE__, static function (): void {
	\Cartexa\Install::deactivate();
} );
