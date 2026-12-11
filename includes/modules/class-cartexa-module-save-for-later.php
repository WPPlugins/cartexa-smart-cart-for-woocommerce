<?php
/**
 * Module: Save for Later
 *
 * Lets shoppers move cart items to a saved list and restore them
 * without leaving the page. Guest data lives in WC session;
 * logged-in data persists in usermeta. The two are merged on login.
 *
 * @package Cartexa
 * @since   1.0.1
 */

namespace Cartexa\Modules;

use Cartexa\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Save_For_Later
 *
 * @since 1.0.1
 */
class Save_For_Later {

	/** Storage keys. */
	const SESSION_KEY = 'cartexa_saved_items';
	const META_KEY    = '_cartexa_saved_items';

	/** @var self|null */
	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	// ─── Boot ─────────────────────────────────────────────────

	public function hooks(): void {
		if ( ! Settings::fetch_bool( 'enable_save_for_later' ) ) {
			return;
		}

		add_action( 'wp_ajax_cartexa_save_for_later',        array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_nopriv_cartexa_save_for_later', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_cartexa_restore_saved',         array( $this, 'ajax_restore' ) );
		add_action( 'wp_ajax_nopriv_cartexa_restore_saved',  array( $this, 'ajax_restore' ) );
		add_action( 'wp_ajax_cartexa_remove_saved',          array( $this, 'ajax_remove_saved' ) );
		add_action( 'wp_ajax_nopriv_cartexa_remove_saved',   array( $this, 'ajax_remove_saved' ) );

		// Merge guest saved list into usermeta on login.
		add_action( 'wp_login', array( $this, 'merge_on_login' ), 10, 2 );
	}

	// ─── Storage ──────────────────────────────────────────────

