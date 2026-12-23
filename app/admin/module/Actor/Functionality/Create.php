<?php
/**
 * Web Module Administrative Actor Functionality Create
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Actor\Functionality;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'actor/functionality/create.twig';

	public function display(): void {
		$actor_functionality = new \Actor_Functionality();

		if (isset($_POST['actor_functionality'])) {
			$data = $_POST['actor_functionality'];
			$actor_functionality->identifier = $data['identifier'];
			$actor_functionality->text_en_name = $data['text_en_name'];
			$actor_functionality->text_nl_name = $data['text_nl_name'];
			$actor_functionality->text_fr_name = $data['text_fr_name'];

			$errors = \Validation::required($data, ['identifier', 'text_en_name', 'text_nl_name']);

			if (empty($errors)) {
				$actor_functionality->save();
				Session::set_sticky('message', 'created');
				Session::redirect('/actor/functionality/detail?id=' . $actor_functionality->id);
			}
		}

		$template = Template::get();
		$template->assign('actor_functionality', $actor_functionality);
		$template->assign('errors', $errors ?? []);
	}
}
