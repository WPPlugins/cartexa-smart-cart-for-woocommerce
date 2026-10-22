<?php
/**
 * Admin Settings Panel — Left Sidebar Navigation (Linear/Vercel Style).
 *
 * Layout:
 * ┌─────────────────────────────────────────────────────┐
 * │  HEADER (brand + version + upgrade btn)             │
 * ├───────────────┬─────────────────────────────────────┤
 * │  LEFT SIDEBAR │  MAIN CONTENT AREA                  │
 * │  - Logo/Brand │  - Active module settings           │
 * │  - Nav items  │  - Cards with field rows            │
 * │  - Pro badge  │  - Save button                      │
 * └───────────────┴─────────────────────────────────────┘
 *
 * Navigation sections:
 * ── CART ──────────────────────
 *   Side Cart
 *   Floating Cart
 *   Sticky Cart Bar
 *   Popup Cart
 * ── CONVERSION ────────────────
 *   Free Shipping Bar
 *   Coupon Box
 *   Cross-Sells
 *   Frequently Bought Together
 *   Trust Badges
 *   Stock Scarcity
 *   Sticky Checkout
 * ── SETTINGS ──────────────────
 *   Display
 *   Cart Icon
 *   Advanced
 *
 * @package Cartexa\Admin
 * @since   1.0.0
 */

namespace Cartexa\Admin;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Panel
 *
 * @since 1.0.0
 */
class Panel {

	const MENU_SLUG = 'cartexa-smart-cart';

