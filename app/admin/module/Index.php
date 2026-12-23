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
			'SELECT s.id, s.figurative_decorative, s.created,
			        (SELECT t.content FROM object_text t
			         WHERE t.classname = ? AND t.label = ? AND t.object_id = s.style_id AND t.language_id = ?
			         LIMIT 1) AS style_name
			 FROM sgraffito s
			 WHERE s.archived IS NULL
			 ORDER BY s.created DESC, s.id DESC
			 LIMIT 5',
			[ 'Style', 'name', $language_id ]
		));

		$template->assign('by_condition', $db->get_all(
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
		));

		$template->assign('by_style', $db->get_all(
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
		));
	}
}
