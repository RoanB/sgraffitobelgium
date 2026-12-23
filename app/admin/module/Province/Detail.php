<?php
/**
 * Web Module Administrative Province Detail
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Province;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'province/detail.twig';

	public function display(): void {
		$province = \Province::get_by_id($_GET['id']);

		if (isset($_POST['province'])) {
			$data = $_POST['province'];
			$province->country_id = $data['country_id'];
			$province->text_en_name = $data['text_en_name'];
			$province->text_nl_name = $data['text_nl_name'];
			$province->text_fr_name = $data['text_fr_name'];

			$errors = \Validation::required($data, ['country_id']);

			if (empty($errors)) {
				$province->save();
				Session::set_sticky('message', 'saved');
				Session::redirect('/province/detail?id=' . $province->id);
			}
		}

		$countries = \Country::get_grouped();
		$template = Template::get();
		$template->assign('province', $province);
		$template->assign('countries', $countries);
		$template->assign('errors', $errors ?? []);
	}
}
