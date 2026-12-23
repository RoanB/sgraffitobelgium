<?php
/**
 * Web Module Administrative Style Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Style;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		$style = \Style::get_by_id((int) $_GET['id']);
		$style->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/style');
	}
}
