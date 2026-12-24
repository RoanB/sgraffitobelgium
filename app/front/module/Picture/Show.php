<?php
/**
 * Public picture show
 *
 * Serves a picture from the file store in a registered resize size. This is
 * the public counterpart of the admin Picture/Show module, so the front
 * never needs access to the admin application.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Front\Module\Picture;

use Skeleton\Application\Web\Module;

class Show extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * No template, this module outputs the picture
	 *
	 * @access protected
	 * @var string|null $template
	 */
	protected ?string $template = null;

	/**
	 * Display method
	 *
	 * @access public
	 */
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
			// A picture id is the id of its file
			$picture = \Skeleton\File\File::get_by_id($file_id);
		} catch (\Exception $e) {
			http_response_code(404);
			exit();
		}

		// Only serve pictures that belong to a non-archived object. Without
		// this check any file in the shared store could be fetched by id.
		if (\Public_View::is_public_picture($file_id) === false) {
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
