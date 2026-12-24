<?php
/**
 * Administrative export module
 *
 * Exports non-archived catalogue records as CSV, XLS, JSON-LD or GeoJSON.
 * Every export applies the public visibility rules, so hidden notes,
 * descriptions and addresses are never included, even behind the admin login.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Admin\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;

class Export extends Module {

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
	protected ?string $template = 'export.twig';

	/**
	 * Display the export page or stream an export
	 *
	 * @access public
	 */
	public function display(): void {
		$datasets = \Catalogue_Export::datasets();
		$formats = \Catalogue_Export::formats();

		$dataset = isset($_GET['dataset']) && is_string($_GET['dataset']) ? trim($_GET['dataset']) : '';
		$format = isset($_GET['format']) && is_string($_GET['format']) ? trim($_GET['format']) : '';

		if ($dataset !== '' || $format !== '') {
			if (isset($datasets[$dataset]) === false || isset($formats[$format]) === false) {
				http_response_code(400);
				exit('Invalid export request');
			}

			try {
				$result = \Catalogue_Export::export($dataset, $format);
			} catch (\Exception $e) {
				\Util::log_request('Export failed: ' . $dataset . '/' . $format . ': ' . $e->getMessage());
				http_response_code(500);
				exit('Export failed');
			}

			header('Content-Type: ' . $result['content_type']);
			header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
			header('Content-Length: ' . strlen($result['content']));
			header('Cache-Control: no-store');
			echo $result['content'];
			exit;
		}

		$template = Template::get();
		$template->assign('datasets', $datasets);
		$template->assign('formats', $formats);
	}
}
