<?php
/**
 * Archive tab view.
 *
 * @package CKNewsletter
 *
 * @var array $settings Current settings from CKN_Settings::get_all().
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pages = get_pages( array( 'post_status' => 'publish' ) );
?>

<form method="post" action="">
	<?php wp_nonce_field( 'ckn_save_settings', 'ckn_settings_nonce' ); ?>
	<input type="hidden" name="ckn_active_tab" value="archive" />

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<label for="ckn-archive-page-id"><?php esc_html_e( 'Archive Page', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<select name="ckn_archive_page_id" id="ckn-archive-page-id">
					<option value="0"><?php esc_html_e( '— No archive page —', 'ck-newsletter' ); ?></option>
					<?php foreach ( $pages as $page ) : ?>
						<option value="<?php echo esc_attr( $page->ID ); ?>"
							<?php selected( $settings['archive_page_id'], $page->ID ); ?>>
							<?php echo esc_html( $page->post_title ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<p class="description">
					<?php esc_html_e( 'The content of this page will be replaced by the campaign archive.', 'ck-newsletter' ); ?>
				</p>
			</td>
		</tr>

		<tr>
			<th scope="row">
				<?php esc_html_e( 'Display Options', 'ck-newsletter' ); ?>
			</th>
			<td>
				<label>
					<input type="checkbox"
						   name="ckn_archive_show_date"
						   value="1"
						   <?php checked( $settings['archive_show_date'] ); ?> />
					<?php esc_html_e( 'Show campaign date', 'ck-newsletter' ); ?>
				</label><br />
				<label>
					<input type="checkbox"
						   name="ckn_archive_show_preview"
						   value="1"
						   <?php checked( $settings['archive_show_preview'] ); ?> />
					<?php esc_html_e( 'Show preview text', 'ck-newsletter' ); ?>
				</label>
			</td>
		</tr>

		<tr>
			<th scope="row">
				<label for="ckn-archive-per-page"><?php esc_html_e( 'Campaigns Per Page', 'ck-newsletter' ); ?></label>
			</th>
			<td>
				<input type="number"
					   name="ckn_archive_per_page"
					   id="ckn-archive-per-page"
					   value="<?php echo esc_attr( $settings['archive_per_page'] ); ?>"
					   min="1"
					   max="100"
					   class="small-text" />
			</td>
		</tr>
	</table>

		<tr>
			<th scope="row">
				<?php esc_html_e( 'Cache', 'ck-newsletter' ); ?>
			</th>
			<td>
				<button type="button" id="ckn-clear-cache" class="button">
					<?php esc_html_e( 'Clear Archive Cache', 'ck-newsletter' ); ?>
				</button>
				<span id="ckn-cache-status" class="ckn-status-message"></span>
				<p class="description">
					<?php esc_html_e( 'Campaign data is cached for 1 hour. Click to refresh immediately.', 'ck-newsletter' ); ?>
				</p>
			</td>
		</tr>
	</table>

	<?php submit_button(); ?>
</form>
