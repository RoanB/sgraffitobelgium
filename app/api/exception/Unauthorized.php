<?php

declare(strict_types=1);

/**
 * Unauthorized API exception
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Api\Exception;

class Unauthorized extends \Skeleton\Application\Api\Exception {

	/**
	 * HTTP status code
	 *
	 * @access protected
	 * @var int $code
	 */
	protected $code = 401;

	/**
	 * HTTP status message
	 *
	 * @access protected
	 * @var string $message
	 */
	protected $message = 'Unauthorized';

	/**
	 * Constructor
	 *
	 * @access public
	 * @param string $message Error message
	 */
	public function __construct(string $message = 'Invalid or missing API key') {
		$this->body = [ 'error' => $message ];
	}
}
