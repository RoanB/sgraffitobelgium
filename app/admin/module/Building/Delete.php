<?php
/**
 * Web Module Administrative Building Delete
 *
 * Archives the building, its links and pictures are kept.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Building;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$building = \Building::get_by_id((int) $_GET['id']);
		$building->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/building');
	}
}
