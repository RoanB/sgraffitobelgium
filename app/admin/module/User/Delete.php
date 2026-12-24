<?php
/**
 * Web Module Administrative User Delete
 *
 * Archives the user account.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\User;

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

		$user = \User::get_by_id((int) $_GET['id']);
		$user->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/user');
	}

	/**
	 * Only administrators can manage users
	 *
	 * @access public
	 * @return bool
	 */
	public function secure(): bool {
		return (bool) ($_SESSION['user']->admin ?? false);
	}
}
