/**
 * Step 1 — Platform
 *
 * "Which newsletter platform do you use?"
 * Two options (Mailchimp / Brevo) plus a "I don't have one yet" paused state.
 *
 * @package CKNewsletter
 */

const { createElement, useState } = wp.element;
const { Button, RadioControl } = wp.components;
const { __ } = wp.i18n;

export default function StepPlatform() {
	const { state, updateState, goNext, setPaused } = window.useWizard();

	const [ selection, setSelection ] = useState( state.platform || '' );
	const [ showSignupHelp, setShowSignupHelp ] = useState( false );

	function handleSelection( value ) {
		setSelection( value );
		if ( value === 'none' ) {
			setShowSignupHelp( true );
			setPaused( true );
		} else {
			setShowSignupHelp( false );
			setPaused( false );
		}
	}

	function handleContinue() {
		if ( selection && selection !== 'none' ) {
			updateState( 'platform', selection );
			goNext();
		}
	}

	function handleSignedUp() {
		setShowSignupHelp( false );
		setSelection( '' );
		setPaused( false );
	}

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'Which newsletter platform do you use?', 'ck-newsletter' ) ),
		createElement( 'p', null, __( 'We\'ll connect your signup forms to your newsletter service so new subscribers go straight to your list.', 'ck-newsletter' ) ),
		createElement( RadioControl, {
			selected: selection,
			options: [
				{ label: __( 'Mailchimp', 'ck-newsletter' ), value: 'mailchimp' },
				{ label: __( 'Brevo (formerly Sendinblue)', 'ck-newsletter' ), value: 'brevo' },
				{ label: __( 'I don\'t have one yet', 'ck-newsletter' ), value: 'none' },
			],
			onChange: handleSelection,
		} ),
		showSignupHelp && createElement(
			'div',
			{ className: 'ck-wizard-step__paused' },
			createElement( 'p', null, __( 'No problem. Both platforms have free tiers that work great for nonprofits:', 'ck-newsletter' ) ),
			createElement( 'p', null,
				createElement( 'strong', null, 'Mailchimp' ),
				' — ',
				__( 'Free up to 500 contacts. The most widely used email platform.', 'ck-newsletter' ),
				' ',
				createElement( 'a', { href: window.community_kit_help_url ? window.community_kit_help_url( 'mailchimp-signup' ) : 'https://getliftoff.org/go/mailchimp-signup', target: '_blank', rel: 'noopener noreferrer' },
					__( 'Sign up for Mailchimp', 'ck-newsletter' )
				)
			),
			createElement( 'p', null,
				createElement( 'strong', null, 'Brevo' ),
				' — ',
				__( 'Free up to 300 emails/day, unlimited contacts. Strong GDPR tools.', 'ck-newsletter' ),
				' ',
				createElement( 'a', { href: 'https://getliftoff.org/go/brevo-signup', target: '_blank', rel: 'noopener noreferrer' },
					__( 'Sign up for Brevo', 'ck-newsletter' )
				)
			),
			createElement(
				Button,
				{ variant: 'secondary', onClick: handleSignedUp },
				__( 'I\'ve signed up — continue', 'ck-newsletter' )
			)
		),
		! showSignupHelp && selection && selection !== 'none' && createElement(
			Button,
			{ variant: 'primary', onClick: handleContinue },
			__( 'Continue', 'ck-newsletter' )
		)
	);
}
