<?php

declare(strict_types=1);

/**
 * JSON-LD export response component
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Component;

class Jsonld extends \Catalogue_Export_Response {

	/**
	 * Content type
	 *
	 * @access protected
	 * @var string $content_type
	 */
	protected string $content_type = 'application/ld+json; charset=utf-8';

	/**
	 * Get the component name
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_openapi_component_name(): string {
		return 'JsonldExport';
	}

	/**
	 * Get component description
	 *
	 * @access public
	 * @return string $description
	 */
	public function get_openapi_description(): string {
		return 'JSON-LD export document for the public catalogue';
	}
}
