<?php
/**
 * Web Module Administrative Province Delete
 *
 * Archives the province.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Province;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$province = \Province::get_by_id((int) $_GET['id']);
		$province->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/province');
	}
}
