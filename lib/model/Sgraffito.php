<?php
/**
 * Sgraffito class
 *
 * @author Roan Buysse <roan@tigron.be>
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
	private static $object_text_fields = [ 'notes' ];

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
				$buildings[] = \Building::get_by_id($id);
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
				$actors[] = \Actor::get_by_id($id);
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
