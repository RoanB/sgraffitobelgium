<?php

declare(strict_types=1);

/**
 * IIIF module events
 *
 * Adds CORS headers so IIIF viewers and harvesting clients on other origins
 * can read manifests and images, and answers preflight requests.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Event;

class Module extends \Skeleton\Application\Web\Event\Module {

	/**
	 * Bootstrap the module
	 *
	 * @access public
	 * @param \Skeleton\Application\Web\Module $module
	 */
	public function bootstrap(\Skeleton\Application\Web\Module $module): void {
		header('Access-Control-Allow-Origin: *');
		header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
		header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept');
		header('Access-Control-Expose-Headers: Content-Type, Content-Length');
		header('Link: <' . \Public_View::site_url('/favicon.ico') . '>; rel="icon"; type="image/x-icon"');

		if (isset($_SESSION['language'])) {
			\Language::set($_SESSION['language']);
		}

		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
			http_response_code(204);
			exit;
		}
	}
}
