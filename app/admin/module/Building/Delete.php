<?php
/**
 * Web Module Administrative Building Delete
 *
 * Archives the building, its links and pictures are kept.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Building;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		// Deleting is a state change: only accept the confirmed POST form
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			http_response_code(405);
			exit('Method not allowed');
		}

		$building = \Building::get_by_id((int) $_GET['id']);
		$building->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/building');
	}
}
