<?php
/**
 * Install / Activation / Deactivation / Upgrade Handler.
 *
 * Responsibilities:
 * - First-run setup: write default options, store DB version.
 * - Upgrade routines when DB schema version is outdated.
 * - Deactivation cleanup: transients, rewrite rules.
 * - Provide the full option key list for uninstall.php.
 *
 * DB Version history:
 * - 1.0 — Initial release (Phase 1–3).
 * - 1.1 — Phase 4: added accent_color, drawer_width,
 *          cart_icon_size, show_tax_note, checkout_btn_text,
 *          view_cart_btn_text.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Install
 *
 * @since 1.0.0
 */
class Install {

	/** DB version option key. */
	const DB_VERSION_KEY = 'cartexa_db_version';

	/**
	 * Current DB schema version.
	 * Bump this whenever new option keys are introduced
	 * so the upgrade routine runs for existing installs.
	 *
	 * @var string
	 */
	const DB_VERSION = '1.4';

	private function __construct() {}

	// ─── Activation ──────────────────────────────────────────────

	/**
	 * Run on plugin activation.
	 * Called by register_activation_hook() in bootstrap file.
	 *
	 * @return void
	 */
	public static function activate(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		self::create_options();
		self::set_db_version();
		self::maybe_run_upgrades();

		/**
		 * Fires after the plugin has been activated.
		 *
		 * @since 1.0.0
		 */
		do_action( 'cartexa_activated' );

		flush_rewrite_rules();
	}

	// ─── Deactivation ────────────────────────────────────────────

