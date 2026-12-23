<?php
/**
 * Web Module Administrative Sgraffito Condition
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module\Sgraffito;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class Condition extends Module {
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
	protected ?string $template = 'sgraffito/condition.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('sgraffito_condition');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);
		$pager->add_sort_permission('identifier');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}
}
