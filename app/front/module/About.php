<?php
/**
 * Public about page
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class About extends Module {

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
	protected ?string $template = 'about.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();
		$canonical_url = \Public_View::site_url('/about');

		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'AboutPage',
			'name' => 'About Sgraffito Belgium',
			'url' => $canonical_url,
			'description' => 'About Sgraffito Belgium, the catalogue and the sgraffito technique.',
		]]);
	}
}
