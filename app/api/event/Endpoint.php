<?php

declare(strict_types=1);

/**
 * OpenAPI endpoint events
 *
 * Adds CORS headers and answers preflight requests. The OpenAPI application
 * itself serves the Swagger UI and specification at the API base URI.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Event;

class Endpoint extends \Skeleton\Application\Api\Event\Endpoint {

	/**
	 * Bootstrap an endpoint request
	 *
	 * @access public
	 * @param \Skeleton\Application\Api\Endpoint $endpoint
	 */
	public function bootstrap(\Skeleton\Application\Api\Endpoint $endpoint): void {
		header('Access-Control-Allow-Origin: *');
		header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
		header('Access-Control-Allow-Headers: Accept, Content-Type, Origin, X-Api-Key, X-Requested-With');
		header('Access-Control-Expose-Headers: Content-Type, Content-Length');

		if (isset($_SESSION['language'])) {
			\Language::set($_SESSION['language']);
		}

		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
			http_response_code(204);
			exit;
		}
	}
}
