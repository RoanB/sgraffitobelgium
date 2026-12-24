<?php
/**
 * Public welcome page
 *
 * Shows an overview of the catalogue: counters, recent sgraffiti, the
 * distribution over the provinces and the styles.
 *
 * @author Roan Buysse <roan@buysse.be>
 */

namespace App\Front\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;
use Skeleton\Database\Database;

class Index extends Module {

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
	protected ?string $template = 'index.twig';

	/**
	 * Display method
	 *
	 * @access public
	 */
	public function display(): void {
		$template = Template::get();
		$db = Database::get();
		$language_id = \Public_View::language_id();

		$counts = [];
		$counted_tables = [ 'sgraffito', 'building', 'actor', 'style', 'theme', 'province' ];
		foreach ($counted_tables as $table) {
			$counts[$table] = (int) $db->get_one('SELECT COUNT(*) FROM `' . $table . '` WHERE archived IS NULL');
		}
		$template->assign('counts', $counts);

		// The most recent six records feed the "Recently added" cards.
		$recent_sgraffiti = $db->get_all(
			'SELECT s.id, s.name, s.picture_id, s.figurative_decorative, s.created,
			        (SELECT t.content FROM object_text t
			         WHERE t.classname = ? AND t.label = ? AND t.object_id = s.style_id AND t.language_id = ?
			         LIMIT 1) AS style_name
			 FROM sgraffito s
			 WHERE s.archived IS NULL
			 ORDER BY s.created DESC, s.id DESC
			 LIMIT 6',
			[ 'Style', 'name', $language_id ]
		);
		foreach ($recent_sgraffiti as $index => $item) {
			$name = trim((string) $item['name']);
			if ($name === '') {
				$name = '#' . $item['id'] . ' - ' . ucfirst((string) $item['figurative_decorative']);
			}
			$recent_sgraffiti[$index]['public_path'] = '/sgraffito/' . (int) $item['id'] . '-' . \Public_View::slugify($name);
		}
		$template->assign('recent_sgraffiti', $recent_sgraffiti);

		// The hero shows one random record that is in good condition and has
		// an image attached.
		$featured = $db->get_all(
			'SELECT s.id, s.name, s.picture_id, s.figurative_decorative,
			        (SELECT t.content FROM object_text t
			         WHERE t.classname = ? AND t.label = ? AND t.object_id = s.style_id AND t.language_id = ?
			         LIMIT 1) AS style_name,
			        (SELECT b.city FROM sgraffito_building sb
			         JOIN building b ON b.id = sb.building_id
			         WHERE sb.sgraffito_id = s.id AND b.address_visible = 1
			         LIMIT 1) AS city
			 FROM sgraffito s
			 JOIN sgraffito_condition sc
			   ON sc.id = s.sgraffito_condition_id
			  AND sc.identifier = ?
			  AND sc.archived IS NULL
			 WHERE s.archived IS NULL AND s.picture_id IS NOT NULL
			 ORDER BY RAND()
			 LIMIT 1',
			[ 'Style', 'name', $language_id, 'good' ]
		);
		foreach ($featured as $index => $item) {
			$name = trim((string) $item['name']);
			if ($name === '') {
				$name = '#' . $item['id'] . ' - ' . ucfirst((string) $item['figurative_decorative']);
			}
			$featured[$index]['public_path'] = '/sgraffito/' . (int) $item['id'] . '-' . \Public_View::slugify($name);
		}
		$template->assign('featured', $featured);

		$template->assign('by_province', $this->with_percentage($db->get_all(
			'SELECT p.id, COALESCE(pt.content, p.identifier) AS name, COUNT(DISTINCT s.id) AS total
			 FROM province p
			 LEFT JOIN object_text pt
			        ON pt.object_id = p.id
			       AND pt.classname = ?
			       AND pt.label = ?
			       AND pt.language_id = ?
			 LEFT JOIN building b
			        ON b.province_id = p.id
			       AND b.archived IS NULL
			 LEFT JOIN sgraffito_building sb ON sb.building_id = b.id
			 LEFT JOIN sgraffito s ON s.id = sb.sgraffito_id AND s.archived IS NULL
			 WHERE p.archived IS NULL
			 GROUP BY p.id, pt.content, p.identifier
			 ORDER BY total DESC, name ASC',
			[ 'Province', 'name', $language_id ]
		)));

		$template->assign('by_style', $this->with_percentage($db->get_all(
			'SELECT st.id, COALESCE(t.content, st.identifier) AS name, COUNT(s.id) AS total
			 FROM style st
			 LEFT JOIN object_text t
			        ON t.object_id = st.id
			       AND t.classname = ?
			       AND t.label = ?
			       AND t.language_id = ?
			 LEFT JOIN sgraffito s
			        ON s.style_id = st.id
			       AND s.archived IS NULL
			 WHERE st.archived IS NULL
			 GROUP BY st.id, t.content, st.identifier
			 ORDER BY total DESC, name ASC
			 LIMIT 8',
			[ 'Style', 'name', $language_id ]
		)));

		$canonical_url = \Public_View::site_url('/');
		$template->assign('canonical_url', $canonical_url);
		$template->assign('structured_data', [[
			'@context' => 'https://schema.org',
			'@type' => 'CollectionPage',
			'name' => 'Sgraffito Belgium catalogue',
			'url' => $canonical_url,
			'description' => 'Public catalogue of sgraffiti in Belgium, with buildings and people connected to them.',
		]]);
	}

	/**
	 * Add a percentage of the largest total to every row, so the template can
	 * draw relative bars without any logic of its own.
	 *
	 * @access private
	 * @param array $rows Rows with a numeric total
	 * @return array $rows
	 */
	private function with_percentage(array $rows): array {
		$max = 0;
		foreach ($rows as $row) {
			$max = max($max, (int) $row['total']);
		}

		foreach ($rows as $index => $row) {
			$rows[$index]['percentage'] = $max > 0 ? (int) round((int) $row['total'] / $max * 100) : 0;
		}

		return $rows;
	}
}
