// Toggle the advanced filtering
function toggle_advanced(e) {
	$('#filter-card').toggleClass('d-none');
	$('#small-search').toggleClass('d-none');
	$('#result-card').toggleClass('col-12');
	$('#result-card').toggleClass('col-lg-9');

	advanced = false;
	if ($('#filter-card').hasClass('d-none') == false) {
		advanced = true;
	}

	$.post("/?action=set_advanced", {advanced: advanced}, function () {},
		"json"
	);
}

// Enhance a dropdown with select2. Safe to call more than once: an already
// enhanced dropdown is left untouched.
function init_select2($select) {
	if ($.fn.select2 === undefined) {
		return;
	}

	if ($select.hasClass('select2-hidden-accessible')) {
		return;
	}

	var options = {
		width: '100%',
		theme: 'bootstrap-5'
	};

	// Only allow clearing when the dropdown has an empty option and the
	// template did not opt out (an "add" dropdown has nothing to clear).
	// No placeholder is forced: the empty option keeps its own descriptive
	// text such as "-- Select style --".
	if ($select.data('no-clear') === undefined && $select.find('option[value=""]').length > 0) {
		options.allowClear = true;
	}

	if ($select.data('placeholder')) {
		options.placeholder = $select.data('placeholder');
	}

	// Dropdowns inside a modal must render inside that modal, or the select2
	// panel appears behind the modal backdrop
	var $modal = $select.closest('.modal');
	if ($modal.length > 0) {
		options.dropdownParent = $modal;
	}

	$select.select2(options);
}

$(function () {
	var csrf_token = $('meta[name="csrf-token"]').attr('content') || '';

	// Send the CSRF token as a header with every jQuery AJAX request
	$.ajaxSetup({
		headers: {'X-Csrf-Token': csrf_token}
	});

	// Add the CSRF token to every form on submit as a fallback; the token is
	// also injected server-side in every rendered form
	$(document).on('submit', 'form', function () {
		if (csrf_token === '') {
			return;
		}

		var $form = $(this);
		if ($form.find('input[name="csrf_token"]').length === 0) {
			$('<input>').attr({type: 'hidden', name: 'csrf_token', value: csrf_token}).appendTo($form);
		}
	});

	// Enhance every dropdown with select2. Dropdowns in a modal are enhanced
	// after the modal opens, so select2 can measure their width. The timer is
	// used because shown.bs.modal depends on a CSS transition that does not
	// complete when the browser window is in the background.
	$('select').not('.modal select').each(function () {
		init_select2($(this));
	});

	$('.modal').on('show.bs.modal', function () {
		var $modal = $(this);
		setTimeout(function () {
			$modal.find('select').each(function () {
				init_select2($(this));
			});
		}, 300);
	});

	// Language switcher for grouped multilingual text fields: only the
	// selected language stays visible, every textarea remains in the form and
	// is submitted.
	$(document).on('click', '[data-language-switch] [data-language]', function (e) {
		e.preventDefault();

		var $switch = $(this).closest('[data-language-switch]');
		var group = $switch.data('language-switch');
		var language = $(this).data('language');

		$switch.find('[data-language]').removeClass('btn-primary').addClass('btn-outline-secondary');
		$(this).removeClass('btn-outline-secondary').addClass('btn-primary');

		$('[data-language-group="' + group + '"]').addClass('d-none');
		$('[data-language-group="' + group + '"][data-language="' + language + '"]').removeClass('d-none');
	});

	// Reset the filter form to its defaults and search again
	$(document).on('click', '#reset-button', function (e) {
		e.preventDefault();
		var $form = $(this).closest('form');
		$form.find('input[type="text"], input[type="date"], select').val('');
		// select2 dropdowns only refresh their display on a change event
		$form.find('select').trigger('change');
		$form.trigger('submit');
	});

	// Confirm dialog for delete actions (the data is archived)
	var $archive_modal = $('#archive-modal');
	if ($archive_modal.length > 0) {
		$(document).on('click', '[data-archive]', function (e) {
			e.preventDefault();
			$('#archive-form').attr('action', $(this).data('archive'));
			$archive_modal.modal('show');
		});
	}
});
