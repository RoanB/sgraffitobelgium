<?php
/**
 * Web Module Administrative Building Detail
 *
 * @author Roan Buysse <roan@buysse.io>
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

		/**
		 * Sgraffito link actions
		 */
		if (isset($_POST['link_sgraffiti']) && is_array($_POST['link_sgraffiti'])) {
			foreach ($_POST['link_sgraffiti'] as $sgraffito_id) {
				try {
					$sgraffito = \Sgraffito::get_by_id((int) $sgraffito_id);
					$sgraffito->add_building($building);
				} catch (\Exception $e) {
					// The sgraffito no longer exists, skip it
				}
			}
			Session::redirect('/building/detail?id=' . $building->id);
		}

		if (!empty($_POST['remove_sgraffito_id'])) {
			try {
				$sgraffito = \Sgraffito::get_by_id((int) $_POST['remove_sgraffito_id']);
				$sgraffito->remove_building($building);
			} catch (\Exception $e) {
				// The link is already gone, removing it is still the outcome
			}
			Session::redirect('/building/detail?id=' . $building->id);
		}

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

				Session::set_sticky('message', 'saved');
				Session::redirect('/building/detail?id=' . $building->id);
			}
		}

		$building_types = \Building_Type::get_all();
		$countries = \Country::get_grouped();
		$provinces = \Province::get_all();
		$styles = \Style::get_all();
		$themes = \Theme::get_all();
		$sgraffito_conditions = \Sgraffito_Condition::get_all();

		// Sgraffiti that can still be linked, with the data the modal filters on
		$linked_sgraffiti = $building->get_sgraffiti();
		$linked_ids = [];
		foreach ($linked_sgraffiti as $linked_sgraffito) {
			$linked_ids[] = $linked_sgraffito->id;
		}
		$linkable_sgraffiti = \Sgraffito::get_linkable_data($linked_ids);

		$template = Template::get();
		$template->assign('building', $building);
		$template->assign('building_types', $building_types);
		$template->assign('countries', $countries);
		$template->assign('provinces', $provinces);
		$template->assign('styles', $styles);
		$template->assign('themes', $themes);
		$template->assign('sgraffito_conditions', $sgraffito_conditions);
		$template->assign('sgraffiti', $linked_sgraffiti);
		$template->assign('linkable_sgraffiti', $linkable_sgraffiti);
		$template->assign('object_pictures', \Object_Picture::get_by_object($building));
		$template->assign('errors', $errors ?? []);
	}
}
