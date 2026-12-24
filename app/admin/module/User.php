<?php
/**
 * Web Module Administrative User
 *
 * Only accessible for administrators.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class User extends Module {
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
	protected ?string $template = 'user.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('user');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);
		$pager->add_sort_permission('email');
		$pager->add_sort_permission('firstname');
		$pager->add_sort_permission('lastname');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'admin', 'type' => 'select', 'label' => 'Administrator', 'choices' => [1 => 'Yes', 0 => 'No']],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}

	/**
	 * Only administrators can manage users
	 *
	 * @access public
	 * @return bool
	 */
	public function secure(): bool {
		return (bool) ($_SESSION['user']->admin ?? false);
	}
}
