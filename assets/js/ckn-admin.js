/**
 * CK Newsletter — Admin JavaScript
 *
 * Handles platform switching, connection testing, and list fetching via AJAX.
 *
 * @package CKNewsletter
 */

/* global jQuery, cknAdmin */
(function ($) {
	'use strict';

	/**
	 * Show/hide platform-specific rows based on the selected platform.
	 */
	function togglePlatformRows() {
		var platform = $('#ckn-platform').val();

		$('.ckn-platform-row').hide();

		if (platform === 'mailchimp') {
			$('.ckn-platform-mailchimp').show();
		} else if (platform === 'brevo') {
			$('.ckn-platform-brevo').show();
		}
	}

	/**
	 * Get the current API key for the selected platform.
	 *
	 * @return {string} The API key value.
	 */
	function getApiKey() {
		var platform = $('#ckn-platform').val();

		if (platform === 'mailchimp') {
			return $('#ckn-mailchimp-api-key').val();
		} else if (platform === 'brevo') {
			return $('#ckn-brevo-api-key').val();
		}

		return '';
	}

	/**
	 * Set status message with appropriate class.
	 *
	 * @param {jQuery} $el     The status element.
	 * @param {string} message The message to display.
	 * @param {string} type    One of: success, error, loading.
	 */
	function setStatus($el, message, type) {
		$el.removeClass('ckn-status-success ckn-status-error ckn-status-loading')
			.addClass('ckn-status-' + type)
			.text(message);
	}

	$(function () {
		// Platform selector toggle.
		$('#ckn-platform').on('change', togglePlatformRows);

		// GDPR checkbox toggle.
		$('#ckn-gdpr-enabled').on('change', function () {
			$('.ckn-gdpr-row').toggle(this.checked);
		});

		// Test connection button.
		$('#ckn-test-connection').on('click', function () {
			var $status = $('#ckn-connection-status');
			var platform = $('#ckn-platform').val();
			var apiKey = getApiKey();

			if (!platform || !apiKey) {
				setStatus($status, cknAdmin.i18n.connectionFailed, 'error');
				return;
			}

			setStatus($status, cknAdmin.i18n.testing, 'loading');

			$.post(cknAdmin.ajaxUrl, {
				action: 'ckn_test_connection',
				nonce: cknAdmin.nonce,
				platform: platform,
				api_key: apiKey,
			}, function (response) {
				if (response.success) {
					var msg = cknAdmin.i18n.connectionOk;
					if (response.data.account_name) {
						msg += ' (' + response.data.account_name + ')';
					}
					setStatus($status, msg, 'success');
				} else {
					setStatus($status, cknAdmin.i18n.connectionFailed, 'error');
				}
			}).fail(function () {
				setStatus($status, cknAdmin.i18n.connectionFailed, 'error');
			});
		});

		// Refresh lists button.
		$('#ckn-refresh-lists').on('click', function () {
			var $status = $('#ckn-lists-status');
			var $select = $('#ckn-list-id');
			var platform = $('#ckn-platform').val();
			var apiKey = getApiKey();

			if (!platform || !apiKey) {
				setStatus($status, cknAdmin.i18n.connectionFailed, 'error');
				return;
			}

			setStatus($status, cknAdmin.i18n.loadingLists, 'loading');

			$.post(cknAdmin.ajaxUrl, {
				action: 'ckn_get_lists',
				nonce: cknAdmin.nonce,
				platform: platform,
				api_key: apiKey,
			}, function (response) {
				if (response.success && response.data.lists.length > 0) {
					var currentVal = $select.val();
					$select.empty().append(
						$('<option>').val('').text(cknAdmin.i18n.selectList)
					);

					$.each(response.data.lists, function (i, list) {
						var label = list.name + ' (' + list.member_count + ')';
						$select.append(
							$('<option>').val(list.id).text(label)
						);
					});

					// Re-select if the previous value is still available.
					if (currentVal) {
						$select.val(currentVal);
					}

					$status.text('').removeClass('ckn-status-loading');
				} else {
					setStatus($status, cknAdmin.i18n.noLists, 'error');
				}
			}).fail(function () {
				setStatus($status, cknAdmin.i18n.connectionFailed, 'error');
			});
		});

		// Clear archive cache button.
		$('#ckn-clear-cache').on('click', function () {
			var $status = $('#ckn-cache-status');

			setStatus($status, cknAdmin.i18n.clearing || 'Clearing...', 'loading');

			$.post(cknAdmin.ajaxUrl, {
				action: 'ckn_clear_archive_cache',
				nonce: cknAdmin.nonce,
			}, function (response) {
				if (response.success) {
					setStatus($status, cknAdmin.i18n.cacheCleared || 'Cache cleared.', 'success');
				} else {
					setStatus($status, cknAdmin.i18n.cacheFailed || 'Failed to clear cache.', 'error');
				}
			}).fail(function () {
				setStatus($status, cknAdmin.i18n.cacheFailed || 'Failed to clear cache.', 'error');
			});
		});
	});
})(jQuery);
