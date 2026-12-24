<?php
/**
 * Sgraffito class
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Sgraffito {
	use \Skeleton\Object\Model;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;
	use \Skeleton\Pager\Page;

	/**
	 * Text fields
	 *
	 * @access private
	 * @var array $text_fields
	 */
	private static $object_text_fields = [ 'notes', 'description' ];

	/**
	 * Cached condition id to badge tone map
	 *
	 * @access private
	 * @var array|null $condition_tones
	 */
	private static ?array $condition_tones = null;

	/**
	 * Get a human readable name for this sgraffito
	 *
	 * Falls back to the id and figurative/decorative value for records that
	 * have no name yet.
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_display_name(): string {
		$name = trim((string) $this->name);
		if ($name !== '') {
			return $name;
		}

		return '#' . $this->id . ' - ' . ucfirst((string) $this->figurative_decorative);
	}

	/**
	 * Get the public path of this sgraffito
	 *
	 * @access public
	 * @return string $path
	 */
	public function get_public_path(): string {
		return '/sgraffito/' . (int) $this->id . '-' . \Public_View::slugify($this->get_display_name());
	}

	/**
	 * Get the description if it may be shown publicly
	 *
	 * @access public
	 * @return string $description
	 */
	public function get_public_description(): string {
		return \Public_View::visible_text($this, 'description');
	}

	/**
	 * Get the notes if they may be shown publicly
	 *
	 * @access public
	 * @return string $notes
	 */
	public function get_public_notes(): string {
		return \Public_View::visible_text($this, 'notes');
	}

	/**
	 * Find the ids of sgraffiti matching a free-text search
	 *
	 * Searches every piece of data a sgraffito has: its own columns, all its
	 * object_text (notes, description, in every language), the names of all
	 * taxonomy objects it points at, and everything of the buildings and
	 * actors attached to it. Every word must match somewhere; a sgraffito
	 * matches when each word is found in any of the sources, even when the
	 * words come from different sources (for example a city and an actor).
	 *
	 * @access public
	 * @param string $search Free-text search
	 * @return array $ids Matching sgraffito ids
	 */
	public static function search_ids(string $search): array {
		$db = Database::get();
		$words = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

		if ($words === false || count($words) === 0) {
			return [];
		}

		/**
		 * Object text sources: classname and the SQL expression holding the
		 * object id. The same classname may appear twice (a sgraffito style
		 * and an actor style are different objects).
		 */
		$text_sources = [
			['Sgraffito', 's.id'],
			['Style', 's.style_id'],
			['Theme', 's.theme_id'],
			['Application_Method', 's.application_method_id'],
			['Sgraffito_Placement', 's.sgraffito_placement_id'],
			['Sgraffito_Condition', 's.sgraffito_condition_id'],
			['Building', 'b.id'],
			['Province', 'b.province_id'],
			['Building_Type', 'b.building_type_id'],
			['Actor', 'a.id'],
			['Actor_Role', 'a.actor_role_id'],
			['Actor_Functionality', 'a.actor_functionality_id'],
			['Style', 'a.style_id'],
		];

		$word_clauses = [];
		$params = [];

		foreach ($words as $word) {
			// Escape LIKE wildcards so a literal % or _ is searched as text
			$escaped_word = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
			$like = '%' . $escaped_word . '%';

			$clauses = [];

			// Identifier and plain columns of the sgraffito itself
			$clauses[] = 's.id = ?';
			$params[] = $word;
			$clauses[] = 's.name LIKE ?';
			$params[] = $like;
			$clauses[] = 's.figurative_decorative LIKE ?';
			$params[] = $like;

			// Address data of the attached buildings
			$building_fields = ['b.name', 'b.build_year', 'b.street', 'b.house_number', 'b.zip', 'b.city', 'c.name'];
			foreach ($building_fields as $building_field) {
				$clauses[] = $building_field . ' LIKE ?';
				$params[] = $like;
			}

			// Names of the attached actors
			$clauses[] = 'a.firstname LIKE ?';
			$params[] = $like;
			$clauses[] = 'a.lastname LIKE ?';
			$params[] = $like;
			$clauses[] = 'CONCAT_WS(?, a.firstname, a.lastname) LIKE ?';
			$params[] = ' ';
			$params[] = $like;

			// All object_text of the sgraffito and everything it references
			foreach ($text_sources as $text_source) {
				list($classname, $object_id_expression) = $text_source;
				$clauses[] = 'EXISTS (SELECT 1 FROM object_text ot
					WHERE ot.classname = ?
					  AND ot.object_id = ' . $object_id_expression . '
					  AND ot.content LIKE ?)';
				$params[] = $classname;
				$params[] = $like;
			}

			$word_clauses[] = '(' . implode(' OR ', $clauses) . ')';
		}

		$sql = 'SELECT DISTINCT s.id
			FROM sgraffito s
			LEFT JOIN sgraffito_building sb ON sb.sgraffito_id = s.id
			LEFT JOIN building b ON b.id = sb.building_id
			LEFT JOIN country c ON c.id = b.country_id
			LEFT JOIN sgraffito_actor sa ON sa.sgraffito_id = s.id
			LEFT JOIN actor a ON a.id = sa.actor_id
			WHERE ' . implode(' AND ', $word_clauses) . '
			ORDER BY s.id';

		return $db->get_column($sql, $params);
	}

	/**
	 * Get the translated name of a related object
	 *
	 * @access private
	 * @param string $classname
	 * @param mixed $id
	 * @param string $label
	 * @return string $value
	 */
	private function get_object_text_name(string $classname, $id, string $label = 'name'): string {
		return \Util::get_object_text_name($classname, $id, $label);
	}

	/**
	 * Get the style name, used in the overview list
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_style_name(): string {
		return $this->get_object_text_name(\Style::class, $this->style_id);
	}

	/**
	 * Get the theme name, used in the overview list
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_theme_name(): string {
		return $this->get_object_text_name(\Theme::class, $this->theme_id);
	}

	/**
	 * Get the condition name, used in the overview list
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_condition_name(): string {
		return $this->get_object_text_name(\Sgraffito_Condition::class, $this->sgraffito_condition_id);
	}

	/**
	 * Get the colour tone for this sgraffito's condition
	 *
	 * Maps the condition identifiers to a small semantic set used by the
	 * public badges: good, overpainted, polluted or demolished. Unknown
	 * conditions get a neutral tone.
	 *
	 * @access public
	 * @return string $tone
	 */
	public function get_condition_tone(): string {
		if (self::$condition_tones === null) {
			self::$condition_tones = [];

			$rows = Database::get()->get_all('SELECT id, identifier FROM sgraffito_condition');
			foreach ($rows as $row) {
				$identifier = strtolower((string) $row['identifier']);
				$tone = 'neutral';

				if (strpos($identifier, 'good') !== false || strpos($identifier, 'intact') !== false) {
					$tone = 'good';
				} elseif (strpos($identifier, 'over') !== false || strpos($identifier, 'restor') !== false) {
					$tone = 'overpainted';
				} elseif (strpos($identifier, 'pollut') !== false || strpos($identifier, 'damage') !== false) {
					$tone = 'polluted';
				} elseif (strpos($identifier, 'demol') !== false || strpos($identifier, 'lost') !== false) {
					$tone = 'demolished';
				}

				self::$condition_tones[(int) $row['id']] = $tone;
			}
		}

		return self::$condition_tones[(int) $this->sgraffito_condition_id] ?? 'neutral';
	}

	/**
	 * Get the placement name, used in the overview list
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_placement_name(): string {
		return $this->get_object_text_name(\Sgraffito_Placement::class, $this->sgraffito_placement_id);
	}

	/**
	 * Get a short public label for the buildings this sgraffito is in
	 *
	 * Skips buildings whose address visibility flag is off.
	 *
	 * @access public
	 * @return string $label
	 */
	public function get_public_buildings_label(): string {
		$labels = [];
		foreach ($this->get_buildings() as $building) {
			if (isset($building->address_visible) && (int) $building->address_visible !== 1) {
				continue;
			}

			if (!empty($building->city)) {
				$labels[] = $building->city;
			} else {
				$labels[] = trim($building->street . ' ' . $building->house_number);
			}
		}

		return implode(', ', array_unique(array_filter($labels)));
	}

	/**
	 * Get a short label for the buildings this sgraffito is in, used in the
	 * overview list
	 *
	 * @access public
	 * @return string $label
	 */
	public function get_buildings_label(): string {
		$labels = [];
		foreach ($this->get_buildings() as $building) {
			if (!empty($building->city)) {
				$labels[] = $building->city;
			} else {
				$labels[] = trim($building->street . ' ' . $building->house_number);
			}
		}

		return implode(', ', array_unique(array_filter($labels)));
	}

	/**
	 * Get sgraffiti that can be linked to a building or actor, with the data
	 * the link modal filters on
	 *
	 * @access public
	 * @param array $exclude_ids Ids that are already linked
	 * @return array $linkable
	 */
	public static function get_linkable_data(array $exclude_ids = []): array {
		$linkable = [];

		foreach (self::get_all() as $sgraffito) {
			if (in_array($sgraffito->id, $exclude_ids, true)) {
				continue;
			}

			$province_ids = [];
			$address = '';
			foreach ($sgraffito->get_buildings() as $building) {
				if (!empty($building->province_id)) {
					$province_ids[] = (int) $building->province_id;
				}
				if ($address === '') {
					$address = trim(implode(' ', array_filter([$building->street, $building->house_number, $building->city])));
				}
			}

			$label = $sgraffito->get_display_name();
			if ($address !== '') {
				$label .= ' - ' . $address;
			}

			$linkable[] = [
				'id' => $sgraffito->id,
				'label' => $label,
				'style_id' => (int) $sgraffito->style_id,
				'theme_id' => (int) $sgraffito->theme_id,
				'condition_id' => (int) $sgraffito->sgraffito_condition_id,
				'province_ids' => array_values(array_unique($province_ids)),
			];
		}

		return $linkable;
	}

	/**
	 * Get the buildings this sgraffito is attached to
	 *
	 * @access public
	 * @return array Building[]
	 */
	public function get_buildings(): array {
		$db = Database::get();
		$ids = $db->get_column('SELECT building_id FROM sgraffito_building WHERE sgraffito_id = ?', [$this->id]);

		$buildings = [];
		foreach ($ids as $id) {
			try {
				$building = \Building::get_by_id($id);
				if ($building->archived === null) {
					$buildings[] = $building;
				}
			} catch (\Exception $e) {
				// The linked building no longer exists, skip it
			}
		}

		return $buildings;
	}

	/**
	 * Attach a building to this sgraffito
	 *
	 * @access public
	 * @param Building $building
	 */
	public function add_building(\Building $building): void {
		if ($this->has_building($building)) {
			return;
		}

		$db = Database::get();
		$db->query('INSERT INTO sgraffito_building (sgraffito_id, building_id, created) VALUES (?, ?, NOW())', [$this->id, $building->id]);
	}

	/**
	 * Detach a building from this sgraffito
	 *
	 * @access public
	 * @param Building $building
	 */
	public function remove_building(\Building $building): void {
		$db = Database::get();
		$db->query('DELETE FROM sgraffito_building WHERE sgraffito_id = ? AND building_id = ?', [$this->id, $building->id]);
	}

	/**
	 * Check if a building is attached to this sgraffito
	 *
	 * @access public
	 * @param Building $building
	 * @return bool
	 */
	public function has_building(\Building $building): bool {
		$db = Database::get();
		return (int)$db->get_one('SELECT COUNT(*) FROM sgraffito_building WHERE sgraffito_id = ? AND building_id = ?', [$this->id, $building->id]) > 0;
	}

	/**
	 * Get the actors linked to this sgraffito
	 *
	 * @access public
	 * @return array Actor[]
	 */
	public function get_actors(): array {
		$db = Database::get();
		$ids = $db->get_column('SELECT actor_id FROM sgraffito_actor WHERE sgraffito_id = ?', [$this->id]);

		$actors = [];
		foreach ($ids as $id) {
			try {
				$actor = \Actor::get_by_id($id);
				if ($actor->archived === null) {
					$actors[] = $actor;
				}
			} catch (\Exception $e) {
				// The linked actor no longer exists, skip it
			}
		}

		return $actors;
	}

	/**
	 * Attach an actor to this sgraffito
	 *
	 * @access public
	 * @param Actor $actor
	 */
	public function add_actor(\Actor $actor): void {
		if ($this->has_actor($actor)) {
			return;
		}

		$db = Database::get();
		$db->query('INSERT INTO sgraffito_actor (sgraffito_id, actor_id, created) VALUES (?, ?, NOW())', [$this->id, $actor->id]);
	}

	/**
	 * Detach an actor from this sgraffito
	 *
	 * @access public
	 * @param Actor $actor
	 */
	public function remove_actor(\Actor $actor): void {
		$db = Database::get();
		$db->query('DELETE FROM sgraffito_actor WHERE sgraffito_id = ? AND actor_id = ?', [$this->id, $actor->id]);
	}

	/**
	 * Check if an actor is linked to this sgraffito
	 *
	 * @access public
	 * @param Actor $actor
	 * @return bool
	 */
	public function has_actor(\Actor $actor): bool {
		$db = Database::get();
		return (int)$db->get_one('SELECT COUNT(*) FROM sgraffito_actor WHERE sgraffito_id = ? AND actor_id = ?', [$this->id, $actor->id]) > 0;
	}
}
