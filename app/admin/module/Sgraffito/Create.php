<?php
/**
 * Web Module Administrative Sgraffito Create
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Sgraffito;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'sgraffito/create.twig';

	public function display(): void {
		$sgraffito = new \Sgraffito();

		if (isset($_POST['sgraffito'])) {
			$data = $_POST['sgraffito'];
			$sgraffito->name = $data['name'] ?? '';
			$sgraffito->figurative_decorative = $data['figurative_decorative'];
			$sgraffito->style_id = $data['style_id'];
			$sgraffito->theme_id = $data['theme_id'];
			$sgraffito->application_method_id = $data['application_method_id'];
			$sgraffito->sgraffito_placement_id = $data['sgraffito_placement_id'];
			$sgraffito->sgraffito_condition_id = $data['sgraffito_condition_id'];
			$sgraffito->text_en_notes = $data['text_en_notes'];
			$sgraffito->text_nl_notes = $data['text_nl_notes'];
			$sgraffito->text_fr_notes = $data['text_fr_notes'];
			$sgraffito->text_en_description = $data['text_en_description'] ?? '';
			$sgraffito->text_nl_description = $data['text_nl_description'] ?? '';
			$sgraffito->text_fr_description = $data['text_fr_description'] ?? '';
			$sgraffito->notes_visible = isset($data['notes_visible']) ? 1 : 0;
			$sgraffito->description_visible = isset($data['description_visible']) ? 1 : 0;
			$sgraffito->picture_id = !empty($data['picture_id']) ? (int) $data['picture_id'] : null;

			$errors = \Validation::required($data, ['figurative_decorative', 'style_id', 'theme_id', 'application_method_id', 'sgraffito_placement_id', 'sgraffito_condition_id', 'picture_id']);

			if (empty($errors)) {
				$sgraffito->save();
				\Util::cancel_picture_expiration($data['picture_id']);

				Session::set_sticky('message', 'created');
				Session::redirect('/sgraffito/detail?id=' . $sgraffito->id);
			}
		}

		$styles = \Style::get_all();
		$themes = \Theme::get_all();
		$application_methods = \Application_Method::get_all();
		$sgraffito_placements = \Sgraffito_Placement::get_all();
		$sgraffito_conditions = \Sgraffito_Condition::get_all();

		$template = Template::get();
		$template->assign('sgraffito', $sgraffito);
		$template->assign('styles', $styles);
		$template->assign('themes', $themes);
		$template->assign('application_methods', $application_methods);
		$template->assign('sgraffito_placements', $sgraffito_placements);
		$template->assign('sgraffito_conditions', $sgraffito_conditions);
		$template->assign('errors', $errors ?? []);
	}
}
