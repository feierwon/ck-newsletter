<?php
/**
 * Compatibility checks for Core scanner.
 *
 * Registers Newsletter-specific checks with Community Kit's scanner.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Scanner
 *
 * Registers compatibility checks with the Core scanner via the registry API.
 */
class CKN_Scanner {

	/**
	 * Register all Newsletter compatibility checks with Core.
	 *
	 * @return void
	 */
	public static function register_checks(): void {
		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_api_key_present',
			'label'     => __( 'API Key Present', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_api_key_present' ),
			'module_id' => 'ck-newsletter',
		) );

		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_api_connection',
			'label'     => __( 'API Connection', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_api_connection' ),
			'module_id' => 'ck-newsletter',
		) );

		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_list_selected',
			'label'     => __( 'List Selected', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_list_selected' ),
			'module_id' => 'ck-newsletter',
		) );

		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_archive_page',
			'label'     => __( 'Archive Page', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_archive_page' ),
			'module_id' => 'ck-newsletter',
		) );

		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_curl_enabled',
			'label'     => __( 'cURL Extension', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_curl' ),
			'module_id' => 'ck-newsletter',
		) );

		community_kit_register_compatibility_check( array(
			'id'        => 'ckn_wp_cron',
			'label'     => __( 'WordPress Cron', 'ck-newsletter' ),
			'callback'  => array( self::class, 'check_wp_cron' ),
			'module_id' => 'ck-newsletter',
		) );
	}

	/**
	 * Check that an API key is present.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_api_key_present(): array {
		$api_key = CKN_Settings::get_api_key();

		if ( ! empty( $api_key ) ) {
			return array(
				'id'      => 'ckn_api_key_present',
				'label'   => __( 'API Key Present', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'Your newsletter service is connected with an API key.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_api_key_present',
			'label'   => __( 'API Key Present', 'ck-newsletter' ),
			'status'  => 'fail',
			'message' => __( 'An API key connects your newsletter service (like Mailchimp or Brevo) to your website so signup forms actually work. Go to Newsletter settings to enter your key — you\'ll find instructions there on where to get it.', 'ck-newsletter' ),
		);
	}

	/**
	 * Check that the API connection is valid.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_api_connection(): array {
		$provider = CKN_Settings::get_provider();

		if ( null === $provider ) {
			return array(
				'id'      => 'ckn_api_connection',
				'label'   => __( 'API Connection', 'ck-newsletter' ),
				'status'  => 'fail',
				'message' => __( 'No newsletter service selected yet. Go to Newsletter settings and choose Mailchimp or Brevo to get started.', 'ck-newsletter' ),
			);
		}

		if ( $provider->test_connection() ) {
			return array(
				'id'      => 'ckn_api_connection',
				'label'   => __( 'API Connection', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'Your website can talk to your newsletter service. You\'re all set.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_api_connection',
			'label'   => __( 'API Connection', 'ck-newsletter' ),
			'status'  => 'fail',
			'message' => __( 'Your website couldn\'t connect to your newsletter service. This usually means the API key was mistyped or has expired. Go to Newsletter settings to double-check it.', 'ck-newsletter' ),
		);
	}

	/**
	 * Check that a list is selected.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_list_selected(): array {
		$list_id = CKN_Settings::get( 'list_id' );

		if ( ! empty( $list_id ) ) {
			return array(
				'id'      => 'ckn_list_selected',
				'label'   => __( 'List Selected', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'New signups will be added to your chosen list.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_list_selected',
			'label'   => __( 'List Selected', 'ck-newsletter' ),
			'status'  => 'fail',
			'message' => __( 'A subscriber list is where your newsletter service stores the people who sign up. You need to pick one so signups have somewhere to go. Go to Newsletter settings and choose a list.', 'ck-newsletter' ),
		);
	}

	/**
	 * Check that an archive page is set.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_archive_page(): array {
		$page_id = CKN_Settings::get( 'archive_page_id' );

		if ( ! empty( $page_id ) && get_post( $page_id ) ) {
			return array(
				'id'      => 'ckn_archive_page',
				'label'   => __( 'Archive Page', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'Visitors can browse your past newsletters on your archive page.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_archive_page',
			'label'   => __( 'Archive Page', 'ck-newsletter' ),
			'status'  => 'warn',
			'message' => __( 'An archive page lets visitors browse your past newsletters right on your website. It\'s optional, but nice to have. You can set one up in Newsletter settings under the Archive tab.', 'ck-newsletter' ),
		);
	}

	/**
	 * Check that cURL is enabled.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_curl(): array {
		if ( function_exists( 'curl_version' ) ) {
			return array(
				'id'      => 'ckn_curl_enabled',
				'label'   => __( 'cURL Extension', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'Your server can connect to external services like Mailchimp and Brevo.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_curl_enabled',
			'label'   => __( 'cURL Extension', 'ck-newsletter' ),
			'status'  => 'fail',
			'message' => __( 'Your server is missing a component (cURL) needed to connect to newsletter services. This is something your hosting provider can enable — contact their support and ask them to turn on the PHP cURL extension.', 'ck-newsletter' ),
		);
	}

	/**
	 * Check that WordPress cron is active.
	 *
	 * @return array{id: string, label: string, status: string, message: string}
	 */
	public static function check_wp_cron(): array {
		if ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) {
			return array(
				'id'      => 'ckn_wp_cron',
				'label'   => __( 'WordPress Cron', 'ck-newsletter' ),
				'status'  => 'pass',
				'message' => __( 'Background tasks are running normally. Your newsletter archive will stay up to date automatically.', 'ck-newsletter' ),
			);
		}

		return array(
			'id'      => 'ckn_wp_cron',
			'label'   => __( 'WordPress Cron', 'ck-newsletter' ),
			'status'  => 'warn',
			'message' => __( 'Background tasks are turned off on your server. This means your newsletter archive might show outdated content until you manually refresh it. This is usually a hosting configuration — most sites won\'t see this.', 'ck-newsletter' ),
		);
	}
}
