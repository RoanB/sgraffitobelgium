<?php
/**
 * Web Module Administrative Theme Delete
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Theme;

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

		$theme = \Theme::get_by_id((int) $_GET['id']);
		$theme->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/theme');
	}
}
