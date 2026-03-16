/**
 * CK Newsletter Signup — Gutenberg Block
 *
 * Server-side rendered block with title and button label controls
 * in the block inspector panel.
 *
 * @package CKNewsletter
 */

/* global wp */
(function () {
	'use strict';

	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var TextControl       = wp.components.TextControl;
	var Placeholder       = wp.components.Placeholder;
	var createElement     = wp.element.createElement;
	var __                = wp.i18n.__;

	registerBlockType('ck-newsletter/signup', {
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			return createElement(
				wp.element.Fragment,
				null,
				createElement(
					InspectorControls,
					null,
					createElement(
						PanelBody,
						{ title: __('Form Settings', 'ck-newsletter') },
						createElement(TextControl, {
							label: __('Title', 'ck-newsletter'),
							value: attributes.title,
							onChange: function (value) {
								setAttributes({ title: value });
							},
							help: __('Optional. Displayed above the form. Leave blank to use the default from settings.', 'ck-newsletter'),
						}),
						createElement(TextControl, {
							label: __('Button Label', 'ck-newsletter'),
							value: attributes.buttonLabel,
							onChange: function (value) {
								setAttributes({ buttonLabel: value });
							},
							help: __('Leave blank to use the default from settings.', 'ck-newsletter'),
						})
					)
				),
				createElement(
					Placeholder,
					{
						icon: 'email',
						label: __('CK Newsletter Signup', 'ck-newsletter'),
						instructions: __('Newsletter signup form. Configure in the block settings panel.', 'ck-newsletter'),
					},
					attributes.title
						? createElement('p', null, createElement('strong', null, __('Title: ', 'ck-newsletter')), attributes.title)
						: null,
					attributes.buttonLabel
						? createElement('p', null, createElement('strong', null, __('Button: ', 'ck-newsletter')), attributes.buttonLabel)
						: null
				)
			);
		},

		save: function () {
			// Server-side rendered — return null.
			return null;
		},
	});
})();