	/**
	 * All navigation items.
	 * Groups → items → [ label, icon, section_key ]
	 */
	private function get_nav(): array {
		return array(
			array(
				'group' => __( 'Cart', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'side-cart'   => array( 'label' => __( 'Side Cart',        'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'cart' ),
					'floating'    => array( 'label' => __( 'Floating Cart',     'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'floating' ),
				),
			),
			array(
				'group' => __( 'Conversion', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'shipping-bar'   => array( 'label' => __( 'Shipping Bar',   'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'shipping' ),
					'coupon-box'     => array( 'label' => __( 'Coupon Box',     'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'coupon' ),
					'save-for-later' => array( 'label' => __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'save' ),
					'trust'          => array( 'label' => __( 'Trust Badges',   'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'trust' ),
					'scarcity'       => array( 'label' => __( 'Stock Scarcity', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'scarcity' ),
				),
			),
			array(
				'group' => __( 'Settings', 'cartexa-smart-cart-for-woocommerce' ),
				'items' => array(
					'display'   => array( 'label' => __( 'Display',    'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'display' ),
					'icon-tab'  => array( 'label' => __( 'Cart Icon',  'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'icon' ),
					'nav-menu'  => array( 'label' => __( 'Nav Menu',   'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'nav' ),
					'toast-tab' => array( 'label' => __( 'Toasts',     'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'toast' ),
					'undo-tab'  => array( 'label' => __( 'Undo Remove','cartexa-smart-cart-for-woocommerce' ), 'icon' => 'undo' ),
					'advanced'  => array( 'label' => __( 'Advanced',   'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'advanced' ),
					'export-import' => array( 'label' => __( 'Export / Import', 'cartexa-smart-cart-for-woocommerce' ), 'icon' => 'export' ),
				),
			),
		);
	}

	/** @var Panel|null */
	private static ?Panel $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . CARTEXA_BASENAME, array( $this, 'add_plugin_action_links' ) );

		// Export / Import AJAX endpoints.
		add_action( 'wp_ajax_cartexa_export_settings', array( $this, 'ajax_export_settings' ) );
		add_action( 'wp_ajax_cartexa_import_settings', array( $this, 'ajax_import_settings' ) );
	}

	public function register_menu(): void {
		$icon = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none">' .
			'<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
			'<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>' .
			'<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>' .
			'</svg>'
		);

		add_menu_page(
			esc_html__( 'Cartexa – Smart Cart', 'cartexa-smart-cart-for-woocommerce' ),
			esc_html__( 'Cartexa', 'cartexa-smart-cart-for-woocommerce' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			$icon,
			58
		);
	}

	public function register_settings(): void {
		register_setting(
			Settings::OPTION_GROUP,
			Settings::OPTION_KEY,
			array(
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::get_defaults(),
			)
		);
	}

	private function get_active_section(): string {
		// Admin navigation — read-only tab parameter, no state change.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$section = isset( $_GET['section'] ) ? sanitize_key( $_GET['section'] ) : 'side-cart';
		// phpcs:enable
		$all     = array();
		foreach ( $this->get_nav() as $group ) {
			foreach ( $group['items'] as $key => $item ) {
				$all[] = $key;
			}
		}
		return in_array( $section, $all, true ) ? $section : 'side-cart';
	}

	// ─── Page Render ──────────────────────────────────────────────

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		$active = $this->get_active_section();
		?>
		<div class="cartexa-admin-wrap">

			<!-- ── APP SHELL ──────────────────────────────────────── -->
			<div class="cartexa-app">

				<!-- Left Sidebar -->
				<aside class="cartexa-sidebar" role="navigation" aria-label="<?php esc_attr_e( 'Cartexa settings navigation', 'cartexa-smart-cart-for-woocommerce' ); ?>">

					<!-- Brand -->
					<div class="cartexa-sidebar__brand">
						<div class="cartexa-sidebar__logo">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
								<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
								<line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
								<path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</div>
						<div class="cartexa-sidebar__brand-text">
							<span class="cartexa-sidebar__brand-name">Cartexa</span>
							<span class="cartexa-sidebar__brand-version">v1.0.0</span>
						</div>
					</div>

					<!-- Navigation -->
					<nav class="cartexa-sidebar__nav">
						<?php foreach ( $this->get_nav() as $group ) : ?>
							<div class="cartexa-sidebar__group">
								<span class="cartexa-sidebar__group-label">
									<?php echo esc_html( $group['group'] ); ?>
								</span>
								<?php foreach ( $group['items'] as $key => $item ) : ?>
									<a
										href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&section=' . $key ) ); ?>"
										class="cartexa-sidebar__item<?php echo $active === $key ? esc_attr( ' is-active' ) : ''; ?>"
										aria-current="<?php echo $active === $key ? 'page' : 'false'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static strings. ?>"
									>
										<span class="cartexa-sidebar__item-icon" aria-hidden="true">
											<?php echo $this->get_nav_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="cartexa-sidebar__item-label"><?php echo esc_html( $item['label'] ); ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
					</nav>

				</aside><!-- /.cartexa-sidebar -->

				<!-- Main Content -->
				<main class="cartexa-main" role="main">

					<!-- Page Title Bar -->
					<div class="cartexa-main__titlebar">
						<div class="cartexa-main__titlebar-left">
							<h1 class="cartexa-main__title">
								<?php echo esc_html( $this->get_section_title( $active ) ); ?>
							</h1>
							<p class="cartexa-main__subtitle">
								<?php echo esc_html( $this->get_section_subtitle( $active ) ); ?>
							</p>
						</div>
					</div>

					<!-- Notices -->
					<div class="cartexa-main__notices">
						<?php settings_errors( Settings::OPTION_KEY ); ?>
					</div>

					<!-- Settings Form -->
					<form
						method="post"
						action="options.php"
						class="cartexa-settings-form"
						id="cartexa-settings-form"
						data-section="<?php echo esc_attr( $active ); ?>"
					>
						<?php settings_fields( Settings::OPTION_GROUP ); ?>
						<input type="hidden" name="cartexa_active_section" value="<?php echo esc_attr( $active ); ?>">

						<?php $this->render_section( $active ); ?>

						<!-- Sticky Save Footer -->
						<div class="cartexa-save-footer">
							<div class="cartexa-save-footer__inner">
								<span class="cartexa-save-status" aria-live="polite"></span>
								<?php submit_button(
									esc_html__( 'Save Changes', 'cartexa-smart-cart-for-woocommerce' ),
									'primary cartexa-save-btn',
									'submit',
									false
								); ?>
							</div>
						</div>

					</form>

				</main><!-- /.cartexa-main -->

			</div><!-- /.cartexa-app -->
		</div><!-- /.cartexa-admin-wrap -->
		<?php
	}

	// ─── Section Router ───────────────────────────────────────────

	private function render_section( string $key ): void {
		match ( $key ) {
			'side-cart'       => $this->section_side_cart(),
			'floating'        => $this->section_floating_cart(),
			'shipping-bar'    => $this->section_shipping_bar(),
			'coupon-box'      => $this->section_coupon_box(),
			'save-for-later'  => $this->section_save_for_later(),
			'trust'           => $this->section_trust_badges(),
			'scarcity'        => $this->section_scarcity(),
			'display'         => $this->section_display(),
			'icon-tab'        => $this->section_icon(),
			'advanced'        => $this->section_advanced(),
			'export-import'   => $this->section_export_import(),
			'nav-menu'        => $this->section_nav_menu(),
			'toast-tab'       => $this->section_toast(),
			'undo-tab'        => $this->section_undo_remove(),
			default           => $this->section_side_cart(),
		};
	}

	private function get_section_title( string $key ): string {
		$titles = array(
			'side-cart'       => __( 'Side Cart',                  'cartexa-smart-cart-for-woocommerce' ),
			'floating'        => __( 'Floating Cart',              'cartexa-smart-cart-for-woocommerce' ),
			'shipping-bar'    => __( 'Free Shipping Bar',  'cartexa-smart-cart-for-woocommerce' ),
			'coupon-box'      => __( 'Coupon Box',         'cartexa-smart-cart-for-woocommerce' ),
			'save-for-later'  => __( 'Save for Later',     'cartexa-smart-cart-for-woocommerce' ),
			'trust'           => __( 'Trust Badges',       'cartexa-smart-cart-for-woocommerce' ),
			'scarcity'        => __( 'Stock Scarcity Messages',    'cartexa-smart-cart-for-woocommerce' ),
			'display'         => __( 'Display Settings',           'cartexa-smart-cart-for-woocommerce' ),
			'icon-tab'        => __( 'Cart Icon',                  'cartexa-smart-cart-for-woocommerce' ),
			'advanced'        => __( 'Advanced',                   'cartexa-smart-cart-for-woocommerce' ),
			'export-import'   => __( 'Export / Import Settings',  'cartexa-smart-cart-for-woocommerce' ),
			'nav-menu'        => __( 'Nav Menu Cart Icon',         'cartexa-smart-cart-for-woocommerce' ),
			'toast-tab'       => __( 'Toast Notifications',        'cartexa-smart-cart-for-woocommerce' ),
			'undo-tab'        => __( 'Undo Remove Item',           'cartexa-smart-cart-for-woocommerce' ),
		);
		return $titles[ $key ] ?? __( 'Settings', 'cartexa-smart-cart-for-woocommerce' );
	}

	private function get_section_subtitle( string $key ): string {
		$subs = array(
			'side-cart'       => __( 'Configure the slide-in AJAX cart drawer.', 'cartexa-smart-cart-for-woocommerce' ),
			'floating'        => __( 'A persistent floating button that opens the cart.', 'cartexa-smart-cart-for-woocommerce' ),
			'shipping-bar'    => __( 'Show progress toward free shipping inside the drawer.', 'cartexa-smart-cart-for-woocommerce' ),
			'coupon-box'      => __( 'Let customers apply coupon codes inside the drawer.', 'cartexa-smart-cart-for-woocommerce' ),
			'save-for-later'  => __( 'Allow shoppers to save items and restore them anytime.', 'cartexa-smart-cart-for-woocommerce' ),
			'trust'           => __( 'Reassurance badges to reduce checkout hesitation.', 'cartexa-smart-cart-for-woocommerce' ),
			'scarcity'        => __( 'Show low-stock warnings to create urgency.', 'cartexa-smart-cart-for-woocommerce' ),
			'display'         => __( 'Control what shows inside the cart drawer footer.', 'cartexa-smart-cart-for-woocommerce' ),
			'icon-tab'        => __( 'Style and color of the cart icon trigger.', 'cartexa-smart-cart-for-woocommerce' ),
			'advanced'        => __( 'Performance, debug, and developer options.', 'cartexa-smart-cart-for-woocommerce' ),
			'export-import'   => __( 'Backup, restore, and copy settings between sites.', 'cartexa-smart-cart-for-woocommerce' ),
			'nav-menu'        => __( 'Automatically add the cart icon to your navigation menu.', 'cartexa-smart-cart-for-woocommerce' ),
			'toast-tab'       => __( 'Non-blocking "Added to cart!" notifications.', 'cartexa-smart-cart-for-woocommerce' ),
			'undo-tab'        => __( 'Let customers undo accidental item removal.', 'cartexa-smart-cart-for-woocommerce' ),
		);
		return $subs[ $key ] ?? '';
	}

	// ─── Section: Side Cart ───────────────────────────────────────

	private function section_side_cart(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Side Cart', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_drawer',    __( 'Enable module',       'cartexa-smart-cart-for-woocommerce' ), __( 'Show slide-in drawer instead of redirecting to cart page.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'drawer_position',  __( 'Drawer position',     'cartexa-smart-cart-for-woocommerce' ), array( 'right' => __( 'Right', 'cartexa-smart-cart-for-woocommerce' ), 'left' => __( 'Left', 'cartexa-smart-cart-for-woocommerce' ) ) );
				$this->row_select( 'drawer_trigger',   __( 'Open drawer on',      'cartexa-smart-cart-for-woocommerce' ), array(
					'both'        => __( 'Add to Cart + Icon Click', 'cartexa-smart-cart-for-woocommerce' ),
					'add_to_cart' => __( 'Add to Cart only',         'cartexa-smart-cart-for-woocommerce' ),
					'icon_click'  => __( 'Icon Click only',          'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_select( 'animation_style',  __( 'Open animation',      'cartexa-smart-cart-for-woocommerce' ), array(
					'slide' => __( 'Slide', 'cartexa-smart-cart-for-woocommerce' ),
					'fade'  => __( 'Fade',  'cartexa-smart-cart-for-woocommerce' ),
					'none'  => __( 'None',  'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_range(  'drawer_width',     __( 'Drawer width',        'cartexa-smart-cart-for-woocommerce' ), 280, 680, 10, 'px' );
				$this->row_toggle( 'overlay_close',    __( 'Close on overlay click','cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>

			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Free Shipping Bar', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_shipping_bar',       __( 'Enable shipping bar',       'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_threshold',        __( 'Manual threshold (optional)', 'cartexa-smart-cart-for-woocommerce' ), '0', __( 'Leave at 0 to auto-detect from your WooCommerce free shipping method.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_progress', __( 'Message before threshold',   'cartexa-smart-cart-for-woocommerce' ), __( 'Spend {amount} more for free shipping!', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_reached',  __( 'Message after threshold',    'cartexa-smart-cart-for-woocommerce' ), __( '🎉 You\'ve unlocked free shipping!', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_color(  'shipping_bar_color',        __( 'Bar fill color',             'cartexa-smart-cart-for-woocommerce' ), '#10b981' );
				?>
			</div>
	}

	// ─── Section: Floating Cart ───────────────────────────────────

	private function section_floating_cart(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Floating Cart Button', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_floating_cart',   __( 'Enable module',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'floating_cart_position', __( 'Bubble position',  'cartexa-smart-cart-for-woocommerce' ), array(
					'bottom-right' => __( 'Bottom Right', 'cartexa-smart-cart-for-woocommerce' ),
					'bottom-left'  => __( 'Bottom Left',  'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_select( 'floating_cart_icon',     __( 'Icon style',       'cartexa-smart-cart-for-woocommerce' ), array(
					'bag'     => __( 'Shopping Bag',    'cartexa-smart-cart-for-woocommerce' ),
					'basket'  => __( 'Shopping Basket', 'cartexa-smart-cart-for-woocommerce' ),
					'trolley' => __( 'Trolley',         'cartexa-smart-cart-for-woocommerce' ),
				) );
				$this->row_text( 'floating_cart_label',      __( 'Button label (optional)', 'cartexa-smart-cart-for-woocommerce' ), '', __( 'Leave blank to show icon only.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range( 'floating_cart_offset_x',  __( 'Horizontal offset', 'cartexa-smart-cart-for-woocommerce' ), 8, 120, 4, 'px' );
				$this->row_range( 'floating_cart_offset_y',  __( 'Vertical offset',   'cartexa-smart-cart-for-woocommerce' ), 8, 120, 4, 'px' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Free Shipping Bar ───────────────────────────────

	private function section_shipping_bar(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Free Shipping Bar', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_shipping_bar',       __( 'Enable shipping bar',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_threshold',        __( 'Manual threshold (optional)', 'cartexa-smart-cart-for-woocommerce' ), '0', __( 'Leave at 0 to auto-detect from your WooCommerce free shipping method.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_progress', __( 'Message before threshold', 'cartexa-smart-cart-for-woocommerce' ), __( 'Spend {amount} more for free shipping!', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'shipping_bar_msg_reached',  __( 'Message after threshold',  'cartexa-smart-cart-for-woocommerce' ), __( '🎉 You\'ve unlocked free shipping!',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_color(  'shipping_bar_color',        __( 'Bar fill color',            'cartexa-smart-cart-for-woocommerce' ), '#10b981' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Coupon Box (v1.0.1) ──────────────────────────────────

	private function section_coupon_box(): void {
		?>
		<div class="cartly-section">
			<div class="cartly-card">
				<div class="cartly-card__head">
					<h2><?php esc_html_e( 'Coupon Box', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_coupon_box',      __( 'Enable coupon box',  'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'coupon_box_placeholder', __( 'Input placeholder',  'cartexa-smart-cart-for-woocommerce' ), __( 'Coupon code', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'coupon_box_btn_text',    __( 'Button label',       'cartexa-smart-cart-for-woocommerce' ), __( 'Apply',       'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Save for Later (v1.0.1) ───────────────────────────────

	private function section_save_for_later(): void {
		?>
		<div class="cartly-section">
			<div class="cartly-card">
				<div class="cartly-card__head">
					<h2><?php esc_html_e( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_save_for_later',   __( 'Enable Save for Later',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'save_for_later_btn_text', __( '"Save" button label',       'cartexa-smart-cart-for-woocommerce' ), __( 'Save for Later', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text(   'restore_btn_text',        __( '"Move to Cart" label',      'cartexa-smart-cart-for-woocommerce' ), __( 'Move to Cart',   'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Trust Badges ────────────────────────────────────

	private function section_trust_badges(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Trust Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_trust_badges',  __( 'Enable module',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'trust_badges_position',__( 'Position',           'cartexa-smart-cart-for-woocommerce' ), array(
					'after_actions' => __( 'After action buttons', 'cartexa-smart-cart-for-woocommerce' ),
					'drawer_bottom' => __( 'Drawer bottom',        'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Default Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'trust_badge_secure',   __( '🔒 Secure Checkout', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_returns',  __( '🔄 Easy Returns',    'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_shipping', __( '🚚 Fast Shipping',   'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'trust_badge_support',  __( '💬 24/7 Support',    'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Custom Badges', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'trust_custom_text_1', __( 'Custom badge 1', 'cartexa-smart-cart-for-woocommerce' ), __( 'e.g. Money-back guarantee', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'trust_custom_text_2', __( 'Custom badge 2', 'cartexa-smart-cart-for-woocommerce' ), __( 'e.g. Free gift wrapping',   'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Scarcity ────────────────────────────────────────

	private function section_scarcity(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Stock Scarcity Messages', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'enable_scarcity',    __( 'Enable module',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range(  'scarcity_threshold', __( 'Show when stock ≤',  'cartexa-smart-cart-for-woocommerce' ), 1, 50, 1, '' );
				$this->row_text(   'scarcity_message',   __( 'Message template',   'cartexa-smart-cart-for-woocommerce' ), __( 'Only {qty} left in stock!', 'cartexa-smart-cart-for-woocommerce' ), __( 'Use {qty} as placeholder for actual stock number.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_color(  'scarcity_color',     __( 'Message color',      'cartexa-smart-cart-for-woocommerce' ), '#ef4444' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Display ─────────────────────────────────────────

	private function section_display(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Drawer Footer', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_toggle( 'show_subtotal',          __( 'Show cart subtotal',         'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_tax_note',          __( 'Show tax note',              'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_checkout_btn',      __( 'Show checkout button',       'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_view_cart_btn',     __( 'Show view cart button',      'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_continue_btn',      __( 'Show continue shopping',     'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'show_item_count_badge',  __( 'Show item count badge',      'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Button Labels', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'checkout_btn_text',  __( 'Checkout button', 'cartexa-smart-cart-for-woocommerce' ), __( 'Checkout',  'cartexa-smart-cart-for-woocommerce' ), __( 'Leave blank for default.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'view_cart_btn_text', __( 'View Cart button', 'cartexa-smart-cart-for-woocommerce' ), __( 'View Cart', 'cartexa-smart-cart-for-woocommerce' ), __( 'Leave blank for default.', 'cartexa-smart-cart-for-woocommerce' ) );
				?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Empty Cart State', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php
				$this->row_text( 'empty_cart_message',  __( 'Empty cart message', 'cartexa-smart-cart-for-woocommerce' ), __( 'Your cart is empty.',  'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_text( 'empty_cart_btn_text', __( 'CTA button text',    'cartexa-smart-cart-for-woocommerce' ), __( 'Start Shopping',       'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_url(  'empty_cart_btn_url',  __( 'CTA button URL',     'cartexa-smart-cart-for-woocommerce' ), wc_get_page_permalink( 'shop' ) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Cart Icon ───────────────────────────────────────

	private function section_icon(): void {
		$current_icon  = Settings::fetch( 'cart_icon_style', 'bag' );
		$current_color = Settings::fetch( 'accent_color', '#7c3aed' );
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Icon Style', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">

					<?php $this->row_toggle( 'enable_mini_cart', __( 'Enable cart icon', 'cartexa-smart-cart-for-woocommerce' ), __( 'Required for the [cartexa_cart_icon] shortcode and widget.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>

					<!-- Icon Picker -->
					<div class="cartexa-row">
						<div class="cartexa-row__label">
							<label><?php esc_html_e( 'Icon style', 'cartexa-smart-cart-for-woocommerce' ); ?></label>
						</div>
						<div class="cartexa-row__control">
							<div class="cartexa-icon-picker">
								<?php
								$icons = array(
									'bag'     => array( 'label' => __( 'Bag', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>' ),
									'basket'  => array( 'label' => __( 'Basket', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M5.757 7.757L9 4.515M18.243 7.757L15 4.515" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M2 9h20l-2 10H4L2 9z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="14" r="1" fill="currentColor"/><circle cx="15" cy="14" r="1" fill="currentColor"/></svg>' ),
									'trolley' => array( 'label' => __( 'Trolley', 'cartexa-smart-cart-for-woocommerce' ), 'svg' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M1 1h4l2.68 13.39a2 2 0 001.99 1.61h9.72a2 2 0 001.98-1.73L23 6H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="21" r="1.5" fill="currentColor"/><circle cx="20" cy="21" r="1.5" fill="currentColor"/></svg>' ),
								);
								foreach ( $icons as $val => $icon ) :
								?>
									<label class="cartexa-icon-option<?php echo $current_icon === $val ? // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static string comparison.
											' is-selected' : ''; ?>">
										<input type="radio" name="<?php echo esc_attr( Settings::OPTION_KEY . '[cart_icon_style]' ); ?>" value="<?php echo esc_attr( $val ); ?>" <?php checked( $current_icon, $val ); ?> class="cartexa-icon-option__input">
										<span class="cartexa-icon-option__icon"><?php echo $icon['svg']; // phpcs:ignore ?></span>
										<span class="cartexa-icon-option__label"><?php echo esc_html( $icon['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<?php $this->row_range( 'cart_icon_size', __( 'Icon size', 'cartexa-smart-cart-for-woocommerce' ), 16, 40, 2, 'px' ); ?>

					<!-- Color Picker -->
					<div class="cartexa-row">
						<div class="cartexa-row__label">
							<label for="cartexa_field_accent_color"><?php esc_html_e( 'Accent color', 'cartexa-smart-cart-for-woocommerce' ); ?></label>
							<p class="cartexa-row__desc"><?php esc_html_e( 'Badge, checkout button and interactive elements.', 'cartexa-smart-cart-for-woocommerce' ); ?></p>
						</div>
						<div class="cartexa-row__control">
							<div class="cartexa-color-wrap">
								<input type="color" id="cartexa_field_accent_color" name="<?php echo esc_attr( Settings::OPTION_KEY . '[accent_color]' ); ?>" value="<?php echo esc_attr( $current_color ); ?>" class="cartexa-color-input" data-preview="accentColor">
								<input type="text" class="cartexa-color-hex" value="<?php echo esc_attr( $current_color ); ?>" maxlength="7" aria-label="<?php esc_attr_e( 'Hex color code', 'cartexa-smart-cart-for-woocommerce' ); ?>">
								<button type="button" class="cartexa-color-reset" data-default="#7c3aed" aria-label="<?php esc_attr_e( 'Reset', 'cartexa-smart-cart-for-woocommerce' ); ?>">↺</button>
							</div>
							<div class="cartexa-color-presets">
								<?php
								$presets = array( '#7c3aed' => 'Violet', '#2563eb' => 'Blue', '#16a34a' => 'Green', '#dc2626' => 'Red', '#d97706' => 'Amber', '#0f172a' => 'Slate', '#db2777' => 'Pink', '#0891b2' => 'Cyan' );
								foreach ( $presets as $hex => $name ) :
								?>
									<button type="button" class="cartexa-color-preset<?php echo strtolower( $current_color ) === strtolower( $hex ) ? ' is-active' : ''; ?>" data-color="<?php echo esc_attr( $hex ); ?>" style="background:<?php echo esc_attr( $hex ); ?>;" aria-label="<?php echo esc_attr( $name ); ?>" title="<?php echo esc_attr( $name ); ?>"></button>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<!-- Shortcode -->
					<div class="cartexa-row cartexa-row--highlight">
						<div class="cartexa-row__label">
							<label><?php esc_html_e( 'Shortcode', 'cartexa-smart-cart-for-woocommerce' ); ?></label>
						</div>
						<div class="cartexa-row__control">
							<div class="cartexa-shortcode-row">
								<code class="cartexa-copy-code" data-copy="[cartexa_cart_icon]">[cartexa_cart_icon]</code>
								<button type="button" class="cartexa-copy-btn" data-target="[cartexa_cart_icon]">
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" stroke="currentColor" stroke-width="2"/></svg>
									<?php esc_html_e( 'Copy', 'cartexa-smart-cart-for-woocommerce' ); ?>
								</button>
							</div>
							<p class="cartexa-row__desc"><?php esc_html_e( 'Or use the Cartexa Cart Icon widget in Appearance → Widgets.', 'cartexa-smart-cart-for-woocommerce' ); ?></p>
						</div>
					</div>

				</div>
			</div>
		</div>
		<?php
	}

	// ─── Section: Advanced ────────────────────────────────────────

	private function section_advanced(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Performance', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php $this->row_toggle( 'load_assets_globally', __( 'Load assets on all pages', 'cartexa-smart-cart-for-woocommerce' ), __( 'Enable if the cart icon appears on non-WooCommerce pages Cartexa doesn\'t detect automatically.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>
			</div>
			<div class="cartexa-card">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'Developer Tools', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<?php $this->row_toggle( 'enable_debug_mode', __( 'Debug mode', 'cartexa-smart-cart-for-woocommerce' ), __( 'Logs AJAX requests and responses to the browser console. Disable in production.', 'cartexa-smart-cart-for-woocommerce' ) ); ?>
			</div>
			<div class="cartexa-card cartexa-card--muted">
				<div class="cartexa-card__head">
					<h2><?php esc_html_e( 'System Information', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartexa-card__body">
					<table class="cartexa-sys-table">
						<?php
						$sys = array(
							__( 'Cartexa Version', 'cartexa-smart-cart-for-woocommerce' )      => CARTEXA_VERSION,
							__( 'WordPress Version', 'cartexa-smart-cart-for-woocommerce' )   => get_bloginfo( 'version' ),
							__( 'WooCommerce Version', 'cartexa-smart-cart-for-woocommerce' ) => defined( 'WC_VERSION' ) ? WC_VERSION : '—',
							__( 'PHP Version', 'cartexa-smart-cart-for-woocommerce' )         => PHP_VERSION,
							__( 'Active Theme', 'cartexa-smart-cart-for-woocommerce' )        => wp_get_theme()->get( 'Name' ),
							__( 'HPOS Active', 'cartexa-smart-cart-for-woocommerce' )         => class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? __( 'Yes', 'cartexa-smart-cart-for-woocommerce' ) : __( 'No', 'cartexa-smart-cart-for-woocommerce' ),
						);
						foreach ( $sys as $label => $value ) :
						?>
							<tr>
								<td class="cartexa-sys-table__label"><?php echo esc_html( $label ); ?></td>
								<td class="cartexa-sys-table__value"><?php echo esc_html( $value ); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Reusable Field Renderers ─────────────────────────────────

	private function row_toggle( string $key, string $label, string $desc = '' ): void {
		$id    = 'cartexa_field_' . $key;
		$name  = Settings::OPTION_KEY . '[' . $key . ']';
		$value = Settings::fetch_bool( $key );
		?>
		<div class="cartexa-row cartexa-row--toggle">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<label class="cartexa-toggle">
					<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( $value ); ?>>
					<span class="cartexa-toggle__track"><span class="cartexa-toggle__thumb"></span></span>
				</label>
			</div>
		</div>
		<?php
	}

	private function row_select( string $key, string $label, array $opts, string $desc = '' ): void {
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" class="cartexa-select">
					<?php foreach ( $opts as $val => $lbl ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $cur, $val ); ?>><?php echo esc_html( $lbl ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	private function row_text( string $key, string $label, string $placeholder = '', string $desc = '' ): void {
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, '' );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" class="cartexa-text-input">
			</div>
		</div>
		<?php
	}

	private function row_url( string $key, string $label, string $placeholder = '', string $desc = '' ): void {
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, '' );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php if ( $desc ) : ?><p class="cartexa-row__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			</div>
			<div class="cartexa-row__control">
				<input type="url" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_url( $cur ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" class="cartexa-text-input">
			</div>
		</div>
		<?php
	}

	private function row_range( string $key, string $label, int $min, int $max, int $step, string $unit = '' ): void {
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = (int) Settings::fetch( $key, (string) $min );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			</div>
			<div class="cartexa-row__control">
				<div class="cartexa-range-wrap">
					<input type="range" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" step="<?php echo esc_attr( $step ); ?>" class="cartexa-range">
					<span class="cartexa-range-value"><span class="cartexa-range-value__num"><?php echo esc_html( $cur ); ?></span><?php if ( $unit ) echo '<span class="cartexa-range-value__unit">' . esc_html( $unit ) . '</span>'; ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	private function row_color( string $key, string $label, string $default = '#7c3aed' ): void {
		$id   = 'cartexa_field_' . $key;
		$name = Settings::OPTION_KEY . '[' . $key . ']';
		$cur  = Settings::fetch( $key, $default );
		?>
		<div class="cartexa-row">
			<div class="cartexa-row__label">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			</div>
			<div class="cartexa-row__control">
				<div class="cartexa-color-wrap">
					<input type="color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $cur ); ?>" class="cartexa-color-input">
					<input type="text" class="cartexa-color-hex" value="<?php echo esc_attr( $cur ); ?>" maxlength="7" aria-label="<?php esc_attr_e( 'Hex color code', 'cartexa-smart-cart-for-woocommerce' ); ?>">
					<button type="button" class="cartexa-color-reset" data-default="<?php echo esc_attr( $default ); ?>" aria-label="<?php esc_attr_e( 'Reset', 'cartexa-smart-cart-for-woocommerce' ); ?>">↺</button>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Nav SVG Icons ────────────────────────────────────────────

	// ─── Section: Nav Menu ──────────────────────────────────────

	private function section_nav_menu(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Nav Menu Cart Icon', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_nav_menu_icon', __( 'Enable module', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Automatically add the cart icon to your navigation menu — no shortcode needed.', 'cartexa-smart-cart-for-woocommerce' ) );

				// Build dynamic location options.
				$locations = array( 'all' => __( 'All menus', 'cartexa-smart-cart-for-woocommerce' ) );
				foreach ( get_registered_nav_menus() as $slug => $label ) {
					$locations[ $slug ] = $label;
				}

				$this->row_select( 'nav_menu_location', __( 'Menu location', 'cartexa-smart-cart-for-woocommerce' ), $locations,
					__( 'Which registered menu location to inject the cart icon into.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_select( 'nav_menu_position', __( 'Icon position', 'cartexa-smart-cart-for-woocommerce' ), array(
					'last'  => __( 'Last item (recommended)', 'cartexa-smart-cart-for-woocommerce' ),
					'first' => __( 'First item', 'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Toast ───────────────────────────────────────────

	private function section_toast(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Toast Notification', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_toast', __( 'Enable toasts', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'Show a non-blocking notification when a product is added to the cart.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_toggle( 'toast_show_thumb', __( 'Show product thumbnail', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range(  'toast_duration', __( 'Auto-dismiss after', 'cartexa-smart-cart-for-woocommerce' ), 1, 10, 1, 's' );
				$this->row_select( 'toast_position', __( 'Position', 'cartexa-smart-cart-for-woocommerce' ), array(
					'top-right'    => __( 'Top Right (recommended)', 'cartexa-smart-cart-for-woocommerce' ),
					'top-left'     => __( 'Top Left',    'cartexa-smart-cart-for-woocommerce' ),
					'bottom-right' => __( 'Bottom Right','cartexa-smart-cart-for-woocommerce' ),
					'bottom-left'  => __( 'Bottom Left', 'cartexa-smart-cart-for-woocommerce' ),
				) );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Undo Remove ─────────────────────────────────────

	private function section_undo_remove(): void {
		?>
		<div class="cartexa-section">
			<div class="cartexa-card">
				<div class="cartexa-card__head"><h2><?php esc_html_e( 'Undo Remove Item', 'cartexa-smart-cart-for-woocommerce' ); ?></h2></div>
				<?php
				$this->row_toggle( 'enable_undo_remove', __( 'Enable undo remove', 'cartexa-smart-cart-for-woocommerce' ),
					__( 'When a customer removes an item, show an "Undo" toast so they can restore it. Actual removal is delayed until the timer expires.', 'cartexa-smart-cart-for-woocommerce' ) );
				$this->row_range( 'undo_remove_duration', __( 'Undo window', 'cartexa-smart-cart-for-woocommerce' ), 3, 10, 1, 's' );
				?>
			</div>
		</div>
		<?php
	}

	// ─── Section: Export / Import ─────────────────────────────────

	private function section_export_import(): void {
		$nonce = wp_create_nonce( 'cartexa_export_import' );
		?>
		<div class="cartly-section">
			<div class="cartly-card">
				<div class="cartly-card__head">
					<h2><?php esc_html_e( 'Export Settings', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartly-row">
					<div class="cartly-row__label">
						<span><?php esc_html_e( 'Download settings', 'cartexa-smart-cart-for-woocommerce' ); ?></span>
						<small><?php esc_html_e( 'Export all Cartexa settings as a JSON file. Use this to back up your configuration or copy it to another site.', 'cartexa-smart-cart-for-woocommerce' ); ?></small>
					</div>
					<div class="cartly-row__control">
						<button
							type="button"
							class="button button-secondary cartexa-export-btn"
							data-nonce="<?php echo esc_attr( $nonce ); ?>"
						>
							<?php esc_html_e( 'Export Settings', 'cartexa-smart-cart-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</div>

			<div class="cartly-card" style="margin-top:16px">
				<div class="cartly-card__head">
					<h2><?php esc_html_e( 'Import Settings', 'cartexa-smart-cart-for-woocommerce' ); ?></h2>
				</div>
				<div class="cartly-row">
					<div class="cartly-row__label">
						<span><?php esc_html_e( 'Upload settings file', 'cartexa-smart-cart-for-woocommerce' ); ?></span>
						<small><?php esc_html_e( 'Import a previously exported Cartexa settings JSON file. This will overwrite your current settings.', 'cartexa-smart-cart-for-woocommerce' ); ?></small>
					</div>
					<div class="cartly-row__control">
						<div class="cartexa-import-wrap">
							<input
								type="file"
								id="cartexa-import-file"
								class="cartexa-import-file"
								accept=".json"
								style="display:none"
							/>
							<button
								type="button"
								class="button button-secondary cartexa-import-select-btn"
							>
								<?php esc_html_e( 'Choose File', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</button>
							<span class="cartexa-import-filename" style="margin-left:10px;font-size:13px;color:#64748b">
								<?php esc_html_e( 'No file chosen', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</span>
							<button
								type="button"
								class="button button-primary cartexa-import-btn"
								data-nonce="<?php echo esc_attr( $nonce ); ?>"
								style="margin-left:12px;display:none"
							>
								<?php esc_html_e( 'Import Settings', 'cartexa-smart-cart-for-woocommerce' ); ?>
							</button>
						</div>
						<div class="cartexa-import-result" style="margin-top:10px;font-size:13px;display:none"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
		// Export/Import JS logic is loaded via cartexa-admin.js
		// (enqueued in Assets::enqueue_admin) using cartexaToolsConfig
		// injected by wp_add_inline_script() — no inline <script> needed.
	}

	// ─── AJAX: Export Settings ────────────────────────────────────

	public function ajax_export_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'cartexa_export_import' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		$settings = Settings::instance()->get_all();

		wp_send_json_success( $settings );
	}

	// ─── AJAX: Import Settings ────────────────────────────────────

	public function ajax_import_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'cartexa_export_import' ) ) {
			wp_send_json_error( __( 'Invalid nonce.', 'cartexa-smart-cart-for-woocommerce' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_textarea_field preserves valid JSON.
		$raw = isset( $_POST['settings'] )
			? sanitize_textarea_field( wp_unslash( $_POST['settings'] ) )
			: '';
		// phpcs:enable

		if ( empty( $raw ) ) {
			wp_send_json_error( __( 'No settings data received.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		$imported = json_decode( $raw, true );
		if ( ! is_array( $imported ) ) {
			wp_send_json_error( __( 'Invalid settings format. Expected a JSON object.', 'cartexa-smart-cart-for-woocommerce' ) );
		}

		// Sanitize through the same pipeline as the settings form.
		$sanitized = Settings::sanitize( $imported );

		update_option( Settings::OPTION_KEY, $sanitized, 'no' );

		wp_send_json_success( __( 'Settings imported.', 'cartexa-smart-cart-for-woocommerce' ) );
	}

	private function get_nav_icon( string $name ): string {
		$icons = array(
			'cart'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M16 10a4 4 0 01-8 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'floating' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="8" x2="12" y2="16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="8" y1="12" x2="16" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'bar'      => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="2" y="14" width="20" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><path d="M6 14V8a6 6 0 0112 0v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'coupon'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="7" y1="7" x2="7.01" y2="7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
			'save'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'shipping' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="1" y="3" width="15" height="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="5.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/><circle cx="18.5" cy="18.5" r="2.5" stroke="currentColor" stroke-width="1.8"/></svg>',
			'trust'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'scarcity' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="8" x2="12" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="16" x2="12.01" y2="16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
			'display'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M3 9h18M9 21V9" stroke="currentColor" stroke-width="1.8"/></svg>',
			'icon'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>',
			'nav'      => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'toast'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'undo'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><polyline points="1 4 1 10 7 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			'export'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="7 10 12 15 17 10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
			'advanced' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" stroke="currentColor" stroke-width="1.8"/></svg>',
		);
		return $icons[ $name ] ?? '';
	}

	// ─── Plugin Action Links ──────────────────────────────────────

	public function add_plugin_action_links( array $links ): array {
		$new = array(
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ),
				esc_html__( 'Settings', 'cartexa-smart-cart-for-woocommerce' )
			),
		);
		return array_merge( $new, $links );
	}
}
