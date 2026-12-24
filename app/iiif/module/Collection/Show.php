<?php

declare(strict_types=1);

/**
 * IIIF Presentation collection response
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Collection;

use App\Iiif\Module\Base;

class Show extends Base {

	/**
	 * Display the collection
	 *
	 * @access public
	 */
	public function display(): void {
		$type = isset($_GET['type']) && is_string($_GET['type']) ? trim($_GET['type']) : 'all';
		if ($type === '') {
			$type = 'all';
		}

		$collection = \Iiif_Presentation::collection($type);
		if ($collection === null) {
			$this->not_found('Collection not found');
		}

		$this->send_json(
			$collection,
			200,
			'application/ld+json;profile="http://iiif.io/api/presentation/3/context.json"'
		);
	}
}
