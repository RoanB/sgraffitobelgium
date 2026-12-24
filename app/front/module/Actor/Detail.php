<?php
/**
 * Public actor detail
 *
 * Read-only view of one actor with their role, functionality, dates and the
 * sgraffiti linked to them.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module\Actor;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Detail extends Module {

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
	protected ?string $template = 'actor/detail.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();

		$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
		$id = (int) ($_GET['id'] ?? 0);
		if ($id === 0 && $slug !== '') {
			$id = \Public_View::id_from_slug($slug);
		}

		try {
			$actor = \Actor::get_by_id($id);
		} catch (\Exception $e) {
			$actor = null;
		}

		if ($actor === null || $actor->archived !== null) {
			$this->render_not_found($template, 'This actor could not be found.');
			return;
		}

		$canonical_path = $actor->get_public_path();
		\Public_View::redirect_to_canonical($canonical_path);

		$role_name = $actor->get_role_name();
		$functionality_name = \Util::get_object_text_name(\Actor_Functionality::class, $actor->actor_functionality_id);
		$style_name = \Util::get_object_text_name(\Style::class, $actor->style_id);
		$sgraffiti = $actor->get_sgraffiti();

		$template->assign('actor', $actor);
		$template->assign('role_name', $role_name);
		$template->assign('functionality_name', $functionality_name);
		$template->assign('style_name', $style_name);
		$template->assign('sgraffiti', $sgraffiti);
		$template->assign('object_pictures', \Object_Picture::get_by_object($actor));

		$canonical_url = \Public_View::site_url($canonical_path);
		$template->assign('canonical_url', $canonical_url);
		$template->assign('meta_type', 'profile');

		$meta_image = '';
		if (!empty($actor->picture_id)) {
			$meta_image = \Public_View::site_url(\Public_View::picture_url($actor->picture_id, '800x800'));
		}
		$template->assign('meta_image', $meta_image);

		$structured_data = [
			'@context' => 'https://schema.org',
			'@type' => 'Person',
			'name' => $actor->get_display_name(),
			'url' => $canonical_url,
		];
		$description = $actor->get_public_description();
		if ($description !== '') {
			$structured_data['description'] = $description;
		}
		if ($functionality_name !== '') {
			$structured_data['jobTitle'] = $functionality_name;
		}
		if ($role_name !== '') {
			$structured_data['roleName'] = $role_name;
		}
		if (!empty($actor->birth_date)) {
			$structured_data['birthDate'] = $actor->birth_date;
		}
		if (!empty($actor->death_date)) {
			$structured_data['deathDate'] = $actor->death_date;
		}
		if ($meta_image !== '') {
			$structured_data['image'] = $meta_image;
		}
		$template->assign('structured_data', [ $structured_data ]);
	}

	/**
	 * Render the public 404 page
	 *
	 * @access private
	 * @param Template $template
	 * @param string $message
	 */
	private function render_not_found(Template $template, string $message): void {
		http_response_code(404);
		$this->template = 'error.twig';
		$template->assign('title', 'Not found');
		$template->assign('message', $message);
		$template->assign('meta_robots', 'noindex, nofollow');
		$template->assign('canonical_url', '');
	}
}
