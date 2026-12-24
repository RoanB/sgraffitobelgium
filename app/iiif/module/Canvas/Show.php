<?php

declare(strict_types=1);

/**
 * Canvas document for the IIIF Presentation API
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Canvas;

use App\Iiif\Module\Base;

class Show extends Base {

	/**
	 * Display the canvas
	 *
	 * @access public
	 */
	public function display(): void {
		$type = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '';
		$object_id = (int) ($_GET['id'] ?? 0);
		$picture_id = (int) ($_GET['picture'] ?? 0);

		$canvas = \Iiif_Presentation::canvas($type, $object_id, $picture_id);
		if ($canvas === null) {
			$this->not_found('Canvas not found');
		}

		$this->send_json(
			$canvas,
			200,
			'application/ld+json;profile="http://iiif.io/api/presentation/3/context.json"'
		);
	}
}
