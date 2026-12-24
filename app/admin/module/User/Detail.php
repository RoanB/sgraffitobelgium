<?php
/**
 * Web Module Administrative User Detail
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\User;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'user/detail.twig';

	public function display(): void {
		$user = \User::get_by_id($_GET['id']);

		if (isset($_POST['user'])) {
			$data = $_POST['user'];
			$user->email = $data['email'];
			$user->firstname = $data['firstname'];
			$user->lastname = $data['lastname'];
			$user->admin = isset($data['admin']) ? 1 : 0;

			$errors = \Validation::required($data, ['email']);

			if (\Validation::email($data['email']) === false) {
				$errors['email'] = 'invalid';
			}

			// The password is only changed when a new one is entered
			if (empty($errors) && $data['password'] !== '') {
				$user->password = $data['password'];
			}

			$user->validate($errors);

			if (empty($errors)) {
				$user->save();

				Session::set_sticky('message', 'saved');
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
