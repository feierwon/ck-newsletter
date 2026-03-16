<?php
/**
 * Admin interface for CK Newsletter.
 *
 * Registers the Newsletter submenu under Community Kit, handles settings
 * form submissions, and enqueues admin assets.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Admin
 *
 * Handles all wp-admin functionality for CK Newsletter.
 */
class CKN_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var CKN_Admin|null
	 */
	private static ?CKN_Admin $instance = null;

	/**
	 * The hook suffix for the Newsletter submenu page.
	 *
	 * @var string
	 */
	private string $page_hook = '';

	/**
	 * Return the singleton instance.
	 *
	 * @return CKN_Admin
	 */
	public static function get_instance(): CKN_Admin {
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
	 * Initialise admin hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_settings_save' ) );
		add_action( 'wp_ajax_ckn_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_ckn_get_lists', array( $this, 'ajax_get_lists' ) );
		add_action( 'wp_ajax_ckn_wizard_save_settings', array( $this, 'ajax_wizard_save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_wizard_script' ) );
	}

	/**
	 * Register the Newsletter submenu page under Community Kit.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		$this->page_hook = add_submenu_page(
			'community-kit',
			__( 'Newsletter', 'ck-newsletter' ),
			__( 'Newsletter', 'ck-newsletter' ),
			'manage_options',
			'ck-newsletter',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the wizard script so Core can enqueue it when the wizard is active.
	 *
	 * @return void
	 */
	public function register_wizard_script(): void {
		wp_register_script(
			'ckn-wizard',
			CKN_URI . 'wizard/build/ckn-wizard.js',
			array( 'ck-wizard-shell', 'wp-element', 'wp-components', 'wp-i18n', 'wp-api-fetch' ),
			CKN_VERSION,
			true
		);

		// The wizard steps need access to the same AJAX data as the admin page.
		wp_localize_script( 'ckn-wizard', 'cknAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ckn_admin_nonce' ),
		) );
	}

	/**
	 * Enqueue admin CSS and JS on the Newsletter page only.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		wp_enqueue_style(
			'ckn-admin',
			CKN_URI . 'assets/css/ckn-admin.css',
			array(),
			CKN_VERSION
		);

		wp_enqueue_script(
			'ckn-admin',
			CKN_URI . 'assets/js/ckn-admin.js',
			array( 'jquery' ),
			CKN_VERSION,
			true
		);

		wp_localize_script( 'ckn-admin', 'cknAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ckn_admin_nonce' ),
			'i18n'    => array(
				'testing'          => __( 'Testing...', 'ck-newsletter' ),
				'connectionOk'     => __( 'Connected!', 'ck-newsletter' ),
				'connectionFailed' => __( 'Connection failed. Check your API key.', 'ck-newsletter' ),
				'loadingLists'     => __( 'Loading lists...', 'ck-newsletter' ),
				'noLists'          => __( 'No lists found.', 'ck-newsletter' ),
				'selectList'       => __( '— Select a list —', 'ck-newsletter' ),
			),
		) );
	}

	/**
	 * Handle settings form submission.
	 *
	 * @return void
	 */
	public function handle_settings_save(): void {
		if ( ! isset( $_POST['ckn_settings_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ckn_settings_nonce'] ) ), 'ckn_save_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'ck-newsletter' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'ck-newsletter' ) );
		}

		$tab = isset( $_POST['ckn_active_tab'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_active_tab'] ) ) : 'settings';

		$values = array();

		if ( 'settings' === $tab ) {
			$values['platform']          = isset( $_POST['ckn_platform'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_platform'] ) ) : '';
			$values['mailchimp_api_key'] = isset( $_POST['ckn_mailchimp_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_mailchimp_api_key'] ) ) : '';
			$values['brevo_api_key']     = isset( $_POST['ckn_brevo_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_brevo_api_key'] ) ) : '';
			$values['list_id']           = isset( $_POST['ckn_list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_list_id'] ) ) : '';
		} elseif ( 'form' === $tab ) {
			$values['form_title']       = isset( $_POST['ckn_form_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_form_title'] ) ) : '';
			$values['name_field']       = isset( $_POST['ckn_name_field'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_name_field'] ) ) : 'off';
			$values['button_label']     = isset( $_POST['ckn_button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_button_label'] ) ) : '';
			$values['success_message']  = isset( $_POST['ckn_success_message'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_success_message'] ) ) : '';
			$values['error_message']    = isset( $_POST['ckn_error_message'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_error_message'] ) ) : '';
			$values['gdpr_enabled']     = isset( $_POST['ckn_gdpr_enabled'] );
			$values['gdpr_label']       = isset( $_POST['ckn_gdpr_label'] ) ? sanitize_text_field( wp_unslash( $_POST['ckn_gdpr_label'] ) ) : '';
		} elseif ( 'archive' === $tab ) {
			$values['archive_page_id']      = isset( $_POST['ckn_archive_page_id'] ) ? absint( $_POST['ckn_archive_page_id'] ) : 0;
			$values['archive_show_date']    = isset( $_POST['ckn_archive_show_date'] );
			$values['archive_show_preview'] = isset( $_POST['ckn_archive_show_preview'] );
			$values['archive_per_page']     = isset( $_POST['ckn_archive_per_page'] ) ? absint( $_POST['ckn_archive_per_page'] ) : 10;
		}

		CKN_Settings::update( $values );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'ck-newsletter',
					'tab'         => $tab,
					'ckn-updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * AJAX handler: test API connection.
	 *
	 * @return void
	 */
	public function ajax_test_connection(): void {
		check_ajax_referer( 'ckn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'ck-newsletter' ) );
		}

		$platform = isset( $_POST['platform'] ) ? sanitize_text_field( wp_unslash( $_POST['platform'] ) ) : '';
		$api_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( empty( $platform ) || empty( $api_key ) ) {
			wp_send_json_error( __( 'Platform and API key are required.', 'ck-newsletter' ) );
		}

		$provider = match ( $platform ) {
			'mailchimp' => new CKN_Mailchimp( $api_key ),
			'brevo'     => new CKN_Brevo( $api_key ),
			default     => null,
		};

		if ( null === $provider ) {
			wp_send_json_error( __( 'Invalid platform.', 'ck-newsletter' ) );
		}

		if ( $provider->test_connection() ) {
			$account_name = $provider->get_account_name();
			wp_send_json_success( array(
				'account_name' => $account_name,
			) );
		}

		wp_send_json_error( __( 'Connection failed. Check your API key and try again.', 'ck-newsletter' ) );
	}

	/**
	 * AJAX handler: fetch lists from the connected platform.
	 *
	 * @return void
	 */
	public function ajax_get_lists(): void {
		check_ajax_referer( 'ckn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'ck-newsletter' ) );
		}

		$platform = isset( $_POST['platform'] ) ? sanitize_text_field( wp_unslash( $_POST['platform'] ) ) : '';
		$api_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

		if ( empty( $platform ) || empty( $api_key ) ) {
			wp_send_json_error( __( 'Platform and API key are required.', 'ck-newsletter' ) );
		}

		$provider = match ( $platform ) {
			'mailchimp' => new CKN_Mailchimp( $api_key ),
			'brevo'     => new CKN_Brevo( $api_key ),
			default     => null,
		};

		if ( null === $provider ) {
			wp_send_json_error( __( 'Invalid platform.', 'ck-newsletter' ) );
		}

		$lists = $provider->get_lists();
		wp_send_json_success( array( 'lists' => $lists ) );
	}

	/**
	 * AJAX handler: save settings from the wizard's Done step.
	 *
	 * Translates wizard state into actual plugin settings.
	 *
	 * @return void
	 */
	public function ajax_wizard_save_settings(): void {
		check_ajax_referer( 'ckn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'ck-newsletter' ) );
		}

		$values = array(
			'platform'          => isset( $_POST['platform'] ) ? sanitize_text_field( wp_unslash( $_POST['platform'] ) ) : '',
			'mailchimp_api_key' => isset( $_POST['mailchimp_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['mailchimp_api_key'] ) ) : '',
			'brevo_api_key'     => isset( $_POST['brevo_api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['brevo_api_key'] ) ) : '',
			'list_id'           => isset( $_POST['list_id'] ) ? sanitize_text_field( wp_unslash( $_POST['list_id'] ) ) : '',
			'name_field'        => isset( $_POST['name_field'] ) ? sanitize_text_field( wp_unslash( $_POST['name_field'] ) ) : 'off',
			'button_label'      => isset( $_POST['button_label'] ) ? sanitize_text_field( wp_unslash( $_POST['button_label'] ) ) : '',
			'success_message'   => isset( $_POST['success_message'] ) ? sanitize_text_field( wp_unslash( $_POST['success_message'] ) ) : '',
			'gdpr_enabled'      => isset( $_POST['gdpr_enabled'] ) && $_POST['gdpr_enabled'] === '1',
			'gdpr_label'        => isset( $_POST['gdpr_label'] ) ? sanitize_text_field( wp_unslash( $_POST['gdpr_label'] ) ) : '',
			'archive_page_id'   => isset( $_POST['archive_page_id'] ) ? absint( $_POST['archive_page_id'] ) : 0,
		);

		CKN_Settings::update( $values );

		wp_send_json_success( __( 'Settings saved.', 'ck-newsletter' ) );
	}

	/**
	 * Render the Newsletter admin page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'settings';
		$settings   = CKN_Settings::get_all();
		$updated    = isset( $_GET['ckn-updated'] );

		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Newsletter', 'ck-newsletter' ); ?></h1>

			<?php if ( $updated ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'ck-newsletter' ); ?></p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ck-newsletter&tab=settings' ) ); ?>"
				   class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'ck-newsletter' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ck-newsletter&tab=form' ) ); ?>"
				   class="nav-tab <?php echo 'form' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Form', 'ck-newsletter' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ck-newsletter&tab=archive' ) ); ?>"
				   class="nav-tab <?php echo 'archive' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Archive', 'ck-newsletter' ); ?>
				</a>
			</nav>

			<div class="ckn-tab-content">
				<?php
				match ( $active_tab ) {
					'form'    => include CKN_DIR . 'admin/views/form.php',
					'archive' => include CKN_DIR . 'admin/views/archive.php',
					default   => include CKN_DIR . 'admin/views/settings.php',
				};
				?>
			</div>
		</div>
		<?php
	}
}
