<?php
/**
 * Web Module Administrative API key delete
 *
 * Archives the API key.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Api\Key;

use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Delete extends Module {
	protected bool $login_required = true;
	protected ?string $template = null;

	public function display(): void {
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			http_response_code(405);
			exit('Method not allowed');
		}

		$api_key = \Api_Key::get_by_id((int) $_GET['id']);
		$api_key->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/api/key');
	}

	/**
	 * Only administrators can manage API keys
	 *
	 * @access public
	 * @return bool
	 */
	public function secure(): bool {
		return (bool) ($_SESSION['user']->admin ?? false);
	}
}
