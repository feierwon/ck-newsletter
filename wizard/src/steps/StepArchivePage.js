/**
 * Step 5 — Archive Page
 *
 * "Do you want a public archive of past newsletters?"
 * Yes (pick a page) / No / Skip for now.
 *
 * @package CKNewsletter
 */

/* global cknAdmin */

const { createElement, useState, useEffect } = wp.element;
const { Button, RadioControl, SelectControl } = wp.components;
const { __ } = wp.i18n;
const apiFetch = wp.apiFetch;

export default function StepArchivePage() {
	const { state, updateState, goNext } = window.useWizard();

	const [ archiveChoice, setArchiveChoice ] = useState( state.archive_choice || '' );
	const [ pages, setPages ] = useState( [] );
	const [ selectedPage, setSelectedPage ] = useState( state.archive_page_id || '' );
	const [ loadingPages, setLoadingPages ] = useState( false );

	// Fetch pages when user selects "yes".
	useEffect( function () {
		if ( archiveChoice === 'yes' && pages.length === 0 ) {
			setLoadingPages( true );
			apiFetch( { path: '/wp/v2/pages?per_page=100&status=publish' } )
				.then( function ( result ) {
					setPages( result );
					setLoadingPages( false );
				} )
				.catch( function () {
					setLoadingPages( false );
				} );
		}
	}, [ archiveChoice ] );

	function handleContinue() {
		updateState( 'archive_choice', archiveChoice );
		if ( archiveChoice === 'yes' && selectedPage ) {
			updateState( 'archive_page_id', selectedPage );
		} else {
			updateState( 'archive_page_id', '' );
		}
		goNext();
	}

	var canContinue = archiveChoice === 'no' || archiveChoice === 'skip' || ( archiveChoice === 'yes' && selectedPage );

	var pageOptions = [ { label: __( '— Select a page —', 'ck-newsletter' ), value: '' } ];
	pages.forEach( function ( page ) {
		pageOptions.push( { label: page.title.rendered, value: page.id.toString() } );
	} );

	return createElement(
		'div',
		{ className: 'ck-wizard-step' },
		createElement( 'h2', null, __( 'Do you want a public archive of past newsletters?', 'ck-newsletter' ) ),
		createElement( 'p', null, __( 'An archive page shows visitors a list of your past email campaigns, pulled directly from your newsletter platform.', 'ck-newsletter' ) ),
		createElement( RadioControl, {
			selected: archiveChoice,
			options: [
				{ label: __( 'Yes — let visitors browse past issues', 'ck-newsletter' ), value: 'yes' },
				{ label: __( 'No — I don\'t need this', 'ck-newsletter' ), value: 'no' },
				{ label: __( 'Skip for now — I\'ll decide later', 'ck-newsletter' ), value: 'skip' },
			],
			onChange: setArchiveChoice,
		} ),
		archiveChoice === 'yes' && ! loadingPages && createElement(
			'div',
			null,
			createElement( SelectControl, {
				label: __( 'Choose a page', 'ck-newsletter' ),
				value: selectedPage,
				options: pageOptions,
				onChange: setSelectedPage,
				help: __( 'The content of this page will be replaced by the campaign archive.', 'ck-newsletter' ),
			} )
		),
		archiveChoice === 'yes' && loadingPages && createElement( 'p', null, __( 'Loading pages...', 'ck-newsletter' ) ),
		canContinue && createElement(
			Button,
			{ variant: 'primary', onClick: handleContinue, style: { marginTop: '8px' } },
			__( 'Continue', 'ck-newsletter' )
		)
	);
}
