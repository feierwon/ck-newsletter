/**
 * Step 3 — Select List
 *
 * "Which list should signups go to?"
 * Fetches lists from the API and lets the user pick one.
 * Paused state if no lists exist.
 *
 * @package CKNewsletter
 */

/* global cknAdmin */

const { createElement, useState, useEffect } = wp.element;
const { Button, SelectControl } = wp.components;
const { __ } = wp.i18n;

export default function StepSelectList() {
	const { state, updateState, goNext, setPaused } = window.useWizard();

	const platform = state.platform || 'mailchimp';
	const apiKey = platform === 'mailchimp' ? state.mailchimp_api_key : state.brevo_api_key;

	const [ lists, setLists ] = useState( [] );
	const [ selectedList, setSelectedList ] = useState( state.list_id || '' );
	const [ loading, setLoading ] = useState( true );
	const [ noLists, setNoLists ] = useState( false );

	const platformName = platform === 'mailchimp' ? 'Mailchimp' : 'Brevo';

	function fetchLists() {
		setLoading( true );
		setNoLists( false );

		var data = new FormData();
		data.append( 'action', 'ckn_get_lists' );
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
				setLoading( false );
				if ( response.success && response.data.lists && response.data.lists.length > 0 ) {
					setLists( response.data.lists );
					setPaused( false );
				} else {
					setNoLists( true );
					setPaused( true );
				}
			} )
			.catch( function () {
				setLoading( false );
				setNoLists( true );
				setPaused( true );
			} );
	}

	useEffect( fetchLists, [] );

	function handleContinue() {
		updateState( 'list_id', selectedList );
		goNext();
	}

	function handleRefresh() {
		fetchLists();
	}

	if ( loading ) {
		return createElement(
			'div',
			{ className: 'ck-wizard-step' },
			createElement( 'h2', null, __( 'Loading your lists...', 'ck-newsletter' ) ),
			createElement( 'p', null, __( 'Fetching lists from ', 'ck-newsletter' ) + platformName + '...' )
		);
	}

	if ( noLists ) {
		return createElement(
			'div',
			{ className: 'ck-wizard-step' },
			createElement( 'h2', null, __( 'Which list should signups go to?', 'ck-newsletter' ) ),
			createElement(
				'div',
				{ className: 'ck-wizard-step__paused' },
				createElement( 'p', null,
					__( 'You\'ll need to create a list in ', 'ck-newsletter' ) + platformName + __( ' first. This is where your subscribers will be stored.', 'ck-newsletter' )
				),
				platform === 'brevo' && createElement( 'p', null,
					createElement( 'em', null, __( 'Note: Brevo has both "lists" and "groups." For newsletter signups, you want a list.', 'ck-newsletter' ) )
				),
				createElement(
					'p',
					null,
					createElement( 'a', {
						href: 'https://getliftoff.org/go/' + platform + '-create-list',
						target: '_blank',
						rel: 'noopener noreferrer',
					}, __( 'How to create a list in ', 'ck-newsletter' ) + platformName )
				),
				createElement(
					Button,
					{ variant: 'secondary', onClick: handleRefresh },
					__( 'I\'ve created one — refresh', 'ck-newsletter' )
				)
			)
		);
	}

	var options = [ { label: __( '— Select a list —', 'ck-newsletter' ), value: '' } ];
	lists.forEach( function ( list ) {
		options.push( {
			label: list.name + ' (' + list.member_count + ' subscribers)',
			value: list.id,
		} );
	} );

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'Which list should signups go to?', 'ck-newsletter' ) ),
		createElement( 'p', null, __( 'New subscribers from your signup form will be added to this list.', 'ck-newsletter' ) ),
		createElement( SelectControl, {
			value: selectedList,
			options: options,
			onChange: setSelectedList,
		} ),
		selectedList && createElement(
			Button,
			{ variant: 'primary', onClick: handleContinue },
			__( 'Continue', 'ck-newsletter' )
		)
	);
}
