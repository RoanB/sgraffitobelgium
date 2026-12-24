<?php
/**
 * Web Module Administrative Actor Delete
 *
 * Archives the actor, its links and pictures are kept.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Actor;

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

		$actor = \Actor::get_by_id((int) $_GET['id']);
		$actor->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/actor');
	}
}
