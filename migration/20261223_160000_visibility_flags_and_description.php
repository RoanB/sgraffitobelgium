<?php

declare(strict_types=1);

/**
 * Visibility flags for the public front and extra text fields
 *
 * Adds a visibility flag per public-facing text field so the admin decides
 * what the public front application may show. Notes are hidden by default,
 * descriptions are visible by default. Buildings also get a flag for their
 * address.
 *
 * The notes and description content itself is stored through object_text
 * (skeleton-i18n), so no columns are needed for the text: the models only
 * have to declare the labels in their $object_text_fields.
 */

use \Skeleton\Database\Database;

class Migration_20261223_160000_Visibility_Flags_And_Description extends \Skeleton\Database\Migration {

	/**
	 * Columns to add: table => column => definition
	 *
	 * @var array $columns
	 */
	private static array $columns = [
		'sgraffito' => [
			'notes_visible' => 'tinyint(1) NOT NULL DEFAULT 0',
			'description_visible' => 'tinyint(1) NOT NULL DEFAULT 1',
		],
		'building' => [
			'address_visible' => 'tinyint(1) NOT NULL DEFAULT 1',
			'notes_visible' => 'tinyint(1) NOT NULL DEFAULT 0',
			'description_visible' => 'tinyint(1) NOT NULL DEFAULT 1',
		],
		'actor' => [
			'notes_visible' => 'tinyint(1) NOT NULL DEFAULT 0',
			'description_visible' => 'tinyint(1) NOT NULL DEFAULT 1',
		],
	];

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		foreach (self::$columns as $table => $columns) {
			foreach ($columns as $column => $definition) {
				if ($this->column_exists($table, $column)) {
					continue;
				}

				$db->query('ALTER TABLE `' . $table . '` ADD `' . $column . '` ' . $definition);
			}
		}
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();

		foreach (self::$columns as $table => $columns) {
			foreach ($columns as $column => $definition) {
				if ($this->column_exists($table, $column) === false) {
					continue;
				}

				$db->query('ALTER TABLE `' . $table . '` DROP `' . $column . '`');
			}
		}
	}

	/**
	 * Check whether a column already exists
	 *
	 * @access private
	 * @param string $table
	 * @param string $column
	 * @return bool
	 */
	private function column_exists(string $table, string $column): bool {
		$db = Database::get();
		$count = $db->get_one(
			'SELECT COUNT(*) FROM information_schema.columns
			 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
			[$table, $column]
		);

		return (int) $count > 0;
	}
}
