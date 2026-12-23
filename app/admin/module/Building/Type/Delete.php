<?php
/**
 * Web Module Administrative Building Type Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Building\Type;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$building_type = \Type::get_by_id((int) $_GET['id']);
		$building_type->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/building/type');
	}
}
