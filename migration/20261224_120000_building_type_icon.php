<?php

declare(strict_types=1);

/**
 * Configurable Tabler icon per building type
 *
 * Adds an icon column to building_type so the admin can assign a Tabler icon
 * to every building type. The icon is used on the public map pins, the map
 * detail panel and the building pages. Existing seeded types get a sensible
 * default, every other type falls back to the generic building icon.
 */

use \Skeleton\Database\Database;

class Migration_20261224_120000_Building_Type_Icon extends \Skeleton\Database\Migration {

	/**
	 * Default icon per known building type identifier
	 *
	 * @var array $icons
	 */
	private static array $icons = [
		'townhouse' => 'home',
		'school' => 'school',
		'church' => 'building-church',
		'warehouse' => 'building-warehouse',
	];

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		if ($this->column_exists('building_type', 'icon') === false) {
			$db->query('ALTER TABLE `building_type` ADD `icon` varchar(64) NULL AFTER `identifier`');
		}

		$db->query("UPDATE `building_type` SET `icon` = 'building' WHERE `icon` IS NULL OR `icon` = ''");

		foreach (self::$icons as $identifier => $icon) {
			$db->query('UPDATE `building_type` SET `icon` = ? WHERE `identifier` = ?', [$icon, $identifier]);
		}
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();

		if ($this->column_exists('building_type', 'icon')) {
			$db->query('ALTER TABLE `building_type` DROP `icon`');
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
