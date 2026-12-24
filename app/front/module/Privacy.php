<?php
/**
 * Public privacy policy page
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Privacy extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'privacy.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();
		$canonical_url = \Public_View::site_url('/privacy');

		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'WebPage',
			'name' => 'Privacy policy',
			'url' => $canonical_url,
			'description' => 'Privacy policy for the Sgraffito Belgium catalogue.',
		]]);
	}
}
