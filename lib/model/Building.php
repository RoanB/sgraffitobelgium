<?php
/**
 * Sgraffito class
 *
 * @author Roan Buysse <roan@tigron.be>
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
	 * Get the translated name of this building's type
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_type_name(): string {
		return \Util::get_object_text_name(\Building_Type::class, $this->building_type_id);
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
