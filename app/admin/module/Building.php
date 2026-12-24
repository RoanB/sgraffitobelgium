<?php
/**
 * Web Module Administrative Building
 *
 * @author Roan Buysse <roan@tigron.be>
 */

namespace App\Admin\Module;

use \Skeleton\Application\Web\Template;
use \Skeleton\Application\Web\Module;
use \Skeleton\Pager\Web\Pager;

class Building extends Module {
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
	protected ?string $template = 'building.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$pager = new Pager('building');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);
		$pager->add_sort_permission('name');
		$pager->add_sort_permission('city');
		$pager->add_sort_permission('street');
		$pager->add_sort_permission('created');

		if (isset($_POST['search'])) {
			$pager->set_search($_POST['search']);
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'building_type_id', 'type' => 'select', 'label' => 'Building type', 'class' => 'Building_Type'],
			['field' => 'address_visible', 'type' => 'select', 'label' => 'Address visibility', 'choices' => ['1' => 'Visible', '0' => 'Hidden']],
			['field' => 'country_id', 'type' => 'select', 'label' => 'Country', 'class' => 'Country', 'only_used' => true],
			['field' => 'province_id', 'type' => 'select', 'label' => 'Province', 'class' => 'Province'],
			['field' => 'sgraffito_id', 'type' => 'multiselect', 'label' => 'Sgraffiti', 'class' => 'Sgraffito',
				'join_table' => 'sgraffito_building', 'join_remote_id' => 'building_id', 'join_local_field' => 'building.id',
				'condition_field' => 'sgraffito_building.sgraffito_id'],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
	}
}
