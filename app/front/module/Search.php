<?php
/**
 * Public catalogue search
 *
 * One search interface for the three main objects: sgraffiti, buildings and
 * actors. Each type has its own filters and its own pager, so the table
 * headers can sort the results.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;
use Skeleton\Database\Database;
use Skeleton\Pager\Web\Pager;

class Search extends Module {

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
	protected ?string $template = 'search.twig';

	/**
	 * Labels used by the sort callbacks, indexed by taxonomy id
	 *
	 * @access private
	 * @var array $sort_labels
	 */
	private static array $sort_labels = [];

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();

		$types = [ 'sgraffito', 'building', 'actor' ];
		$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'sgraffito';
		if (in_array($type, $types, true) === false) {
			$type = 'sgraffito';
		}

		// The catalogue keeps its state in the URL. A sticky pager would
		// restore conditions from an earlier visit to the same page, leaking
		// filters between searches or between tabs.
		\Skeleton\Pager\Config::$sticky_pager = false;

		// The pager stores its own state in q, and the catalogue uses q for
		// the free-text search: a pager hash is never shown as search text.
		$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
		$search = $query;
		if ($query !== '' && $this->pager_hash_classname($query) !== null) {
			$search = '';
		}

		// Every filter is an id or a fixed value: cast in the module, never
		// interpolate raw request input into the queries.
		$filters = [
			'style' => (int) ($_GET['style'] ?? 0),
			'theme' => (int) ($_GET['theme'] ?? 0),
			'condition' => (int) ($_GET['condition'] ?? 0),
			'placement' => (int) ($_GET['placement'] ?? 0),
			'province' => (int) ($_GET['province'] ?? 0),
			'actor' => (int) ($_GET['actor'] ?? 0),
			'building_type' => (int) ($_GET['building_type'] ?? 0),
			'role' => (int) ($_GET['role'] ?? 0),
			'functionality' => (int) ($_GET['functionality'] ?? 0),
			'kind' => is_string($_GET['kind'] ?? null) ? $_GET['kind'] : '',
		];

		if (in_array($filters['kind'], [ 'figurative', 'decorative' ], true) === false) {
			$filters['kind'] = '';
		}

		$styles = \Public_View::taxonomy_options('style', 'Style');
		$themes = \Public_View::taxonomy_options('theme', 'Theme');
		$conditions = \Public_View::taxonomy_options('sgraffito_condition', 'Sgraffito_Condition');
		$placements = \Public_View::taxonomy_options('sgraffito_placement', 'Sgraffito_Placement');
		$provinces = \Public_View::taxonomy_options('province', 'Province');
		$building_types = \Public_View::taxonomy_options('building_type', 'Building_Type');
		$roles = \Public_View::taxonomy_options('actor_role', 'Actor_Role');
		$functionalities = \Public_View::taxonomy_options('actor_functionality', 'Actor_Functionality');

		// The sort callbacks look their labels up in these maps instead of
		// querying the taxonomy object of every item on every comparison.
		self::$sort_labels = [
			'style' => array_column($styles, 'name', 'id'),
			'condition' => array_column($conditions, 'name', 'id'),
			'building_type' => array_column($building_types, 'name', 'id'),
			'role' => array_column($roles, 'name', 'id'),
		];

		$pager = $this->create_pager($type, $search, $filters);

		// Clean urls use page=2, the pager itself uses p=2
		if (isset($_GET['page']) && isset($_GET['p']) === false) {
			$pager->set_page(max(1, (int) $_GET['page']));
		}

		$pager->page();

		$active_filters = 0;
		foreach ($filters as $value) {
			if ($value !== 0 && $value !== '') {
				$active_filters++;
			}
		}
		if ($search !== '') {
			$active_filters++;
		}

		$template->assign('type', $type);
		$template->assign('types', $types);
		$template->assign('search', $search);
		$template->assign('filters', $filters);
		$template->assign('active_filters', $active_filters);
		$template->assign('pager', $pager);
		$template->assign('locations', $this->public_locations($type, $pager->items));
		$template->assign('link_counts', $this->link_counts($type, $pager->items));
		$template->assign('functionality_names', array_column($functionalities, 'name', 'id'));
		$template->assign('sort_fields', [
			'style' => self::class . '::sort_by_style',
			'condition' => self::class . '::sort_by_condition',
			'building_type' => self::class . '::sort_by_building_type',
			'role' => self::class . '::sort_by_role',
		]);
		$template->assign('styles', $styles);
		$template->assign('themes', $themes);
		$template->assign('conditions', $conditions);
		$template->assign('placements', $placements);
		$template->assign('provinces', $provinces);
		$template->assign('building_types', $building_types);
		$template->assign('roles', $roles);
		$template->assign('functionalities', $functionalities);
		$template->assign('actors', $this->actor_options());

		$canonical_url = \Public_View::site_url('/search?type=' . rawurlencode($type));
		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'SearchResultsPage',
			'name' => 'Sgraffito Belgium catalogue',
			'url' => $canonical_url,
			'description' => 'Search sgraffiti, buildings and actors in the Sgraffito Belgium catalogue.',
		]]);

		if ($this->is_ajax_request()) {
			$html = $template->render('search/_results.twig');

			header('Content-Type: application/json; charset=utf-8');
			header('Cache-Control: no-store');

			echo json_encode([
				'html' => $html,
				'item_count' => (int) $pager->item_count,
				'active_filters' => $active_filters,
				'type' => $type,
				'search' => $search,
			], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
			$this->template = null;
			return;
		}
	}

	/**
	 * Check whether the request expects the AJAX results fragment
	 *
	 * @access private
	 * @return bool $is_ajax
	 */
	private function is_ajax_request(): bool {
		if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
			return true;
		}

		if (isset($_SERVER['HTTP_ACCEPT']) && strpos((string) $_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
			return true;
		}

		return false;
	}

	/**
	 * Create the pager for the requested object type
	 *
	 * @access private
	 * @param string $type sgraffito, building or actor
	 * @param string $search Free-text search
	 * @param array $filters Normalised filters
	 * @return Pager $pager
	 */
	private function create_pager(string $type, string $search, array $filters): Pager {
		$pager = new Pager($type);

		// Default order: most recent first. Every header link can change it.
		$pager->add_sort_permission('created');
		$pager->set_sort('created');
		$pager->set_direction('desc');

		// Archived records are not part of the public catalogue
		$pager->add_condition('archived', 'IS', null);

		if ($type === 'sgraffito') {
			$pager->add_sort_permission('name');
			$pager->add_sort_permission(self::class . '::sort_by_style');
			$pager->add_sort_permission(self::class . '::sort_by_condition');
			$this->filter_sgraffiti($pager, $filters);
		} elseif ($type === 'building') {
			$pager->add_sort_permission('name');
			$pager->add_sort_permission(self::class . '::sort_by_building_type');
			$pager->add_sort_permission('get_public_address');
			$this->filter_buildings($pager, $filters);
		} else {
			$pager->add_sort_permission('lastname');
			$pager->add_sort_permission(self::class . '::sort_by_role');
			$this->filter_actors($pager, $filters);
		}

		if ($search !== '') {
			$classname = $this->model_classname($type);
			$pager->add_condition('id', 'IN', $classname::search_ids($search));
		}

		return $pager;
	}

	/**
	 * Apply the sgraffito filters to a pager
	 *
	 * @access private
	 * @param Pager $pager
	 * @param array $filters Normalised filters
	 */
	private function filter_sgraffiti(Pager $pager, array $filters): void {
		if ($filters['style'] > 0) {
			$pager->add_condition('style_id', '=', $filters['style']);
		}

		if ($filters['theme'] > 0) {
			$pager->add_condition('theme_id', '=', $filters['theme']);
		}

		if ($filters['condition'] > 0) {
			$pager->add_condition('sgraffito_condition_id', '=', $filters['condition']);
		}

		if ($filters['placement'] > 0) {
			$pager->add_condition('sgraffito_placement_id', '=', $filters['placement']);
		}

		if ($filters['province'] > 0) {
			$pager->add_join('sgraffito_building', 'sgraffito_id', 'sgraffito.id');
			$pager->add_join('building', 'id', 'sgraffito_building.building_id');
			$pager->add_condition('building.province_id', '=', $filters['province']);
		}

		if ($filters['actor'] > 0) {
			$pager->add_join('sgraffito_actor', 'sgraffito_id', 'sgraffito.id');
			$pager->add_condition('sgraffito_actor.actor_id', '=', $filters['actor']);
		}

		if ($filters['kind'] !== '') {
			$pager->add_condition('figurative_decorative', '=', $filters['kind']);
		}
	}

	/**
	 * Apply the building filters to a pager
	 *
	 * @access private
	 * @param Pager $pager
	 * @param array $filters Normalised filters
	 */
	private function filter_buildings(Pager $pager, array $filters): void {
		if ($filters['province'] > 0) {
			$pager->add_condition('province_id', '=', $filters['province']);
		}

		if ($filters['building_type'] > 0) {
			$pager->add_condition('building_type_id', '=', $filters['building_type']);
		}

		if ($filters['style'] > 0) {
			$pager->add_join('sgraffito_building', 'building_id', 'building.id');
			$pager->add_join('sgraffito', 'id', 'sgraffito_building.sgraffito_id');
			$pager->add_condition('sgraffito.style_id', '=', $filters['style']);
		}
	}

	/**
	 * Apply the actor filters to a pager
	 *
	 * @access private
	 * @param Pager $pager
	 * @param array $filters Normalised filters
	 */
	private function filter_actors(Pager $pager, array $filters): void {
		if ($filters['role'] > 0) {
			$pager->add_condition('actor_role_id', '=', $filters['role']);
		}

		if ($filters['functionality'] > 0) {
			$pager->add_condition('actor_functionality_id', '=', $filters['functionality']);
		}

		if ($filters['style'] > 0) {
			$pager->add_condition('style_id', '=', $filters['style']);
		}

		if ($filters['province'] > 0) {
			$pager->add_join('sgraffito_actor', 'actor_id', 'actor.id');
			$pager->add_join('sgraffito', 'id', 'sgraffito_actor.sgraffito_id');
			$pager->add_join('sgraffito_building', 'sgraffito_id', 'sgraffito.id');
			$pager->add_join('building', 'id', 'sgraffito_building.building_id');
			$pager->add_condition('building.province_id', '=', $filters['province']);
		}
	}

	/**
	 * Get the classname stored in a pager hash
	 *
	 * The pager keeps its state in the q parameter, which the catalogue also
	 * uses for free-text search. This tells a real pager hash apart from a
	 * search term without instantiating the class named in the hash.
	 *
	 * @access private
	 * @param string $value Possible pager hash
	 * @return ?string $classname Null when the value is not a pager hash
	 */
	private function pager_hash_classname(string $value): ?string {
		$data = @gzdecode(base64_decode(rawurldecode($value)));
		if ($data === false) {
			return null;
		}

		$options = json_decode($data, true);
		if (is_array($options) === false || isset($options['classname']) === false || is_string($options['classname']) === false) {
			return null;
		}

		return strtolower($options['classname']);
	}

	/**
	 * Get the model classname of a catalogue type
	 *
	 * @access private
	 * @param string $type sgraffito, building or actor
	 * @return string $classname
	 */
	private function model_classname(string $type): string {
		if ($type === 'building') {
			return \Building::class;
		}

		if ($type === 'actor') {
			return \Actor::class;
		}

		return \Sgraffito::class;
	}

	/**
	 * Sort sgraffiti by style label
	 *
	 * The pager calls this for every comparison, so the label comes from a
	 * map that is built once per request instead of a query per call.
	 *
	 * @access public
	 * @param \Sgraffito $sgraffito
	 * @return string $label
	 */
	public static function sort_by_style(\Sgraffito $sgraffito): string {
		return self::$sort_labels['style'][(int) $sgraffito->style_id] ?? '';
	}

	/**
	 * Sort sgraffiti by condition label
	 *
	 * @access public
	 * @param \Sgraffito $sgraffito
	 * @return string $label
	 */
	public static function sort_by_condition(\Sgraffito $sgraffito): string {
		return self::$sort_labels['condition'][(int) $sgraffito->sgraffito_condition_id] ?? '';
	}

	/**
	 * Sort buildings by type label
	 *
	 * @access public
	 * @param \Building $building
	 * @return string $label
	 */
	public static function sort_by_building_type(\Building $building): string {
		return self::$sort_labels['building_type'][(int) $building->building_type_id] ?? '';
	}

	/**
	 * Sort actors by role label
	 *
	 * @access public
	 * @param \Actor $actor
	 * @return string $label
	 */
	public static function sort_by_role(\Actor $actor): string {
		return self::$sort_labels['role'][(int) $actor->actor_role_id] ?? '';
	}

	/**
	 * Get the public location of every sgraffito on the page
	 *
	 * The address visibility flag of a building also hides its city, so the
	 * label of the model cannot be used as-is.
	 *
	 * @access private
	 * @param string $type
	 * @param array $items Pager items
	 * @return array $locations Location per sgraffito id
	 */
	private function public_locations(string $type, array $items): array {
		if ($type !== 'sgraffito') {
			return [];
		}

		$locations = [];
		foreach ($items as $sgraffito) {
			$labels = [];
			foreach ($sgraffito->get_buildings() as $building) {
				if ((int) $building->address_visible !== 1) {
					continue;
				}

				if (empty($building->city) === false) {
					$labels[] = $building->city;
				} else {
					$labels[] = trim($building->street . ' ' . $building->house_number);
				}
			}
			$locations[$sgraffito->id] = implode(', ', array_unique(array_filter($labels)));
		}

		return $locations;
	}

	/**
	 * Count the sgraffiti linked to every building or actor on the page
	 *
	 * @access private
	 * @param string $type
	 * @param array $items Pager items
	 * @return array $counts Count per object id
	 */
	private function link_counts(string $type, array $items): array {
		if ($type === 'sgraffito' || count($items) === 0) {
			return [];
		}

		$ids = [];
		foreach ($items as $item) {
			$ids[] = (int) $item->id;
		}
		$id_list = implode(', ', $ids);

		$db = Database::get();
		if ($type === 'building') {
			$rows = $db->get_all('SELECT sb.building_id AS object_id, COUNT(*) AS total
				FROM sgraffito_building sb
				JOIN sgraffito s ON s.id = sb.sgraffito_id AND s.archived IS NULL
				WHERE sb.building_id IN (' . $id_list . ')
				GROUP BY sb.building_id');
		} else {
			$rows = $db->get_all('SELECT sa.actor_id AS object_id, COUNT(*) AS total
				FROM sgraffito_actor sa
				JOIN sgraffito s ON s.id = sa.sgraffito_id AND s.archived IS NULL
				WHERE sa.actor_id IN (' . $id_list . ')
				GROUP BY sa.actor_id');
		}

		$counts = array_fill_keys($ids, 0);
		foreach ($rows as $row) {
			$counts[(int) $row['object_id']] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Get the actor options for the sgraffito filter
	 *
	 * @access private
	 * @return array $options Rows with id and name
	 */
	private function actor_options(): array {
		$db = Database::get();

		$actors = $db->get_all('SELECT id, firstname, lastname FROM actor WHERE archived IS NULL ORDER BY lastname, firstname');

		foreach ($actors as $index => $actor) {
			$actors[$index]['name'] = trim($actor['firstname'] . ' ' . $actor['lastname']);
			if ($actors[$index]['name'] === '') {
				$actors[$index]['name'] = '#' . $actor['id'];
			}
		}

		return $actors;
	}
}
