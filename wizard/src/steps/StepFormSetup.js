/**
 * Step 4 — Form Setup
 *
 * "How should your signup form work?"
 * Name field toggle, button label, success message, GDPR consent.
 * All fields optional with sensible defaults.
 *
 * @package CKNewsletter
 */

const { createElement, useState } = wp.element;
const { Button, RadioControl, TextControl, ToggleControl } = wp.components;
const { __ } = wp.i18n;

export default function StepFormSetup() {
	const { state, updateState, goNext } = window.useWizard();

	const [ nameField, setNameField ] = useState( state.name_field || 'off' );
	const [ buttonLabel, setButtonLabel ] = useState( state.button_label || __( 'Subscribe', 'ck-newsletter' ) );
	const [ successMessage, setSuccessMessage ] = useState( state.success_message || __( 'Thanks for subscribing!', 'ck-newsletter' ) );
	const [ gdprEnabled, setGdprEnabled ] = useState( state.gdpr_enabled === 'true' || state.gdpr_enabled === true );
	const [ gdprLabel, setGdprLabel ] = useState( state.gdpr_label || __( 'I agree to receive email updates.', 'ck-newsletter' ) );

	function handleContinue() {
		updateState( 'name_field', nameField );
		updateState( 'button_label', buttonLabel );
		updateState( 'success_message', successMessage );
		updateState( 'gdpr_enabled', gdprEnabled ? 'true' : 'false' );
		updateState( 'gdpr_label', gdprLabel );
		goNext();
	}

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'How should your signup form work?', 'ck-newsletter' ) ),
		createElement( 'p', null, __( 'These are all optional — the defaults work well. You can change them anytime in Newsletter settings.', 'ck-newsletter' ) ),
		createElement( RadioControl, {
			label: __( 'Name field', 'ck-newsletter' ),
			selected: nameField,
			options: [
				{ label: __( 'Off (email only)', 'ck-newsletter' ), value: 'off' },
				{ label: __( 'First name only', 'ck-newsletter' ), value: 'first' },
				{ label: __( 'First and last name', 'ck-newsletter' ), value: 'full' },
			],
			onChange: setNameField,
		} ),
		createElement( TextControl, {
			label: __( 'Button label', 'ck-newsletter' ),
			value: buttonLabel,
			onChange: setButtonLabel,
		} ),
		createElement( TextControl, {
			label: __( 'Success message', 'ck-newsletter' ),
			value: successMessage,
			onChange: setSuccessMessage,
		} ),
		createElement( ToggleControl, {
			label: __( 'Show GDPR consent checkbox', 'ck-newsletter' ),
			checked: gdprEnabled,
			onChange: setGdprEnabled,
		} ),
		gdprEnabled && createElement( TextControl, {
			label: __( 'Consent label', 'ck-newsletter' ),
			value: gdprLabel,
			onChange: setGdprLabel,
		} ),
		createElement(
			Button,
			{ variant: 'primary', onClick: handleContinue, style: { marginTop: '8px' } },
			__( 'Continue', 'ck-newsletter' )
		)
	);
}
