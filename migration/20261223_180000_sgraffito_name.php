<?php

declare(strict_types=1);

/**
 * Add a name to sgraffiti
 *
 * A descriptive name makes a sgraffito recognisable in lists, links and the
 * search. It is a plain column, not translated object text: one name per
 * sgraffito, in whatever language the cataloguer chooses.
 */

use \Skeleton\Database\Database;

class Migration_20261223_180000_Sgraffito_Name extends \Skeleton\Database\Migration {

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		$exists = $db->get_one(
			'SELECT COUNT(*) FROM information_schema.columns
			 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
			['sgraffito', 'name']
		);

		if ((int) $exists === 0) {
			$db->query('ALTER TABLE `sgraffito` ADD `name` varchar(255) NULL AFTER `id`');
		}
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();

		$exists = $db->get_one(
			'SELECT COUNT(*) FROM information_schema.columns
			 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
			['sgraffito', 'name']
		);

		if ((int) $exists > 0) {
			$db->query('ALTER TABLE `sgraffito` DROP `name`');
		}
	}
}