	/**
	 * Retrieve the saved items list.
	 *
	 * Each entry keyed by md5( product_id|variation_id ):
	 *   product_id, variation_id, variation (array), quantity
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_saved(): array {
		if ( is_user_logged_in() ) {
			$meta = get_user_meta( get_current_user_id(), self::META_KEY, true );
			return is_array( $meta ) ? $meta : array();
		}
		$session = WC()->session ? WC()->session->get( self::SESSION_KEY ) : null;
		return is_array( $session ) ? $session : array();
	}

	/**
	 * Persist the saved items list.
	 *
	 * @param array<string, array<string, mixed>> $items
	 */
	private function set_saved( array $items ): void {
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META_KEY, $items );
		} elseif ( WC()->session ) {
			WC()->session->set( self::SESSION_KEY, $items );
		}
	}

	/**
	 * Stable key for a product+variation combination.
	 *
	 * @param int $product_id
	 * @param int $variation_id
	 * @return string
	 */
	private function make_key( int $product_id, int $variation_id ): string {
		return md5( $product_id . '|' . $variation_id );
	}

	// ─── AJAX: Save ───────────────────────────────────────────

	/**
	 * Move a cart item to the saved list.
	 * POST: nonce, cart_item_key
	 */
	public function ajax_save(): void {
		check_ajax_referer( 'cartexa_nonce', 'nonce' );

		$cart_item_key = sanitize_text_field( wp_unslash( $_POST['cart_item_key'] ?? '' ) );
		if ( ! $cart_item_key ) {
			wp_send_json_error( array( 'message' => __( 'Invalid item.', 'cartexa-smart-cart-for-woocommerce' ) ) );
		}

		$cart_item = WC()->cart->get_cart_item( $cart_item_key );
		if ( ! $cart_item ) {
			wp_send_json_error( array( 'message' => __( 'Item not found in cart.', 'cartexa-smart-cart-for-woocommerce' ) ) );
		}

		$product_id   = (int) $cart_item['product_id'];
		$variation_id = (int) ( $cart_item['variation_id'] ?? 0 );
		$save_key     = $this->make_key( $product_id, $variation_id );
		$saved        = $this->get_saved();

		$saved[ $save_key ] = array(
			'product_id'   => $product_id,
			'variation_id' => $variation_id,
			'variation'    => $cart_item['variation'] ?? array(),
			'quantity'     => $cart_item['quantity'],
		);

		$this->set_saved( $saved );
		WC()->cart->remove_cart_item( $cart_item_key );

		wp_send_json_success( array(
			'saved' => $this->get_rendered_saved_list(),
		) );
	}

	// ─── AJAX: Restore ────────────────────────────────────────

	/**
	 * Move a saved item back into the active cart.
	 * POST: nonce, save_key
	 */
	public function ajax_restore(): void {
		check_ajax_referer( 'cartexa_nonce', 'nonce' );

		$save_key = sanitize_key( wp_unslash( $_POST['save_key'] ?? '' ) );
		$saved    = $this->get_saved();

		if ( ! isset( $saved[ $save_key ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Saved item not found.', 'cartexa-smart-cart-for-woocommerce' ) ) );
		}

		$item           = $saved[ $save_key ];
		$notices_before = \Cartexa\Ajax::snapshot_notices();
		$added          = WC()->cart->add_to_cart(
			$item['product_id'],
			$item['quantity'],
			$item['variation_id'],
			$item['variation']
		);

		if ( ! $added ) {
			// add_to_cart() queued its reason (e.g. out of stock) as a session notice.
			// Show that reason in the drawer, then discard it so it doesn't reappear later.
			$notices = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();
			\Cartexa\Ajax::restore_notices( $notices_before );

			$msg = ! empty( $notices[0]['notice'] )
				? wp_strip_all_tags( $notices[0]['notice'] )
				: __( 'Could not restore item — it may be out of stock.', 'cartexa-smart-cart-for-woocommerce' );
			wp_send_json_error( array( 'message' => $msg ) );
		}

		\Cartexa\Ajax::restore_notices( $notices_before );

		unset( $saved[ $save_key ] );
		$this->set_saved( $saved );

		wp_send_json_success( array(
			'saved' => $this->get_rendered_saved_list(),
		) );
	}

	// ─── AJAX: Remove Saved ───────────────────────────────────

	/**
	 * Permanently delete a saved item (not restored).
	 * POST: nonce, save_key
	 */
	public function ajax_remove_saved(): void {
		check_ajax_referer( 'cartexa_nonce', 'nonce' );

		$save_key = sanitize_key( wp_unslash( $_POST['save_key'] ?? '' ) );
		$saved    = $this->get_saved();
		unset( $saved[ $save_key ] );
		$this->set_saved( $saved );

		wp_send_json_success( array(
			'saved' => $this->get_rendered_saved_list(),
		) );
	}

	// ─── Render ───────────────────────────────────────────────

	/**
	 * Build the HTML for the saved-items section.
	 * Called on initial page load and returned via AJAX fragments.
	 *
	 * @return string Escaped HTML ready for output.
	 */
	public function get_rendered_saved_list(): string {
		$saved = $this->get_saved();
		if ( empty( $saved ) ) {
			return '';
		}

		$restore_label = Settings::fetch( 'restore_btn_text', '' )
			?: __( 'Move to Cart', 'cartexa-smart-cart-for-woocommerce' );
		$remove_label  = __( 'Remove', 'cartexa-smart-cart-for-woocommerce' );

		ob_start();
		?>
		<div class="cartexa-saved-items"
			role="region"
			aria-label="<?php esc_attr_e( 'Saved for later', 'cartexa-smart-cart-for-woocommerce' ); ?>">

			<div class="cartexa-saved-items__head">
				<span class="cartexa-saved-items__title">
					<?php esc_html_e( 'Saved for Later', 'cartexa-smart-cart-for-woocommerce' ); ?>
					<span class="cartexa-saved-items__count">
						<?php echo absint( count( $saved ) ); ?>
					</span>
				</span>
			</div>

			<ul class="cartexa-saved-items__list">
				<?php foreach ( $saved as $save_key => $item ) :
					$product = wc_get_product( $item['variation_id'] ?: $item['product_id'] );
					if ( ! $product || ! $product->exists() ) {
						continue;
					}
					?>
					<li class="cartexa-saved-item"
						data-save-key="<?php echo esc_attr( $save_key ); ?>">

						<div class="cartexa-saved-item__thumb">
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
						</div>

						<div class="cartexa-saved-item__body">
							<div class="cartexa-saved-item__name">
								<?php echo esc_html( $product->get_name() ); ?>
							</div>

							<?php if ( ! empty( $item['variation'] ) ) : ?>
								<div class="cartexa-saved-item__attrs">
									<?php
									foreach ( $item['variation'] as $attr => $val ) {
										$label = wc_attribute_label(
											str_replace( 'attribute_', '', $attr )
										);
										echo esc_html( $label ) . ': ' . esc_html( $val ) . ' ';
									}
									?>
								</div>
							<?php endif; ?>

							<div class="cartexa-saved-item__price">
								<?php echo wp_kses_post( $product->get_price_html() ); ?>
							</div>

							<div class="cartexa-saved-item__actions">
								<button
									type="button"
									class="cartexa-saved-item__restore"
									data-save-key="<?php echo esc_attr( $save_key ); ?>"
									aria-label="<?php esc_attr_e( 'Move to cart', 'cartexa-smart-cart-for-woocommerce' ); ?>"
								>
									<?php echo esc_html( $restore_label ); ?>
								</button>
								<button
									type="button"
									class="cartexa-saved-item__remove"
									data-save-key="<?php echo esc_attr( $save_key ); ?>"
									aria-label="<?php esc_attr_e( 'Remove saved item', 'cartexa-smart-cart-for-woocommerce' ); ?>"
								>
									<?php echo esc_html( $remove_label ); ?>
								</button>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// ─── Login Merge ──────────────────────────────────────────

	/**
	 * On login, merge the guest session saved list into usermeta.
	 * Session items win on conflict (same product+variation).
	 *
	 * @param string    $username
	 * @param \WP_User  $user
	 */
	public function merge_on_login( string $username, \WP_User $user ): void {
		if ( ! WC()->session ) {
			return;
		}

		$session_items = WC()->session->get( self::SESSION_KEY );
		if ( empty( $session_items ) || ! is_array( $session_items ) ) {
			return;
		}

		$meta_items = get_user_meta( $user->ID, self::META_KEY, true );
		$meta_items = is_array( $meta_items ) ? $meta_items : array();

		$merged = array_merge( $meta_items, $session_items );
		update_user_meta( $user->ID, self::META_KEY, $merged );
		WC()->session->set( self::SESSION_KEY, array() );
	}
}
