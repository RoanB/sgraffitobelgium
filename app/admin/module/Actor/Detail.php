<?php
/**
 * Web Module Administrative Actor Detail
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Actor;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;
use \Skeleton\Database\Database;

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
			$actor->save();

			if (!empty($data['picture_id'])) {
				$db = Database::get();
				$file_id = $db->get_one('SELECT file_id FROM picture WHERE id = ?', [(int) $data['picture_id']]);
				\Skeleton\File\File::get_by_id((int) $file_id)->cancel_expiration();
			}

			Session::set_sticky('message', 'saved');
			Session::redirect('/actor/detail?id=' . $actor->id);
		}

		$styles = \Style::get_all();
		$actor_functionalities = \Actor_Functionality::get_all();
		$actor_roles = \Actor_Role::get_all();

		$template = Template::get();
		$template->assign('actor', $actor);
		$template->assign('styles', $styles);
		$template->assign('actor_functionalities', $actor_functionalities);
		$template->assign('actor_roles', $actor_roles);
	}
}
