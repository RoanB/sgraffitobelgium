<?php
/**
 * Sgraffito class
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Building {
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
	 * Get a human readable name for this building
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_display_name(): string {
		$name = trim((string) $this->name);
		if ($name !== '') {
			return $name;
		}

		$address = trim(implode(' ', array_filter([$this->street, $this->house_number, $this->city])));
		if ($address !== '') {
			return $address;
		}

		return '#' . $this->id;
	}

	/**
	 * Get the public display name of this building
	 *
	 * Never falls back to the address when the address visibility flag is off.
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_public_name(): string {
		return \Public_View::building_name($this);
	}

	/**
	 * Get the public path of this building
	 *
	 * @access public
	 * @return string $path
	 */
	public function get_public_path(): string {
		return '/building/' . (int) $this->id . '-' . \Public_View::slugify(\Public_View::building_name($this));
	}

	/**
	 * Get navigation links for this building's public address
	 *
	 * Empty when the address is not public or there is neither an address nor
	 * usable coordinates.
	 *
	 * @access public
	 * @return array $links Provider name => URL
	 */
	public function get_navigation_links(): array {
		$address = \Public_View::building_address($this);
		if ($address === '') {
			return [];
		}

		return \Public_View::navigation_links($this->latitude, $this->longitude, $address);
	}

	/**
	 * Get the translated name of this building's type
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_type_name(): string {
		return \Util::get_object_text_name(\Building_Type::class, $this->building_type_id);
	}

	/**
	 * Get the Tabler icon of this building's type
	 *
	 * Falls back to the generic building icon when no type is set or the
	 * configured icon is empty.
	 *
	 * @access public
	 * @return string $icon
	 */
	public function get_type_icon(): string {
		if (empty($this->building_type_id)) {
			return 'building';
		}

		try {
			$building_type = \Building_Type::get_by_id($this->building_type_id);
		} catch (\Exception $e) {
			return 'building';
		}

		return $building_type->get_icon();
	}

	/**
	 * Get the label used in dropdowns: the name followed by the type
	 *
	 * @access public
	 * @return string $label
	 */
	public function get_option_label(): string {
		$label = $this->get_display_name();
		$type = $this->get_type_name();

		if ($type !== '') {
			$label .= ' - ' . $type;
		}

		return $label;
	}

	/**
	 * Get the address if it may be shown publicly
	 *
	 * @access public
	 * @return string $address
	 */
	public function get_public_address(): string {
		return \Public_View::building_address($this);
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
	 * Find the ids of buildings matching a free-text search
	 *
	 * Every word must match somewhere: the building's own columns, its
	 * object text in any language, the taxonomy objects it points at, or a
	 * sgraffito attached to it.
	 *
	 * @access public
	 * @param string $search Free-text search
	 * @return array $ids Matching building ids
	 */
	public static function search_ids(string $search): array {
		$db = Database::get();
		$words = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

		if ($words === false || count($words) === 0) {
			return [];
		}

		$text_sources = [
			['Building', 'b.id'],
			['Province', 'b.province_id'],
			['Building_Type', 'b.building_type_id'],
			['Country', 'b.country_id'],
		];

		$word_clauses = [];
		$params = [];

		foreach ($words as $word) {
			$escaped_word = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
			$like = '%' . $escaped_word . '%';

			$clauses = [];
			$clauses[] = 'b.id = ?';
			$params[] = $word;

			$building_fields = ['b.name', 'b.build_year', 'b.street', 'b.house_number', 'b.zip', 'b.city'];
			foreach ($building_fields as $building_field) {
				$clauses[] = $building_field . ' LIKE ?';
				$params[] = $like;
			}

			foreach ($text_sources as $text_source) {
				list($classname, $object_id_expression) = $text_source;
				$clauses[] = 'EXISTS (SELECT 1 FROM object_text ot
					WHERE ot.classname = ?
					  AND ot.object_id = ' . $object_id_expression . '
					  AND ot.content LIKE ?)';
				$params[] = $classname;
				$params[] = $like;
			}

			$clauses[] = 'EXISTS (SELECT 1 FROM sgraffito_building sb
				JOIN sgraffito s ON s.id = sb.sgraffito_id
				WHERE sb.building_id = b.id AND s.name LIKE ?)';
			$params[] = $like;

			$word_clauses[] = '(' . implode(' OR ', $clauses) . ')';
		}

		$sql = 'SELECT DISTINCT b.id
			FROM building b
			WHERE b.archived IS NULL
			  AND ' . implode(' AND ', $word_clauses) . '
			ORDER BY b.id';

		return $db->get_column($sql, $params);
	}

	/**
	 * Get the sgraffiti attached to this building
	 *
	 * @access public
	 * @return array Sgraffito[]
	 */
	public function get_sgraffiti(): array {
		$db = Database::get();
		$ids = $db->get_column('SELECT sgraffito_id FROM sgraffito_building WHERE building_id = ?', [$this->id]);

		$sgraffiti = [];
		foreach ($ids as $id) {
			try {
				$sgraffito = \Sgraffito::get_by_id($id);
				if ($sgraffito->archived === null) {
					$sgraffiti[] = $sgraffito;
				}
			} catch (\Exception $e) {
				// The linked sgraffito no longer exists, skip it
			}
		}

		return $sgraffiti;
	}
}
