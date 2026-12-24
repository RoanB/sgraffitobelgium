<?php

declare(strict_types=1);

/**
 * IIIF Image API information response
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Picture;

use App\Iiif\Module\Base;

class Info extends Base {

	/**
	 * Display the info.json document
	 *
	 * @access public
	 */
	public function display(): void {
		$id = (int) ($_GET['id'] ?? 0);
		if ($id <= 0 || \Public_View::is_public_picture($id) === false) {
			$this->not_found('Picture not found');
		}

		try {
			$picture = \Skeleton\File\File::get_by_id($id);
			if (($picture instanceof \Skeleton\File\Picture\Picture) === false) {
				$this->not_found('Picture not found');
			}
			$dimensions = \Iiif_Image::dimensions($picture->get_path(), (string) $picture->mime_type);
		} catch (\Exception $e) {
			$this->not_found('Picture not found');
		}

		if ($dimensions === null) {
			$this->not_found('Picture not found');
		}

		$info = \Iiif_Service::info_json($id, $dimensions['width'], $dimensions['height']);
		$this->send_json(
			$info,
			200,
			'application/ld+json;profile="http://iiif.io/api/image/3/context.json"'
		);
	}
}
