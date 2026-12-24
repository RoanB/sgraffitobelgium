<?php
/**
 * Public contact page
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Contact extends Module {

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
	protected ?string $template = 'contact.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();
		$canonical_url = \Public_View::site_url('/contact');

		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'ContactPage',
			'name' => 'Contact',
			'url' => $canonical_url,
			'description' => 'Contact the Sgraffito Belgium catalogue.',
		]]);
	}
}
