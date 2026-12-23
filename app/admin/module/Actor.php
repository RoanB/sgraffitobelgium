<?php
/**
 * Web Module Administrative Actor
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class Actor extends Module {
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
	protected ?string $template = 'actor.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('actor');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);
		$pager->add_sort_permission('firstname');
		$pager->add_sort_permission('lastname');
		$pager->add_sort_permission('birth_date');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'actor_role_id', 'type' => 'select', 'label' => 'Role', 'class' => 'Actor_Role'],
			['field' => 'actor_functionality_id', 'type' => 'select', 'label' => 'Functionality', 'class' => 'Actor_Functionality'],
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style', 'class' => 'Style'],
			['field' => 'sgraffito_id', 'type' => 'multiselect', 'label' => 'Sgraffiti', 'class' => 'Sgraffito',
				'join_table' => 'sgraffito_actor', 'join_remote_id' => 'actor_id', 'join_local_field' => 'actor.id',
				'condition_field' => 'sgraffito_actor.sgraffito_id'],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}
}
