<?php
/**
 * Web Module Administrative Sgraffito Placement Delete
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Sgraffito\Placement;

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

		$sgraffito_placement = \Sgraffito_Placement::get_by_id((int) $_GET['id']);
		$sgraffito_placement->archive();

		Session::set_sticky('message', 'archived');
		Session::redirect('/sgraffito/placement');
	}
}
