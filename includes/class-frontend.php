<?php
/**
 * Signup form, subscription handling and unsubscribe links.
 *
 * @package AppWizards\BackInStockNotifications
 */

namespace AppWizards\BackInStockNotifications;

defined( 'ABSPATH' ) || exit;

/**
 * Customer-facing side.
 */
class Frontend {

	/**
	 * Hook up.
	 */
	public function __construct() {
		if ( 'yes' !== bisn_get_option( 'enabled', 'yes' ) ) {
			return;
		}
		// Classic single product: after the add-to-cart area (out-of-stock simple products have no form).
		add_action( 'woocommerce_single_product_summary', array( $this, 'classic_form' ), 31 );
		// Block single product.
		add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( $this, 'block_form' ), 10, 3 );
		add_filter( 'render_block_woocommerce/add-to-cart-form', array( $this, 'block_form' ), 10, 3 );

		add_action( 'wc_ajax_bisn_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_loaded', array( $this, 'post_subscribe' ), 20 );
		add_action( 'template_redirect', array( $this, 'unsubscribe' ) );
		add_shortcode( 'bisn_back_in_stock_form', array( $this, 'shortcode' ) );
	}

	/**
	 * Products the form is for: the product itself, or its out-of-stock variations.
	 *
	 * @param \WC_Product $product Product.
	 * @return array|null [ 'product_id' => int|0, 'variations' => [ [id, attributes, in_stock] ] ] or null for no form.
	 */
	public static function targets( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}
		if ( $product->is_type( 'variable' ) ) {
			$variations = array();
			$any_out    = false;
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( ! $child || ! $child->variation_is_visible() ) {
					continue;
				}
				$in_stock     = $child->is_in_stock();
				$any_out      = $any_out || ! $in_stock;
				$variations[] = array(
					'id'         => $child->get_id(),
					'attributes' => $child->get_variation_attributes(),
					'in_stock'   => $in_stock,
				);
			}
			return $any_out ? array(
				'product_id' => 0,
				'variations' => $variations,
			) : null;
		}
		if ( $product->is_type( array( 'simple', 'subscription' ) ) && ! $product->is_in_stock() ) {
			return array(
				'product_id' => $product->get_id(),
				'variations' => array(),
			);
		}
		return null;
	}

	/**
	 * Form HTML.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function form_html( $product ) {
		$targets = self::targets( $product );
		if ( ! $targets ) {
			return '';
		}
		self::enqueue();
		$user     = wp_get_current_user();
		$email    = $user && $user->exists() ? $user->user_email : '';
		$consent  = trim( (string) bisn_get_option( 'consent_text', '' ) );
		$variable = ! empty( $targets['variations'] );

		ob_start();
		?>
		<div class="bisn-form-wrap" data-bisn-variations="<?php echo esc_attr( $variable ? wp_json_encode( $targets['variations'] ) : '' ); ?>"<?php echo $variable ? ' hidden' : ''; ?>>
			<form class="bisn-form" method="post" action="">
				<p class="bisn-title"><?php echo esc_html( bisn_get_option( 'form_title', __( 'Email me when it is back in stock', 'appwizards-back-in-stock' ) ) ); ?></p>
				<?php
				/**
				 * Between the form's title and its email field.
				 *
				 * @param array $targets  What the form is for: product_id, and variations when the product has them.
				 * @param bool  $variable Whether the product has variations.
				 */
				do_action( 'bisn_form_after_title', $targets, $variable );
				?>
				<div class="bisn-row">
					<label class="screen-reader-text" for="bisn-email-<?php echo (int) $product->get_id(); ?>"><?php esc_html_e( 'Email address', 'appwizards-back-in-stock' ); ?></label>
					<input type="email" required class="bisn-email input-text" id="bisn-email-<?php echo (int) $product->get_id(); ?>" name="bisn_email" value="<?php echo esc_attr( $email ); ?>" placeholder="<?php esc_attr_e( 'Your email address', 'appwizards-back-in-stock' ); ?>" autocomplete="email" />
					<button type="submit" class="button bisn-submit wp-element-button"><?php echo esc_html( bisn_get_option( 'button_text', __( 'Notify me', 'appwizards-back-in-stock' ) ) ); ?></button>
				</div>
				<?php if ( '' !== $consent ) : ?>
					<label class="bisn-consent"><input type="checkbox" name="bisn_consent" value="1" required /> <?php echo wp_kses_post( $consent ); ?></label>
				<?php endif; ?>
				<input type="hidden" name="bisn_product_id" value="<?php echo (int) $targets['product_id']; ?>" />
				<input type="hidden" name="bisn_action" value="subscribe" />
				<?php wp_nonce_field( 'bisn_subscribe', 'bisn_nonce' ); ?>
				<span class="bisn-hp" aria-hidden="true"><input type="text" name="bisn_website" value="" tabindex="-1" autocomplete="off" /></span>
				<p class="bisn-message" role="status" aria-live="polite"></p>
			</form>
		</div>
		<?php
		return (string) apply_filters( 'bisn_form_html', ob_get_clean(), $product );
	}

	/**
	 * Load assets once.
	 */
	private static function enqueue() {
		wp_enqueue_style( 'bisn', BISN_URL . 'assets/css/form.css', array(), BISN_VERSION );
		wp_enqueue_script( 'bisn', BISN_URL . 'assets/js/form.js', array(), BISN_VERSION, true );
		wp_localize_script(
			'bisn',
			'bisnData',
			array(
				'ajaxUrl' => \WC_AJAX::get_endpoint( 'bisn_subscribe' ),
				'error'   => __( 'Something went wrong. Please try again.', 'appwizards-back-in-stock' ),
			)
		);
	}

	/**
	 * Once-per-product guard: block product pages also fire the classic summary hooks.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	private static function claim( $product_id ) {
		static $done = array();
		if ( isset( $done[ $product_id ] ) ) {
			return false;
		}
		$done[ $product_id ] = true;
		return true;
	}

	/** Classic single product. */
	public function classic_form() {
		global $product;
		// On block templates WooCommerce fires this classic hook from a render_block filter, earlier in the
		// page than the add-to-cart block, which places the form instead. Shortcodes render outside that filter.
		if ( doing_filter( 'render_block' ) ) {
			return;
		}
		if ( $product instanceof \WC_Product && self::claim( $product->get_id() ) ) {
			echo self::form_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Block single product add-to-cart.
	 *
	 * @param string    $content  HTML.
	 * @param array     $block    Block.
	 * @param \WP_Block $instance Instance.
	 * @return string
	 */
	public function block_form( $content, $block, $instance ) {
		$id      = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || ! self::claim( $product->get_id() ) ) {
			return $content;
		}
		return $content . self::form_html( $product );
	}

	/**
	 * [bisn_back_in_stock_form id="123"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts );
		$product = wc_get_product( $atts['id'] ? absint( $atts['id'] ) : get_the_ID() );
		return $product ? self::form_html( $product ) : '';
	}

	/**
	 * Core subscribe logic shared by AJAX and the no-JS POST.
	 *
	 * @param array $data Posted data.
	 * @return array success (bool), message (string).
	 */
	public static function subscribe( $data ) {
		$fail = static function ( $message ) {
			return array(
				'success' => false,
				'message' => $message,
			);
		};
		if ( empty( $data['bisn_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $data['bisn_nonce'] ), 'bisn_subscribe' ) ) {
			return $fail( __( 'Your session expired. Please reload the page and try again.', 'appwizards-back-in-stock' ) );
		}
		if ( ! empty( $data['bisn_website'] ) ) {
			// Honeypot filled: pretend success so bots learn nothing.
			return array(
				'success' => true,
				'message' => self::success_message(),
			);
		}
		$email = isset( $data['bisn_email'] ) ? sanitize_email( wp_unslash( $data['bisn_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			return $fail( __( 'Please enter a valid email address.', 'appwizards-back-in-stock' ) );
		}
		if ( '' !== trim( (string) bisn_get_option( 'consent_text', '' ) ) && empty( $data['bisn_consent'] ) ) {
			return $fail( __( 'Please tick the box to agree to be contacted.', 'appwizards-back-in-stock' ) );
		}
		$product = wc_get_product( isset( $data['bisn_product_id'] ) ? absint( $data['bisn_product_id'] ) : 0 );
		if ( ! $product || $product->is_type( array( 'variable', 'grouped', 'external' ) ) || 'publish' !== get_post_status( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) ) {
			return $fail( __( 'Please choose a product option first.', 'appwizards-back-in-stock' ) );
		}
		if ( $product->is_in_stock() ) {
			return $fail( __( 'Good news: this is in stock now, so you can order it straight away.', 'appwizards-back-in-stock' ) );
		}
		if ( ! self::rate_ok() ) {
			return $fail( __( 'Too many requests. Please try again in a few minutes.', 'appwizards-back-in-stock' ) );
		}
		if ( Store::is_waiting( $product->get_id(), $email ) ) {
			return array(
				'success' => true,
				'message' => __( 'You are already on the list. We will email you as soon as it is back.', 'appwizards-back-in-stock' ),
			);
		}
		$id = Store::add( $product->get_id(), $email, get_current_user_id() );
		if ( ! $id ) {
			return $fail( __( 'Something went wrong. Please try again.', 'appwizards-back-in-stock' ) );
		}
		do_action( 'bisn_subscribed', $id, $product, $email );
		return array(
			'success' => true,
			'message' => self::success_message(),
		);
	}

	/**
	 * Configured success message.
	 *
	 * @return string
	 */
	private static function success_message() {
		return (string) bisn_get_option( 'success_message', __( 'Thanks! We will email you when it is back in stock.', 'appwizards-back-in-stock' ) );
	}

	/**
	 * At most 10 signups per IP per 10 minutes.
	 *
	 * @return bool
	 */
	private static function rate_ok() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'bisn_rate_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= (int) apply_filters( 'bisn_rate_limit', 10 ) ) {
			return false;
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * wc-ajax=bisn_subscribe.
	 */
	public function ajax_subscribe() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified inside subscribe().
		$result = self::subscribe( wp_unslash( $_POST ) );
		wp_send_json( $result, $result['success'] ? 200 : 400 );
	}

	/**
	 * Same form without JavaScript: post, notice, redirect back.
	 */
	public function post_subscribe() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified inside subscribe().
		if ( empty( $_POST['bisn_action'] ) || 'subscribe' !== $_POST['bisn_action'] || wp_doing_ajax() || ! function_exists( 'wc_add_notice' ) ) {
			return;
		}
		$result = self::subscribe( wp_unslash( $_POST ) );
		// phpcs:enable
		wc_add_notice( $result['message'], $result['success'] ? 'success' : 'error' );
		// wp_get_referer() is false when the form posts to its own page, so use the raw value, validated.
		$back = wp_get_raw_referer();
		wp_safe_redirect( $back ? wp_validate_redirect( $back, home_url( '/' ) ) : home_url( '/' ) );
		exit;
	}

	/**
	 * ?bisn_unsubscribe=token
	 */
	public function unsubscribe() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The token is the credential.
		$token = isset( $_GET['bisn_unsubscribe'] ) ? sanitize_key( wp_unslash( $_GET['bisn_unsubscribe'] ) ) : '';
		if ( '' === $token ) {
			return;
		}
		$row = 32 === strlen( $token ) ? Store::by_token( $token ) : null;
		if ( $row && 'unsubscribed' !== $row->status ) {
			Store::set_status( $row->id, 'unsubscribed' );
		}
		if ( function_exists( 'wc_add_notice' ) ) {
			wc_add_notice(
				$row ? __( 'You have been unsubscribed from this stock alert.', 'appwizards-back-in-stock' ) : __( 'That unsubscribe link is not valid.', 'appwizards-back-in-stock' ),
				$row ? 'success' : 'error'
			);
		}
		$target = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		if ( $row ) {
			$product = wc_get_product( $row->product_id );
			if ( $product ) {
				$target = $product->get_permalink();
			}
		}
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Unsubscribe URL for a subscription.
	 *
	 * @param object $row Subscription row.
	 * @return string
	 */
	public static function unsubscribe_url( $row ) {
		return add_query_arg( 'bisn_unsubscribe', $row->token, home_url( '/' ) );
	}
}
