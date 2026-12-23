<?php
/**
 * Web Module Administrative Sgraffito Placement Create
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Sgraffito\Placement;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'sgraffito/placement/create.twig';

	public function display(): void {
		$sgraffito_placement = new \Sgraffito_Placement();

		if (isset($_POST['sgraffito_placement'])) {
			$data = $_POST['sgraffito_placement'];
			$sgraffito_placement->identifier = $data['identifier'];
			$sgraffito_placement->text_en_name = $data['text_en_name'];
			$sgraffito_placement->text_nl_name = $data['text_nl_name'];
			$sgraffito_placement->text_fr_name = $data['text_fr_name'];
			$sgraffito_placement->text_en_notes = $data['text_en_notes'];
			$sgraffito_placement->text_nl_notes = $data['text_nl_notes'];
			$sgraffito_placement->text_fr_notes = $data['text_fr_notes'];
			$sgraffito_placement->save();

			Session::set_sticky('message', 'created');
			Session::redirect('/sgraffito/placement/detail?id=' . $sgraffito_placement->id);
		}

		$template = Template::get();
		$template->assign('sgraffito_placement', $sgraffito_placement);
	}
}
