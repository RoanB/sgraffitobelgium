<?php
/**
 * Public sgraffito detail
 *
 * Read-only view of one sgraffito with its pictures, metadata, buildings and
 * actors. Hidden fields stay hidden: the model getters apply the visibility
 * flags set in the admin.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Front\Module\Sgraffito;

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
	protected ?string $template = 'sgraffito/detail.twig';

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
			$sgraffito = \Sgraffito::get_by_id($id);
		} catch (\Exception $e) {
			$sgraffito = null;
		}

		if ($sgraffito === null || $sgraffito->archived !== null) {
			$this->render_not_found($template, 'This sgraffito could not be found.');
			return;
		}

		$canonical_path = $sgraffito->get_public_path();
		\Public_View::redirect_to_canonical($canonical_path);

		$style_name = $sgraffito->get_style_name();
		$theme_name = $sgraffito->get_theme_name();
		$condition_name = $sgraffito->get_condition_name();
		$placement_name = $sgraffito->get_placement_name();
		$method_name = \Util::get_object_text_name(\Application_Method::class, $sgraffito->application_method_id);

		$template->assign('sgraffito', $sgraffito);
		$template->assign('style_name', $style_name);
		$template->assign('theme_name', $theme_name);
		$template->assign('condition_name', $condition_name);
		$template->assign('placement_name', $placement_name);
		$template->assign('method_name', $method_name);
		$template->assign('buildings', $sgraffito->get_buildings());
		$template->assign('actors', $sgraffito->get_actors());
		$template->assign('object_pictures', \Object_Picture::get_by_object($sgraffito));

		$canonical_url = \Public_View::site_url($canonical_path);
		$template->assign('canonical_url', $canonical_url);
		$template->assign('meta_type', 'article');

		$meta_image = '';
		if (!empty($sgraffito->picture_id)) {
			$meta_image = \Public_View::site_url(\Public_View::picture_url($sgraffito->picture_id, '800x800'));
		}
		$template->assign('meta_image', $meta_image);

		$structured_data = [
			'@context' => 'https://schema.org',
			'@type' => 'VisualArtwork',
			'name' => $sgraffito->get_display_name(),
			'url' => $canonical_url,
			'artform' => 'Sgraffito',
		];
		$description = $sgraffito->get_public_description();
		if ($description !== '') {
			$structured_data['description'] = $description;
		}
		if ($style_name !== '') {
			$structured_data['genre'] = $style_name;
		}
		if ($theme_name !== '') {
			$structured_data['about'] = $theme_name;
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
