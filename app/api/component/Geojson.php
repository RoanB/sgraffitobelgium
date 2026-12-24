<?php

declare(strict_types=1);

/**
 * GeoJSON export response component
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Component;

class Geojson extends \Catalogue_Export_Response {

	/**
	 * Content type
	 *
	 * @access protected
	 * @var string $content_type
	 */
	protected string $content_type = 'application/geo+json; charset=utf-8';

	/**
	 * Get the component name
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_openapi_component_name(): string {
		return 'GeojsonExport';
	}

	/**
	 * Get component description
	 *
	 * @access public
	 * @return string $description
	 */
	public function get_openapi_description(): string {
		return 'GeoJSON FeatureCollection for the public catalogue';
	}
}
