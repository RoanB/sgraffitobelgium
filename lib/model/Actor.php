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
