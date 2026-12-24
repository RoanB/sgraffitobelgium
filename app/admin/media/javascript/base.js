// Theme preference: automatic by default, with manual light or dark override.
(function () {
	var storage_key = 'sgraffito-theme';
	var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

	function read_preference() {
		try {
			var saved = localStorage.getItem(storage_key);
			if (saved === 'light' || saved === 'dark' || saved === 'auto') {
				return saved;
			}
		} catch (error) {
			// Storage can be disabled; automatic remains the default.
		}
		return 'auto';
	}

	function resolve(preference) {
		if (preference === 'dark' || preference === 'light') {
			return preference;
		}
		return media && media.matches ? 'dark' : 'light';
	}

	function apply_theme(preference, dispatch) {
		var theme = resolve(preference);
		var root = document.documentElement;
		root.setAttribute('data-theme', theme);
		root.setAttribute('data-theme-preference', preference);
		root.setAttribute('data-bs-theme', theme);

		document.querySelectorAll('[data-theme-option]').forEach(function (button) {
			var active = button.getAttribute('data-theme-option') === preference;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});

		if (dispatch) {
			document.dispatchEvent(new CustomEvent('themechange', {
				detail: { theme: theme, preference: preference }
			}));
		}
	}

	function set_preference(preference) {
		try {
			localStorage.setItem(storage_key, preference);
		} catch (error) {
			// The theme still changes for this page view.
		}
		apply_theme(preference, true);
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-theme-option]');
		if (!button) {
			return;
		}
		set_preference(button.getAttribute('data-theme-option'));
	});

	if (media) {
		var on_media_change = function () {
			if (read_preference() === 'auto') {
				apply_theme('auto', true);
			}
		};
		if (media.addEventListener) {
			media.addEventListener('change', on_media_change);
		} else if (media.addListener) {
			media.addListener(on_media_change);
		}
	}

	window.addEventListener('storage', function (event) {
		if (event.key === storage_key) {
			apply_theme(read_preference(), true);
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			apply_theme(read_preference(), false);
		});
	} else {
		apply_theme(read_preference(), false);
	}
})();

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

	$.post(window.base_uri + "/?action=set_advanced", {advanced: advanced}, function () {},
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

// Markup for an uploaded picture preview. The preview is clickable and opens
// the shared picture lightbox, exactly like the server-rendered thumbnails.
function picture_preview_html(picture_id, size) {
	var base_uri = window.base_uri || '';
	return '<button type="button" class="picture-lightbox" data-picture-src="' + base_uri + '/picture/show?id=' + picture_id + '&size=800x800">' +
		'<img src="' + base_uri + '/picture/show?id=' + picture_id + '&size=' + size + '" class="img-thumbnail" style="max-height: 200px;" alt="" />' +
	'</button>';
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

	// Picture lightbox: one shared modal, every element with a data-picture-src
	// attribute opens its picture in a larger size. The arrow keys move to the
	// previous or next picture on the page.
	var $picture_lightbox = $('#picture-lightbox');
	if ($picture_lightbox.length > 0) {
		var current_picture = null;

		$(document).on('click', '[data-picture-src]', function (e) {
			e.preventDefault();
			current_picture = this;
			$('#picture-lightbox-image').attr('src', $(this).attr('data-picture-src'));
			$picture_lightbox.modal('show');
		});

		$(document).on('keydown', function (e) {
			if (!$picture_lightbox.hasClass('show')) {
				return;
			}
			if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') {
				return;
			}
			var pictures = $('[data-picture-src]').toArray();
			var index = pictures.indexOf(current_picture);
			if (index === -1) {
				return;
			}
			var next = e.key === 'ArrowLeft' ? index - 1 : index + 1;
			next = (next + pictures.length) % pictures.length;
			current_picture = pictures[next];
			$('#picture-lightbox-image').attr('src', $(current_picture).attr('data-picture-src'));
		});

		// Clear the image when the modal closes, so it does not flash the
		// previous picture on the next open
		$picture_lightbox.on('hidden.bs.modal', function () {
			$('#picture-lightbox-image').removeAttr('src');
		});
	}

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
