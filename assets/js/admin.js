(function ($) {
	'use strict';

	$(function () {

		// Run full scan
		$('#rudyq-run-scan').on('click', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $status = $('#rudyq-scan-status');
			var $results = $('#rudyq-scan-results');

			$btn.prop('disabled', true);
			$status.text(rudyqSeoFix.i18n.scanning);

			$.post(rudyqSeoFix.ajaxUrl, {
				action: 'rudyq_run_scan',
				nonce: rudyqSeoFix.nonce
			})
			.done(function (res) {
				if (res.success) {
					$results.html(res.data.html);
					$status.text(rudyqSeoFix.i18n.done + ' (' + res.data.summary.total_issues + ' issues)');
				} else {
					$status.text('Error: ' + (res.data && res.data.message ? res.data.message : 'Unknown'));
				}
			})
			.fail(function () {
				$status.text('Request failed. Try again.');
			})
			.always(function () {
				$btn.prop('disabled', false);
			});
		});

		// Single fix buttons
		$(document).on('click', '.rudyq-fix-btn', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var action = $btn.data('action');
			var id = $btn.data('id');

			$btn.prop('disabled', true).text(rudyqSeoFix.i18n.fixing);

			$.post(rudyqSeoFix.ajaxUrl, {
				action: 'rudyq_fix_issue',
				nonce: rudyqSeoFix.nonce,
				fix_action: action,
				post_id: id
			})
			.done(function (res) {
				if (res.success) {
					$btn.text(rudyqSeoFix.i18n.done).addClass('button-disabled');
				} else {
					$btn.prop('disabled', false).text('Retry');
					alert(res.data && res.data.message ? res.data.message : 'Failed');
				}
			})
			.fail(function () {
				$btn.prop('disabled', false).text('Retry');
			});
		});

		// Bulk fix buttons
		$(document).on('click', '.rudyq-bulk-fix', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var action = $btn.data('action');
			var ids = $btn.data('ids');

			if (!confirm('Apply this fix to all listed items?')) {
				return;
			}

			$btn.prop('disabled', true).text(rudyqSeoFix.i18n.fixing);

			$.post(rudyqSeoFix.ajaxUrl, {
				action: 'rudyq_fix_issue',
				nonce: rudyqSeoFix.nonce,
				fix_action: action,
				ids: ids
			})
			.done(function (res) {
				if (res.success) {
					$btn.text(res.data.message).addClass('button-disabled');
				} else {
					$btn.prop('disabled', false).text('Retry');
					alert(res.data && res.data.message ? res.data.message : 'Failed');
				}
			})
			.fail(function () {
				$btn.prop('disabled', false).text('Retry');
			});
		});

	});
})(jQuery);
