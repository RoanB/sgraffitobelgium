<?php
/**
 * Web Module Administrative Picture Show
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Picture;

use \Skeleton\Application\Web\Module;

class Show extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$file_id = (int) ($_GET['id'] ?? 0);

		if ($file_id === 0) {
			http_response_code(404);
			exit();
		}

		// Only allow the resize configurations that exist: the size becomes
		// part of a cache path, so free input would allow a path traversal
		$size = $_GET['size'] ?? null;
		$allowed_sizes = [ '1200x1200', '800x800', '320x320', '160x160', '88x88', '50x50', '25x25' ];
		if (in_array($size, $allowed_sizes, true) === false) {
			$size = null;
		}

		try {
			// A picture id is the id of its file (see migration
			// 20261223_170000_picture_foreign_keys_to_file)
			$picture = \Skeleton\File\File::get_by_id($file_id);
		} catch (\Exception $e) {
			http_response_code(404);
			exit();
		}

		if (method_exists($picture, 'show') === false) {
			http_response_code(404);
			exit();
		}

		$picture->show($size);
	}
}
