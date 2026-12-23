<?php
/**
 * Web Module Administrative Building Create
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Module\Building;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Core\Http\Session;

class Create extends Module {
	protected bool $login_required = true;
	protected ?string $template = 'building/create.twig';

	public function display(): void {
		$building = new \Building();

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
			$building->text_en_description = $data['text_en_description'] ?? '';
			$building->text_nl_description = $data['text_nl_description'] ?? '';
			$building->text_fr_description = $data['text_fr_description'] ?? '';
			$building->notes_visible = isset($data['notes_visible']) ? 1 : 0;
			$building->description_visible = isset($data['description_visible']) ? 1 : 0;
			$building->address_visible = isset($data['address_visible']) ? 1 : 0;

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

				// Fill in coordinates from the address when they were left empty
				if (trim((string) $building->latitude) === '' || trim((string) $building->longitude) === '') {
					\Geocoder::apply_to_building($building);
				}

				Session::set_sticky('message', 'created');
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
		$template->assign('errors', $errors ?? []);
	}
}
