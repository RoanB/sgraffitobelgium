<?php
/**
 * Web Module Administrative Actor Functionality Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Actor\Functionality;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$actor_functionality = \Functionality::get_by_id((int) $_GET['id']);
		$actor_functionality->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/actor/functionality');
	}
}
