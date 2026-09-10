<?php
/**
 * Module: Trust Badges.
 *
 * Displays reassurance icons inside the cart drawer to reduce
 * checkout hesitation — a proven conversion optimization tactic.
 *
 * Default badges: Secure Checkout, Easy Returns, Fast Shipping, Support.
 * All four are individually toggleable in settings.
 * Two custom text badge slots available.
 *
 * Position: after checkout/view-cart buttons (default) or drawer bottom.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Trust_Badges
 *
 * @since 1.0.0
 */
class Trust_Badges {

	/** @var Trust_Badges|null */
	private static ?Trust_Badges $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_trust_badges' ) ) {
			return;
		}

		$position = Settings::fetch( 'trust_badges_position', 'after_actions' );

		if ( 'after_actions' === $position ) {
			add_action( 'cartexa_drawer_after_actions', array( $this, 'render' ) );
		} else {
			add_action( 'cartexa_drawer_after_actions', array( $this, 'render' ) );
		}
	}

	/**
	 * Render the trust badges strip.
	 *
	 * @return void
	 */
	public function render(): void {
		$badges = $this->get_active_badges();

		if ( empty( $badges ) ) {
			return;
		}
		?>
		<div
			class="cartexa-trust-badges"
			aria-label="<?php esc_attr_e( 'Trust and security badges', 'cartexa-smart-cart-for-woocommerce' ); ?>"
			role="list"
		>
			<?php foreach ( $badges as $badge ) : ?>
				<div class="cartexa-trust-badge" role="listitem">
					<span class="cartexa-trust-badge__icon" aria-hidden="true">
						<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded trusted SVG markup.
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded trusted SVG markup.
				echo $badge['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG icons defined in get_default_badges(). ?>
					</span>
					<span class="cartexa-trust-badge__label">
						<?php echo esc_html( $badge['label'] ); ?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Build the list of active badges from settings.
	 *
	 * @return array<int, array{icon: string, label: string}>
	 */
	private function get_active_badges(): array {
		$badges = array();

		// ── Secure Checkout ──────────────────────────────────────
		if ( Settings::fetch_bool( 'trust_badge_secure' ) ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
				'label' => esc_html__( 'Secure Checkout', 'cartexa-smart-cart-for-woocommerce' ),
			);
		}

		// ── Easy Returns ─────────────────────────────────────────
		if ( Settings::fetch_bool( 'trust_badge_returns' ) ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><polyline points="1 4 1 10 7 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
				'label' => esc_html__( 'Easy Returns', 'cartexa-smart-cart-for-woocommerce' ),
			);
		}

		// ── Fast Shipping ─────────────────────────────────────────
		if ( Settings::fetch_bool( 'trust_badge_shipping' ) ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><rect x="1" y="3" width="15" height="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="5.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="18.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>',
				'label' => esc_html__( 'Fast Shipping', 'cartexa-smart-cart-for-woocommerce' ),
			);
		}

		// ── 24/7 Support ──────────────────────────────────────────
		if ( Settings::fetch_bool( 'trust_badge_support' ) ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
				'label' => esc_html__( '24/7 Support', 'cartexa-smart-cart-for-woocommerce' ),
			);
		}

		// ── Custom badges ─────────────────────────────────────────
		$custom_1 = sanitize_text_field( Settings::fetch( 'trust_custom_text_1', '' ) );
		if ( $custom_1 ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
				'label' => $custom_1,
			);
		}

		$custom_2 = sanitize_text_field( Settings::fetch( 'trust_custom_text_2', '' ) );
		if ( $custom_2 ) {
			$badges[] = array(
				'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
				'label' => $custom_2,
			);
		}

		return $badges;
	}
}
