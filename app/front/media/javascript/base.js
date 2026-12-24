/**
 * Small behaviours shared by every public page.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var has_select2 = window.jQuery && jQuery.fn.select2;

		(function init_theme() {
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

			apply_theme(read_preference(), false);
		})();

		// Remember the scroll position before a GET filter submission and
		// restore it on the same path afterwards. Search keeps its state in
		// the URL, so only the scroll position has to survive the reload.
		function scroll_key(pathname) {
			return 'front-form-scroll:' + pathname;
		}

		function form_pathname(form) {
			var action = form && form.getAttribute('action') ? form.getAttribute('action') : '';
			if (action === '') {
				return window.location.pathname;
			}

			try {
				return new URL(action, window.location.href).pathname;
			} catch (error) {
				return window.location.pathname;
			}
		}

		function remember_form_scroll(form) {
			if (!form) {
				return;
			}

			try {
				sessionStorage.setItem(scroll_key(form_pathname(form)), String(window.scrollY));
			} catch (error) {
				// Storage can be disabled; the page simply keeps the old
				// browser behaviour rather than breaking the filter.
			}
		}

		(function restore_form_scroll() {
			var key = scroll_key(window.location.pathname);
			var saved = null;
			try {
				saved = sessionStorage.getItem(key);
				if (saved !== null) {
					sessionStorage.removeItem(key);
				}
			} catch (error) {
				return;
			}

			if (saved === null) {
				return;
			}

			var target = parseInt(saved, 10);
			if (isNaN(target) || target <= 0) {
				return;
			}

			function jump() {
				var root = document.documentElement;
				var previous_behavior = root.style.scrollBehavior;
				root.style.scrollBehavior = 'auto';
				window.scrollTo(0, target);
				root.style.scrollBehavior = previous_behavior;
			}

			jump();
			window.requestAnimationFrame(jump);
			window.setTimeout(jump, 100);

			// The browser can still settle its own restoration and web fonts
			// can change the document height after parse.
			if (document.readyState !== 'complete') {
				window.addEventListener('load', function () {
					jump();
					window.setTimeout(jump, 100);
				}, { once: true });
			} else {
				window.setTimeout(jump, 250);
			}
		})();

		document.querySelectorAll('form[action="/search"]:not([data-ajax-catalogue])').forEach(function (form) {
			form.addEventListener('submit', function () {
				remember_form_scroll(form);
			});
		});

		// Enhance every select marked with data-select2-enhance. The native element
		// stays in the DOM and keeps its value, select2 only changes how it
		// looks and how it is opened.
		if (has_select2) {
			jQuery('select[data-select2-enhance]').each(function () {
				jQuery(this).select2({
					theme: 'bootstrap-5',
					width: '100%'
				});
			});

			// select2 only emits jQuery events. Mirror the choice as a normal
			// change event so the rest of the page keeps working with
			// addEventListener.
			jQuery('select[data-select2-enhance]').on('select2:select select2:clear', function () {
				var element = this;

				if (element.select2_mirroring) {
					return;
				}

				element.select2_mirroring = true;
				element.dispatchEvent(new Event('change'));
				element.select2_mirroring = false;
			});
		}

		// Filter dropdowns apply immediately, the submit button remains a
		// fallback for browsers without JavaScript.
		document.querySelectorAll('[data-auto-submit]').forEach(function (element) {
			element.addEventListener('change', function () {
				if (!element.form) {
					return;
				}

				// The catalogue intercepts its own filter changes and loads the
				// results with AJAX; other forms still submit normally.
				if (element.form.hasAttribute('data-ajax-catalogue')) {
					return;
				}

				remember_form_scroll(element.form);
				element.form.submit();
			});
		});

		// Gallery lightbox: one modal, the clicked thumbnail decides the
		// image, and the arrow keys move through the gallery.
		var gallery_modal = document.getElementById('gallery-modal');
		var modal_image = document.getElementById('gallery-modal-image');
		if (!gallery_modal || !modal_image) {
			return;
		}

		var gallery_buttons = Array.from(document.querySelectorAll('[data-gallery-picture]'));
		var gallery_index = 0;

		function gallery_show(index) {
			if (gallery_buttons.length === 0) {
				return;
			}
			gallery_index = (index + gallery_buttons.length) % gallery_buttons.length;
			modal_image.src = gallery_buttons[gallery_index].getAttribute('data-gallery-picture');
		}

		gallery_buttons.forEach(function (button, index) {
			button.addEventListener('click', function () {
				gallery_show(index);
			});
		});

		document.addEventListener('keydown', function (event) {
			if (!gallery_modal.classList.contains('show')) {
				return;
			}
			if (event.key === 'ArrowLeft') {
				event.preventDefault();
				gallery_show(gallery_index - 1);
			} else if (event.key === 'ArrowRight') {
				event.preventDefault();
				gallery_show(gallery_index + 1);
			}
		});
	});
})();
