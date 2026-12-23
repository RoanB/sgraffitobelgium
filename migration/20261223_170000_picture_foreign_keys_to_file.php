<?php

declare(strict_types=1);

/**
 * Point the picture_id foreign keys to the file table
 *
 * The application stores the id of a picture as the id of its file: the
 * Skeleton file-picture package treats a Picture as a File (its id is the file
 * id) and keeps the row in the `picture` table only for resize metadata,
 * keyed by file_id. The original schema pointed picture_id at picture.id
 * instead, which rejects every real reference as soon as the two tables
 * diverge (picture.id is a separate auto-increment).
 *
 * This migration re-targets the foreign keys of building.picture_id,
 * sgraffito.picture_id, actor.picture_id and object_picture.picture_id to
 * file.id. Constraint names are looked up instead of hardcoded.
 */

use \Skeleton\Database\Database;

class Migration_20261223_170000_Picture_Foreign_Keys_To_File extends \Skeleton\Database\Migration {

	/**
	 * Tables whose picture_id must reference the file table
	 *
	 * @var array $tables
	 */
	private static array $tables = [ 'building', 'sgraffito', 'actor', 'object_picture' ];

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$this->retarget('picture', 'file');
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$this->retarget('file', 'picture');
	}

	/**
	 * Drop the picture_id foreign keys pointing at $from and re-add them
	 * pointing at $to.
	 *
	 * @access private
	 * @param string $from Currently referenced table
	 * @param string $to Table to reference instead
	 */
	private function retarget(string $from, string $to): void {
		$db = Database::get();

		$constraints = $db->get_all(
			'SELECT CONSTRAINT_NAME, TABLE_NAME
			 FROM information_schema.KEY_COLUMN_USAGE
			 WHERE TABLE_SCHEMA = DATABASE()
			   AND COLUMN_NAME = ?
			   AND REFERENCED_TABLE_NAME = ?',
			['picture_id', $from]
		);

		foreach ($constraints as $constraint) {
			if (in_array($constraint['TABLE_NAME'], self::$tables, true) === false) {
				continue;
			}

			$db->query('ALTER TABLE `' . $constraint['TABLE_NAME'] . '` DROP FOREIGN KEY `' . $constraint['CONSTRAINT_NAME'] . '`');
		}

		foreach (self::$tables as $table) {
			$exists = $db->get_one(
				'SELECT COUNT(*)
				 FROM information_schema.KEY_COLUMN_USAGE
				 WHERE TABLE_SCHEMA = DATABASE()
				   AND TABLE_NAME = ?
				   AND COLUMN_NAME = ?
				   AND REFERENCED_TABLE_NAME = ?',
				[$table, 'picture_id', $to]
			);

			if ((int) $exists > 0) {
				continue;
			}

			// file.id is int unsigned, picture.id is a signed int: the column
			// must match the referenced column exactly for a foreign key
			$nullability = $db->get_one(
				'SELECT IS_NULLABLE
				 FROM information_schema.COLUMNS
				 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
				[$table, 'picture_id']
			);
			$null = $nullability === 'YES' ? 'NULL' : 'NOT NULL';
			$type = $to === 'file' ? 'int unsigned' : 'int';
			$db->query('ALTER TABLE `' . $table . '` MODIFY `picture_id` ' . $type . ' ' . $null);

			$db->query(
				'ALTER TABLE `' . $table . '`
				 ADD CONSTRAINT `' . $table . '_picture_id_foreign`
				 FOREIGN KEY (`picture_id`) REFERENCES `' . $to . '` (`id`)'
			);
		}
	}
}
