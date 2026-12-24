<?php

declare(strict_types=1);

/**
 * Admin-managed API keys
 *
 * Creates the api_key table for keys managed in the admin interface. The
 * full key is never stored; only a SHA-256 hash and a short prefix are kept.
 */

use \Skeleton\Database\Database;

class Migration_20261224_140000_Api_Keys extends \Skeleton\Database\Migration {

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		if ($this->table_exists('api_key') === true) {
			return;
		}

		$db->query("
			CREATE TABLE `api_key` (
				`id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
				`name` varchar(128) NOT NULL,
				`description` text NULL,
				`key_hash` varchar(64) NOT NULL,
				`key_prefix` varchar(16) NOT NULL,
				`created` datetime NOT NULL,
				`updated` datetime NULL,
				`archived` datetime NULL,
				UNIQUE KEY `key_hash` (`key_hash`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
		");
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();
		if ($this->table_exists('api_key') === true) {
			$db->query('DROP TABLE `api_key`');
		}
	}

	/**
	 * Check whether a table exists
	 *
	 * @access private
	 * @param string $table Table name
	 * @return bool $exists
	 */
	private function table_exists(string $table): bool {
		$db = Database::get();
		$count = $db->get_one(
			'SELECT COUNT(*) FROM information_schema.tables
			 WHERE table_schema = DATABASE() AND table_name = ?',
			[$table]
		);

		return (int) $count > 0;
	}
}
