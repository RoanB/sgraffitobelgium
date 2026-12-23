<?php
/**
 * Web Module Administrative Sgraffito Condition Create
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Sgraffito\Condition;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'sgraffito/condition/create.twig';

	public function display(): void {
		$sgraffito_condition = new \Sgraffito_Condition();

		if (isset($_POST['sgraffito_condition'])) {
			$data = $_POST['sgraffito_condition'];
			$sgraffito_condition->identifier = $data['identifier'];
			$sgraffito_condition->text_en_name = $data['text_en_name'];
			$sgraffito_condition->text_nl_name = $data['text_nl_name'];
			$sgraffito_condition->text_fr_name = $data['text_fr_name'];
			$sgraffito_condition->text_en_notes = $data['text_en_notes'];
			$sgraffito_condition->text_nl_notes = $data['text_nl_notes'];
			$sgraffito_condition->text_fr_notes = $data['text_fr_notes'];
			$sgraffito_condition->save();

			Session::set_sticky('message', 'created');
			Session::redirect('/sgraffito/condition/detail?id=' . $sgraffito_condition->id);
		}

		$template = Template::get();
		$template->assign('sgraffito_condition', $sgraffito_condition);
	}
}
