<?php

declare(strict_types=1);

/**
 * API key security scheme
 *
 * Reads the configured keys from the application config. Keys are configured
 * with a name and description per client application:
 *
 * 'api_keys' => [
 *     'secret-key' => [
 *         'name' => 'Client application',
 *         'description' => 'Purpose of this integration',
 *     ],
 * ]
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
			'description' => 'API key configured per client application with name and description.',
		];
	}

	/**
	 * Validate the API key
	 *
	 * When no keys are configured the starter API remains open. Once keys are
	 * configured, a matching X-Api-Key header or api_key query parameter is
	 * required.
	 *
	 * @access public
	 * @throws \App\Api\Exception\Unauthorized
	 */
	public function handle() {
		$config = \Skeleton\Core\Application::get()->config;
		$keys = [];
		if (isset($config->api_keys) === true && is_array($config->api_keys) === true) {
			$keys = $config->api_keys;
		}

		if (count($keys) === 0) {
			return;
		}

		$provided = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? $_GET['key'] ?? null;
		if (is_string($provided) === false || $provided === '') {
			throw new \App\Api\Exception\Unauthorized('Missing API key');
		}

		foreach ($keys as $key => $metadata) {
			$value = null;
			if (is_int($key) === true && is_array($metadata) === true && isset($metadata['key']) === true) {
				$value = (string) $metadata['key'];
			} elseif (is_string($key) === true) {
				$value = $key;
			}

			if ($value === null || $value === '') {
				continue;
			}

			if (hash_equals($value, $provided) === true) {
				return;
			}
		}

		throw new \App\Api\Exception\Unauthorized('Invalid API key');
	}
}
