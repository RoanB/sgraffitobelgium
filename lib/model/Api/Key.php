<?php
/**
 * API key model
 *
 * Admin-managed API keys for the public OpenAPI application. Only a SHA-256
 * hash and a short display prefix are stored; the full key is shown once
 * when it is generated.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Api_Key {
	use \Skeleton\Object\Model;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;
	use \Skeleton\Pager\Page;

	/**
	 * Prefix used for generated API keys
	 *
	 * @access public
	 * @var string KEY_PREFIX
	 */
	public const KEY_PREFIX = 'sg_';

	/**
	 * Generate a new secret key and store its hash and display prefix
	 *
	 * @access public
	 * @return string $secret Plaintext secret key
	 */
	public function generate_key(): string {
		$secret = self::KEY_PREFIX . bin2hex(random_bytes(24));
		$this->key_hash = hash('sha256', $secret);
		$this->key_prefix = substr($secret, 0, 10);
		return $secret;
	}

	/**
	 * Get the short display prefix of this key
	 *
	 * @access public
	 * @return string $prefix
	 */
	public function get_masked_key(): string {
		$prefix = trim((string) $this->key_prefix);
		if ($prefix === '') {
			return '';
		}

		return $prefix . '...';
	}

	/**
	 * Check whether an API key is valid and active
	 *
	 * @access public
	 * @param string $key Plaintext API key
	 * @return bool $valid
	 */
	public static function is_valid_key(string $key): bool {
		if (strlen($key) < 24) {
			return false;
		}

		$db = Database::get();
		$id = $db->get_one(
			'SELECT id FROM api_key WHERE key_hash = ? AND archived IS NULL',
			[hash('sha256', $key)]
		);

		return $id !== null;
	}

	/**
	 * Check whether any active API key exists
	 *
	 * @access public
	 * @return bool $exists
	 */
	public static function has_active_keys(): bool {
		$db = Database::get();
		$count = $db->get_one('SELECT COUNT(*) FROM api_key WHERE archived IS NULL');

		return (int) $count > 0;
	}
}
