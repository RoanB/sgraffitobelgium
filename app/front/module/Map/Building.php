<?php
/**
 * Map building detail endpoint
 *
 * Returns one building with its public address and every sgraffito attached
 * to it, reduced to what the map side panel shows. Only public data is
 * included: the model getters apply the visibility flags set in the admin.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module\Map;

use Skeleton\Application\Web\Module;

class Building extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * No template, this module outputs JSON
	 *
	 * @access protected
	 * @var string|null $template
	 */
	protected ?string $template = null;

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');

		$id = (int) ($_GET['id'] ?? 0);

		try {
			$building = \Building::get_by_id($id);
		} catch (\Exception $e) {
			$building = null;
		}

		if ($building === null || $building->archived !== null || (int) $building->address_visible !== 1) {
			http_response_code(404);
			echo json_encode([ 'error' => 'not_found' ]);
			exit;
		}

		$sgraffiti = [];

		foreach ($building->get_sgraffiti() as $sgraffito) {
			$actors = [];

			foreach ($sgraffito->get_actors() as $actor) {
				$actors[] = [
					'id' => (int) $actor->id,
					'name' => $actor->get_display_name(),
					'url' => $actor->get_public_path(),
					'role' => $actor->get_role_name(),
				];
			}

			$sgraffiti[] = [
				'id' => (int) $sgraffito->id,
				'name' => $sgraffito->get_display_name(),
				'url' => $sgraffito->get_public_path(),
				'picture' => \Public_View::picture_url($sgraffito->picture_id, '320x320'),
				'style' => $sgraffito->get_style_name(),
				'theme' => $sgraffito->get_theme_name(),
				'condition' => $sgraffito->get_condition_name(),
				'placement' => $sgraffito->get_placement_name(),
				'application_method' => \Util::get_object_text_name(\Application_Method::class, $sgraffito->application_method_id),
				'description' => $sgraffito->get_public_description(),
				'notes' => $sgraffito->get_public_notes(),
				'actors' => $actors,
			];
		}

		echo json_encode([
			'building' => [
				'id' => (int) $building->id,
				'name' => \Public_View::building_name($building),
				'url' => $building->get_public_path(),
				'address' => $building->get_public_address(),
				'type' => $building->get_type_name(),
				'type_icon' => $building->get_type_icon(),
				'picture' => \Public_View::picture_url($building->picture_id, '320x320'),
				'navigation' => $building->get_navigation_links(),
			],
			'sgraffiti' => $sgraffiti,
		], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}
}
