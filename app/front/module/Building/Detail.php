<?php
/**
 * Public building detail
 *
 * Read-only view of one building with its address (when public), pictures,
 * description and the sgraffiti it holds.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module\Building;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Detail extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'building/detail.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();

		$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
		$id = (int) ($_GET['id'] ?? 0);
		if ($id === 0 && $slug !== '') {
			$id = \Public_View::id_from_slug($slug);
		}

		try {
			$building = \Building::get_by_id($id);
		} catch (\Exception $e) {
			$building = null;
		}

		if ($building === null || $building->archived !== null) {
			$this->render_not_found($template, 'This building could not be found.');
			return;
		}

		$canonical_path = $building->get_public_path();
		\Public_View::redirect_to_canonical($canonical_path);

		$building_name = \Public_View::building_name($building);
		$type_name = $building->get_type_name();
		$province_name = \Util::get_object_text_name(\Province::class, $building->province_id);
		$country_name = '';
		if (!empty($building->country_id)) {
			try {
				$country_name = \Country::get_by_id($building->country_id)->name;
			} catch (\Exception $e) {
				$country_name = '';
			}
		}

		$sgraffiti = $building->get_sgraffiti();
		$has_coordinates = \Public_View::has_coordinates($building);

		$template->assign('building', $building);
		$template->assign('building_name', $building_name);
		$template->assign('type_name', $type_name);
		$template->assign('province_name', $province_name);
		$template->assign('country_name', $country_name);
		$template->assign('sgraffiti', $sgraffiti);
		$template->assign('object_pictures', \Object_Picture::get_by_object($building));
		$template->assign('has_coordinates', $has_coordinates);

		$canonical_url = \Public_View::site_url($canonical_path);
		$template->assign('canonical_url', $canonical_url);
		$template->assign('meta_type', 'profile');

		$meta_image = '';
		if (!empty($building->picture_id)) {
			$meta_image = \Public_View::site_url(\Public_View::picture_url($building->picture_id, '800x800'));
		}
		$template->assign('meta_image', $meta_image);

		$structured_data = [
			'@context' => 'https://schema.org',
			'@type' => 'Place',
			'name' => $building_name,
			'url' => $canonical_url,
		];
		$description = $building->get_public_description();
		if ($description !== '') {
			$structured_data['description'] = $description;
		}
		if ($type_name !== '') {
			$structured_data['additionalType'] = $type_name;
		}
		$address = $building->get_public_address();
		if ($address !== '') {
			$structured_data['address'] = [
				'@type' => 'PostalAddress',
				'streetAddress' => trim($building->street . ' ' . $building->house_number),
				'postalCode' => trim((string) $building->zip),
				'addressLocality' => trim((string) $building->city),
				'addressCountry' => $country_name !== '' ? $country_name : 'BE',
			];
		}
		if ($has_coordinates) {
			$structured_data['geo'] = [
				'@type' => 'GeoCoordinates',
				'latitude' => (float) $building->latitude,
				'longitude' => (float) $building->longitude,
			];
		}
		if ($province_name !== '') {
			$structured_data['containedInPlace'] = [
				'@type' => 'AdministrativeArea',
				'name' => $province_name,
			];
		}
		if ($meta_image !== '') {
			$structured_data['image'] = $meta_image;
		}
		$template->assign('structured_data', [ $structured_data ]);
	}

	/**
	 * Render the public 404 page
	 *
	 * @access private
	 * @param Template $template
	 * @param string $message
	 */
	private function render_not_found(Template $template, string $message): void {
		http_response_code(404);
		$this->template = 'error.twig';
		$template->assign('title', 'Not found');
		$template->assign('message', $message);
		$template->assign('meta_robots', 'noindex, nofollow');
		$template->assign('canonical_url', '');
	}
}
