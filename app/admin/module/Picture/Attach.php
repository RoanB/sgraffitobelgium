<?php
/**
 * Web Module Administrative Picture Attach
 *
 * Attaches an uploaded picture to an object gallery (object_picture table)
 * and cancels the file expiration.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Picture;

use \Skeleton\Application\Web\Module;

class Attach extends Module {
	/**
	 * Classnames that are allowed to receive gallery pictures, with their
	 * detail URL used for error redirects.
	 *
	 * @var array $allowed_classnames
	 */
	private static array $allowed_classnames = [
		'Sgraffito' => '/sgraffito/detail',
		'Building' => '/building/detail',
		'Actor' => '/actor/detail',
	];

	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		header('Content-Type: application/json');

		$classname = (string) ($_POST['classname'] ?? '');
		$object_id = (int) ($_POST['object_id'] ?? 0);
		$picture_id = (int) ($_POST['picture_id'] ?? 0);

		if (isset(self::$allowed_classnames[$classname]) === false || $object_id === 0 || $picture_id === 0) {
			http_response_code(400);
			echo json_encode(['error' => 'Invalid parameters']);
			exit();
		}

		try {
			$object = $classname::get_by_id($object_id);
			\Object_Picture::add_to_object($object, $picture_id);
			echo json_encode(['status' => 'ok']);
		} catch (\Exception $e) {
			http_response_code(500);
			echo json_encode(['error' => $e->getMessage()]);
		}

		exit();
	}
}
