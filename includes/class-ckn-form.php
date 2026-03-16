<?php
/**
 * Signup form rendering and submission handling.
 *
 * Registers the [ck_newsletter] shortcode, the Gutenberg block,
 * enqueues front-end assets, and handles AJAX form submissions.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Form
 *
 * Handles newsletter signup form output and processing.
 */
class CKN_Form {

	/**
	 * Singleton instance.
	 *
	 * @var CKN_Form|null
	 */
	private static ?CKN_Form $instance = null;

	/**
	 * Return the singleton instance.
	 *
	 * @return CKN_Form
	 */
	public static function get_instance(): CKN_Form {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {
		// Intentionally left empty.
	}

	/**
	 * Initialise form hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Shortcode.
		add_shortcode( 'ck_newsletter', array( $this, 'render_shortcode' ) );

		// Gutenberg block.
		add_action( 'init', array( $this, 'register_block' ) );

		// Front-end assets — enqueue only when the form is on the page.
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

		// AJAX handlers (logged-in and logged-out users).
		add_action( 'wp_ajax_ckn_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_ckn_subscribe', array( $this, 'ajax_subscribe' ) );
	}

	/**
	 * Register front-end assets (enqueued on demand).
	 *
	 * @return void
	 */
	public function register_assets(): void {
		wp_register_style(
			'ckn-form',
			CKN_URI . 'assets/css/ckn-form.css',
			array(),
			CKN_VERSION
		);

		wp_register_script(
			'ckn-form',
			CKN_URI . 'assets/js/ckn-form.js',
			array(),
			CKN_VERSION,
			true
		);

		wp_localize_script( 'ckn-form', 'cknForm', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ckn_subscribe_nonce' ),
		) );
	}

	/**
	 * Register the Gutenberg block.
	 *
	 * @return void
	 */
	public function register_block(): void {
		register_block_type( CKN_DIR . 'blocks/newsletter-signup', array(
			'render_callback' => array( $this, 'render_block' ),
		) );
	}

	/**
	 * Render the signup form via shortcode.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Form HTML.
	 */
	public function render_shortcode( array|string $atts = array() ): string {
		$atts = shortcode_atts( array(
			'title'  => '',
			'button' => '',
		), $atts, 'ck_newsletter' );

		return $this->render_form( $atts['title'], $atts['button'] );
	}

	/**
	 * Render the signup form via Gutenberg block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Form HTML.
	 */
	public function render_block( array $attributes ): string {
		$title  = $attributes['title'] ?? '';
		$button = $attributes['buttonLabel'] ?? '';

		return $this->render_form( $title, $button );
	}

	/**
	 * Build the signup form HTML.
	 *
	 * @param string $title_override  Optional title override from shortcode/block.
	 * @param string $button_override Optional button label override.
	 * @return string Form HTML.
	 */
	private function render_form( string $title_override = '', string $button_override = '' ): string {
		$settings = CKN_Settings::get_all();

		// Don't render if no platform is configured.
		if ( empty( $settings['platform'] ) || empty( CKN_Settings::get_api_key() ) ) {
			return '';
		}

		// Enqueue assets now that we know the form is on the page.
		wp_enqueue_style( 'ckn-form' );
		wp_enqueue_script( 'ckn-form' );

		$title        = ! empty( $title_override ) ? $title_override : $settings['form_title'];
		$button_label = ! empty( $button_override ) ? $button_override : $settings['button_label'];
		$name_field   = $settings['name_field'];
		$gdpr_enabled = $settings['gdpr_enabled'];
		$gdpr_label   = $settings['gdpr_label'];

		ob_start();
		?>
		<div class="ck-newsletter">
			<?php if ( ! empty( $title ) ) : ?>
				<h3 class="ck-newsletter__title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>

			<form class="ck-newsletter__form" method="post">
				<?php if ( 'first' === $name_field || 'full' === $name_field ) : ?>
					<div class="ck-newsletter__field">
						<label class="ck-newsletter__label" for="ckn-first-name">
							<?php esc_html_e( 'First name', 'ck-newsletter' ); ?>
						</label>
						<input class="ck-newsletter__input"
							   type="text"
							   id="ckn-first-name"
							   name="ckn_first_name"
							   autocomplete="given-name" />
					</div>
				<?php endif; ?>

				<?php if ( 'full' === $name_field ) : ?>
					<div class="ck-newsletter__field">
						<label class="ck-newsletter__label" for="ckn-last-name">
							<?php esc_html_e( 'Last name', 'ck-newsletter' ); ?>
						</label>
						<input class="ck-newsletter__input"
							   type="text"
							   id="ckn-last-name"
							   name="ckn_last_name"
							   autocomplete="family-name" />
					</div>
				<?php endif; ?>

				<div class="ck-newsletter__field">
					<label class="ck-newsletter__label" for="ckn-email">
						<?php esc_html_e( 'Email address', 'ck-newsletter' ); ?>
					</label>
					<input class="ck-newsletter__input"
						   type="email"
						   id="ckn-email"
						   name="ckn_email"
						   required
						   autocomplete="email" />
				</div>

				<?php if ( $gdpr_enabled ) : ?>
					<div class="ck-newsletter__field ck-newsletter__field--consent">
						<label class="ck-newsletter__label ck-newsletter__label--checkbox">
							<input class="ck-newsletter__checkbox"
								   type="checkbox"
								   name="ckn_gdpr_consent"
								   required />
							<?php echo esc_html( $gdpr_label ); ?>
						</label>
					</div>
				<?php endif; ?>

				<div class="ck-newsletter__field">
					<button class="ck-newsletter__submit" type="submit">
						<?php echo esc_html( $button_label ); ?>
					</button>
				</div>
			</form>

			<div class="ck-newsletter__message" role="alert" aria-live="polite"></div>
		</div>
		<?php

		return ob_get_clean();
	}

	/**
	 * AJAX handler: process a subscribe request.
	 *
	 * @return void
	 */
	public function ajax_subscribe(): void {
		check_ajax_referer( 'ckn_subscribe_nonce', 'nonce' );

		$settings = CKN_Settings::get_all();

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array(
				'message' => $settings['error_message'],
			) );
		}

		// Check GDPR consent if enabled.
		if ( $settings['gdpr_enabled'] ) {
			$consent = isset( $_POST['gdpr_consent'] ) && $_POST['gdpr_consent'];
			if ( ! $consent ) {
				wp_send_json_error( array(
					'message' => __( 'Please check the consent box to subscribe.', 'ck-newsletter' ),
				) );
			}
		}

		$provider = CKN_Settings::get_provider();

		if ( null === $provider ) {
			wp_send_json_error( array(
				'message' => $settings['error_message'],
			) );
		}

		$args = array();

		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';

		if ( ! empty( $first_name ) ) {
			$args['first_name'] = $first_name;
		}
		if ( ! empty( $last_name ) ) {
			$args['last_name'] = $last_name;
		}

		$result = $provider->subscribe( $email, $args );

		if ( $result ) {
			wp_send_json_success( array(
				'message' => $settings['success_message'],
			) );
		}

		wp_send_json_error( array(
			'message' => $settings['error_message'],
		) );
	}
}
