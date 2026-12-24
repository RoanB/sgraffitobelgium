<?php
/**
 * IIIF Presentation API 3 documents
 *
 * Builds manifests and collections for the public catalogue. Visibility rules
 * from Public_View are applied here: archived records are never exposed, a
 * building address only when its flag allows it, and notes or descriptions
 * only when the corresponding flag is set.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Iiif_Presentation {

	/**
	 * Build a manifest for one catalogue object
	 *
	 * @access public
	 * @param string $type sgraffito, building or actor
	 * @param int $id Object id
	 * @param string|null $base Optional base URL override
	 * @return array|null $manifest Null when the object is missing or archived
	 */
	public static function manifest_for(string $type, int $id, ?string $base = null): ?array {
		if ($id <= 0) {
			return null;
		}

		switch ($type) {
			case 'sgraffito':
				return self::sgraffito_manifest($id, $base);
			case 'building':
				return self::building_manifest($id, $base);
			case 'actor':
				return self::actor_manifest($id, $base);
		}

		return null;
	}

	/**
	 * Get a canvas document by object and picture id
	 *
	 * @access public
	 * @param string $type sgraffito, building or actor
	 * @param int $object_id Object id
	 * @param int $picture_id Picture id
	 * @param string|null $base Optional base URL override
	 * @return array|null $canvas
	 */
	public static function canvas(string $type, int $object_id, int $picture_id, ?string $base = null): ?array {
		$canvas = self::find_canvas($type, $object_id, $picture_id, $base);
		if ($canvas === null) {
			return null;
		}

		return [ '@context' => \Iiif_Service::PRESENTATION_CONTEXT ] + $canvas;
	}

	/**
	 * Get an annotation page document by object and picture id
	 *
	 * @access public
	 * @param string $type sgraffito, building or actor
	 * @param int $object_id Object id
	 * @param int $picture_id Picture id
	 * @param string|null $base Optional base URL override
	 * @return array|null $page
	 */
	public static function annotation_page(string $type, int $object_id, int $picture_id, ?string $base = null): ?array {
		$canvas = self::find_canvas($type, $object_id, $picture_id, $base);
		if ($canvas === null || empty($canvas['items'][0])) {
			return null;
		}

		return [ '@context' => \Iiif_Service::PRESENTATION_CONTEXT ] + $canvas['items'][0];
	}

	/**
	 * Get an annotation document by object and picture id
	 *
	 * @access public
	 * @param string $type sgraffito, building or actor
	 * @param int $object_id Object id
	 * @param int $picture_id Picture id
	 * @param string|null $base Optional base URL override
	 * @return array|null $annotation
	 */
	public static function annotation(string $type, int $object_id, int $picture_id, ?string $base = null): ?array {
		$canvas = self::find_canvas($type, $object_id, $picture_id, $base);
		if ($canvas === null || empty($canvas['items'][0]['items'][0])) {
			return null;
		}

		return [ '@context' => \Iiif_Service::PRESENTATION_CONTEXT ] + $canvas['items'][0]['items'][0];
	}

	/**
	 * Find a canvas in the manifest of a public object
	 *
	 * @access private
	 * @param string $type sgraffito, building or actor
	 * @param int $object_id Object id
	 * @param int $picture_id Picture id
	 * @param string|null $base Optional base URL override
	 * @return array|null $canvas
	 */
	private static function find_canvas(string $type, int $object_id, int $picture_id, ?string $base = null): ?array {
		if ($object_id <= 0 || $picture_id <= 0) {
			return null;
		}

		$manifest = self::manifest_for($type, $object_id, $base);
		if ($manifest === null) {
			return null;
		}

		$expected_id = \Iiif_Service::base_url($base) . '/' . $type . '/' . $object_id . '/canvas/' . $picture_id;
		foreach ($manifest['items'] ?? [] as $canvas) {
			if (isset($canvas['id']) && $canvas['id'] === $expected_id) {
				return $canvas;
			}
		}

		return null;
	}

	/**
	 * Build a collection document
	 *
	 * `all` links to the three type collections; each type collection lists
	 * the public manifests of that type.
	 *
	 * @access public
	 * @param string $type all, sgraffito, building or actor
	 * @param string|null $base Optional base URL override
	 * @return array|null $collection Null for an unknown type
	 */
	public static function collection(string $type, ?string $base = null): ?array {
		if ($type === 'all') {
			$items = [];
			$labels = [
				'sgraffito' => 'Sgraffito',
				'building' => 'Building',
				'actor' => 'Actor',
			];
			foreach ($labels as $key => $label) {
				$items[] = [
					'id' => \Iiif_Service::collection_url($key, $base),
					'type' => 'Collection',
					'label' => self::language_map($label),
				];
			}

			return [
				'@context' => \Iiif_Service::PRESENTATION_CONTEXT,
				'id' => \Iiif_Service::collection_url('all', $base),
				'type' => 'Collection',
				'label' => self::language_map('Sgraffito Belgium'),
				'items' => $items,
			];
		}

		if (in_array($type, [ 'sgraffito', 'building', 'actor' ], true) === false) {
			return null;
		}

		$db = \Skeleton\Database\Database::get();
		$rows = $db->get_all(
			'SELECT id FROM `' . $type . '` WHERE archived IS NULL ORDER BY id'
		);

		$items = [];
		foreach ($rows as $row) {
			$id = (int) $row['id'];
			$object = self::get_public_object($type, $id);
			if ($object === null) {
				continue;
			}

			$items[] = [
				'id' => \Iiif_Service::manifest_url($type, $id, $base),
				'type' => 'Manifest',
				'label' => self::language_map(self::public_label($type, $object)),
			];
		}

		$labels = [
			'sgraffito' => 'Sgraffito',
			'building' => 'Building',
			'actor' => 'Actor',
		];

		return [
			'@context' => \Iiif_Service::PRESENTATION_CONTEXT,
			'id' => \Iiif_Service::collection_url($type, $base),
			'type' => 'Collection',
			'label' => self::language_map($labels[$type] . ' collection'),
			'items' => $items,
		];
	}

	/**
	 * Get a language map with a single value
	 *
	 * @access public
	 * @param string $value Text value
	 * @param string|null $language Language tag, none when not translated
	 * @return array $language_map
	 */
	public static function language_map(string $value, ?string $language = null): array {
		$language = trim((string) $language);
		if ($language === '') {
			$language = 'none';
		}

		return [ $language => [ $value ] ];
	}

	/**
	 * Turn a language short => text map into an IIIF language map
	 *
	 * @access public
	 * @param array $translations Language short => text
	 * @return array $language_map
	 */
	public static function language_map_from_translations(array $translations): array {
		$map = [];
		foreach ($translations as $language => $value) {
			$value = trim((string) $value);
			if ($value === '') {
				continue;
			}
			$language = trim((string) $language);
			if ($language === '') {
				$language = 'none';
			}
			$map[$language] = [ $value ];
		}

		return $map;
	}

	/**
	 * Read translated object text rows across all languages
	 *
	 * @access public
	 * @param string $classname Object classname stored in object_text
	 * @param int $object_id Object id
	 * @param string $label Text label, for example name, description or notes
	 * @return array $translations Language short => content
	 */
	public static function text_translations(string $classname, int $object_id, string $label): array {
		if ($object_id <= 0) {
			return [];
		}

		$db = \Skeleton\Database\Database::get();
		$rows = $db->get_all(
			'SELECT l.name_short AS language, ot.content
			 FROM object_text ot
			 JOIN language l ON l.id = ot.language_id
			 WHERE ot.classname = ? AND ot.object_id = ? AND ot.label = ?
			 ORDER BY ot.id',
			[ $classname, $object_id, $label ]
		);

		$translations = [];
		foreach ($rows as $row) {
			$content = trim((string) $row['content']);
			if ($content === '') {
				continue;
			}
			$translations[(string) $row['language']] = $content;
		}

		return $translations;
	}

	/**
	 * Read the translated name of a taxonomy object as a language map
	 *
	 * @access public
	 * @param string $classname Taxonomy classname stored in object_text
	 * @param mixed $object_id Taxonomy object id
	 * @param string $label Text label
	 * @param string $fallback Fallback text when object_text has no value
	 * @return array $language_map
	 */
	public static function translated_map(string $classname, $object_id, string $label = 'name', string $fallback = ''): array {
		$object_id = (int) $object_id;
		if ($object_id <= 0) {
			return [];
		}

		$translations = self::text_translations($classname, $object_id, $label);
		if (count($translations) > 0) {
			return self::language_map_from_translations($translations);
		}

		if ($fallback === '') {
			$fallback = trim((string) \Util::get_object_text_name($classname, $object_id, $label));
		}
		if ($fallback === '') {
			return [];
		}

		return self::language_map($fallback);
	}

	/**
	 * Check whether a text label is visible publicly
	 *
	 * Matches Public_View::visible_text(): a missing flag defaults to visible,
	 * a set flag must be 1.
	 *
	 * @access private
	 * @param mixed $object Object with a <label>_visible property
	 * @param string $label Text label
	 * @return bool $visible
	 */
	private static function text_is_visible($object, string $label): bool {
		$flag = $label . '_visible';
		if (isset($object->$flag) === false) {
			return true;
		}

		return (int) $object->$flag === 1;
	}

	/**
	 * Build a metadata value map for a text label
	 *
	 * @access private
	 * @param string $classname Object classname
	 * @param int $object_id Object id
	 * @param string $label Text label
	 * @param string $fallback Fallback text
	 * @return array $language_map
	 */
	private static function text_value_map(string $classname, int $object_id, string $label, string $fallback = ''): array {
		$translations = self::text_translations($classname, $object_id, $label);
		if (count($translations) > 0) {
			return self::language_map_from_translations($translations);
		}
		if (trim($fallback) === '') {
			return [];
		}

		return self::language_map($fallback);
	}

	/**
	 * Add a metadata entry when it has a value
	 *
	 * @access private
	 * @param array $metadata Metadata list, appended by reference
	 * @param string $label Metadata label
	 * @param array $value_map IIIF language map
	 */
	private static function add_metadata(array &$metadata, string $label, array $value_map): void {
		if (count($value_map) === 0) {
			return;
		}

		$metadata[] = [
			'label' => self::language_map($label),
			'value' => $value_map,
		];
	}

	/**
	 * Load a public non-archived object
	 *
	 * @access private
	 * @param string $type sgraffito, building or actor
	 * @param int $id Object id
	 * @return object|null $object
	 */
	private static function get_public_object(string $type, int $id): ?object {
		$classname = ucfirst($type);
		try {
			$object = $classname::get_by_id($id);
		} catch (\Exception $e) {
			return null;
		}

		if ($object->archived !== null) {
			return null;
		}

		return $object;
	}

	/**
	 * Get the public display label of an object
	 *
	 * @access private
	 * @param string $type sgraffito, building or actor
	 * @param object $object Model object
	 * @return string $label
	 */
	private static function public_label(string $type, $object): string {
		if ($type === 'building') {
			return \Public_View::building_name($object);
		}

		return (string) $object->get_display_name();
	}

	/**
	 * Build the sgraffito manifest
	 *
	 * @access private
	 * @param int $id Sgraffito id
	 * @param string|null $base Optional base URL override
	 * @return array|null $manifest
	 */
	private static function sgraffito_manifest(int $id, ?string $base = null): ?array {
		$object = self::get_public_object('sgraffito', $id);
		if ($object === null) {
			return null;
		}

		$label = self::public_label('sgraffito', $object);
		$metadata = [];

		self::add_metadata($metadata, 'Style', self::translated_map('Style', $object->style_id));
		self::add_metadata($metadata, 'Theme', self::translated_map('Theme', $object->theme_id));
		self::add_metadata($metadata, 'Condition', self::translated_map('Sgraffito_Condition', $object->sgraffito_condition_id));
		self::add_metadata($metadata, 'Placement', self::translated_map('Sgraffito_Placement', $object->sgraffito_placement_id));
		self::add_metadata($metadata, 'Application method', self::translated_map('Application_Method', $object->application_method_id));

		$figurative = trim((string) $object->figurative_decorative);
		if ($figurative !== '') {
			self::add_metadata($metadata, 'Figurative or decorative', self::language_map(ucfirst($figurative)));
		}

		$building_labels = [];
		foreach ($object->get_buildings() as $building) {
			$building_labels[] = \Public_View::building_name($building);
		}
		if (count($building_labels) > 0) {
			self::add_metadata($metadata, 'Buildings', self::language_map(implode('; ', array_unique($building_labels))));
		}

		$actor_labels = [];
		foreach ($object->get_actors() as $actor) {
			$actor_labels[] = (string) $actor->get_display_name();
		}
		if (count($actor_labels) > 0) {
			self::add_metadata($metadata, 'Actors', self::language_map(implode('; ', array_unique($actor_labels))));
		}

		if (self::text_is_visible($object, 'description') === true) {
			self::add_metadata(
				$metadata,
				'Description',
				self::text_value_map('Sgraffito', $id, 'description', $object->get_public_description())
			);
		}
		if (self::text_is_visible($object, 'notes') === true) {
			self::add_metadata(
				$metadata,
				'Notes',
				self::text_value_map('Sgraffito', $id, 'notes', $object->get_public_notes())
			);
		}

		$pictures = self::object_pictures($object);
		$manifest = self::build_manifest($object, 'sgraffito', $id, $label, $metadata, $pictures, $base);
		$manifest['homepage'] = [[
			'id' => \Public_View::site_url($object->get_public_path()),
			'type' => 'Text',
			'label' => self::language_map($label),
			'format' => 'text/html',
		]];

		return $manifest;
	}

	/**
	 * Build the building manifest
	 *
	 * @access private
	 * @param int $id Building id
	 * @param string|null $base Optional base URL override
	 * @return array|null $manifest
	 */
	private static function building_manifest(int $id, ?string $base = null): ?array {
		$object = self::get_public_object('building', $id);
		if ($object === null) {
			return null;
		}

		$label = self::public_label('building', $object);
		$metadata = [];

		self::add_metadata($metadata, 'Type', self::translated_map('Building_Type', $object->building_type_id));

		$address = \Public_View::building_address($object);
		if ($address !== '') {
			self::add_metadata($metadata, 'Address', self::language_map($address));
		}

		self::add_metadata($metadata, 'Province', self::translated_map('Province', $object->province_id));

		$build_year = trim((string) $object->build_year);
		if ($build_year !== '') {
			self::add_metadata($metadata, 'Build year', self::language_map($build_year));
		}

		if (self::text_is_visible($object, 'description') === true) {
			self::add_metadata(
				$metadata,
				'Description',
				self::text_value_map('Building', $id, 'description', $object->get_public_description())
			);
		}
		if (self::text_is_visible($object, 'notes') === true) {
			self::add_metadata(
				$metadata,
				'Notes',
				self::text_value_map('Building', $id, 'notes', $object->get_public_notes())
			);
		}

		$sgraffito_labels = [];
		foreach ($object->get_sgraffiti() as $sgraffito) {
			$sgraffito_labels[] = (string) $sgraffito->get_display_name();
		}
		if (count($sgraffito_labels) > 0) {
			self::add_metadata($metadata, 'Sgraffiti', self::language_map(implode('; ', array_unique($sgraffito_labels))));
		}

		$pictures = self::object_pictures($object);
		$manifest = self::build_manifest($object, 'building', $id, $label, $metadata, $pictures, $base);
		$manifest['homepage'] = [[
			'id' => \Public_View::site_url($object->get_public_path()),
			'type' => 'Text',
			'label' => self::language_map($label),
			'format' => 'text/html',
		]];

		return $manifest;
	}

	/**
	 * Build the actor manifest
	 *
	 * @access private
	 * @param int $id Actor id
	 * @param string|null $base Optional base URL override
	 * @return array|null $manifest
	 */
	private static function actor_manifest(int $id, ?string $base = null): ?array {
		$object = self::get_public_object('actor', $id);
		if ($object === null) {
			return null;
		}

		$label = self::public_label('actor', $object);
		$metadata = [];

		self::add_metadata($metadata, 'Role', self::translated_map('Actor_Role', $object->actor_role_id));
		self::add_metadata($metadata, 'Functionality', self::translated_map('Actor_Functionality', $object->actor_functionality_id));
		self::add_metadata($metadata, 'Style', self::translated_map('Style', $object->style_id));

		$birth_date = trim((string) $object->birth_date);
		if ($birth_date !== '') {
			self::add_metadata($metadata, 'Birth date', self::language_map($birth_date));
		}
		$death_date = trim((string) $object->death_date);
		if ($death_date !== '') {
			self::add_metadata($metadata, 'Death date', self::language_map($death_date));
		}

		if (self::text_is_visible($object, 'description') === true) {
			self::add_metadata(
				$metadata,
				'Description',
				self::text_value_map('Actor', $id, 'description', $object->get_public_description())
			);
		}
		if (self::text_is_visible($object, 'notes') === true) {
			self::add_metadata(
				$metadata,
				'Notes',
				self::text_value_map('Actor', $id, 'notes', $object->get_public_notes())
			);
		}

		$sgraffito_labels = [];
		foreach ($object->get_sgraffiti() as $sgraffito) {
			$sgraffito_labels[] = (string) $sgraffito->get_display_name();
		}
		if (count($sgraffito_labels) > 0) {
			self::add_metadata($metadata, 'Sgraffiti', self::language_map(implode('; ', array_unique($sgraffito_labels))));
		}

		$pictures = self::object_pictures($object);
		$manifest = self::build_manifest($object, 'actor', $id, $label, $metadata, $pictures, $base);
		$manifest['homepage'] = [[
			'id' => \Public_View::site_url($object->get_public_path()),
			'type' => 'Text',
			'label' => self::language_map($label),
			'format' => 'text/html',
		]];

		return $manifest;
	}

	/**
	 * Build the shared manifest structure with canvases
	 *
	 * @access private
	 * @param object $object Model object
	 * @param string $type Resource type
	 * @param int $id Object id
	 * @param string $label Display label
	 * @param array $metadata Metadata entries
	 * @param array $pictures Picture data rows
	 * @param string|null $base Optional base URL override
	 * @return array $manifest
	 */
	private static function build_manifest(
		$object,
		string $type,
		int $id,
		string $label,
		array $metadata,
		array $pictures,
		?string $base = null
	): array {
		$resource_url = \Iiif_Service::base_url($base) . '/' . $type . '/' . $id;
		$canvases = [];
		$index = 0;
		foreach ($pictures as $picture) {
			$index++;
			$canvas_label = $label;
			if ($index > 1) {
				$canvas_label .= ' (' . $index . ')';
			}

			$canvas_id = $resource_url . '/canvas/' . $picture['id'];
			$service_id = \Iiif_Service::picture_url($picture['id'], $base);
			$image_url = \Iiif_Service::picture_image_url($picture['id'], 'full', 'max', '0', 'default', 'jpg', $base);

			$canvases[] = [
				'id' => $canvas_id,
				'type' => 'Canvas',
				'label' => self::language_map($canvas_label),
				'width' => $picture['width'],
				'height' => $picture['height'],
				'items' => [[
					'id' => $canvas_id . '/page',
					'type' => 'AnnotationPage',
					'items' => [[
						'id' => $canvas_id . '/page/annotation',
						'type' => 'Annotation',
						'motivation' => 'painting',
						'body' => [
							'id' => $image_url,
							'type' => 'Image',
							'format' => 'image/jpeg',
							'width' => $picture['width'],
							'height' => $picture['height'],
							'service' => [[
								'id' => $service_id,
								'type' => 'ImageService3',
								'profile' => \Iiif_Service::IMAGE_PROFILE,
							]],
						],
						'target' => $canvas_id,
					]],
				]],
			];
		}

		$manifest = [
			'@context' => \Iiif_Service::PRESENTATION_CONTEXT,
			'id' => \Iiif_Service::manifest_url($type, $id, $base),
			'type' => 'Manifest',
			'label' => self::language_map($label),
		];
		if (count($metadata) > 0) {
			$manifest['metadata'] = $metadata;
		}
		$manifest['items'] = $canvases;
		if (count($pictures) > 0) {
			$manifest['thumbnail'] = [ self::thumbnail_for_picture($pictures[0]['id'], $base) ];
		}

		return $manifest;
	}

	/**
	 * Get all pictures of an object: main picture first, then gallery pictures
	 *
	 * @access private
	 * @param object $object Model object
	 * @return array $pictures Rows with id, width and height
	 */
	private static function object_pictures($object): array {
		$pictures = [];
		$seen = [];

		$main_id = isset($object->picture_id) ? (int) $object->picture_id : 0;
		if ($main_id > 0) {
			$picture = self::load_picture($main_id);
			if ($picture !== null) {
				$pictures[] = $picture;
				$seen[$main_id] = true;
			}
		}

		foreach (\Object_Picture::get_by_object($object) as $link) {
			$picture_id = (int) $link->picture_id;
			if ($picture_id <= 0 || isset($seen[$picture_id]) === true) {
				continue;
			}
			$picture = self::load_picture($picture_id);
			if ($picture === null) {
				continue;
			}
			$seen[$picture_id] = true;
			$pictures[] = $picture;
		}

		return $pictures;
	}

	/**
	 * Load picture dimension data for a picture id
	 *
	 * @access private
	 * @param int $picture_id Picture/file id
	 * @return array|null $picture
	 */
	private static function load_picture(int $picture_id): ?array {
		try {
			$file = \Skeleton\File\File::get_by_id($picture_id);
		} catch (\Exception $e) {
			return null;
		}

		if (($file instanceof \Skeleton\File\Picture\Picture) === false) {
			return null;
		}

		try {
			$path = $file->get_path();
		} catch (\Exception $e) {
			return null;
		}

		$dimensions = \Iiif_Image::dimensions($path, (string) $file->mime_type);
		if ($dimensions === null) {
			return null;
		}

		return [
			'id' => (int) $file->id,
			'width' => $dimensions['width'],
			'height' => $dimensions['height'],
		];
	}

	/**
	 * Build an IIIF thumbnail reference for a picture
	 *
	 * @access private
	 * @param int $picture_id Picture id
	 * @param string|null $base Optional base URL override
	 * @return array $thumbnail
	 */
	private static function thumbnail_for_picture(int $picture_id, ?string $base = null): array {
		$service_id = \Iiif_Service::picture_url($picture_id, $base);

		return [
			'id' => $service_id . '/full/!320,320/0/default.jpg',
			'type' => 'Image',
			'format' => 'image/jpeg',
			'service' => [[
				'id' => $service_id,
				'type' => 'ImageService3',
				'profile' => \Iiif_Service::IMAGE_PROFILE,
			]],
		];
	}
}
