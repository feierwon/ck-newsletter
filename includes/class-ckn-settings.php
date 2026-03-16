<?php
/**
 * Settings manager.
 *
 * Handles storage and retrieval of CK Newsletter settings via wp_options.
 *
 * @package CKNewsletter
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CKN_Settings
 *
 * Centralised settings access for the Newsletter module.
 */
class CKN_Settings {

	/**
	 * Option key for all Newsletter settings.
	 *
	 * @var string
	 */
	private const OPTION_KEY = 'ck_newsletter_settings';

	/**
	 * Default settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			// Platform settings.
			'platform'         => '',          // 'mailchimp' or 'brevo'
			'mailchimp_api_key' => '',
			'brevo_api_key'    => '',
			'list_id'          => '',

			// Form settings.
			'form_title'       => '',
			'name_field'       => 'off',       // 'off', 'first', 'full'
			'button_label'     => __( 'Subscribe', 'ck-newsletter' ),
			'success_message'  => __( 'Thanks for subscribing!', 'ck-newsletter' ),
			'error_message'    => __( 'Something went wrong. Please try again.', 'ck-newsletter' ),
			'gdpr_enabled'     => false,
			'gdpr_label'       => __( 'I agree to receive email updates.', 'ck-newsletter' ),

			// Archive settings.
			'archive_page_id'  => 0,
			'archive_show_date' => true,
			'archive_show_preview' => true,
			'archive_per_page' => 10,
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		$saved = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     The setting key.
	 * @param mixed  $default Optional fallback if the key is not found.
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$settings = self::get_all();

		if ( array_key_exists( $key, $settings ) ) {
			return $settings[ $key ];
		}

		return $default;
	}

	/**
	 * Update one or more settings.
	 *
	 * @param array<string, mixed> $values Key-value pairs to update.
	 * @return bool True on success.
	 */
	public static function update( array $values ): bool {
		$settings = self::get_all();
		$settings = array_merge( $settings, $values );

		return update_option( self::OPTION_KEY, $settings );
	}

	/**
	 * Get the active API key for the currently selected platform.
	 *
	 * @return string The API key, or empty string if none set.
	 */
	public static function get_api_key(): string {
		$platform = self::get( 'platform' );

		return match ( $platform ) {
			'mailchimp' => self::get( 'mailchimp_api_key', '' ),
			'brevo'     => self::get( 'brevo_api_key', '' ),
			default     => '',
		};
	}

	/**
	 * Get the active provider instance.
	 *
	 * @return CKN_Provider|null Provider instance or null if no platform configured.
	 */
	public static function get_provider(): ?CKN_Provider {
		$platform = self::get( 'platform' );
		$api_key  = self::get_api_key();

		if ( empty( $platform ) || empty( $api_key ) ) {
			return null;
		}

		return match ( $platform ) {
			'mailchimp' => new CKN_Mailchimp( $api_key ),
			'brevo'     => new CKN_Brevo( $api_key ),
			default     => null,
		};
	}
}
