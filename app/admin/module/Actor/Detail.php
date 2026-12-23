<?php
/**
 * Web Module Administrative Actor Detail
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Actor;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'actor/detail.twig';

	public function display(): void {
		$actor = \Actor::get_by_id($_GET['id']);

		if (isset($_POST['actor'])) {
			$data = $_POST['actor'];
			$actor->firstname = $data['firstname'];
			$actor->lastname = $data['lastname'];
			$actor->birth_date = $data['birth_date'] ?: null;
			$actor->death_date = $data['death_date'] ?: null;
			$actor->style_id = $data['style_id'] ?: null;
			$actor->actor_functionality_id = $data['actor_functionality_id'] ?: null;
			$actor->actor_role_id = $data['actor_role_id'] ?: null;
			$actor->picture_id = !empty($data['picture_id']) ? (int) $data['picture_id'] : null;

			$errors = \Validation::required($data, ['firstname', 'lastname']);

			if ($data['birth_date'] !== '' && \Validation::date($data['birth_date']) === false) {
				$errors['birth_date'] = 'invalid';
			}

			if ($data['death_date'] !== '' && \Validation::date($data['death_date']) === false) {
				$errors['death_date'] = 'invalid';
			}

			if (empty($errors)) {
				$actor->save();
				\Util::cancel_picture_expiration($data['picture_id']);

				Session::set_sticky('message', 'saved');
				Session::redirect('/actor/detail?id=' . $actor->id);
			}
		}

		$styles = \Style::get_all();
		$actor_functionalities = \Actor_Functionality::get_all();
		$actor_roles = \Actor_Role::get_all();

		$template = Template::get();
		$template->assign('actor', $actor);
		$template->assign('styles', $styles);
		$template->assign('actor_functionalities', $actor_functionalities);
		$template->assign('actor_roles', $actor_roles);
		$template->assign('sgraffiti', $actor->get_sgraffiti());
		$template->assign('object_pictures', \Object_Picture::get_by_object($actor));
		$template->assign('errors', $errors ?? []);
	}
}
