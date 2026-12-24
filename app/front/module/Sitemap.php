<?php
/**
 * Public XML sitemap
 *
 * Lists the static pages and the active catalogue records using their clean
 * public routes.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Database\Database;

class Sitemap extends Module {

	/**
	 * Login required
	 *
	 * @access protected
	 * @var bool $login_required
	 */
	protected bool $login_required = false;

	/**
	 * No template, this module outputs XML
	 *
	 * @access protected
	 * @var string|null $template
	 */
	protected ?string $template = null;

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		header('Content-Type: application/xml; charset=utf-8');

		$db = Database::get();
		$urls = [];

		foreach ([ '/', '/search', '/search?type=sgraffito', '/search?type=building', '/search?type=actor', '/map', '/map/full', '/about', '/privacy', '/contact' ] as $path) {
			$urls[] = [ 'path' => $path, 'lastmod' => null ];
		}

		$sgraffiti = $db->get_all(
			'SELECT id, name, figurative_decorative, COALESCE(updated, created) AS modified
			 FROM sgraffito
			 WHERE archived IS NULL
			 ORDER BY id'
		);
		foreach ($sgraffiti as $row) {
			$name = trim((string) $row['name']);
			if ($name === '') {
				$name = '#' . $row['id'] . ' - ' . ucfirst((string) $row['figurative_decorative']);
			}
			$urls[] = [
				'path' => '/sgraffito/' . (int) $row['id'] . '-' . \Public_View::slugify($name),
				'lastmod' => $row['modified'],
			];
		}

		$buildings = $db->get_all(
			'SELECT id, name, street, house_number, city, address_visible, COALESCE(updated, created) AS modified
			 FROM building
			 WHERE archived IS NULL
			 ORDER BY id'
		);
		foreach ($buildings as $row) {
			$name = trim((string) $row['name']);
			if ($name === '' && (int) $row['address_visible'] === 1) {
				$name = trim(implode(' ', array_filter([ $row['street'], $row['house_number'], $row['city'] ])));
			}
			if ($name === '') {
				$name = 'Building #' . $row['id'];
			}
			$urls[] = [
				'path' => '/building/' . (int) $row['id'] . '-' . \Public_View::slugify($name),
				'lastmod' => $row['modified'],
			];
		}

		$actors = $db->get_all(
			'SELECT id, firstname, lastname, COALESCE(updated, created) AS modified
			 FROM actor
			 WHERE archived IS NULL
			 ORDER BY id'
		);
		foreach ($actors as $row) {
			$name = trim($row['firstname'] . ' ' . $row['lastname']);
			if ($name === '') {
				$name = '#' . $row['id'];
			}
			$urls[] = [
				'path' => '/actor/' . (int) $row['id'] . '-' . \Public_View::slugify($name),
				'lastmod' => $row['modified'],
			];
		}

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ($urls as $url) {
			echo "\t<url>\n";
			echo "\t\t<loc>" . htmlspecialchars(\Public_View::site_url($url['path']), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
			if (!empty($url['lastmod'])) {
				$timestamp = strtotime((string) $url['lastmod']);
				if ($timestamp !== false) {
					echo "\t\t<lastmod>" . date('c', $timestamp) . "</lastmod>\n";
				}
			}
			echo "\t</url>\n";
		}
		echo '</urlset>' . "\n";
		exit;
	}
}
