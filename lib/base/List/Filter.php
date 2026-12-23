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
 * @author Roan Buysse <roan@buysse.be>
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
					} elseif ($definition['type'] === 'daterange' && $comparison === '>=') {
						$definitions[$index]['value_from'] = substr($value, 0, 10);
					} elseif ($definition['type'] === 'daterange' && $comparison === '<=') {
						$definitions[$index]['value_till'] = substr($value, 0, 10);
					}
				}
			}

			$definitions[$index]['value'] = $definitions[$index]['value'] ?? '';
			$definitions[$index]['value_from'] = $definitions[$index]['value_from'] ?? '';
			$definitions[$index]['value_till'] = $definitions[$index]['value_till'] ?? '';

			if ($definition['type'] === 'select') {
				$definitions[$index]['options'] = self::get_options($definition);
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
	 * Build the option list of a select filter
	 *
	 * @access private
	 * @param array $definition
	 * @return array[] Each option has an id and a label
	 */
	private static function get_options(array $definition): array {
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

		$objects = $definition['class']::get_all();
		$language = self::get_language_short();

		$options = [];
		foreach ($objects as $object) {
			$label = (string) $object->name;

			if ($label === '' && $language !== null) {
				$label = (string) $object->{'text_' . $language . '_name'};
			}

			if ($label === '') {
				$label = (string) $object->identifier;
			}

			$options[] = ['id' => $object->id, 'label' => $label];
		}

		return $options;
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
