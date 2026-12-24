<?php
/**
 * Public map
 *
 * Interactive map of the buildings that hold sgraffiti. The building data is
 * fetched from the JSON endpoint in Map/Data.php and filtered in the browser.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Map extends Module {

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
	protected ?string $template = 'map.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();

		$template->assign('provinces', \Public_View::taxonomy_options('province', 'Province'));
		$template->assign('building_types', \Public_View::taxonomy_options('building_type', 'Building_Type'));
		$template->assign('styles', \Public_View::taxonomy_options('style', 'Style'));

		$is_full = $this->template === 'map/full.twig';
		$canonical_path = $is_full ? '/map/full' : '/map';
		$canonical_url = \Public_View::site_url($canonical_path);
		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'WebPage',
			'name' => 'Sgraffito map of Belgium',
			'url' => $canonical_url,
			'description' => 'Map of buildings with sgraffiti in Belgium.',
		]]);
	}
}
