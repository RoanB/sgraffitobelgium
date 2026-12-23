<?php
/**
 * Web Module Administrative Picture Upload
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Picture;

use \Skeleton\Application\Web\Module;

class Upload extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		header('Content-Type: application/json');

		if (empty($_FILES['file']['tmp_name'])) {
			http_response_code(400);
			echo json_encode(['error' => 'No file uploaded']);
			exit();
		}

		try {
			$picture = \Skeleton\File\File::upload($_FILES['file']);
			$picture->save();
			$picture->expire('+2 hours');

			echo json_encode(['picture_id' => $picture->id]);
		} catch (\Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => $e->getMessage()]);
		}

		exit();
	}
}
