<?php
/**
 * Core Plugin Orchestrator.
 *
 * Boots all subsystems in the correct dependency order.
 * This class is intentionally thin — it only wires subsystems.
 *
 * Boot order:
 * 1. Settings  — no deps; everything reads from it.
 * 2. Install   — DB/option setup.
 * 3. Assets    — enqueue manager.
 * 4. Frontend  — template output, shortcodes, widget.
 * 5. Ajax      — AJAX action handlers.
 * 6. Admin     — admin-only UI (guarded by is_admin()).
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa;

defined( 'ABSPATH' ) || exit;

/**
 * Class Core
 *
 * @since 1.0.0
 */
final class Core {

	/** @var Core|null */
	private static ?Core $instance = null;

	/** @var string */
	public string $version;

	/** @var array<string, object> Registered subsystems keyed by slug. */
	private array $subsystems = array();

	// ─── Singleton ───────────────────────────────────────────────

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->setup();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->version = CARTEXA_VERSION;
	}

	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cloning is forbidden.', 'cartexa-smart-cart-for-woocommerce' ), '1.0.0' );
	}

	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Unserializing is forbidden.', 'cartexa-smart-cart-for-woocommerce' ), '1.0.0' );
	}

	// ─── Boot Sequence ───────────────────────────────────────────

	/**
	 * Instantiate all subsystems in order.
	 *
	 * @return void
	 */
	private function setup(): void {
		// Load plugin translations — WP 4.6+ handles auto-loading but explicit
		// call ensures compatibility and passes WP.org automated checks.
		add_action( 'init', static function (): void {
			load_plugin_textdomain(
				'cartexa-smart-cart-for-woocommerce',
				false,
				dirname( plugin_basename( CARTEXA_FILE ) ) . '/languages'
			);
		} );

		// Run DB upgrades first — no subsystem registration needed (static class).
		Install::maybe_run_upgrades();

		$this->register( 'settings', Settings::class );
		$this->register( 'assets',   Assets::class );
		$this->register( 'frontend', Frontend::class );  // boots Shortcodes + Widget.
		$this->register( 'ajax',     Ajax::class );
		$this->register( 'modules',  Modules\Loader::class ); // boots all feature modules.

		if ( is_admin() ) {
			$this->register( 'admin', Admin\Panel::class );
		}

		/**
		 * Fires after all core subsystems have been registered.
		 * Pro add-ons hook here to register their own subsystems.
		 *
		 * @since 1.0.0
		 * @param Core $core Plugin core instance.
		 */
		do_action( 'cartexa_loaded', $this );
	}

	// ─── Subsystem Registry ───────────────────────────────────────

	/**
	 * Instantiate a subsystem class and store it.
	 *
	 * @param string $key   Slug for later retrieval.
	 * @param string $class Fully-qualified class name.
	 * @return void
	 */
	private function register( string $key, string $class ): void {
		if ( ! class_exists( $class ) ) {
			return;
		}
		$this->subsystems[ $key ] = method_exists( $class, 'instance' )
			? $class::instance()
			: new $class();
	}

	/**
	 * Retrieve a registered subsystem by slug.
	 *
	 * @param  string $key
	 * @return object|null
	 */
	public function get( string $key ): ?object {
		return $this->subsystems[ $key ] ?? null;
	}

	/**
	 * Shortcut to the Settings subsystem.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		return $this->subsystems['settings'];
	}
}
