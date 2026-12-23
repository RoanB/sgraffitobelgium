<?php
/**
 * CSRF token helper
 *
 * A single token per session, validated on every POST request by the module
 * bootstrap event. Forms submit it as a hidden csrf_token field (injected by
 * base.js) and AJAX requests send it as an X-Csrf-Token header.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

class Csrf {

	/**
	 * Get the session token, creating it on first use
	 *
	 * @access public
	 * @return string
	 */
	public static function get_token(): string {
		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	/**
	 * Validate a submitted token against the session token
	 *
	 * @access public
	 * @param ?string $token Token from the request
	 * @return bool
	 */
	public static function validate(?string $token): bool {
		if ($token === null || empty($_SESSION['csrf_token'])) {
			return false;
		}

		return hash_equals($_SESSION['csrf_token'], $token);
	}

}
