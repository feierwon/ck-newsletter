<?php
/**
 * Settings tab view.
 *
 * @package CKNewsletter
 *
 * @var array $settings Current settings from CKN_Settings::get_all().
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<form method="post" action="">
	<?php wp_nonce_field( 'ckn_save_settings', 'ckn_settings_nonce' ); ?>
	<input type="hidden" name="ckn_active_tab" value="settings" />

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<label for="ckn-platform"><?php esc_html_e( 'Platform', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<select name="ckn_platform" id="ckn-platform">
					<option value=""><?php esc_html_e( '— Select platform —', 'ck-newsletter' ); ?></option>
					<option value="mailchimp" <?php selected( $settings['platform'], 'mailchimp' ); ?>>
						<?php esc_html_e( 'Mailchimp', 'ck-newsletter' ); ?>
					</option>
					<option value="brevo" <?php selected( $settings['platform'], 'brevo' ); ?>>
						<?php esc_html_e( 'Brevo', 'ck-newsletter' ); ?>
					</option>
				</select>
			</td>
		</tr>

		<tr class="ckn-platform-row ckn-platform-mailchimp" <?php echo 'mailchimp' !== $settings['platform'] ? 'style="display:none;"' : ''; ?>>
			<th scope="row">
				<label for="ckn-mailchimp-api-key"><?php esc_html_e( 'Mailchimp API Key', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_mailchimp_api_key"
					   id="ckn-mailchimp-api-key"
					   value="<?php echo esc_attr( $settings['mailchimp_api_key'] ); ?>"
					   class="regular-text"
					   autocomplete="off" />
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to help page */
						esc_html__( 'Find your API key in Mailchimp under Account > Extras > API keys. %s', 'ck-newsletter' ),
						'<a href="' . esc_url( community_kit_help_url( 'mailchimp-api-key' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Show me how', 'ck-newsletter' ) . '</a>'
					);
					?>
				</p>
			</td>
		</tr>

		<tr class="ckn-platform-row ckn-platform-brevo" <?php echo 'brevo' !== $settings['platform'] ? 'style="display:none;"' : ''; ?>>
			<th scope="row">
				<label for="ckn-brevo-api-key"><?php esc_html_e( 'Brevo API Key', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_brevo_api_key"
					   id="ckn-brevo-api-key"
					   value="<?php echo esc_attr( $settings['brevo_api_key'] ); ?>"
					   class="regular-text"
					   autocomplete="off" />
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to help page */
						esc_html__( 'Find your API key in Brevo under SMTP & API > API Keys. %s', 'ck-newsletter' ),
						'<a href="' . esc_url( community_kit_help_url( 'brevo-api-key' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Show me how', 'ck-newsletter' ) . '</a>'
					);
					?>
				</p>
			</td>
		</tr>

		<tr class="ckn-platform-row ckn-platform-mailchimp ckn-platform-brevo" <?php echo empty( $settings['platform'] ) ? 'style="display:none;"' : ''; ?>>
			<th scope="row">
				<?php esc_html_e( 'Connection', 'ck-newsletter' ); ?>
			</th>
			<td>
				<button type="button" id="ckn-test-connection" class="button">
					<?php esc_html_e( 'Test Connection', 'ck-newsletter' ); ?>
				</button>
				<span id="ckn-connection-status" class="ckn-status-message"></span>
			</td>
		</tr>

		<tr class="ckn-platform-row ckn-platform-mailchimp ckn-platform-brevo" <?php echo empty( $settings['platform'] ) ? 'style="display:none;"' : ''; ?>>
			<th scope="row">
				<label for="ckn-list-id"><?php esc_html_e( 'Subscriber List', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<select name="ckn_list_id" id="ckn-list-id">
					<option value=""><?php esc_html_e( '— Select a list —', 'ck-newsletter' ); ?></option>
					<?php if ( ! empty( $settings['list_id'] ) ) : ?>
						<option value="<?php echo esc_attr( $settings['list_id'] ); ?>" selected>
							<?php echo esc_html( $settings['list_id'] ); ?>
						</option>
					<?php endif; ?>
				</select>
				<button type="button" id="ckn-refresh-lists" class="button">
					<?php esc_html_e( 'Refresh Lists', 'ck-newsletter' ); ?>
				</button>
				<span id="ckn-lists-status" class="ckn-status-message"></span>
			</td>
		</tr>
	</table>

	<?php submit_button(); ?>
</form>
