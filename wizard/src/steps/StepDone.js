/**
 * Step 6 — Done
 *
 * Summary of what was configured, with links to settings and next steps.
 *
 * @package CKNewsletter
 */

const { createElement } = wp.element;
const { Button } = wp.components;
const { __ } = wp.i18n;

export default function StepDone() {
	const { state, complete } = window.useWizard();

	var platform = state.platform === 'mailchimp' ? 'Mailchimp' : 'Brevo';
	var hasArchive = state.archive_choice === 'yes' && state.archive_page_id;
	var nameFieldLabel = {
		off: __( 'Email only', 'ck-newsletter' ),
		first: __( 'First name + email', 'ck-newsletter' ),
		full: __( 'First name, last name + email', 'ck-newsletter' ),
	};

	function handleFinish() {
		// Save settings to wp_options via AJAX, then mark wizard complete.
		var data = new FormData();
		data.append( 'action', 'ckn_wizard_save_settings' );
		data.append( 'nonce', window.cknAdmin.nonce );
		data.append( 'platform', state.platform || '' );
		data.append( 'mailchimp_api_key', state.mailchimp_api_key || '' );
		data.append( 'brevo_api_key', state.brevo_api_key || '' );
		data.append( 'list_id', state.list_id || '' );
		data.append( 'name_field', state.name_field || 'off' );
		data.append( 'button_label', state.button_label || 'Subscribe' );
		data.append( 'success_message', state.success_message || 'Thanks for subscribing!' );
		data.append( 'gdpr_enabled', state.gdpr_enabled === 'true' ? '1' : '0' );
		data.append( 'gdpr_label', state.gdpr_label || '' );
		data.append( 'archive_page_id', state.archive_page_id || '0' );

		fetch( window.cknAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
		} )
			.then( function () {
				complete();
			} )
			.catch( function () {
				// Complete anyway — settings can be adjusted manually.
				complete();
			} );
	}

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'You\'re all set.', 'ck-newsletter' ) ),
		createElement( 'p', null, __( 'Here\'s a summary of your newsletter setup:', 'ck-newsletter' ) ),
		createElement(
			'ul',
			{ className: 'ck-wizard-step__summary' },
			createElement( 'li', null,
				createElement( 'span', null, __( 'Platform', 'ck-newsletter' ) ),
				createElement( 'strong', null, platform )
			),
			createElement( 'li', null,
				createElement( 'span', null, __( 'Connection', 'ck-newsletter' ) ),
				createElement( 'strong', null, __( 'Connected', 'ck-newsletter' ) )
			),
			createElement( 'li', null,
				createElement( 'span', null, __( 'Subscriber list', 'ck-newsletter' ) ),
				createElement( 'strong', null, state.list_id || '—' )
			),
			createElement( 'li', null,
				createElement( 'span', null, __( 'Form fields', 'ck-newsletter' ) ),
				createElement( 'strong', null, nameFieldLabel[ state.name_field ] || nameFieldLabel.off )
			),
			createElement( 'li', null,
				createElement( 'span', null, __( 'Newsletter archive', 'ck-newsletter' ) ),
				createElement( 'strong', null, hasArchive ? __( 'Enabled', 'ck-newsletter' ) : __( 'Not configured', 'ck-newsletter' ) )
			)
		),
		createElement( 'p', { style: { color: '#666', fontSize: '13px' } },
			__( 'You can change any of these settings from Community Kit > Newsletter at any time. To re-run this setup, visit the Newsletter settings page.', 'ck-newsletter' )
		),
		createElement(
			'div',
			{ style: { display: 'flex', gap: '12px', marginTop: '16px' } },
			createElement(
				Button,
				{ variant: 'primary', onClick: handleFinish },
				__( 'Finish Setup', 'ck-newsletter' )
			),
			createElement(
				Button,
				{
					variant: 'link',
					href: window.ajaxurl ? window.ajaxurl.replace( 'admin-ajax.php', 'admin.php?page=ck-newsletter' ) : '#',
				},
				__( 'View Newsletter Settings', 'ck-newsletter' )
			)
		)
	);
}
