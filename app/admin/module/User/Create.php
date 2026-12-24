<?php
/**
 * Web Module Administrative User Create
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\User;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'user/create.twig';

	public function display(): void {
		$user = new \User();

		if (isset($_POST['user'])) {
			$data = $_POST['user'];
			$user->email = $data['email'];
			$user->firstname = $data['firstname'];
			$user->lastname = $data['lastname'];
			$user->admin = isset($data['admin']) ? 1 : 0;

			$errors = \Validation::required($data, ['email', 'password']);

			if (\Validation::email($data['email']) === false) {
				$errors['email'] = 'invalid';
			}

			$user->validate($errors);

			if (empty($errors)) {
				$user->password = $data['password'];
				$user->save();

				Session::set_sticky('message', 'created');
				Session::redirect('/user/detail?id=' . $user->id);
			}
		}

		$template = Template::get();
		$template->assign('user', $user);
		$template->assign('errors', $errors ?? []);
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
