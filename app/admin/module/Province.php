<?php
/**
 * Web Module Administrative Province
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class Province extends Module {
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
	protected ?string $template = 'province.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('province');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);
		$pager->add_sort_permission('identifier');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'country_id', 'type' => 'select', 'label' => 'Country', 'class' => 'Country', 'only_used' => true],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}
}
