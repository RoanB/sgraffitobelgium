<?php

declare(strict_types=1);

/**
 * Favicon for the IIIF application
 *
 * Serves the public site favicon below /iiif so browsers and viewers that
 * resolve the icon relative to the IIIF application path still find it.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module;

class Favicon extends Base {

	/**
	 * Display the favicon
	 *
	 * @access public
	 */
	public function display(): void {
		$path = dirname(__DIR__, 2) . '/front/media/image/favicon.ico';
		if (is_file($path) === false) {
			$this->not_found('Favicon not found');
		}

		header('Content-Type: image/x-icon');
		header('Cache-Control: public, max-age=86400');
		header('Content-Length: ' . filesize($path));
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
			exit;
		}
		readfile($path);
		exit;
	}
}
