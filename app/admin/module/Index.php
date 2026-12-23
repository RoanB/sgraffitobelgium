<?php
/**
 * Module Index
 *
 * @author Lionel Laffineur <lionel@tigron.be>
 */

namespace App\Admin\Module;

use Skeleton\Application\Web\Module;
use Skeleton\Application\Web\Template;
use Skeleton\Database\Database;

class Index extends Module {

	/**
	 * Login required
	 *
	 * @var $login_required
	 */
	protected bool $login_required = true;

	/**
	 * Template
	 *
	 * @access protected
	 * @var string $template
	 */
	protected ?string $template = 'index.twig';

	/**
	 * Display method.
	 *
	 * @access public
	 */
	public function display(): void {
		// Remember whether the advanced filter panel is open for this session
		if (isset($_GET['action']) && $_GET['action'] === 'set_advanced') {
			$advanced = (isset($_POST['advanced']) && $_POST['advanced'] === 'true') ? 'true' : 'false';
			$_SESSION['advanced_search'] = $advanced;

			header('Content-Type: application/json');
			echo json_encode(['advanced_search' => $advanced]);
			exit();
		}

		$template = Template::get();
		$db = Database::get();
		$language_id = (int) \Language::get()->id;

		$counts = [];
		$counted_tables = [ 'sgraffito', 'building', 'actor', 'style', 'theme', 'province' ];
		foreach ($counted_tables as $table) {
			$counts[$table] = (int) $db->get_one('SELECT COUNT(*) FROM `' . $table . '` WHERE archived IS NULL');
		}
		$template->assign('counts', $counts);

		$template->assign('recent_sgraffiti', $db->get_all(
			'SELECT s.id, s.name, s.picture_id, s.figurative_decorative, s.created,
			        (SELECT t.content FROM object_text t
			         WHERE t.classname = ? AND t.label = ? AND t.object_id = s.style_id AND t.language_id = ?
			         LIMIT 1) AS style_name
			 FROM sgraffito s
			 WHERE s.archived IS NULL
			 ORDER BY s.created DESC, s.id DESC
			 LIMIT 5',
			[ 'Style', 'name', $language_id ]
		));

		// Sgraffiti that are not in a good state, newest first: the conservation
		// to-do list
		$template->assign('attention_total', (int) $db->get_one(
			'SELECT COUNT(*)
			 FROM sgraffito s
			 JOIN sgraffito_condition c ON c.id = s.sgraffito_condition_id
			 WHERE s.archived IS NULL
			   AND c.identifier != ?',
			[ 'good' ]
		));

		$template->assign('awaiting_attention', $db->get_all(
			'SELECT s.id, s.created, c.identifier AS condition_identifier,
			        COALESCE(ct.content, c.identifier) AS condition_name,
			        (SELECT t.content FROM object_text t
			         WHERE t.classname = ? AND t.label = ? AND t.object_id = s.style_id AND t.language_id = ?
			         LIMIT 1) AS style_name
			 FROM sgraffito s
			 JOIN sgraffito_condition c ON c.id = s.sgraffito_condition_id
			 LEFT JOIN object_text ct
			        ON ct.object_id = c.id
			       AND ct.classname = ?
			       AND ct.label = ?
			       AND ct.language_id = ?
			 WHERE s.archived IS NULL
			   AND c.identifier != ?
			 ORDER BY s.created DESC, s.id DESC
			 LIMIT 6',
			[ 'Style', 'name', $language_id, 'Sgraffito_Condition', 'name', $language_id, 'good' ]
		));

		$template->assign('by_condition', $this->with_percentage($db->get_all(
			'SELECT c.id, COALESCE(t.content, c.identifier) AS name, COUNT(s.id) AS total
			 FROM sgraffito_condition c
			 LEFT JOIN object_text t
			        ON t.object_id = c.id
			       AND t.classname = ?
			       AND t.label = ?
			       AND t.language_id = ?
			 LEFT JOIN sgraffito s
			        ON s.sgraffito_condition_id = c.id
			       AND s.archived IS NULL
			 WHERE c.archived IS NULL
			 GROUP BY c.id, t.content, c.identifier
			 ORDER BY total DESC, name ASC',
			[ 'Sgraffito_Condition', 'name', $language_id ]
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
			 ORDER BY total DESC, name ASC',
			[ 'Style', 'name', $language_id ]
		)));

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
	}

	/**
	 * Add a percentage of the largest total to every row, so the template can
	 * draw relative bars without any logic of its own.
	 *
	 * @access private
	 * @param array $rows rows with a numeric total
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
