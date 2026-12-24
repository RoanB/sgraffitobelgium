<?php

declare(strict_types=1);

/**
 * IIIF Image API base URI redirect
 *
 * Dereferencing the image service base URI redirects to its info.json
 * document, as required by the Image API baseUriRedirect feature.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Picture;

use App\Iiif\Module\Base;

class Redirect extends Base {

	/**
	 * Redirect to info.json
	 *
	 * @access public
	 */
	public function display(): void {
		$id = (int) ($_GET['id'] ?? 0);
		if ($id <= 0 || \Public_View::is_public_picture($id) === false) {
			$this->not_found('Picture not found');
		}

		$target = \Iiif_Service::picture_url($id) . '/info.json';
		header('Location: ' . $target, true, 303);
		exit;
	}
}
