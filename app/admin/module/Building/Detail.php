<?php
/**
 * Web Module Administrative Building Detail
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Building;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Detail extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'building/detail.twig';

	public function display(): void {
		$building = \Building::get_by_id($_GET['id']);

		if (isset($_POST['building'])) {
			$data = $_POST['building'];
			$building->name = $data['name'];
			$building->build_year = $data['build_year'];
			$building->street = $data['street'];
			$building->house_number = $data['house_number'];
			$building->zip = $data['zip'];
			$building->city = $data['city'];
			$building->longitude = $data['longitude'];
			$building->latitude = $data['latitude'];
			$building->country_id = $data['country_id'];
			$building->province_id = $data['province_id'] ?: null;
			$building->building_type_id = $data['building_type_id'] ?: null;
			$building->picture_id = !empty($data['picture_id']) ? (int) $data['picture_id'] : null;
			$building->text_en_notes = $data['text_en_notes'];
			$building->text_nl_notes = $data['text_nl_notes'];
			$building->text_fr_notes = $data['text_fr_notes'];

			$errors = \Validation::required($data, ['country_id']);

			if (\Validation::latitude($data['latitude']) === false) {
				$errors['latitude'] = 'invalid';
			}

			if (\Validation::longitude($data['longitude']) === false) {
				$errors['longitude'] = 'invalid';
			}

			if (empty($errors)) {
				$building->save();
				\Util::cancel_picture_expiration($data['picture_id']);

				Session::set_sticky('message', 'saved');
				Session::redirect('/building/detail?id=' . $building->id);
			}
		}

		$building_types = \Building_Type::get_all();
		$countries = \Country::get_grouped();
		$provinces = \Province::get_all();

		$template = Template::get();
		$template->assign('building', $building);
		$template->assign('building_types', $building_types);
		$template->assign('countries', $countries);
		$template->assign('provinces', $provinces);
		$template->assign('sgraffiti', $building->get_sgraffiti());
		$template->assign('object_pictures', \Object_Picture::get_by_object($building));
		$template->assign('errors', $errors ?? []);
	}
}
