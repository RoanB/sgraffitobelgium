<?php
/**
 * Web Module Administrative Actor Detail
 *
 * @author Roan Buysse <roan@buysse.io>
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

		/**
		 * Sgraffito link actions
		 */
		if (isset($_POST['link_sgraffiti']) && is_array($_POST['link_sgraffiti'])) {
			foreach ($_POST['link_sgraffiti'] as $sgraffito_id) {
				try {
					$sgraffito = \Sgraffito::get_by_id((int) $sgraffito_id);
					$sgraffito->add_actor($actor);
				} catch (\Exception $e) {
					// The sgraffito no longer exists, skip it
				}
			}
			Session::redirect('/actor/detail?id=' . $actor->id);
		}

		if (!empty($_POST['remove_sgraffito_id'])) {
			try {
				$sgraffito = \Sgraffito::get_by_id((int) $_POST['remove_sgraffito_id']);
				$sgraffito->remove_actor($actor);
			} catch (\Exception $e) {
				// The link is already gone, removing it is still the outcome
			}
			Session::redirect('/actor/detail?id=' . $actor->id);
		}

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

				Session::set_sticky('message', 'saved');
				Session::redirect('/actor/detail?id=' . $actor->id);
			}
		}

		$styles = \Style::get_all();
		$actor_functionalities = \Actor_Functionality::get_all();
		$actor_roles = \Actor_Role::get_all();
		$themes = \Theme::get_all();
		$provinces = \Province::get_all();
		$sgraffito_conditions = \Sgraffito_Condition::get_all();

		// Sgraffiti that can still be linked, with the data the modal filters on
		$linked_sgraffiti = $actor->get_sgraffiti();
		$linked_ids = [];
		foreach ($linked_sgraffiti as $linked_sgraffito) {
			$linked_ids[] = $linked_sgraffito->id;
		}
		$linkable_sgraffiti = \Sgraffito::get_linkable_data($linked_ids);

		$template = Template::get();
		$template->assign('actor', $actor);
		$template->assign('styles', $styles);
		$template->assign('actor_functionalities', $actor_functionalities);
		$template->assign('actor_roles', $actor_roles);
		$template->assign('sgraffiti', $linked_sgraffiti);
		$template->assign('linkable_sgraffiti', $linkable_sgraffiti);
		$template->assign('themes', $themes);
		$template->assign('provinces', $provinces);
		$template->assign('sgraffito_conditions', $sgraffito_conditions);
		$template->assign('object_pictures', \Object_Picture::get_by_object($actor));
		$template->assign('errors', $errors ?? []);
	}
}
