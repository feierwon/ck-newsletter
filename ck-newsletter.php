<?php
/**
 * Plugin Name: CK Newsletter
 * Description: Newsletter signup and management for Community Kit — integrates with Mailchimp and Brevo.
 * Version:     0.1.0
 * Requires at least: 6.3
 * Requires PHP: 8.1
 * Author:      Feierwon Media
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ck-newsletter
 * Domain Path: /languages
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 *
 * @var string
 */
define( 'CKN_VERSION', '0.1.0' );

/**
 * Plugin directory path (with trailing slash).
 *
 * @var string
 */
define( 'CKN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL (with trailing slash).
 *
 * @var string
 */
define( 'CKN_URI', plugin_dir_url( __FILE__ ) );

/*
|--------------------------------------------------------------------------
| Activation check: Community Kit Core must be active
|--------------------------------------------------------------------------
*/

/**
 * Check for Community Kit Core on activation.
 *
 * @return void
 */
function ckn_activate(): void {
	if ( ! function_exists( 'community_kit_register_module' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die(
			esc_html__( 'CK Newsletter requires Community Kit Core to be installed and active.', 'ck-newsletter' ),
			esc_html__( 'Plugin Activation Error', 'ck-newsletter' ),
			array( 'back_link' => true )
		);
	}
}
register_activation_hook( __FILE__, 'ckn_activate' );

/*
|--------------------------------------------------------------------------
| Bootstrap
|--------------------------------------------------------------------------
*/

/**
 * Initialise CK Newsletter after Community Kit Core has loaded.
 *
 * Hooked to `community_kit_loaded` so Core's API is available.
 *
 * @return void
 */
function ckn_init(): void {
	// Bail if Core is not available (e.g. deactivated after Newsletter was loaded).
	if ( ! function_exists( 'community_kit_register_module' ) ) {
		return;
	}

	// Load files.
	require_once CKN_DIR . 'includes/interface-ckn-provider.php';
	require_once CKN_DIR . 'includes/providers/class-ckn-mailchimp.php';
	require_once CKN_DIR . 'includes/providers/class-ckn-brevo.php';
	require_once CKN_DIR . 'includes/class-ckn-settings.php';
	require_once CKN_DIR . 'includes/class-ckn-module.php';
	require_once CKN_DIR . 'includes/class-ckn-scanner.php';
	require_once CKN_DIR . 'includes/class-ckn-form.php';
	require_once CKN_DIR . 'includes/class-ckn-archive.php';

	if ( is_admin() ) {
		require_once CKN_DIR . 'admin/class-ckn-admin.php';
	}

	// Register with Core.
	community_kit_register_module( array(
		'id'          => 'ck-newsletter',
		'name'        => __( 'Newsletter', 'ck-newsletter' ),
		'version'     => CKN_VERSION,
		'min_core'    => '0.1.0',
		'description' => __( 'Newsletter signup and management with Mailchimp and Brevo.', 'ck-newsletter' ),
		'file'        => __FILE__,
	) );

	// Register wizard with Core.
	community_kit_register_wizard( array(
		'module'     => 'ck-newsletter',
		'steps'      => array(
			'platform',
			'api-key',
			'select-list',
			'form-setup',
			'archive-page',
			'done',
		),
		'option_key' => 'ck_newsletter_wizard_complete',
		'script'     => 'ckn-wizard',
	) );

	// Boot module.
	CKN_Module::get_instance()->init();
}
add_action( 'community_kit_loaded', 'ckn_init' );
