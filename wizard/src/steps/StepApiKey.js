/**
 * Step 2 — API Key
 *
 * Platform-specific instructions for finding and entering the API key.
 * Validates the key with a "Test connection" button before allowing advance.
 *
 * @package CKNewsletter
 */

/* global cknAdmin */

const { createElement, useState } = wp.element;
const { Button, TextControl } = wp.components;
const { __ } = wp.i18n;

export default function StepApiKey() {
	const { state, updateState, goNext, setPaused } = window.useWizard();

	const platform = state.platform || 'mailchimp';
	const stateKey = platform === 'mailchimp' ? 'mailchimp_api_key' : 'brevo_api_key';

	const [ apiKey, setApiKey ] = useState( state[ stateKey ] || '' );
	const [ testing, setTesting ] = useState( false );
	const [ connectionResult, setConnectionResult ] = useState( null ); // { success, message }
	const [ showHelp, setShowHelp ] = useState( false );

	const platformName = platform === 'mailchimp' ? 'Mailchimp' : 'Brevo';

	const instructions = platform === 'mailchimp'
		? __( 'In Mailchimp, go to Account > Extras > API keys and create a new key.', 'ck-newsletter' )
		: __( 'In Brevo, go to SMTP & API > API Keys and copy your v3 API key.', 'ck-newsletter' );

	const helpSlug = platform === 'mailchimp' ? 'mailchimp-api-key' : 'brevo-api-key';

	function handleTest() {
		setTesting( true );
		setConnectionResult( null );

		var data = new FormData();
		data.append( 'action', 'ckn_test_connection' );
		data.append( 'nonce', cknAdmin.nonce );
		data.append( 'platform', platform );
		data.append( 'api_key', apiKey );

		fetch( cknAdmin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( response ) {
				setTesting( false );
				if ( response.success ) {
					var msg = __( 'Connected', 'ck-newsletter' );
					if ( response.data.account_name ) {
						msg += ' — ' + response.data.account_name;
					}
					setConnectionResult( { success: true, message: msg } );
				} else {
					setConnectionResult( { success: false, message: __( 'Connection failed. Check your API key and try again.', 'ck-newsletter' ) } );
				}
			} )
			.catch( function () {
				setTesting( false );
				setConnectionResult( { success: false, message: __( 'Connection failed. Check your API key and try again.', 'ck-newsletter' ) } );
			} );
	}

	function handleContinue() {
		updateState( stateKey, apiKey );
		goNext();
	}

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'Connect your ', 'ck-newsletter' ) + platformName + __( ' account', 'ck-newsletter' ) ),
		createElement( 'p', null, instructions ),
		createElement(
			'p',
			null,
			createElement(
				'a',
				{
					href: 'https://getliftoff.org/go/' + helpSlug,
					target: '_blank',
					rel: 'noopener noreferrer',
					onClick: function () { setShowHelp( ! showHelp ); },
				},
				__( 'Where do I find this?', 'ck-newsletter' )
			)
		),
		createElement( TextControl, {
			label: __( 'API Key', 'ck-newsletter' ),
			value: apiKey,
			onChange: setApiKey,
			autoComplete: 'off',
		} ),
		createElement(
			'div',
			{ style: { display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '16px' } },
			createElement(
				Button,
				{
					variant: 'secondary',
					onClick: handleTest,
					disabled: ! apiKey || testing,
					isBusy: testing,
				},
				testing ? __( 'Testing...', 'ck-newsletter' ) : __( 'Test Connection', 'ck-newsletter' )
			),
			connectionResult && createElement(
				'span',
				{ className: 'ck-wizard-step__status ck-wizard-step__status--' + ( connectionResult.success ? 'success' : 'error' ) },
				connectionResult.message
			)
		),
		connectionResult && connectionResult.success && createElement(
			Button,
			{ variant: 'primary', onClick: handleContinue },
			__( 'Continue', 'ck-newsletter' )
		)
	);
}
