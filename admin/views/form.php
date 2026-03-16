<?php
/**
 * Form tab view.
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
	<input type="hidden" name="ckn_active_tab" value="form" />

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<label for="ckn-form-title"><?php esc_html_e( 'Form Title', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_form_title"
					   id="ckn-form-title"
					   value="<?php echo esc_attr( $settings['form_title'] ); ?>"
					   class="regular-text" />
				<p class="description">
					<?php esc_html_e( 'Optional. Displayed above the signup form.', 'ck-newsletter' ); ?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row">
				<?php esc_html_e( 'Name Field', 'ck-newsletter' ); ?>
			</th>
			<td>
				<fieldset>
					<label>
						<input type="radio" name="ckn_name_field" value="off"
							<?php checked( $settings['name_field'], 'off' ); ?> />
						<?php esc_html_e( 'Off (email only)', 'ck-newsletter' ); ?>
					</label><br />
					<label>
						<input type="radio" name="ckn_name_field" value="first"
							<?php checked( $settings['name_field'], 'first' ); ?> />
						<?php esc_html_e( 'First name only', 'ck-newsletter' ); ?>
					</label><br />
					<label>
						<input type="radio" name="ckn_name_field" value="full"
							<?php checked( $settings['name_field'], 'full' ); ?> />
						<?php esc_html_e( 'First and last name', 'ck-newsletter' ); ?>
					</label>
				</fieldset>
			</td>
		</tr>

		<tr>
			<th scope="row">
				<label for="ckn-button-label"><?php esc_html_e( 'Button Label', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_button_label"
					   id="ckn-button-label"
					   value="<?php echo esc_attr( $settings['button_label'] ); ?>"
					   class="regular-text" />
			</td>
		</tr>

		<tr>
			<th scope="row">
				<label for="ckn-success-message"><?php esc_html_e( 'Success Message', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_success_message"
					   id="ckn-success-message"
					   value="<?php echo esc_attr( $settings['success_message'] ); ?>"
					   class="regular-text" />
			</td>
		</tr>

		<tr>
			<th scope="row">
				<label for="ckn-error-message"><?php esc_html_e( 'Error Message', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_error_message"
					   id="ckn-error-message"
					   value="<?php echo esc_attr( $settings['error_message'] ); ?>"
					   class="regular-text" />
			</td>
		</tr>

		<tr>
			<th scope="row">
				<?php esc_html_e( 'GDPR Consent', 'ck-newsletter' ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox"
						   name="ckn_gdpr_enabled"
						   id="ckn-gdpr-enabled"
						   value="1"
						   <?php checked( $settings['gdpr_enabled'] ); ?> />
					<?php esc_html_e( 'Show consent checkbox on signup form', 'ck-newsletter' ); ?>
				</label>
			</td>
		</tr>

		<tr class="ckn-gdpr-row" <?php echo ! $settings['gdpr_enabled'] ? 'style="display:none;"' : ''; ?>>
			<th scope="row">
				<label for="ckn-gdpr-label"><?php esc_html_e( 'Consent Label', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="text"
					   name="ckn_gdpr_label"
					   id="ckn-gdpr-label"
					   value="<?php echo esc_attr( $settings['gdpr_label'] ); ?>"
					   class="regular-text" />
			</td>
		</tr>
	</table>

	<?php submit_button(); ?>
</form>
