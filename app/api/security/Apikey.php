<?php

declare(strict_types=1);

/**
 * API key security scheme
 *
 * API keys are managed in the admin interface at /admin/api/key. Each key is
 * stored as a SHA-256 hash with a name, description and short display prefix.
 * Every client application gets its own key so access can be revoked
 * independently.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Security;

class Apikey extends \Skeleton\Application\Api\Security\Http {

	/**
	 * Get the security scheme name
	 *
	 * @access public
	 * @return string $name
	 */
	public function get_name() {
		return 'api_key';
	}

	/**
	 * Get the security scheme type
	 *
	 * @access public
	 * @return string $type
	 */
	public function get_type() {
		return 'apiKey';
	}

	/**
	 * Get the OpenAPI security scheme schema
	 *
	 * @access public
	 * @return array $schema
	 */
	public function get_schema() {
		return [
			'type' => 'apiKey',
			'in' => 'header',
			'name' => 'X-Api-Key',
			'description' => 'API key managed in the admin interface for a client application.',
		];
	}

	/**
	 * Validate the API key
	 *
	 * When no active keys exist in the admin interface the starter API remains
	 * open. Once at least one key exists, a matching X-Api-Key header or
	 * api_key query parameter is required.
	 *
	 * @access public
	 * @throws \App\Api\Exception\Unauthorized
	 */
	public function handle() {
		if (\Api_Key::has_active_keys() === false) {
			return;
		}

		$provided = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? $_GET['key'] ?? null;
		if (is_string($provided) === false || $provided === '') {
			throw new \App\Api\Exception\Unauthorized('Missing API key');
		}

		if (\Api_Key::is_valid_key($provided) === true) {
			return;
		}

		throw new \App\Api\Exception\Unauthorized('Invalid API key');
	}
}
