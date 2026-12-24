<?php

declare(strict_types=1);

/**
 * Annotation document for the IIIF Presentation API
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Canvas;

use App\Iiif\Module\Base;

class Annotation extends Base {

	/**
	 * Display the annotation
	 *
	 * @access public
	 */
	public function display(): void {
		$type = isset($_GET['type']) && is_string($_GET['type']) ? $_GET['type'] : '';
		$object_id = (int) ($_GET['id'] ?? 0);
		$picture_id = (int) ($_GET['picture'] ?? 0);

		$annotation = \Iiif_Presentation::annotation($type, $object_id, $picture_id);
		if ($annotation === null) {
			$this->not_found('Annotation not found');
		}

		$this->send_json(
			$annotation,
			200,
			'application/ld+json;profile="http://iiif.io/api/presentation/3/context.json"'
		);
	}
}
