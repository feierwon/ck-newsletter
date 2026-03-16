/**
 * CK Newsletter — Front-end Form Handler
 *
 * AJAX form submission with inline success/error messages. No page reload.
 *
 * @package CKNewsletter
 */

/* global cknForm */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var forms = document.querySelectorAll('.ck-newsletter__form');

		forms.forEach(function (form) {
			form.addEventListener('submit', function (e) {
				e.preventDefault();
				handleSubmit(form);
			});
		});
	});

	/**
	 * Handle form submission via AJAX.
	 *
	 * @param {HTMLFormElement} form The form element.
	 */
	function handleSubmit(form) {
		var wrapper = form.closest('.ck-newsletter');
		var messageEl = wrapper.querySelector('.ck-newsletter__message');
		var submitBtn = form.querySelector('.ck-newsletter__submit');

		// Clear previous message.
		messageEl.textContent = '';
		messageEl.className = 'ck-newsletter__message';

		// Disable button during submission.
		submitBtn.disabled = true;

		// Gather form data.
		var data = new FormData();
		data.append('action', 'ckn_subscribe');
		data.append('nonce', cknForm.nonce);

		var emailInput = form.querySelector('[name="ckn_email"]');
		if (emailInput) {
			data.append('email', emailInput.value);
		}

		var firstNameInput = form.querySelector('[name="ckn_first_name"]');
		if (firstNameInput) {
			data.append('first_name', firstNameInput.value);
		}

		var lastNameInput = form.querySelector('[name="ckn_last_name"]');
		if (lastNameInput) {
			data.append('last_name', lastNameInput.value);
		}

		var consentInput = form.querySelector('[name="ckn_gdpr_consent"]');
		if (consentInput) {
			data.append('gdpr_consent', consentInput.checked ? '1' : '');
		}

		fetch(cknForm.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data,
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (result) {
				if (result.success) {
					messageEl.className = 'ck-newsletter__message ck-newsletter__message--success';
					messageEl.textContent = result.data.message;
					form.reset();
				} else {
					messageEl.className = 'ck-newsletter__message ck-newsletter__message--error';
					messageEl.textContent = result.data.message;
				}
			})
			.catch(function () {
				messageEl.className = 'ck-newsletter__message ck-newsletter__message--error';
				messageEl.textContent = 'Something went wrong. Please try again.';
			})
			.finally(function () {
				submitBtn.disabled = false;
			});
	}
})();
