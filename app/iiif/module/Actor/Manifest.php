<?php

declare(strict_types=1);

/**
 * IIIF Presentation manifest for an actor
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Actor;

use App\Iiif\Module\Base;

class Manifest extends Base {

	/**
	 * Display the manifest
	 *
	 * @access public
	 */
	public function display(): void {
		$id = (int) ($_GET['id'] ?? 0);
		$manifest = \Iiif_Presentation::manifest_for('actor', $id);
		if ($manifest === null) {
			$this->not_found('Actor not found');
		}

		$this->send_json(
			$manifest,
			200,
			'application/ld+json;profile="http://iiif.io/api/presentation/3/context.json"'
		);
	}
}
