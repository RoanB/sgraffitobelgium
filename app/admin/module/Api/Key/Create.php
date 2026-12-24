<?php
/**
 * Web Module Administrative API key create
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Api\Key;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'api/key/create.twig';

	public function display(): void {
		$api_key = new \Api_Key();

		if (isset($_POST['api_key'])) {
			$data = $_POST['api_key'];
			$api_key->name = trim((string) ($data['name'] ?? ''));
			$api_key->description = trim((string) ($data['description'] ?? ''));

			$errors = \Validation::required(['name' => $api_key->name], ['name']);
			if (mb_strlen($api_key->name) > 128) {
				$errors['name'] = 'too_long';
			}
			if (mb_strlen($api_key->description) > 2000) {
				$errors['description'] = 'too_long';
			}

			if (empty($errors)) {
				$secret = $api_key->generate_key();
				$api_key->save();

				Session::set_sticky('message', 'created');
				Session::set_sticky('api_key_secret', $secret);
				Session::redirect('/api/key/detail?id=' . $api_key->id);
			}
		}

		$template = Template::get();
		$template->assign('api_key', $api_key);
		$template->assign('errors', $errors ?? []);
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
