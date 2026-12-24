<?php
/**
 * Public login
 *
 * The public front has no accounts: the whole catalogue is readable without
 * signing in. The admin application, mounted on the same hostname under
 * /admin, has its own login. This module only redirects visitors who end up
 * on the old /login URL back to the catalogue.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Core\Http\Session;

class Login extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * No template, this module redirects
	 *
	 * @access protected
	 * @var string|null $template
	 */
	protected ?string $template = null;

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		Session::redirect('/');
	}
}
