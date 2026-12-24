/**
 * Public map.
 *
 * Loads the buildings from the JSON endpoint, draws one pin per building and
 * filters the pins in the browser by province, building type, style and free
 * text. The count in the filter panel follows the filtered result.
 */
(function () {
	'use strict';

	var map_element = document.getElementById('catalogue-map');
	if (!map_element || typeof L === 'undefined') {
		return;
	}

	var is_full = map_element.getAttribute('data-layout') === 'full';

	if (is_full) {
		document.body.classList.add('map-full-body');
	}

	var labels = {
		sgraffito: map_element.getAttribute('data-label-sgraffito') || 'sgraffito',
		sgraffiti: map_element.getAttribute('data-label-sgraffiti') || 'sgraffiti',
		more: map_element.getAttribute('data-label-more') || 'more',
		none: map_element.getAttribute('data-label-none') || 'No sgraffiti recorded',
		navigate: map_element.getAttribute('data-label-navigate') || 'Navigate'
	};

	var data_url = map_element.getAttribute('data-url');

	var search_input = document.getElementById('map-search');
	var province_select = document.getElementById('map-province');
	var type_select = document.getElementById('map-type');
	var style_select = document.getElementById('map-style');
	var count_element = document.getElementById('map-count');
	var fit_button = document.getElementById('map-fit');
	var zoom_in_button = document.getElementById('map-zoom-in');
	var zoom_out_button = document.getElementById('map-zoom-out');
	var fullscreen_button = document.getElementById('map-fullscreen');
	var fullscreen_label = fullscreen_button ? fullscreen_button.querySelector('[data-fullscreen-label]') : null;

	var detail_element = document.getElementById('map-detail');
	var detail_body_element = document.getElementById('map-detail-body');
	var detail_url = detail_element ? detail_element.getAttribute('data-url') : null;
	var detail_request = 0;

	var detail_labels = {
		building: detail_label('building', 'Building'),
		style: detail_label('style', 'Style'),
		theme: detail_label('theme', 'Theme'),
		condition: detail_label('condition', 'Condition'),
		placement: detail_label('placement', 'Placement'),
		method: detail_label('method', 'Application method'),
		description: detail_label('description', 'Description'),
		notes: detail_label('notes', 'Notes'),
		actors: detail_label('actors', 'Actors'),
		loading: detail_label('loading', 'Loading the details...'),
		error: detail_label('error', 'The details could not be loaded.'),
		empty: detail_label('empty', 'No sgraffiti linked to this building.'),
		sgraffito: detail_label('sgraffito', 'sgraffito'),
		previous: detail_label('previous', 'Previous'),
		next: detail_label('next', 'Next'),
		show: detail_label('show', 'Show sgraffito'),
		navigate: detail_label('navigate', 'Navigate')
	};

	var detail_payload = null;
	var detail_index = 0;

	var map = L.map(map_element, {
		scrollWheelZoom: is_full,
		zoomControl: !is_full
	}).setView([50.85, 4.35], 8);

	var map_attribution = '&copy; <a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> &copy; <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
	var map_style = window.SGRAFFITO_MAP_STYLE || 'https://tiles.openfreemap.org/styles/positron';
	var map_style_dark = window.SGRAFFITO_MAP_STYLE_DARK || map_style;
	var vector_layer = null;

	if (typeof L.maplibreGL === 'function' && typeof maplibregl !== 'undefined' && (!maplibregl.supported || maplibregl.supported())) {
		var initial_dark = document.documentElement.getAttribute('data-theme') === 'dark';
		vector_layer = L.maplibreGL({
			style: initial_dark ? map_style_dark : map_style,
			attributionControl: { customAttribution: map_attribution }
		}).addTo(map);

		document.addEventListener('themechange', function (event) {
			if (!vector_layer || typeof vector_layer.getMaplibreMap !== 'function') {
				return;
			}
			var gl_map = vector_layer.getMaplibreMap();
			if (!gl_map) {
				return;
			}
			var dark = event.detail && event.detail.theme === 'dark';
			gl_map.setStyle(dark ? map_style_dark : map_style);
		});
	} else {
		L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: map_attribution
		}).addTo(map);
	}

	L.control.scale({ imperial: false }).addTo(map);

	var markers = [];
	var visible_markers = [];
	var cluster_layer = L.layerGroup().addTo(map);
	var cluster_zoom_threshold = 16;
	var cluster_distance = 56;

	/**
	 * Build the icon for a group of overlapping buildings.
	 */
	function cluster_icon(count) {
		return L.divIcon({
			className: 'map-cluster-holder',
			html: '<span class="map-cluster"><span class="map-cluster-count">' + count + '</span></span>',
			iconSize: [42, 42],
			iconAnchor: [21, 21]
		});
	}

	/**
	 * Draw the filtered markers, grouping nearby ones into zoomable clusters
	 * below the cluster threshold.
	 */
	function render_markers() {
		markers.forEach(function (marker) {
			if (map.hasLayer(marker)) {
				map.removeLayer(marker);
			}
		});
		cluster_layer.clearLayers();

		var zoom = map.getZoom();

		if (zoom >= cluster_zoom_threshold || visible_markers.length < 2) {
			visible_markers.forEach(function (marker) {
				marker.addTo(map);
			});
			return;
		}

		var remaining = visible_markers.slice();
		var clusters = [];

		while (remaining.length > 0) {
			var seed = remaining.shift();
			var seed_point = map.project(seed.getLatLng(), zoom);
			var group = [ seed ];
			var rest = [];

			remaining.forEach(function (marker) {
				var point = map.project(marker.getLatLng(), zoom);
				var dx = point.x - seed_point.x;
				var dy = point.y - seed_point.y;
				if (Math.sqrt(dx * dx + dy * dy) <= cluster_distance) {
					group.push(marker);
				} else {
					rest.push(marker);
				}
			});

			remaining = rest;
			clusters.push(group);
		}

		clusters.forEach(function (group) {
			if (group.length === 1) {
				group[0].addTo(map);
				return;
			}

			var latitude = 0;
			var longitude = 0;
			group.forEach(function (marker) {
				var position = marker.getLatLng();
				latitude += position.lat;
				longitude += position.lng;
			});
			latitude /= group.length;
			longitude /= group.length;

			var cluster = L.marker([ latitude, longitude ], {
				icon: cluster_icon(group.length),
				keyboard: true
			});

			cluster.on('click', function () {
				var bounds = L.latLngBounds(group.map(function (marker) {
					return marker.getLatLng();
				}));

				if (bounds.isValid()) {
					map.fitBounds(bounds.pad(0.35), { maxZoom: Math.min(cluster_zoom_threshold, zoom + 4) });
				} else {
					map.setView([ latitude, longitude ], Math.min(cluster_zoom_threshold, zoom + 4));
				}
			});

			cluster.addTo(cluster_layer);
		});
	}

	map.on('zoomend', render_markers);

	/**
	 * Mirror the site header height into a CSS variable.
	 *
	 * The fullscreen map fills the viewport below the header, and the header
	 * changes height between mobile and desktop and when the mobile
	 * navigation opens.
	 */
	function update_header_height() {
		var header = document.querySelector('.site-header');

		if (!header) {
			return;
		}

		document.documentElement.style.setProperty('--map-header-height', header.offsetHeight + 'px');
		map.invalidateSize();
	}

	// Leaflet measures its container once at start-up. Fonts and the
	// responsive layout can still change the size afterwards, which leaves
	// the tiles in a corner of the map, so re-measure on resize.
	window.addEventListener('resize', function () {
		if (is_full) {
			update_header_height();
			return;
		}

		map.invalidateSize();
	});

	if (is_full) {
		update_header_height();

		var header_element = document.querySelector('.site-header');
		if (header_element && window.ResizeObserver) {
			new ResizeObserver(update_header_height).observe(header_element);
		}
	}

	// Re-measure whenever the map container itself changes size, for example
	// when the Fullscreen API grows it. Leaflet otherwise keeps the old size.
	if (window.ResizeObserver) {
		new ResizeObserver(function () {
			map.invalidateSize();
		}).observe(map_element);
	}

	/**
	 * Escape a value before putting it in HTML.
	 */
	function escape_html(value) {
		return String(value).replace(/[&<>"']/g, function (character) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character];
		});
	}

	/**
	 * Sanitize an icon name before putting it in a class attribute.
	 */
	function icon_name(value) {
		var name = String(value || '').toLowerCase().replace(/[^a-z0-9-]/g, '');
		return name === '' ? 'building' : name;
	}

	/**
	 * Build the pin icon: the building type icon with its sgraffito count.
	 */
	function pin_icon(building) {
		var count = building.sgraffiti.length;
		var empty_class = count === 0 ? ' map-pin-empty' : '';
		var icon = icon_name(building.type_icon);

		return L.divIcon({
			className: 'map-pin-holder',
			html: '<span class="map-pin-wrap">'
				+ '<span class="map-pin' + empty_class + '">'
				+ '<span class="map-pin-icon"><i class="ti ti-' + icon + '" aria-hidden="true"></i></span>'
				+ '</span>'
				+ '<span class="map-pin-count">' + count + '</span>'
				+ '</span>',
			iconSize: [44, 50],
			iconAnchor: [22, 48],
			popupAnchor: [0, -42]
		});
	}

	/**
	 * Build a native details dropdown with external navigation options.
	 */
	function navigation_html(links, label) {
		if (!links) {
			return '';
		}

		var names = Object.keys(links);
		if (names.length === 0) {
			return '';
		}

		var html = '<details class="nav-options map-nav-options">';
		html += '<summary class="nav-options-toggle"><i class="ti ti-navigation" aria-hidden="true"></i> <span>' + escape_html(label || 'Navigate') + '</span></summary>';
		html += '<ul class="nav-options-list">';
		names.forEach(function (name) {
			html += '<li><a href="' + escape_html(links[name]) + '" target="_blank" rel="noopener">' + escape_html(name) + '</a></li>';
		});
		html += '</ul></details>';

		return html;
	}

	/**
	 * Build the popup content for a building.
	 */
	function popup_html(building) {
		var building_url = building.url || ('/building/detail?id=' + building.id);
		var html = '<div class="map-popup">';

		if (building.picture) {
			html += '<a class="map-popup-media" href="' + escape_html(building_url) + '">';
			html += '<img src="' + escape_html(building.picture) + '" alt="">';
			html += '</a>';
		}

		html += '<div class="map-popup-body">';

		if (building.type) {
			html += '<p class="map-popup-kicker"><i class="ti ti-' + icon_name(building.type_icon) + '" aria-hidden="true"></i> ' + escape_html(building.type) + '</p>';
		}

		html += '<h3 class="map-popup-title"><a href="' + escape_html(building_url) + '">' + escape_html(building.name) + '</a></h3>';

		if (building.address) {
			html += '<p class="map-popup-address">' + escape_html(building.address) + '</p>';
			html += navigation_html(building.navigation, labels.navigate);
		}

		var count = building.sgraffiti.length;
		if (count === 0) {
			html += '<p class="map-popup-none">' + escape_html(labels.none) + '</p>';
		} else {
			html += '<p class="map-popup-count">' + count + ' ' + escape_html(count === 1 ? labels.sgraffito : labels.sgraffiti) + '</p>';
			html += '<ul class="map-popup-list">';

			building.sgraffiti.slice(0, 4).forEach(function (sgraffito) {
				var sgraffito_url = sgraffito.url || ('/sgraffito/detail?id=' + sgraffito.id);
				html += '<li><a href="' + escape_html(sgraffito_url) + '">' + escape_html(sgraffito.name) + '</a></li>';
			});

			if (count > 4) {
				html += '<li class="map-popup-more">+' + (count - 4) + ' ' + escape_html(labels.more) + '</li>';
			}

			html += '</ul>';
		}

		html += '</div></div>';

		return html;
	}

	/**
	 * Read a translated label from the detail panel, with an English fallback.
	 */
	function detail_label(name, fallback) {
		if (!detail_element) {
			return fallback;
		}

		return detail_element.getAttribute('data-label-' + name) || fallback;
	}

	/**
	 * Close the detail panel.
	 */
	function close_detail() {
		if (!detail_element) {
			return;
		}

		detail_element.classList.remove('is-open');
		detail_element.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('map-detail-open');
	}

	/**
	 * Render the building header that stays at the top of the detail panel.
	 */
	function detail_building_html(payload) {
		var type_icon = icon_name(payload.building.type_icon);
		var building_url = payload.building.url || ('/building/detail?id=' + payload.building.id);

		var html = '<div class="map-detail-building">';
		if (payload.building.type) {
			html += '<p class="map-detail-kicker"><i class="ti ti-' + type_icon + '" aria-hidden="true"></i> ' + escape_html(payload.building.type) + '</p>';
		} else {
			html += '<p class="map-detail-kicker">' + escape_html(detail_labels.building) + '</p>';
		}
		html += '<h2 class="map-detail-title"><a href="' + escape_html(building_url) + '" target="_blank" rel="noopener">' + escape_html(payload.building.name) + '</a></h2>';

		if (payload.building.address) {
			html += '<p class="map-detail-address">' + escape_html(payload.building.address) + '</p>';
			html += navigation_html(payload.building.navigation, detail_labels.navigate);
		}

		html += '</div>';

		return html;
	}

	/**
	 * Render the previous/next controls when a building holds more than one
	 * sgraffito. The counter and dots make it obvious there are several.
	 */
	function detail_nav_html(payload) {
		var total = payload.sgraffiti.length;
		if (total < 2) {
			return '';
		}

		var html = '<div class="map-detail-nav" role="group" aria-label="' + escape_html(detail_labels.sgraffito) + '">';
		html += '<button type="button" class="map-detail-nav-btn" data-detail-step="-1"' + (detail_index <= 0 ? ' disabled' : '') + ' aria-label="' + escape_html(detail_labels.previous) + '">';
		html += '<i class="ti ti-chevron-left" aria-hidden="true"></i><span>' + escape_html(detail_labels.previous) + '</span>';
		html += '</button>';

		html += '<div class="map-detail-nav-center">';
		html += '<span class="map-detail-position" aria-live="polite">' + escape_html(detail_labels.sgraffito) + ' <strong>' + (detail_index + 1) + '</strong> / ' + total + '</span>';
		html += '<span class="map-detail-dots">';
		for (var index = 0; index < total; index++) {
			var label = detail_labels.show + ' ' + (index + 1);
			html += '<button type="button" class="map-detail-dot' + (index === detail_index ? ' is-active' : '') + '" data-detail-index="' + index + '" aria-label="' + escape_html(label) + '"' + (index === detail_index ? ' aria-current="true"' : '') + '></button>';
		}
		html += '</span>';
		html += '</div>';

		html += '<button type="button" class="map-detail-nav-btn" data-detail-step="1"' + (detail_index >= total - 1 ? ' disabled' : '') + ' aria-label="' + escape_html(detail_labels.next) + '">';
		html += '<span>' + escape_html(detail_labels.next) + '</span><i class="ti ti-chevron-right" aria-hidden="true"></i>';
		html += '</button>';
		html += '</div>';

		return html;
	}

	/**
	 * Render the active sgraffito in the detail panel.
	 */
	function render_detail_item() {
		if (!detail_body_element || !detail_payload) {
			return;
		}

		var payload = detail_payload;
		var html = detail_building_html(payload);

		if (payload.sgraffiti.length === 0) {
			html += '<p class="map-detail-status">' + escape_html(detail_labels.empty) + '</p>';
			detail_body_element.innerHTML = html;
			detail_body_element.scrollTop = 0;
			return;
		}

		html += detail_nav_html(payload);

		var sgraffito = payload.sgraffiti[detail_index];
		var sgraffito_url = sgraffito.url || ('/sgraffito/detail?id=' + sgraffito.id);

		html += '<article class="map-detail-item" data-detail-item>';
		html += '<h3 class="map-detail-item-title"><a href="' + escape_html(sgraffito_url) + '" target="_blank" rel="noopener">' + escape_html(sgraffito.name) + '</a></h3>';

		var meta = [ sgraffito.style, sgraffito.condition ].filter(function (value) {
			return value !== '';
		});
		if (meta.length > 0) {
			html += '<p class="map-detail-meta">' + meta.map(escape_html).join(' · ') + '</p>';
		}

		if (sgraffito.picture) {
			html += '<a class="map-detail-media" href="' + escape_html(sgraffito_url) + '" target="_blank" rel="noopener">';
			html += '<img src="' + escape_html(sgraffito.picture) + '" alt="" loading="lazy">';
			html += '</a>';
		}

		var facts = [
			[ detail_labels.style, sgraffito.style ],
			[ detail_labels.theme, sgraffito.theme ],
			[ detail_labels.condition, sgraffito.condition ],
			[ detail_labels.placement, sgraffito.placement ],
			[ detail_labels.method, sgraffito.application_method ]
		].filter(function (fact) {
			return fact[1] !== '';
		});

		if (facts.length > 0) {
			html += '<dl class="map-detail-facts">';
			facts.forEach(function (fact) {
				html += '<div class="map-detail-fact"><dt>' + escape_html(fact[0]) + '</dt><dd>' + escape_html(fact[1]) + '</dd></div>';
			});
			html += '</dl>';
		}

		if (sgraffito.description) {
			html += '<section class="map-detail-section"><h4>' + escape_html(detail_labels.description) + '</h4>';
			html += '<div class="map-detail-prose">' + sgraffito.description + '</div></section>';
		}

		if (sgraffito.notes) {
			html += '<section class="map-detail-section"><h4>' + escape_html(detail_labels.notes) + '</h4>';
			html += '<div class="map-detail-prose">' + sgraffito.notes + '</div></section>';
		}

		if (sgraffito.actors.length > 0) {
			html += '<section class="map-detail-section"><h4>' + escape_html(detail_labels.actors) + '</h4>';
			html += '<ul class="map-detail-actors">';
			sgraffito.actors.forEach(function (actor) {
				var actor_url = actor.url || ('/actor/detail?id=' + actor.id);
				html += '<li><a href="' + escape_html(actor_url) + '" target="_blank" rel="noopener">' + escape_html(actor.name) + '</a>';
				if (actor.role) {
					html += ' <span>' + escape_html(actor.role) + '</span>';
				}
				html += '</li>';
			});
			html += '</ul></section>';
		}

		html += '</article>';

		detail_body_element.innerHTML = html;
		detail_body_element.scrollTop = 0;
	}

	/**
	 * Go to a sgraffito in the open building panel.
	 */
	function detail_goto(index) {
		if (!detail_payload || detail_payload.sgraffiti.length === 0) {
			return;
		}

		var total = detail_payload.sgraffiti.length;
		detail_index = Math.max(0, Math.min(total - 1, index));
		render_detail_item();
	}

	/**
	 * Store the fetched building and open its first sgraffito.
	 */
	function render_detail(payload) {
		detail_payload = payload;
		detail_index = 0;
		render_detail_item();
	}

	/**
	 * Fetch one building and show it in the detail panel.
	 */
	function open_detail(building_id) {
		if (!detail_element || !detail_body_element || !detail_url) {
			return;
		}

		detail_payload = null;
		detail_index = 0;
		detail_element.classList.add('is-open');
		detail_element.setAttribute('aria-hidden', 'false');
		document.body.classList.add('map-detail-open');

		detail_body_element.innerHTML = '<p class="map-detail-status">' + escape_html(detail_labels.loading) + '</p>';

		var request = detail_request + 1;
		detail_request = request;

		fetch(detail_url + '?id=' + encodeURIComponent(building_id), { headers: { 'Accept': 'application/json' } })
			.then(function (response) {
				if (!response.ok) {
					throw new Error('Detail data could not be loaded');
				}
				return response.json();
			})
			.then(function (payload) {
				if (request !== detail_request) {
					return;
				}
				render_detail(payload);
			})
			.catch(function () {
				if (request !== detail_request) {
					return;
				}
				detail_body_element.innerHTML = '<p class="map-detail-status">' + escape_html(detail_labels.error) + '</p>';
			});
	}

	/**
	 * Fit the map around the given pins, or around every pin.
	 */
	function fit_markers(list) {
		var markers_to_fit = list || markers;

		if (markers_to_fit.length === 0) {
			return;
		}

		var group = L.featureGroup(markers_to_fit);
		map.fitBounds(group.getBounds().pad(0.18), { maxZoom: 13 });
	}

	/**
	 * Apply the current filters to the pins and the count.
	 *
	 * @param bool fit Re-fit the map around the remaining pins (fullscreen only)
	 */
	function apply_filters(fit) {
		var search = search_input ? search_input.value.trim().toLowerCase() : '';
		var province = province_select ? province_select.value : '';
		var type = type_select ? type_select.value : '';
		var style = style_select ? style_select.value : '';

		var visible = [];

		markers.forEach(function (marker) {
			var building = marker.building;
			var matches = true;

			if (province !== '' && String(building.province_id) !== province) {
				matches = false;
			}

			if (type !== '' && String(building.type_id) !== type) {
				matches = false;
			}

			if (style !== '' && !building.sgraffiti.some(function (sgraffito) {
				return String(sgraffito.style_id) === style;
			})) {
				matches = false;
			}

			if (search !== '' && building.search.indexOf(search) === -1) {
				matches = false;
			}

			if (matches) {
				visible.push(marker);
			}
		});

		visible_markers = visible;

		if (is_full && fit === true && visible.length > 0) {
			fit_markers(visible);
		}

		render_markers();

		if (count_element) {
			count_element.textContent = visible.length;
		}
	}

	/**
	 * Clear every filter and show the result.
	 */
	function reset_filters() {
		if (search_input) { search_input.value = ''; }
		if (province_select) { province_select.value = ''; }
		if (type_select) { type_select.value = ''; }
		if (style_select) { style_select.value = ''; }

		// select2 draws its own box, so put it back on the native value too.
		if (window.jQuery) {
			jQuery('select[data-select2-enhance]').val('').trigger('change.select2');
		}

		apply_filters(true);
	}

	/**
	 * The element currently shown fullscreen, with the browser prefix.
	 */
	function fullscreen_element() {
		return document.fullscreenElement || document.webkitFullscreenElement || null;
	}

	/**
	 * Enter or leave the Fullscreen API for the map wrapper.
	 */
	function toggle_fullscreen() {
		if (fullscreen_element() !== null) {
			if (document.exitFullscreen) {
				document.exitFullscreen();
			} else if (document.webkitExitFullscreen) {
				document.webkitExitFullscreen();
			}
			return;
		}

		var target = document.querySelector('.map-full') || document.documentElement;

		if (target.requestFullscreen) {
			target.requestFullscreen().catch(function () {
				// The browser can refuse fullscreen; the page simply stays as it is.
			});
		} else if (target.webkitRequestFullscreen) {
			target.webkitRequestFullscreen();
		}
	}

	/**
	 * Keep the fullscreen button and the map size in sync with the API state.
	 */
	function update_fullscreen_button() {
		if (!fullscreen_button) {
			return;
		}

		var active = fullscreen_element() !== null;

		fullscreen_button.setAttribute('aria-pressed', active ? 'true' : 'false');
		fullscreen_button.classList.toggle('is-fullscreen', active);

		if (fullscreen_label) {
			fullscreen_label.textContent = active
				? fullscreen_button.getAttribute('data-label-exit')
				: fullscreen_button.getAttribute('data-label-enter');
		}

		// The viewport changes size when the browser chrome disappears.
		map.invalidateSize();
		setTimeout(function () {
			map.invalidateSize();
		}, 150);
	}

	document.addEventListener('fullscreenchange', update_fullscreen_button);
	document.addEventListener('webkitfullscreenchange', update_fullscreen_button);

	if (fullscreen_button) {
		if (!document.fullscreenEnabled && !document.webkitFullscreenEnabled) {
			fullscreen_button.classList.add('d-none');
		} else {
			fullscreen_button.addEventListener('click', toggle_fullscreen);
		}
	}

	// Leaflet caches the container size: re-measure when a panel opens or
	// closes so the tiles keep covering the map.
	document.querySelectorAll('.offcanvas-lg').forEach(function (panel) {
		panel.addEventListener('shown.bs.offcanvas', function () {
			map.invalidateSize();
		});

		panel.addEventListener('hidden.bs.offcanvas', function () {
			map.invalidateSize();
		});
	});

	document.querySelectorAll('[data-map-detail-close]').forEach(function (element) {
		element.addEventListener('click', close_detail);
	});

	if (detail_body_element) {
		detail_body_element.addEventListener('click', function (event) {
			var step_button = event.target.closest('[data-detail-step]');
			if (step_button && step_button.disabled === false) {
				detail_goto(detail_index + parseInt(step_button.getAttribute('data-detail-step'), 10));
				return;
			}

			var dot_button = event.target.closest('[data-detail-index]');
			if (dot_button) {
				detail_goto(parseInt(dot_button.getAttribute('data-detail-index'), 10));
			}
		});
	}

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			close_detail();
			return;
		}

		if (!detail_element || detail_element.classList.contains('is-open') === false || !detail_payload) {
			return;
		}

		var tag_name = event.target && event.target.tagName ? event.target.tagName.toLowerCase() : '';
		if (tag_name === 'input' || tag_name === 'select' || tag_name === 'textarea') {
			return;
		}

		if (event.key === 'ArrowLeft') {
			event.preventDefault();
			detail_goto(detail_index - 1);
		} else if (event.key === 'ArrowRight') {
			event.preventDefault();
			detail_goto(detail_index + 1);
		}
	});

	/**
	 * Draw the buildings once the endpoint answers.
	 */
	function setup(buildings) {
		buildings.forEach(function (building) {
			var marker = L.marker([building.lat, building.lng], {
				icon: pin_icon(building),
				title: building.name
			});

			marker.building = building;
			marker.building.search = [
				building.name,
				building.address,
				building.province,
				building.type,
				building.sgraffiti.map(function (sgraffito) { return sgraffito.name; }).join(' ')
			].join(' ').toLowerCase();

			if (detail_element) {
				// The rich panel replaces the popup where it is available.
				marker.on('click', function () {
					open_detail(building.id);
				});
			} else {
				marker.bindPopup(popup_html(building), { maxWidth: 300 });
			}

			markers.push(marker);
		});

		if (markers.length > 0) {
			fit_markers();

			// Re-measure and re-fit once the layout has settled: on small
			// screens the map container can still grow after start-up.
			setTimeout(function () {
				map.invalidateSize();
				fit_markers();
			}, 300);
		}

		[ search_input, province_select, type_select, style_select ].forEach(function (element) {
			if (!element) {
				return;
			}

			// Typing narrows the pins without moving the map; a real change
			// (a select, or leaving the search field) may re-fit the view.
			element.addEventListener('input', function () {
				apply_filters(false);
			});

			element.addEventListener('change', function () {
				apply_filters(true);
			});
		});

		document.querySelectorAll('#map-reset, [data-map-reset]').forEach(function (button) {
			button.addEventListener('click', reset_filters);
		});

		if (fit_button) {
			fit_button.addEventListener('click', function () {
				fit_markers(visible_markers);
			});
		}

		if (zoom_in_button) {
			zoom_in_button.addEventListener('click', function () {
				map.zoomIn();
			});
		}

		if (zoom_out_button) {
			zoom_out_button.addEventListener('click', function () {
				map.zoomOut();
			});
		}

		apply_filters(false);
	}

	fetch(data_url, { headers: { 'Accept': 'application/json' } })
		.then(function (response) {
			if (!response.ok) {
				throw new Error('Map data could not be loaded');
			}
			return response.json();
		})
		.then(function (payload) {
			setup(payload.buildings || []);
		})
		.catch(function () {
			if (count_element) {
				count_element.textContent = '0';
			}
		});
})();
