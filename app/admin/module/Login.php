<?php
/**
 * Module Login
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;
use Skeleton\Core\Http\Session;

class Login extends Module {

	/**
	 * Login required
	 *
	 * @var $login_required
	 */
	protected bool $login_required = false;

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'login.twig';

	/**
	 * Display method.
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();
		$errors = [];

		if (empty($_POST) === false) {
			$mandatory_fields = ['login', 'password'];

			foreach ($mandatory_fields as $mandatory_field) {
				if (empty($_POST[$mandatory_field]) === true) {
					$errors[$mandatory_field] = 'mandatory';
				}
			}

			if (empty($errors) === false) {
				$template->assign('errors', $errors);
				return;
			}

			try {
				$user = \User::authenticate($_POST['login'], $_POST['password']);
			} catch (\Exception $e) {
				$errors['login'] = 'invalid';
				$errors['password'] = 'invalid';
				$template->assign('errors', $errors);
				return;
			}

			if (isset($_POST['remember'])) {
				setcookie('sgraffito_login', $_POST['login'], time() + (10 * 365 * 24 * 60 * 60));
			} else {
				setcookie('sgraffito_login', $_POST['login'], time() - 3600);
			}

			// The admin interface is only accessible for administrators
			if (empty($user->admin)) {
				Session::set_sticky('message', 'no_access');
				Session::redirect('/login');
			}

			// Rotate the session id on login to prevent session fixation and
			// rotate the CSRF token with it
			session_regenerate_id(true);
			unset($_SESSION['csrf_token']);

			$_SESSION['user'] = $user;
			Session::redirect('/');
		}
	}

	/**
	 * Logout
	 *
	 * @access public
	 */
	public function display_logout(): void {
		Session::destroy();
		Session::start();
		Session::redirect('/login');
	}

	/**
	 * Forgot password: request a reset link by e-mail address
	 *
	 * @access public
	 */
	public function display_forgot_password(): void {
		$this->template = 'login/forgot_password.twig';
		$template = Template::get();
		$errors = [];

		if (isset($_POST['email'])) {
			if (\Validation::email($_POST['email']) === false) {
				$errors['email'] = 'invalid';
			} else {
				try {
					$user = \User::get_by_email($_POST['email']);
					$token = $user->set_reset_token();

					$application = \Skeleton\Core\Application::get();
					$reset_url = 'https://' . $application->hostname . '/login?action=reset_password&token=' . $token;
					$user->send_password_reset_email($reset_url);
				} catch (\Exception $e) {
					// Unknown e-mail address: do not reveal whether the account exists
				}

				Session::set_sticky('message', 'password_reset_sent');
				Session::redirect('/login');
			}
		}

		$template->assign('errors', $errors);
	}

	/**
	 * Reset password: choose a new password with a valid reset token
	 *
	 * @access public
	 */
	public function display_reset_password(): void {
		$this->template = 'login/reset_password.twig';
		$template = Template::get();
		$errors = [];

		$user = \User::get_by_reset_token((string) ($_GET['token'] ?? ''));

		if ($user === null) {
			Session::set_sticky('message', 'password_reset_invalid');
			Session::redirect('/login');
		}

		if (isset($_POST['password'])) {
			if ($_POST['password'] === '') {
				$errors['password'] = 'mandatory';
			} elseif ($_POST['password'] !== ($_POST['confirmation'] ?? '')) {
				$errors['confirmation'] = 'no_match';
			}

			if (empty($errors)) {
				$user->set_password($_POST['password']);
				$user->clear_reset_token();

				Session::set_sticky('message', 'password_reset_success');
				Session::redirect('/login');
			}
		}

		$template->assign('errors', $errors);
	}
}