	/**
	 * Run on plugin deactivation (reversible — data preserved).
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		self::clear_transients();
		flush_rewrite_rules();

		/**
		 * Fires after the plugin has been deactivated.
		 *
		 * @since 1.0.0
		 */
		do_action( 'cartexa_deactivated' );
	}

	// ─── Options ─────────────────────────────────────────────────

	/**
	 * Write default options on first activation.
	 * add_option() is a no-op if the key already exists — safe to
	 * call on re-activation without overwriting existing settings.
	 *
	 * @return void
	 */
	private static function create_options(): void {
		add_option(
			Settings::OPTION_KEY,
			Settings::get_defaults(),
			'',
			'no'    // Do not autoload — loaded on demand via get_option().
		);
	}

	// ─── DB Versioning ───────────────────────────────────────────

	private static function set_db_version(): void {
		update_option( self::DB_VERSION_KEY, self::DB_VERSION, 'no' );
	}

	public static function get_installed_db_version(): string {
		return (string) get_option( self::DB_VERSION_KEY, '' );
	}

	// ─── Upgrade Routines ────────────────────────────────────────

	/**
	 * Run upgrade routines when the installed DB version is outdated.
	 *
	 * Each upgrade_to_X_Y() method is idempotent — safe to call multiple
	 * times. New versions cascade: 1.0 runs first, then 1.1, etc.
	 *
	 * @return void
	 */
	public static function maybe_run_upgrades(): void {
		$installed = self::get_installed_db_version();

		if ( '' === $installed || version_compare( $installed, '1.0', '<' ) ) {
			self::upgrade_to_1_0();
		}

		if ( version_compare( $installed, '1.1', '<' ) ) {
			self::upgrade_to_1_1();
		}

		if ( version_compare( $installed, '1.2', '<' ) ) {
			self::upgrade_to_1_2();
		}

		if ( version_compare( $installed, '1.3', '<' ) ) {
			self::upgrade_to_1_3();
		}

		if ( version_compare( $installed, '1.4', '<' ) ) {
			self::upgrade_to_1_4();
		}
	}

	/**
	 * Upgrade to DB 1.0 — fresh install baseline.
	 * Ensures all 1.0 option keys exist in saved options.
	 *
	 * @return void
	 */
	private static function upgrade_to_1_0(): void {
		$saved  = get_option( Settings::OPTION_KEY, array() );
		$saved  = is_array( $saved ) ? $saved : array();
		$merged = wp_parse_args( $saved, Settings::get_defaults() );

		update_option( Settings::OPTION_KEY, $merged, 'no' );
		update_option( self::DB_VERSION_KEY, '1.0', 'no' );
	}

	/**
	 * Upgrade to DB 1.1 — Phase 4 new option keys.
	 *
	 * Adds without overwriting:
	 * - accent_color       (#7c3aed default)
	 * - drawer_width       (420px default)
	 * - cart_icon_size     (22px default)
	 * - show_tax_note      (yes default)
	 * - checkout_btn_text  ('' — uses translated default)
	 * - view_cart_btn_text ('' — uses translated default)
	 *
	 * @return void
	 */
	private static function upgrade_to_1_1(): void {
		$saved    = get_option( Settings::OPTION_KEY, array() );
		$saved    = is_array( $saved ) ? $saved : array();

		$new_keys = array(
			'accent_color'       => '#7c3aed',
			'drawer_width'       => '420',
			'cart_icon_size'     => '22',
			'show_tax_note'      => 'yes',
			'checkout_btn_text'  => '',
			'view_cart_btn_text' => '',
		);

		$merged = wp_parse_args( $saved, $new_keys );

		update_option( Settings::OPTION_KEY, $merged, 'no' );
		update_option( self::DB_VERSION_KEY, '1.1', 'no' );
	}

	/**
	 * Upgrade to DB 1.2 — MVP v1.0: all 11 new feature module option keys.
	 *
	 * Adds without overwriting. All new modules default to 'no'
	 * so existing installs see no change on update.
	 *
	 * @return void
	 */
	private static function upgrade_to_1_2(): void {
		$saved = get_option( Settings::OPTION_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$new_keys = array(
			// 2. Floating Cart.
			'enable_floating_cart'       => 'no',
			'floating_cart_position'     => 'bottom-right',
			'floating_cart_icon'         => 'bag',
			'floating_cart_label'        => '',
			'floating_cart_offset_x'     => '24',
			'floating_cart_offset_y'     => '24',
			// 6. Shipping Bar.
			'enable_shipping_bar'        => 'no',
			'shipping_threshold'         => '50',
			'shipping_bar_msg_progress'  => '',
			'shipping_bar_msg_reached'   => '',
			'shipping_bar_color'         => '#10b981',
			// 10. Trust Badges.
			'enable_trust_badges'        => 'no',
			'trust_badge_secure'         => 'yes',
			'trust_badge_returns'        => 'yes',
			'trust_badge_shipping'       => 'yes',
			'trust_badge_support'        => 'yes',
			'trust_badges_position'      => 'after_actions',
			'trust_custom_text_1'        => '',
			'trust_custom_text_2'        => '',
			// 11. Scarcity.
			'enable_scarcity'            => 'no',
			'scarcity_threshold'         => '5',
			'scarcity_message'           => '',
			'scarcity_color'             => '#ef4444',
		);

		$merged = wp_parse_args( $saved, $new_keys );

		update_option( Settings::OPTION_KEY, $merged, 'no' );
		update_option( self::DB_VERSION_KEY, '1.2', 'no' );
	}


	/**
	 * Upgrade to DB 1.3 — Nav Menu, Toast, Undo Remove option keys.
	 *
	 * @return void
	 */
	private static function upgrade_to_1_3(): void {
		$saved = get_option( Settings::OPTION_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$new_keys = array(
			'enable_nav_menu_icon'  => 'no',
			'nav_menu_location'     => 'primary',
			'nav_menu_position'     => 'last',
			'enable_toast'          => 'yes',
			'toast_duration'        => '3',
			'toast_show_thumb'      => 'yes',
			'toast_position'        => 'top-right',
			'enable_undo_remove'    => 'yes',
			'undo_remove_duration'  => '5',
		);

		$merged = wp_parse_args( $saved, $new_keys );

		update_option( Settings::OPTION_KEY, $merged, 'no' );
		update_option( self::DB_VERSION_KEY, '1.3', 'no' );
	}

	/**
	 * Upgrade to DB 1.4 — v1.0.3: Mini-Cart block integration option.
	 *
	 * @return void
	 */
	private static function upgrade_to_1_4(): void {
		$saved = get_option( Settings::OPTION_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$merged = wp_parse_args( $saved, array( 'enable_mini_cart_block' => 'yes' ) );

		update_option( Settings::OPTION_KEY, $merged, 'no' );
		update_option( self::DB_VERSION_KEY, '1.4', 'no' );
	}

	// ─── Transients ──────────────────────────────────────────────

	/**
	 * Delete all plugin transients from the options table.
	 *
	 * @global \wpdb $wpdb
	 * @return void
	 */
	public static function clear_transients(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			 WHERE option_name LIKE '_transient_cartexa_%'
			    OR option_name LIKE '_transient_timeout_cartexa_%'"
		);
	}

	// ─── Option Key Registry ──────────────────────────────────────

	/**
	 * All WordPress option keys created by this plugin.
	 * Used by uninstall.php to know what to delete.
	 *
	 * @return string[]
	 */
	public static function get_option_keys(): array {
		return array(
			Settings::OPTION_KEY,
			self::DB_VERSION_KEY,
		);
	}
}
