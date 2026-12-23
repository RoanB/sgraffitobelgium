<?php
/**
 * Web Module Administrative Picture Show
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Picture;

use \Skeleton\Application\Web\Module;
use \Skeleton\Database\Database;

class Show extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$db = Database::get();
		$file_id = $db->get_one('SELECT file_id FROM picture WHERE id = ?', [(int) $_GET['id']]);

		if ($file_id === null) {
			http_response_code(404);
			exit();
		}

		$picture = \Skeleton\File\File::get_by_id((int) $file_id);
		$picture->show();
	}
}
