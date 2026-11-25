<?php
/**
 * Module: Toast / Snackbar Notification.
 *
 * Shows a non-blocking "Added to cart!" notification in a corner
 * of the screen after every add-to-cart event.
 *
 * Features:
 * - Product thumbnail + name in notification.
 * - "View Cart" quick action link.
 * - Auto-dismiss with configurable duration (default 3s).
 * - Manual close button.
 * - Multiple toasts stack without overlapping.
 * - Configurable position: top-right / top-left / bottom-right / bottom-left.
 * - Works independently of drawer trigger setting.
 *
 * Architecture:
 * - PHP: renders #cartexa-snackbar container in wp_footer.
 * - JS: listens to WC added_to_cart event, fetches product data
 *       via AJAX, builds and animates the snack card.
 * - Config passed via cartexaConfig.toast object.
 *
 * @package Cartexa
 * @since   1.0.0
 */

namespace Cartexa\Modules;

defined( 'ABSPATH' ) || exit;

use Cartexa\Settings;

/**
 * Class Toast
 *
 * @since 1.0.0
 */
class Toast {

	/** @var Toast|null */
	private static ?Toast $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->hooks();
		}
		return self::$instance;
	}

	private function __construct() {}

	private function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_toast', true ) ) {
			return;
		}
		add_action( 'wp_footer', array( $this, 'render_container' ), 30 );
	}

	/**
	 * Render the snackbar container.
	 * JS populates it dynamically on add-to-cart events.
	 *
	 * @return void
	 */
	public function render_container(): void {
		if ( ! \Cartexa\Assets::should_load_frontend() ) {
			return;
		}

		$position = Settings::fetch( 'toast_position', 'top-right' );
		?>
		<div
			class="cartexa-snackbar cartexa-snackbar--<?php echo esc_attr( $position ); ?>"
			id="cartexa-snackbar"
			aria-live="polite"
			aria-atomic="false"
			role="status"
		></div>
		<?php
	}
}
