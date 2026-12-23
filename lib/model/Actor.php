<?php
/**
 * Actor class
 *
 * @author Roan Buysse <roan@tigron.be>
 */

use \Skeleton\Database\Database;

class Actor {
	use \Skeleton\Object\Model;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;
	use \Skeleton\Pager\Page;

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
				$sgraffiti[] = \Sgraffito::get_by_id($id);
			} catch (\Exception $e) {
				// The linked sgraffito no longer exists, skip it
			}
		}

		return $sgraffiti;
	}
}
