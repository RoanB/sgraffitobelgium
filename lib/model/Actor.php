<?php
/**
 * Actor class
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Actor {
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
	 * Get a human readable name for this actor
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_display_name(): string {
		$name = trim($this->firstname . ' ' . $this->lastname);
		if ($name !== '') {
			return $name;
		}

		return '#' . $this->id;
	}

	/**
	 * Get the public path of this actor
	 *
	 * @access public
	 * @return string $path
	 */
	public function get_public_path(): string {
		return '/actor/' . (int) $this->id . '-' . \Public_View::slugify($this->get_display_name());
	}

	/**
	 * Get the translated name of this actor's role
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_role_name(): string {
		return \Util::get_object_text_name(\Actor_Role::class, $this->actor_role_id);
	}

	/**
	 * Get the label used in dropdowns: the name followed by the role
	 *
	 * @access public
	 * @return string $label
	 */
	public function get_option_label(): string {
		$label = $this->get_display_name();
		$role = $this->get_role_name();

		if ($role !== '') {
			$label .= ' - ' . $role;
		}

		return $label;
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
	 * Find the ids of actors matching a free-text search
	 *
	 * Every word must match somewhere: the actor's own columns, its object
	 * text in any language, the taxonomy objects it points at, or a
	 * sgraffito linked to it.
	 *
	 * @access public
	 * @param string $search Free-text search
	 * @return array $ids Matching actor ids
	 */
	public static function search_ids(string $search): array {
		$db = Database::get();
		$words = preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY);

		if ($words === false || count($words) === 0) {
			return [];
		}

		$text_sources = [
			['Actor', 'a.id'],
			['Actor_Role', 'a.actor_role_id'],
			['Actor_Functionality', 'a.actor_functionality_id'],
			['Style', 'a.style_id'],
		];

		$word_clauses = [];
		$params = [];

		foreach ($words as $word) {
			$escaped_word = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
			$like = '%' . $escaped_word . '%';

			$clauses = [];
			$clauses[] = 'a.id = ?';
			$params[] = $word;

			$actor_fields = ['a.firstname', 'a.lastname', 'a.birth_date', 'a.death_date'];
			foreach ($actor_fields as $actor_field) {
				$clauses[] = $actor_field . ' LIKE ?';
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

			$clauses[] = 'EXISTS (SELECT 1 FROM sgraffito_actor sa
				JOIN sgraffito s ON s.id = sa.sgraffito_id
				WHERE sa.actor_id = a.id AND s.name LIKE ?)';
			$params[] = $like;

			$word_clauses[] = '(' . implode(' OR ', $clauses) . ')';
		}

		$sql = 'SELECT DISTINCT a.id
			FROM actor a
			WHERE a.archived IS NULL
			  AND ' . implode(' AND ', $word_clauses) . '
			ORDER BY a.id';

		return $db->get_column($sql, $params);
	}

	/**
	 * Get the sgraffiti linked to this actor
	 *
	 * @access public
	 * @return array Sgraffito[]
	 */
	public function get_sgraffiti(): array {
		$db = Database::get();
		$ids = $db->get_column('SELECT sgraffito_id FROM sgraffito_actor WHERE actor_id = ?', [$this->id]);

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
