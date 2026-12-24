<?php
/**
 * Web Module Administrative Actor Create
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module\Actor;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'actor/create.twig';

	public function display(): void {
		$actor = new \Actor();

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
			$actor->text_en_notes = $data['text_en_notes'] ?? '';
			$actor->text_nl_notes = $data['text_nl_notes'] ?? '';
			$actor->text_fr_notes = $data['text_fr_notes'] ?? '';
			$actor->text_en_description = $data['text_en_description'] ?? '';
			$actor->text_nl_description = $data['text_nl_description'] ?? '';
			$actor->text_fr_description = $data['text_fr_description'] ?? '';
			$actor->notes_visible = isset($data['notes_visible']) ? 1 : 0;
			$actor->description_visible = isset($data['description_visible']) ? 1 : 0;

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

				Session::set_sticky('message', 'created');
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
		$template->assign('errors', $errors ?? []);
	}
}
