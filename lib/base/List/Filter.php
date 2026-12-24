<?php
/**
 * List filter helper
 *
 * Turns typed filter definitions into pager conditions and back. Definitions
 * are an array of arrays:
 *
 * - type 'select': a dropdown. Either 'class' (a model classname, one option
 *   per object) or 'choices' (value => label).
 * - type 'daterange': two date inputs named {field}_from and {field}_till.
 *
 * The submitted values are read from $_POST['filter']. On a POST request the
 * conditions are added to the pager; the sticky pager keeps them for later
 * GET requests. The current values are always backfilled into the
 * definitions so the filter form can render its state.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class List_Filter {

	/**
	 * Apply filter definitions to a pager
	 *
	 * @access public
	 * @param \Skeleton\Pager\Web\Pager $pager
	 * @param array $definitions
	 * @return array Definitions with values and options filled in, for the template
	 */
	public static function apply($pager, array $definitions): array {
		$posted = $_POST['filter'] ?? [];

		foreach ($definitions as $definition) {
			$field = $definition['field'];

			switch ($definition['type']) {
				case 'select':
					$value = (string) ($posted[$field] ?? '');
					if (self::is_valid_select_value($definition, $value)) {
						if (isset($definition['choices']) === false) {
							$value = (int) $value;
						}
						$pager->add_condition($field, '=', $value);
					}
					break;

				case 'multiselect':
					$values = $posted[$field] ?? [];
					if (is_array($values) === false) {
						$values = [];
					}
					$values = self::valid_multiselect_values($definition, $values);

					if (count($values) > 0) {
						// Many-to-many filter: join the link table and filter on
						// one of its foreign keys
						$pager->add_join($definition['join_table'], $definition['join_remote_id'], $definition['join_local_field']);
						$pager->add_condition($definition['condition_field'], 'IN', $values);
					}
					break;

				case 'daterange':
					$from = (string) ($posted[$field . '_from'] ?? '');
					$till = (string) ($posted[$field . '_till'] ?? '');

					if (\Validation::date($from) === true) {
						$pager->add_condition($field, '>=', $from . ' 00:00:00');
					}

					if (\Validation::date($till) === true) {
						$pager->add_condition($field, '<=', $till . ' 23:59:59');
					}
					break;
			}
		}

		// Backfill the currently active values so the filter form shows its own state
		$conditions = $pager->get_conditions();

		foreach ($definitions as $index => $definition) {
			$field = $definition['field'];

			foreach ($conditions as $condition_field => $field_conditions) {
				if (strpos((string) $condition_field, '.') === false) {
					// Not a column condition (for example the %search% key)
					continue;
				}

				$column = substr($condition_field, strrpos($condition_field, '.') + 1);

				if ($column !== $field) {
					continue;
				}

				foreach ($field_conditions as $condition) {
					$comparison = $condition->get_comparison();
					$condition_value = $condition->get_value();
					$value = is_array($condition_value) ? (string) ($condition_value[0] ?? '') : (string) $condition_value;

					if ($definition['type'] === 'select' && $comparison === '=') {
						$definitions[$index]['value'] = $value;
					} elseif ($definition['type'] === 'multiselect' && $comparison === 'IN') {
						$values = is_array($condition_value) ? $condition_value : [$condition_value];
						$definitions[$index]['value'] = array_map('strval', $values);
					} elseif ($definition['type'] === 'daterange' && $comparison === '>=') {
						$definitions[$index]['value_from'] = substr($value, 0, 10);
					} elseif ($definition['type'] === 'daterange' && $comparison === '<=') {
						$definitions[$index]['value_till'] = substr($value, 0, 10);
					}
				}
			}

			if ($definition['type'] === 'multiselect') {
				$definitions[$index]['value'] = $definitions[$index]['value'] ?? [];
			} else {
				$definitions[$index]['value'] = $definitions[$index]['value'] ?? '';
			}
			$definitions[$index]['value_from'] = $definitions[$index]['value_from'] ?? '';
			$definitions[$index]['value_till'] = $definitions[$index]['value_till'] ?? '';

			if ($definition['type'] === 'select' || $definition['type'] === 'multiselect') {
				$definitions[$index]['options'] = self::get_options($definition, $pager);
			}
		}

		// Keep the advanced filter panel open on any page where a filter is
		// active, also after a reload or when navigating back to the page
		foreach ($definitions as $definition) {
			$value = $definition['value'] ?? '';
			$is_active = is_array($value) ? count($value) > 0 : $value !== '';
			$is_active = $is_active
				|| ($definition['value_from'] ?? '') !== ''
				|| ($definition['value_till'] ?? '') !== '';

			if ($is_active) {
				$_SESSION['advanced_search'] = 'true';
				break;
			}
		}

		return $definitions;
	}

	/**
	 * Check whether a submitted select value matches the definition
	 *
	 * @access private
	 * @param array $definition
	 * @param string $value
	 * @return bool
	 */
	private static function is_valid_select_value(array $definition, string $value): bool {
		if ($value === '') {
			return false;
		}

		if (isset($definition['choices'])) {
			$keys = array_map('strval', array_keys($definition['choices']));
			return in_array($value, $keys, true);
		}

		return is_numeric($value);
	}

	/**
	 * Keep only the valid ids of a multiselect submission
	 *
	 * @access private
	 * @param array $definition
	 * @param array $values Submitted values
	 * @return array $valid
	 */
	private static function valid_multiselect_values(array $definition, array $values): array {
		$valid = [];

		foreach ($values as $value) {
			$value = (string) $value;

			if (isset($definition['choices'])) {
				$keys = array_map('strval', array_keys($definition['choices']));
				if (in_array($value, $keys, true)) {
					$valid[] = $value;
				}
			} elseif (ctype_digit($value) && (int) $value > 0) {
				$valid[] = (int) $value;
			}
		}

		return array_values(array_unique($valid));
	}

	/**
	 * Build the option list of a select filter
	 *
	 * @access private
	 * @param array $definition
	 * @param mixed $pager Pager of the list, used by "only_used" filters
	 * @return array[] Each option has an id and a label
	 */
	private static function get_options(array $definition, $pager = null): array {
		if (isset($definition['choices'])) {
			$options = [];
			foreach ($definition['choices'] as $value => $label) {
				$options[] = ['id' => $value, 'label' => $label];
			}
			return $options;
		}

		if (isset($definition['class']) === false) {
			return [];
		}

		if (isset($definition['only_used']) && $definition['only_used'] === true && $pager !== null) {
			$objects = self::get_used_objects($definition, $pager);
		} else {
			$objects = $definition['class']::get_all();
		}

		$language = self::get_language_short();

		$options = [];
		foreach ($objects as $object) {
			$label = '';

			// Objects can provide their own dropdown label (for example an
			// actor with its role or a building with its type)
			if (method_exists($object, 'get_option_label')) {
				$label = trim((string) $object->get_option_label());
			}

			// Not every model has a "name" column: some keep their name in
			// object_text. __isset only reports real details, so asking it
			// first avoids the "Unknown key requested" exception from __get.
			if ($label === '' && isset($object->name)) {
				$label = trim((string) $object->name);
			}

			if ($label === '' && method_exists($object, 'get_display_name')) {
				$label = trim((string) $object->get_display_name());
			}

			if ($label === '' && $language !== null && isset($object->{'text_' . $language . '_name'})) {
				$label = (string) $object->{'text_' . $language . '_name'};
			}

			if ($label === '' && isset($object->identifier)) {
				$label = (string) $object->identifier;
			}

			$options[] = ['id' => $object->id, 'label' => $label];
		}

		return $options;
	}

	/**
	 * Get the objects of a filter's class that are actually used by the
	 * records of the list: only countries linked to a building, etc.
	 *
	 * @access private
	 * @param array $definition
	 * @param mixed $pager
	 * @return array $objects
	 */
	private static function get_used_objects(array $definition, $pager): array {
		$db = \Skeleton\Database\Database::get();
		$classname = $pager->get_classname();
		$table = $classname::trait_get_database_table();
		$field = $definition['field'];

		$sql = 'SELECT DISTINCT `' . $field . '` FROM `' . $table . '` WHERE `' . $field . '` IS NOT NULL';

		// Archived records are hidden in the admin, so they must not keep an
		// option alive
		foreach ($db->get_table_definition($table) as $column) {
			if ($column['Field'] === 'archived') {
				$sql .= ' AND `archived` IS NULL';
				break;
			}
		}

		$ids = $db->get_column($sql, []);
		if (count($ids) === 0) {
			return [];
		}

		return $definition['class']::get_by_ids($ids);
	}

	/**
	 * Get the short name of the current language
	 *
	 * @access private
	 * @return ?string
	 */
	private static function get_language_short(): ?string {
		try {
			return \Skeleton\I18n\Language::get()->name_short;
		} catch (\Exception $e) {
			// Language is not set (for example in the console), fall back to English
			return 'en';
		}
	}

}
