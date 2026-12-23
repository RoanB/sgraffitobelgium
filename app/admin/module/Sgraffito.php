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
		$pager->add_sort_permission('name');
		$pager->add_sort_permission('figurative_decorative');
		$pager->add_sort_permission('created');
		$pager->add_sort_permission('get_style_name');
		$pager->add_sort_permission('get_condition_name');

		// Archived records are deleted from the admin's point of view
		$pager->add_condition('archived', 'IS', null);

		// Extensive free-text search: the term is matched against every
		// related object by Sgraffito::search_ids()
		$search = '';
		if (isset($_POST['search'])) {
			$search = trim((string) $_POST['search']);
			$_SESSION['sgraffito_search'] = $search;
		} elseif (isset($_SESSION['sgraffito_search'])) {
			$search = (string) $_SESSION['sgraffito_search'];
		}

		if ($search !== '') {
			$pager->add_condition('id', 'IN', \Sgraffito::search_ids($search));
		}

		// Typed filters
		$pager_filters = \List_Filter::apply($pager, [
			['field' => 'figurative_decorative', 'type' => 'select', 'label' => 'Figurative / Decorative', 'choices' => ['figurative' => 'Figurative', 'decorative' => 'Decorative']],
			['field' => 'style_id', 'type' => 'select', 'label' => 'Style', 'class' => 'Style'],
			['field' => 'theme_id', 'type' => 'select', 'label' => 'Theme', 'class' => 'Theme'],
			['field' => 'application_method_id', 'type' => 'select', 'label' => 'Application method', 'class' => 'Application_Method'],
			['field' => 'sgraffito_placement_id', 'type' => 'select', 'label' => 'Placement', 'class' => 'Sgraffito_Placement'],
			['field' => 'sgraffito_condition_id', 'type' => 'select', 'label' => 'Condition', 'class' => 'Sgraffito_Condition'],
			['field' => 'actor_id', 'type' => 'multiselect', 'label' => 'Actors', 'class' => 'Actor',
				'join_table' => 'sgraffito_actor', 'join_remote_id' => 'sgraffito_id', 'join_local_field' => 'sgraffito.id',
				'condition_field' => 'sgraffito_actor.actor_id'],
			['field' => 'building_id', 'type' => 'multiselect', 'label' => 'Buildings', 'class' => 'Building',
				'join_table' => 'sgraffito_building', 'join_remote_id' => 'sgraffito_id', 'join_local_field' => 'sgraffito.id',
				'condition_field' => 'sgraffito_building.building_id'],
		]);

		$pager->page();

		$template = Template::get();
		$template->assign('pager', $pager);
		$template->assign('pager_filters', $pager_filters);
		$template->assign('search', $search);
	}
}
