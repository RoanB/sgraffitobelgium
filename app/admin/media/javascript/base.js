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

$(function () {
	var csrf_token = $('meta[name="csrf-token"]').attr('content') || '';

	// Send the CSRF token as a header with every jQuery AJAX request
	$.ajaxSetup({
		headers: {'X-Csrf-Token': csrf_token}
	});

	// Add the CSRF token to every form on submit
	$(document).on('submit', 'form', function () {
		if (csrf_token === '') {
			return;
		}

		var $form = $(this);
		if ($form.find('input[name="csrf_token"]').length === 0) {
			$('<input>').attr({type: 'hidden', name: 'csrf_token', value: csrf_token}).appendTo($form);
		}
	});

	// Confirm dialog for archive actions
	var $archive_modal = $('#archive-modal');
	if ($archive_modal.length > 0) {
		$(document).on('click', '[data-archive]', function (e) {
			e.preventDefault();
			$('#archive-form').attr('action', $(this).data('archive'));
			$archive_modal.modal('show');
		});
	}
});


