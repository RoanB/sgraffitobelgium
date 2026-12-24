<?php
/**
 * Object Picture class
 *
 * Gallery pictures attached to another object (sgraffito, building or actor),
 * stored in the object_picture table.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Object_Picture {
	use \Skeleton\Object\Model;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;

	/**
	 * Get all gallery pictures of an object
	 *
	 * @access public
	 * @param mixed $object Any model object with an id
	 * @return array Object_Picture[]
	 */
	public static function get_by_object($object): array {
		$db = Database::get();
		$rows = $db->get_all('SELECT * FROM object_picture WHERE classname = ? AND object_id = ?', [get_class($object), $object->id]);

		$object_pictures = [];
		foreach ($rows as $row) {
			$object_picture = new self();
			$object_picture->id = $row['id'];
			$object_picture->details = $row;
			$object_pictures[] = $object_picture;
		}

		return $object_pictures;
	}

	/**
	 * Attach a picture to an object and keep the file permanently
	 *
	 * @access public
	 * @param mixed $object Any model object with an id
	 * @param int $picture_id Picture id
	 * @return Object_Picture The created link
	 */
	public static function add_to_object($object, int $picture_id): self {
		$db = Database::get();
		$db->query('INSERT INTO object_picture (classname, object_id, picture_id, created) VALUES (?, ?, ?, NOW())', [get_class($object), $object->id, $picture_id]);

		// Keep the uploaded file, it is now permanently attached
		\Util::cancel_picture_expiration($picture_id);

		$object_picture = new self($db->get_insert_id('object_picture', 'id'));
		return $object_picture;
	}
}
