<?php
/**
 * Web Module Administrative Building Type Create
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Building\Type;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'building/type/create.twig';

	public function display(): void {
		$building_type = new \Building_Type();

		if (isset($_POST['building_type'])) {
			$data = $_POST['building_type'];
			$building_type->identifier = $data['identifier'];
			$building_type->icon = \Building_Type::sanitize_icon($data['icon'] ?? '');
			$building_type->text_en_name = $data['text_en_name'];
			$building_type->text_nl_name = $data['text_nl_name'];
			$building_type->text_fr_name = $data['text_fr_name'];

			$errors = \Validation::required($data, ['identifier', 'text_en_name', 'text_nl_name']);

			if (empty($errors)) {
				$building_type->save();
				Session::set_sticky('message', 'created');
				Session::redirect('/building/type/detail?id=' . $building_type->id);
			}
		}

		$template = Template::get();
		$template->assign('building_type', $building_type);
		$template->assign('icon_options', \Building_Type::get_icon_options());
		$template->assign('errors', $errors ?? []);
	}
}
