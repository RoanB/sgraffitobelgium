<?php
/**
 * Fullscreen map
 *
 * Edge-to-edge variant of the public map: floating filters, a result drawer
 * and a native fullscreen toggle. It reuses the display logic, the data
 * endpoint and the javascript of the classic map.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module\Map;

class Full extends \App\Front\Module\Map {

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'map/full.twig';
}
