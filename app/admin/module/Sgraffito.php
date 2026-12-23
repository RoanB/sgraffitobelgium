<?php
/**
 * Web Module Administrative Sgraffito
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class Sgraffito extends Module {
	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = true;

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'sgraffito.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('sgraffito');
		$pager->add_sort_permission('figurative_decorative');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'figurative_decorative', 'type' => 'select', 'label' => 'Figurative / Decorative', 'choices' => ['figurative' => 'Figurative', 'decorative' => 'Decorative']],
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style', 'class' => 'Style'],
			['field' => 'theme_id', 'type' => 'select', 'label' => 'Theme', 'class' => 'Theme'],
			['field' => 'application_method_id', 'type' => 'select', 'label' => 'Application method', 'class' => 'Application_Method'],
			['field' => 'sgraffito_placement_id', 'type' => 'select', 'label' => 'Placement', 'class' => 'Sgraffito_Placement'],
			['field' => 'sgraffito_condition_id', 'type' => 'select', 'label' => 'Condition', 'class' => 'Sgraffito_Condition'],
			['field' => 'created', 'type' => 'daterange', 'label' => 'Created'],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}
}
