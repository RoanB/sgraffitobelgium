<?php

declare(strict_types=1);

/**
 * Shared base for IIIF modules
 *
 * IIIF endpoints are public JSON/XML-like API responses without templates.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module;

abstract class Base extends \Skeleton\Application\Web\Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * No template, the module outputs JSON
	 *
	 * @access protected
	 * @var string|null $template
	 */
	protected ?string $template = null;

	/**
	 * Send a JSON-LD response
	 *
	 * @access protected
	 * @param array $data Response data
	 * @param int $status HTTP status code
	 * @param string $content_type Content-Type header value
	 */
	protected function send_json(array $data, int $status = 200, string $content_type = 'application/ld+json; charset=utf-8'): void {
		http_response_code($status);
		header('Content-Type: ' . $content_type);
		header('Cache-Control: public, max-age=300');

		$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false) {
			$json = '{}';
		}

		echo $json;
		exit;
	}

	/**
	 * Send a JSON error response
	 *
	 * @access protected
	 * @param int $status HTTP status code
	 * @param string $message Error message
	 */
	protected function error_json(int $status, string $message): void {
		http_response_code($status);
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode([ 'error' => $message ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		exit;
	}

	/**
	 * Send a 404 JSON response
	 *
	 * @access protected
	 * @param string $message Error message
	 */
	protected function not_found(string $message = 'Not found'): void {
		$this->error_json(404, $message);
	}
}
