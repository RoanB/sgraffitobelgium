<?php
/**
 * Web Module Administrative API key detail
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Api\Key;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'api/key/detail.twig';

	public function display(): void {
		$api_key = \Api_Key::get_by_id((int) $_GET['id']);

		if (isset($_POST['api_key'])) {
			$data = $_POST['api_key'];
			$name = trim((string) ($data['name'] ?? ''));
			$description = trim((string) ($data['description'] ?? ''));
			$errors = \Validation::required(['name' => $name], ['name']);
			if (mb_strlen($name) > 128) {
				$errors['name'] = 'too_long';
			}
			if (mb_strlen($description) > 2000) {
				$errors['description'] = 'too_long';
			}

			if (empty($errors)) {
				$api_key->name = $name;
				$api_key->description = $description;
				$api_key->save();

				Session::set_sticky('message', 'saved');
				Session::redirect('/api/key/detail?id=' . $api_key->id);
			}
		}

		$template = Template::get();
		$template->assign('api_key', $api_key);
		$template->assign('errors', $errors ?? []);
	}

	/**
	 * Regenerate the key secret
	 *
	 * @access public
	 */
	public function display_regenerate(): void {
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
			http_response_code(405);
			exit('Method not allowed');
		}

		$api_key = \Api_Key::get_by_id((int) $_GET['id']);
		$secret = $api_key->generate_key();
		$api_key->save();

		Session::set_sticky('message', 'regenerated');
		Session::set_sticky('api_key_secret', $secret);
		Session::redirect('/api/key/detail?id=' . $api_key->id);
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
