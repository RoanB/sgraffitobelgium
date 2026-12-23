<?php
/**
 * Web Module Administrative Sgraffito Condition Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Sgraffito\Condition;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$sgraffito_condition = \Condition::get_by_id((int) $_GET['id']);
		$sgraffito_condition->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/sgraffito/condition');
	}
}
