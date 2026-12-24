<?php
/**
 * Catalogue export helper
 *
 * Exports the non-archived catalogue records as CSV, XLS, JSON-LD and
 * GeoJSON. Used by the admin export module and the public OpenAPI export
 * endpoint. Admin exports include hidden fields; public exports apply the
 * same visibility rules as the public front.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Catalogue_Export {

	/**
	 * Supported datasets
	 *
	 * @access public
	 * @return array $datasets
	 */
	public static function datasets(): array {
		return [
			'sgraffito' => 'Sgraffito',
			'building' => 'Building',
			'actor' => 'Actor',
		];
	}

	/**
	 * Supported export formats
	 *
	 * @access public
	 * @return array $formats
	 */
	public static function formats(): array {
		return [
			'csv' => 'CSV',
			'xls' => 'Excel (XLS)',
			'geojson' => 'GeoJSON',
			'jsonld' => 'JSON-LD',
		];
	}

	/**
	 * Build an export result
	 *
	 * @access public
	 * @param string $dataset Dataset name or all for JSON-LD/GeoJSON
	 * @param string $format Output format
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ content_type: string, filename: string, content: string } $result
	 */
	public static function export(string $dataset, string $format, bool $public_only = false): array {
		$dataset = strtolower(trim($dataset));
		$format = strtolower(trim($format));

		if (in_array($format, [ 'csv', 'xls', 'geojson', 'jsonld' ], true) === false) {
			throw new \InvalidArgumentException('Unsupported export format: ' . $format);
		}

		if ($dataset !== 'all' && isset(self::datasets()[$dataset]) === false) {
			throw new \InvalidArgumentException('Unsupported export dataset: ' . $dataset);
		}

		if ($dataset === 'all' && in_array($format, [ 'geojson', 'jsonld' ], true) === false) {
			throw new \InvalidArgumentException('Dataset all is only supported for JSON-LD and GeoJSON');
		}

		if ($format === 'geojson' && $dataset === 'actor') {
			throw new \InvalidArgumentException('GeoJSON export is not available for actors');
		}

		switch ($format) {
			case 'csv':
				$data = self::rows($dataset, $public_only);
				return [
					'content_type' => 'text/csv; charset=utf-8',
					'filename' => 'sgraffito-belgium-' . $dataset . '.csv',
					'content' => self::to_csv($data['headers'], $data['rows']),
				];
			case 'xls':
				$data = self::rows($dataset, $public_only);
				return [
					'content_type' => 'application/vnd.ms-excel',
					'filename' => 'sgraffito-belgium-' . $dataset . '.xls',
					'content' => self::to_xls($dataset, $data['headers'], $data['rows']),
				];
			case 'jsonld':
				$data = self::jsonld($dataset, $public_only);
				return [
					'content_type' => 'application/ld+json; charset=utf-8',
					'filename' => 'sgraffito-belgium-' . $dataset . '.jsonld',
					'content' => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
				];
			case 'geojson':
				$data = self::geojson($dataset, $public_only);
				return [
					'content_type' => 'application/geo+json; charset=utf-8',
					'filename' => 'sgraffito-belgium-' . $dataset . '.geojson',
					'content' => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
				];
		}

		throw new \InvalidArgumentException('Unsupported export format: ' . $format);
	}

	/**
	 * Build tabular rows for a dataset
	 *
	 * @access public
	 * @param string $dataset sgraffito, building or actor
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ headers: array, rows: array } $data
	 */
	public static function rows(string $dataset, bool $public_only = false): array {
		if (isset(self::datasets()[$dataset]) === false) {
			throw new \InvalidArgumentException('Unsupported export dataset: ' . $dataset);
		}

		if ($dataset === 'sgraffito') {
			return self::sgraffito_rows($public_only);
		}
		if ($dataset === 'building') {
			return self::building_rows($public_only);
		}

		return self::actor_rows($public_only);
	}

	/**
	 * Build JSON-LD document
	 *
	 * @access public
	 * @param string $dataset Dataset name or all
	 * @param bool $public_only Apply public visibility rules
	 * @return array $document
	 */
	public static function jsonld(string $dataset, bool $public_only = false): array {
		$datasets = $dataset === 'all' ? array_keys(self::datasets()) : [ $dataset ];
		$graph = [];

		foreach ($datasets as $current_dataset) {
			if (isset(self::datasets()[$current_dataset]) === false) {
				throw new \InvalidArgumentException('Unsupported export dataset: ' . $current_dataset);
			}

			$data = self::rows($current_dataset, $public_only);
			foreach ($data['rows'] as $row) {
				$link = (string) ($row['url'] ?? '');
				$resource = [
					'@id' => $link,
					'@type' => ucfirst($current_dataset),
				];
				foreach ($row as $key => $value) {
					if ($key === 'url') {
						continue;
					}
					$resource[$key] = $value;
				}
				$graph[] = $resource;
			}
		}

		return [
			'@context' => [
				'@vocab' => 'https://sgraffitobelgium.buysse.io/ns#',
			],
			'@graph' => $graph,
		];
	}

	/**
	 * Build GeoJSON FeatureCollection
	 *
	 * @access public
	 * @param string $dataset Dataset name or all
	 * @param bool $public_only Apply public visibility rules
	 * @return array $document
	 */
	public static function geojson(string $dataset, bool $public_only = false): array {
		if ($dataset === 'actor') {
			throw new \InvalidArgumentException('GeoJSON export is not available for actors');
		}

		$datasets = $dataset === 'all' ? [ 'sgraffito', 'building' ] : [ $dataset ];
		$features = [];

		foreach ($datasets as $current_dataset) {
			if (isset(self::datasets()[$current_dataset]) === false) {
				throw new \InvalidArgumentException('Unsupported export dataset: ' . $current_dataset);
			}

			$data = self::rows($current_dataset, $public_only);
			foreach ($data['rows'] as $row) {
				$coordinates = self::coordinates_for_row($current_dataset, $row, $public_only);
				if ($coordinates === null) {
					continue;
				}

				$features[] = [
					'type' => 'Feature',
					'id' => (string) ($row['url'] ?? ''),
					'geometry' => [
						'type' => 'Point',
						'coordinates' => $coordinates,
					],
					'properties' => array_merge([ 'dataset' => $current_dataset ], $row),
				];
			}
		}

		return [
			'type' => 'FeatureCollection',
			'features' => $features,
		];
	}

	/**
	 * Build sgraffito rows
	 *
	 * @access private
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ headers: array, rows: array } $data
	 */
	private static function sgraffito_rows(bool $public_only): array {
		$headers = [
			'id', 'name', 'url', 'figurative_decorative', 'style', 'theme',
			'application_method', 'placement', 'condition', 'picture_id',
			'building_ids', 'buildings', 'actor_ids', 'actors',
			'description_en', 'description_nl', 'description_fr',
			'notes_en', 'notes_nl', 'notes_fr',
			'description_visible', 'notes_visible', 'created', 'updated',
		];

		$rows = [];
		foreach (\Sgraffito::get_all('id') as $sgraffito) {
			if ($sgraffito->archived !== null) {
				continue;
			}

			$description_visible = self::text_visible($sgraffito, 'description');
			$notes_visible = self::text_visible($sgraffito, 'notes');
			$description = self::translations('Sgraffito', (int) $sgraffito->id, 'description');
			$notes = self::translations('Sgraffito', (int) $sgraffito->id, 'notes');

			$building_ids = [];
			$buildings = [];
			foreach ($sgraffito->get_buildings() as $building) {
				if ($public_only === true && (int) $building->address_visible !== 1) {
					continue;
				}
				$building_ids[] = (int) $building->id;
				$buildings[] = $public_only === true ? \Public_View::building_name($building) : $building->get_display_name();
			}

			$actor_ids = [];
			$actors = [];
			foreach ($sgraffito->get_actors() as $actor) {
				$actor_ids[] = (int) $actor->id;
				$actors[] = (string) $actor->get_display_name();
			}

			$rows[] = [
				'id' => (int) $sgraffito->id,
				'name' => $sgraffito->get_display_name(),
				'url' => \Public_View::site_url($sgraffito->get_public_path()),
				'figurative_decorative' => (string) $sgraffito->figurative_decorative,
				'style' => $sgraffito->get_style_name(),
				'theme' => $sgraffito->get_theme_name(),
				'application_method' => \Util::get_object_text_name(\Application_Method::class, $sgraffito->application_method_id),
				'placement' => $sgraffito->get_placement_name(),
				'condition' => $sgraffito->get_condition_name(),
				'picture_id' => (int) $sgraffito->picture_id,
				'building_ids' => implode(', ', $building_ids),
				'buildings' => implode('; ', $buildings),
				'actor_ids' => implode(', ', $actor_ids),
				'actors' => implode('; ', $actors),
				'description_en' => ($public_only === false || $description_visible === true) ? ($description['en'] ?? '') : '',
				'description_nl' => ($public_only === false || $description_visible === true) ? ($description['nl'] ?? '') : '',
				'description_fr' => ($public_only === false || $description_visible === true) ? ($description['fr'] ?? '') : '',
				'notes_en' => ($public_only === false || $notes_visible === true) ? ($notes['en'] ?? '') : '',
				'notes_nl' => ($public_only === false || $notes_visible === true) ? ($notes['nl'] ?? '') : '',
				'notes_fr' => ($public_only === false || $notes_visible === true) ? ($notes['fr'] ?? '') : '',
				'description_visible' => $description_visible ? 1 : 0,
				'notes_visible' => $notes_visible ? 1 : 0,
				'created' => (string) $sgraffito->created,
				'updated' => (string) $sgraffito->updated,
			];
		}

		return [ 'headers' => $headers, 'rows' => $rows ];
	}

	/**
	 * Build building rows
	 *
	 * @access private
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ headers: array, rows: array } $data
	 */
	private static function building_rows(bool $public_only): array {
		$headers = [
			'id', 'name', 'url', 'build_year', 'street', 'house_number', 'zip',
			'city', 'province', 'country', 'building_type', 'building_type_icon',
			'latitude', 'longitude', 'picture_id', 'address_visible',
			'description_en', 'description_nl', 'description_fr',
			'notes_en', 'notes_nl', 'notes_fr',
			'description_visible', 'notes_visible', 'created', 'updated',
		];

		$rows = [];
		foreach (\Building::get_all('id') as $building) {
			if ($building->archived !== null) {
				continue;
			}

			$address_visible = self::address_visible($building);
			$description_visible = self::text_visible($building, 'description');
			$notes_visible = self::text_visible($building, 'notes');
			$description = self::translations('Building', (int) $building->id, 'description');
			$notes = self::translations('Building', (int) $building->id, 'notes');
			$show_address = $public_only === false || $address_visible === true;

			$province_name = '';
			if (!empty($building->province_id)) {
				$province_name = \Util::get_object_text_name(\Province::class, $building->province_id);
			}
			$country_name = '';
			if (!empty($building->country_id)) {
				try {
					$country = \Country::get_by_id((int) $building->country_id);
					$country_name = (string) $country->name;
				} catch (\Exception $e) {
					$country_name = '';
				}
			}

			$rows[] = [
				'id' => (int) $building->id,
				'name' => $public_only === true ? \Public_View::building_name($building) : $building->get_display_name(),
				'url' => \Public_View::site_url($building->get_public_path()),
				'build_year' => (string) $building->build_year,
				'street' => $show_address === true ? (string) $building->street : '',
				'house_number' => $show_address === true ? (string) $building->house_number : '',
				'zip' => $show_address === true ? (string) $building->zip : '',
				'city' => $show_address === true ? (string) $building->city : '',
				'province' => $province_name,
				'country' => $country_name,
				'building_type' => $building->get_type_name(),
				'building_type_icon' => $building->get_type_icon(),
				'latitude' => ($show_address === true && \Public_View::has_coordinates($building) === true) ? (string) $building->latitude : '',
				'longitude' => ($show_address === true && \Public_View::has_coordinates($building) === true) ? (string) $building->longitude : '',
				'picture_id' => (int) $building->picture_id,
				'address_visible' => $address_visible ? 1 : 0,
				'description_en' => ($public_only === false || $description_visible === true) ? ($description['en'] ?? '') : '',
				'description_nl' => ($public_only === false || $description_visible === true) ? ($description['nl'] ?? '') : '',
				'description_fr' => ($public_only === false || $description_visible === true) ? ($description['fr'] ?? '') : '',
				'notes_en' => ($public_only === false || $notes_visible === true) ? ($notes['en'] ?? '') : '',
				'notes_nl' => ($public_only === false || $notes_visible === true) ? ($notes['nl'] ?? '') : '',
				'notes_fr' => ($public_only === false || $notes_visible === true) ? ($notes['fr'] ?? '') : '',
				'description_visible' => $description_visible ? 1 : 0,
				'notes_visible' => $notes_visible ? 1 : 0,
				'created' => (string) $building->created,
				'updated' => (string) $building->updated,
			];
		}

		return [ 'headers' => $headers, 'rows' => $rows ];
	}

	/**
	 * Build actor rows
	 *
	 * @access private
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ headers: array, rows: array } $data
	 */
	private static function actor_rows(bool $public_only): array {
		$headers = [
			'id', 'firstname', 'lastname', 'name', 'url', 'role', 'functionality',
			'style', 'birth_date', 'death_date', 'picture_id',
			'description_en', 'description_nl', 'description_fr',
			'notes_en', 'notes_nl', 'notes_fr',
			'description_visible', 'notes_visible', 'created', 'updated',
		];

		$rows = [];
		foreach (\Actor::get_all('id') as $actor) {
			if ($actor->archived !== null) {
				continue;
			}

			$description_visible = self::text_visible($actor, 'description');
			$notes_visible = self::text_visible($actor, 'notes');
			$description = self::translations('Actor', (int) $actor->id, 'description');
			$notes = self::translations('Actor', (int) $actor->id, 'notes');

			$rows[] = [
				'id' => (int) $actor->id,
				'firstname' => (string) $actor->firstname,
				'lastname' => (string) $actor->lastname,
				'name' => $actor->get_display_name(),
				'url' => \Public_View::site_url($actor->get_public_path()),
				'role' => $actor->get_role_name(),
				'functionality' => \Util::get_object_text_name(\Actor_Functionality::class, $actor->actor_functionality_id),
				'style' => \Util::get_object_text_name(\Style::class, $actor->style_id),
				'birth_date' => (string) $actor->birth_date,
				'death_date' => (string) $actor->death_date,
				'picture_id' => (int) $actor->picture_id,
				'description_en' => ($public_only === false || $description_visible === true) ? ($description['en'] ?? '') : '',
				'description_nl' => ($public_only === false || $description_visible === true) ? ($description['nl'] ?? '') : '',
				'description_fr' => ($public_only === false || $description_visible === true) ? ($description['fr'] ?? '') : '',
				'notes_en' => ($public_only === false || $notes_visible === true) ? ($notes['en'] ?? '') : '',
				'notes_nl' => ($public_only === false || $notes_visible === true) ? ($notes['nl'] ?? '') : '',
				'notes_fr' => ($public_only === false || $notes_visible === true) ? ($notes['fr'] ?? '') : '',
				'description_visible' => $description_visible ? 1 : 0,
				'notes_visible' => $notes_visible ? 1 : 0,
				'created' => (string) $actor->created,
				'updated' => (string) $actor->updated,
			];
		}

		return [ 'headers' => $headers, 'rows' => $rows ];
	}

	/**
	 * Find a coordinate pair for a row
	 *
	 * @access private
	 * @param string $dataset Dataset name
	 * @param array $row Export row
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ 0: float, 1: float }|null $coordinates Longitude, latitude
	 */
	private static function coordinates_for_row(string $dataset, array $row, bool $public_only): ?array {
		if ($dataset === 'building') {
			if ($public_only === true && (int) ($row['address_visible'] ?? 0) !== 1) {
				return null;
			}

			return self::parse_coordinates($row['longitude'] ?? '', $row['latitude'] ?? '');
		}

		$id = (int) ($row['id'] ?? 0);
		if ($id <= 0) {
			return null;
		}

		if ($dataset === 'sgraffito') {
			try {
				$sgraffito = \Sgraffito::get_by_id($id);
			} catch (\Exception $e) {
				return null;
			}
			return self::coordinates_for_sgraffito($sgraffito, $public_only);
		}

		try {
			$actor = \Actor::get_by_id($id);
		} catch (\Exception $e) {
			return null;
		}
		foreach ($actor->get_sgraffiti() as $sgraffito) {
			$coordinates = self::coordinates_for_sgraffito($sgraffito, $public_only);
			if ($coordinates !== null) {
				return $coordinates;
			}
		}

		return null;
	}

	/**
	 * Find coordinates from the first linked building of a sgraffito
	 *
	 * @access private
	 * @param \Sgraffito $sgraffito Sgraffito
	 * @param bool $public_only Apply public visibility rules
	 * @return array{ 0: float, 1: float }|null $coordinates
	 */
	private static function coordinates_for_sgraffito(\Sgraffito $sgraffito, bool $public_only): ?array {
		foreach ($sgraffito->get_buildings() as $building) {
			if ($public_only === true && (int) $building->address_visible !== 1) {
				continue;
			}
			$coordinates = self::parse_coordinates((string) $building->longitude, (string) $building->latitude);
			if ($coordinates !== null) {
				return $coordinates;
			}
		}

		return null;
	}

	/**
	 * Parse and validate a coordinate pair
	 *
	 * @access private
	 * @param mixed $longitude Longitude value
	 * @param mixed $latitude Latitude value
	 * @return array{ 0: float, 1: float }|null $coordinates
	 */
	private static function parse_coordinates($longitude, $latitude): ?array {
		if (is_numeric($longitude) === false || is_numeric($latitude) === false) {
			return null;
		}

		$lng = (float) $longitude;
		$lat = (float) $latitude;
		if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
			return null;
		}
		if ($lat === 0.0 && $lng === 0.0) {
			return null;
		}

		return [ $lng, $lat ];
	}

	/**
	 * Check whether a text label is publicly visible
	 *
	 * @access private
	 * @param object $object Model object
	 * @param string $label Text label
	 * @return bool $visible
	 */
	private static function text_visible($object, string $label): bool {
		$flag = $label . '_visible';
		if (isset($object->$flag) === false) {
			return true;
		}

		return (int) $object->$flag === 1;
	}

	/**
	 * Check whether a building address is publicly visible
	 *
	 * @access private
	 * @param object $building Building
	 * @return bool $visible
	 */
	private static function address_visible($building): bool {
		if (isset($building->address_visible) === false) {
			return true;
		}

		return (int) $building->address_visible === 1;
	}

	/**
	 * Read translated object text values keyed by language short name
	 *
	 * @access private
	 * @param string $classname Object classname in object_text
	 * @param int $object_id Object id
	 * @param string $label Text label
	 * @return array $translations
	 */
	private static function translations(string $classname, int $object_id, string $label): array {
		$db = \Skeleton\Database\Database::get();
		$rows = $db->get_all(
			'SELECT l.name_short AS language, ot.content
			 FROM object_text ot
			 JOIN language l ON l.id = ot.language_id
			 WHERE ot.classname = ? AND ot.object_id = ? AND ot.label = ?
			 ORDER BY ot.id',
			[ $classname, $object_id, $label ]
		);

		$translations = [ 'en' => '', 'nl' => '', 'fr' => '' ];
		foreach ($rows as $row) {
			$language = (string) $row['language'];
			if (array_key_exists($language, $translations) === false) {
				continue;
			}
			$translations[$language] = (string) $row['content'];
		}

		return $translations;
	}

	/**
	 * Serialize rows as CSV
	 *
	 * @access private
	 * @param array $headers Column headers
	 * @param array $rows Rows
	 * @return string $contents
	 */
	private static function to_csv(array $headers, array $rows): string {
		$handle = fopen('php://temp', 'r+');
		if ($handle === false) {
			return '';
		}

		fputcsv($handle, $headers, ',', '"', '\\');
		foreach ($rows as $row) {
			$line = [];
			foreach ($headers as $header) {
				$line[] = $row[$header] ?? '';
			}
			fputcsv($handle, $line, ',', '"', '\\');
		}

		rewind($handle);
		$content = stream_get_contents($handle);
		fclose($handle);

		return $content === false ? '' : $content;
	}

	/**
	 * Serialize rows as legacy XLS
	 *
	 * @access private
	 * @param string $dataset Dataset name for the sheet title
	 * @param array $headers Column headers
	 * @param array $rows Rows
	 * @return string $contents
	 * @throws \RuntimeException When PhpSpreadsheet is unavailable or writing fails
	 */
	private static function to_xls(string $dataset, array $headers, array $rows): string {
		if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet') === false) {
			throw new \RuntimeException('PhpSpreadsheet is required for XLS exports');
		}

		$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
		$sheet = $spreadsheet->getActiveSheet();
		$sheet->setTitle(ucfirst($dataset));

		$sheet->fromArray($headers, null, 'A1');
		$row_index = 2;
		foreach ($rows as $row) {
			$line = [];
			foreach ($headers as $header) {
				$line[] = $row[$header] ?? '';
			}
			$sheet->fromArray($line, null, 'A' . $row_index);
			$row_index++;
		}

		foreach (range(1, count($headers)) as $column_index) {
			$column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column_index);
			$sheet->getColumnDimension($column)->setAutoSize(true);
		}
		$sheet->freezePane('A2');

		$temporary_path = tempnam(sys_get_temp_dir(), 'sgraffito-export-');
		if ($temporary_path === false) {
			throw new \RuntimeException('Could not create a temporary XLS file');
		}

		try {
			$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xls($spreadsheet);
			$writer->save($temporary_path);
			$content = file_get_contents($temporary_path);
			if ($content === false) {
				throw new \RuntimeException('Could not read the generated XLS file');
			}
			return $content;
		} finally {
			if (is_file($temporary_path) === true) {
				@unlink($temporary_path);
			}
		}
	}
}
