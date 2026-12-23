<?php
/**
 * Web Module Administrative Sgraffito Detail
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Sgraffito;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;
use \Skeleton\Database\Database;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'sgraffito/detail.twig';

	public function display(): void {
		$sgraffito = \Sgraffito::get_by_id($_GET['id']);

		if (isset($_POST['sgraffito'])) {
			$data = $_POST['sgraffito'];
			$sgraffito->figurative_decorative = $data['figurative_decorative'];
			$sgraffito->style_id = $data['style_id'];
			$sgraffito->theme_id = $data['theme_id'];
			$sgraffito->application_method_id = $data['application_method_id'];
			$sgraffito->sgraffito_placement_id = $data['sgraffito_placement_id'];
			$sgraffito->sgraffito_condition_id = $data['sgraffito_condition_id'];
			$sgraffito->text_en_notes = $data['text_en_notes'];
			$sgraffito->text_nl_notes = $data['text_nl_notes'];
			$sgraffito->text_fr_notes = $data['text_fr_notes'];
			$sgraffito->picture_id = !empty($data['picture_id']) ? (int) $data['picture_id'] : null;
			$sgraffito->save();

			if (!empty($data['picture_id'])) {
				$db = Database::get();
				$file_id = $db->get_one('SELECT file_id FROM picture WHERE id = ?', [(int) $data['picture_id']]);
				\Skeleton\File\File::get_by_id((int) $file_id)->cancel_expiration();
			}

			Session::set_sticky('message', 'saved');
			Session::redirect('/sgraffito/detail?id=' . $sgraffito->id);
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
	}
}
