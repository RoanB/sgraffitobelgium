<?php
/**
 * Web Module Administrative Application Method Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Application\Method;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$application_method = \Method::get_by_id((int) $_GET['id']);
		$application_method->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/application/method');
	}
}
