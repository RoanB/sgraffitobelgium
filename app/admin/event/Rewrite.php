<?php

declare(strict_types=1);

/**
 * Rewrite event
 *
 * Extends the default HTML reverse rewriting with server-side CSRF token
 * injection. Every rendered form gets a hidden csrf_token field appended
 * directly after its opening tag, so submitting never depends on JavaScript.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Admin\Event;

class Rewrite extends \Skeleton\Application\Web\Event\Rewrite {

	/**
	 * Reverse rewrite the HTML and inject the CSRF token in every form
	 *
	 * @access public
	 * @param string $html
	 * @return string $html
	 */
	public function reverse(string $html): string {
		$html = parent::reverse($html);

		$token = \Csrf::get_token();

		$html = preg_replace_callback(
			'/<form\b[^>]*>/i',
			function ($matches) use ($token) {
				return $matches[0] . "\n" . '<input type="hidden" name="csrf_token" value="' . $token . '" />' . "\n";
			},
			$html
		);

		return $html;
	}
}
