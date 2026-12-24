<?php

declare(strict_types=1);

/**
 * Catalogue export API endpoint
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Endpoint;

class Export extends \Skeleton\Application\Api\Endpoint {

	/**
	 * Export the public catalogue as JSON-LD
	 *
	 * @param string $dataset Optional dataset: all, sgraffito, building or actor
	 * @return \App\Api\Component\Jsonld JSON-LD export document
	 * @security \App\Api\Security\Apikey
	 * @throws \Skeleton\Application\Api\Exception\Bad\Request
	 */
	public function get_jsonld() {
		return $this->build_export('jsonld', 'all');
	}

	/**
	 * Export the public catalogue as GeoJSON
	 *
	 * @param string $dataset Optional dataset: all, sgraffito, building or actor
	 * @return \App\Api\Component\Geojson GeoJSON FeatureCollection
	 * @security \App\Api\Security\Apikey
	 * @throws \Skeleton\Application\Api\Exception\Bad\Request
	 */
	public function get_geojson() {
		return $this->build_export('geojson', 'all');
	}

	/**
	 * Build an export response
	 *
	 * @access private
	 * @param string $format Export format
	 * @param string $default_dataset Default dataset when none is supplied
	 * @return \Catalogue_Export_Response $response
	 * @throws \Skeleton\Application\Api\Exception\Bad\Request
	 */
	private function build_export(string $format, string $default_dataset): \Catalogue_Export_Response {
		$dataset = isset($_GET['dataset']) && is_string($_GET['dataset']) ? trim($_GET['dataset']) : $default_dataset;
		if ($dataset === '') {
			$dataset = $default_dataset;
		}

		if (in_array($dataset, [ 'all', 'sgraffito', 'building', 'actor' ], true) === false) {
			$exception = new \Skeleton\Application\Api\Exception\Bad\Request();
			$exception->set_errors([ 'dataset' => 'Unsupported dataset' ]);
			throw $exception;
		}

		try {
			$result = \Catalogue_Export::export($dataset, $format, true);
		} catch (\InvalidArgumentException $e) {
			$exception = new \Skeleton\Application\Api\Exception\Bad\Request();
			$exception->set_errors([ 'dataset' => $e->getMessage() ]);
			throw $exception;
		}

		if ($format === 'jsonld') {
			return new \App\Api\Component\Jsonld($result['content']);
		}

		return new \App\Api\Component\Geojson($result['content']);
	}
}
