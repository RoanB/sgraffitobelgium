<?php
/**
 * Map data endpoint
 *
 * Returns the non-archived buildings with coordinates as JSON, together with
 * the sgraffiti attached to each building. Only data the public front may show
 * is included: the address follows the building's address_visible flag.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module\Map;

use Skeleton\Application\Web\Module;
use Skeleton\Database\Database;

class Data extends Module {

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

		$db = Database::get();
		$language_id = \Public_View::language_id();

		$buildings = $db->get_all(
			'SELECT b.id, b.name, b.street, b.house_number, b.zip, b.city, b.latitude, b.longitude,
			        b.address_visible, b.province_id, b.building_type_id, b.picture_id,
			        bt.icon AS type_icon
			 FROM building b
			 LEFT JOIN building_type bt ON bt.id = b.building_type_id
			 WHERE b.archived IS NULL
			   AND b.address_visible = 1
			   AND b.latitude IS NOT NULL AND b.latitude != ?
			   AND b.longitude IS NOT NULL AND b.longitude != ?
			 ORDER BY b.id',
			[ '', '' ]
		);

		$province_names = $this->name_map('province', 'Province', $language_id);
		$type_names = $this->name_map('building_type', 'Building_Type', $language_id);

		// All sgraffiti per building: name and style are used for the popup
		// and for the style filter.
		$sgraffiti_by_building = [];
		$links = $db->get_all(
			'SELECT sb.building_id, s.id, s.name, s.style_id
			 FROM sgraffito_building sb
			 JOIN sgraffito s ON s.id = sb.sgraffito_id
			 WHERE s.archived IS NULL
			 ORDER BY s.id'
		);

		foreach ($links as $link) {
			$name = trim((string) $link['name']);
			if ($name === '') {
				$name = '#' . $link['id'];
			}

			$sgraffiti_by_building[(int) $link['building_id']][] = [
				'id' => (int) $link['id'],
				'name' => $name,
				'url' => '/sgraffito/' . (int) $link['id'] . '-' . \Public_View::slugify($name),
				'style_id' => (int) $link['style_id'],
			];
		}

		$result = [];
		foreach ($buildings as $building) {
			if (!is_numeric($building['latitude']) || !is_numeric($building['longitude'])) {
				continue;
			}

			$id = (int) $building['id'];

			$name = trim((string) $building['name']);
			if ($name === '' && (int) $building['address_visible'] === 1) {
				$name = trim(implode(' ', array_filter([ $building['street'], $building['house_number'], $building['city'] ])));
			}
			if ($name === '') {
				$name = 'Building #' . $id;
			}

			$address = '';
			if ((int) $building['address_visible'] === 1) {
				$parts = [];
				$street = trim($building['street'] . ' ' . $building['house_number']);
				if ($street !== '') {
					$parts[] = $street;
				}
				$city = trim($building['zip'] . ' ' . $building['city']);
				if ($city !== '') {
					$parts[] = $city;
				}
				$address = implode(', ', $parts);
			}

			$picture = \Public_View::picture_url($building['picture_id'], '160x160');

			$type_icon = \Building_Type::sanitize_icon($building['type_icon']);
			if ($type_icon === '') {
				$type_icon = 'building';
			}

			$result[] = [
				'id' => $id,
				'name' => $name,
				'url' => '/building/' . $id . '-' . \Public_View::slugify($name),
				'address' => $address,
				'lat' => (float) $building['latitude'],
				'lng' => (float) $building['longitude'],
				'province_id' => (int) $building['province_id'],
				'province' => $province_names[(int) $building['province_id']] ?? '',
				'type_id' => (int) $building['building_type_id'],
				'type' => $type_names[(int) $building['building_type_id']] ?? '',
				'type_icon' => $type_icon,
				'picture' => $picture,
				'navigation' => \Public_View::navigation_links($building['latitude'], $building['longitude'], $address),
				'sgraffiti' => $sgraffiti_by_building[$id] ?? [],
			];
		}

		echo json_encode([ 'buildings' => $result ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}

	/**
	 * Get id to translated name for a taxonomy table
	 *
	 * @access private
	 * @param string $table Taxonomy table
	 * @param string $classname Classname used in object_text
	 * @param int $language_id
	 * @return array $names
	 */
	private function name_map(string $table, string $classname, int $language_id): array {
		$db = Database::get();

		$rows = $db->get_all(
			'SELECT o.id, COALESCE(t.content, o.identifier) AS name
			 FROM `' . $table . '` o
			 LEFT JOIN object_text t
			        ON t.object_id = o.id
			       AND t.classname = ?
			       AND t.label = ?
			       AND t.language_id = ?',
			[ $classname, 'name', $language_id ]
		);

		$names = [];
		foreach ($rows as $row) {
			$names[(int) $row['id']] = (string) $row['name'];
		}

		return $names;
	}
}
