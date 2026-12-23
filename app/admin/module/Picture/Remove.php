<?php
/**
 * Web Module Administrative Picture Remove
 *
 * Removes a picture link from an object gallery. The file itself is kept.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Picture;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Remove extends Module {
	/**
	 * Detail URL per allowed classname, used to return to the gallery page
	 *
	 * @var array $detail_urls
	 */
	private static array $detail_urls = [
		'Sgraffito' => '/sgraffito/detail',
		'Building' => '/building/detail',
		'Actor' => '/actor/detail',
	];

	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$object_picture_id = (int) ($_POST['object_picture_id'] ?? 0);
		$classname = (string) ($_POST['classname'] ?? '');
		$object_id = (int) ($_POST['object_id'] ?? 0);

		if (isset(self::$detail_urls[$classname]) === false || $object_picture_id === 0 || $object_id === 0) {
			http_response_code(400);
			exit('Invalid parameters');
		}

		try {
			$object_picture = \Object_Picture::get_by_id($object_picture_id);
			$object_picture->delete();
		} catch (\Exception $e) {
			// The link is already gone, removing it from the gallery is still the outcome
		}

		Session::redirect(self::$detail_urls[$classname] . '?id=' . $object_id);
	}
}
