<?php
/**
 * Public_View class
 *
 * Helpers shared by the public front application: translated text with
 * fallbacks, visibility rules and small formatting utilities. The admin
 * decides per object which text may be shown publicly through the
 * *_visible flags; every public template goes through this class so that
 * rule lives in one place.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Public_View {

	/**
	 * Get the current language without failing when none is set
	 *
	 * @access public
	 * @return \Skeleton\I18n\Language|null $language
	 */
	public static function language() {
		try {
			return \Language::get();
		} catch (\Exception $e) {
			return null;
		}
	}

	/**
	 * Get the id of the current language, 0 when no language is set
	 *
	 * @access public
	 * @return int $language_id
	 */
	public static function language_id(): int {
		$language = self::language();
		if ($language === null) {
			return 0;
		}

		return (int) $language->id;
	}

	/**
	 * Get a translated object text with fallbacks
	 *
	 * Tries the current language first, then English, Dutch and French,
	 * which are the languages the catalogue is maintained in.
	 *
	 * @access public
	 * @param mixed $object Any model with text_<language>_<label> fields
	 * @param string $label Text label, for example name, description or notes
	 * @return string $value
	 */
	public static function text($object, string $label): string {
		$languages = [];

		$language = self::language();
		if ($language !== null) {
			$languages[] = $language->name_short;
		}

		foreach ([ 'en', 'nl', 'fr' ] as $fallback) {
			if (in_array($fallback, $languages, true) === false) {
				$languages[] = $fallback;
			}
		}

		foreach ($languages as $language_short) {
			$key = 'text_' . $language_short . '_' . $label;
			if (!isset($object->$key)) {
				continue;
			}

			$value = trim((string) $object->$key);
			if ($value !== '') {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Get a translated object text only when its visibility flag allows it
	 *
	 * Notes are hidden and descriptions are shown by default, but the admin
	 * can flip either flag per object.
	 *
	 * @access public
	 * @param mixed $object Any model with a <label>_visible flag
	 * @param string $label Text label, description or notes
	 * @return string $value
	 */
	public static function visible_text($object, string $label): string {
		$flag = $label . '_visible';
		if (isset($object->$flag) && (int) $object->$flag !== 1) {
			return '';
		}

		return self::text($object, $label);
	}

	/**
	 * Get the public address of a building
	 *
	 * Returns an empty string when the address visibility flag is off.
	 *
	 * @access public
	 * @param \Building $building
	 * @return string $address
	 */
	public static function building_address(\Building $building): string {
		if (isset($building->address_visible) && (int) $building->address_visible !== 1) {
			return '';
		}

		$parts = [];

		$street = trim($building->street . ' ' . $building->house_number);
		if ($street !== '') {
			$parts[] = $street;
		}

		$city = trim($building->zip . ' ' . $building->city);
		if ($city !== '') {
			$parts[] = $city;
		}

		return implode(', ', $parts);
	}

	/**
	 * Get a public-safe display name for a building
	 *
	 * The model's display name falls back to the address, which must not be
	 * shown when the address visibility flag is off.
	 *
	 * @access public
	 * @param \Building $building
	 * @return string $name
	 */
	public static function building_name(\Building $building): string {
		$name = trim((string) $building->name);
		if ($name !== '') {
			return $name;
		}

		$address = self::building_address($building);
		if ($address !== '') {
			return $address;
		}

		return 'Building #' . $building->id;
	}

	/**
	 * Get the public picture URL for a picture id
	 *
	 * @access public
	 * @param mixed $picture_id Picture id, may be empty
	 * @param string|null $size Registered resize configuration
	 * @return string $url
	 */
	public static function picture_url($picture_id, ?string $size = null): string {
		if (empty($picture_id)) {
			return '';
		}

		$url = '/picture/show?id=' . (int) $picture_id;
		if ($size !== null) {
			$url .= '&size=' . rawurlencode($size);
		}

		return $url;
	}

	/**
	 * Check whether a picture may be served publicly
	 *
	 * Only pictures attached as main picture to, or as gallery picture of, a
	 * non-archived sgraffito, building or actor are public. Anything else in
	 * the shared file store must not be exposed.
	 *
	 * @access public
	 * @param mixed $picture_id Picture/file id, may be empty or invalid
	 * @return bool $is_public
	 */
	public static function is_public_picture($picture_id): bool {
		$picture_id = (int) $picture_id;
		if ($picture_id <= 0) {
			return false;
		}

		$db = \Skeleton\Database\Database::get();
		$is_public = $db->get_one(
			'SELECT 1 FROM (
				SELECT picture_id, archived FROM sgraffito
				UNION ALL SELECT picture_id, archived FROM building
				UNION ALL SELECT picture_id, archived FROM actor
			) AS attached
			WHERE attached.picture_id = ? AND attached.archived IS NULL
			UNION ALL
			SELECT 1 FROM object_picture op
			WHERE op.picture_id = ?
			  AND (
				(op.classname = ? AND EXISTS (SELECT 1 FROM sgraffito x WHERE x.id = op.object_id AND x.archived IS NULL))
				OR (op.classname = ? AND EXISTS (SELECT 1 FROM building x WHERE x.id = op.object_id AND x.archived IS NULL))
				OR (op.classname = ? AND EXISTS (SELECT 1 FROM actor x WHERE x.id = op.object_id AND x.archived IS NULL))
			  )
			LIMIT 1',
			[ $picture_id, $picture_id, 'Sgraffito', 'Building', 'Actor' ]
		);

		return $is_public !== null;
	}

	/**
	 * Get the options of a taxonomy table in the current language
	 *
	 * Used by the public filter dropdowns. Archived taxonomy objects are
	 * never offered.
	 *
	 * @access public
	 * @param string $table Taxonomy table
	 * @param string $classname Classname used in object_text
	 * @return array $options Rows with id and name
	 */
	public static function taxonomy_options(string $table, string $classname): array {
		$db = \Skeleton\Database\Database::get();

		return $db->get_all(
			'SELECT o.id, COALESCE(t.content, o.identifier) AS name
			 FROM `' . $table . '` o
			 LEFT JOIN object_text t
			        ON t.object_id = o.id
			       AND t.classname = ?
			       AND t.label = ?
			       AND t.language_id = ?
			 WHERE o.archived IS NULL
			 ORDER BY name ASC',
			[ $classname, 'name', self::language_id() ]
		);
	}

	/**
	 * Check whether an object has a usable coordinate pair
	 *
	 * Buildings whose address visibility flag is off are never treated as
	 * having public coordinates: showing a pin would reveal the address.
	 *
	 * @access public
	 * @param mixed $object Object with latitude and longitude fields
	 * @return bool
	 */
	public static function has_coordinates($object): bool {
		if (!isset($object->latitude) || !isset($object->longitude)) {
			return false;
		}

		if (isset($object->address_visible) && (int) $object->address_visible !== 1) {
			return false;
		}

		if (!is_numeric($object->latitude) || !is_numeric($object->longitude)) {
			return false;
		}

		return true;
	}

	/**
	 * Turn a title into a URL-friendly slug
	 *
	 * @access public
	 * @param string $value Text to convert
	 * @return string $slug Lowercase ASCII slug without surrounding dashes
	 */
	public static function slugify(string $value): string {
		$value = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		if ($value === '') {
			return 'item';
		}

		$transliteration = [
			'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Æ' => 'AE',
			'Ç' => 'C', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ì' => 'I', 'Í' => 'I',
			'Î' => 'I', 'Ï' => 'I', 'Ð' => 'D', 'Ñ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O',
			'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O', 'Œ' => 'OE', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U',
			'Ü' => 'U', 'Ý' => 'Y', 'Þ' => 'TH', 'ß' => 'ss',
			'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae',
			'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i',
			'î' => 'i', 'ï' => 'i', 'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o',
			'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'œ' => 'oe', 'ù' => 'u', 'ú' => 'u', 'û' => 'u',
			'ü' => 'u', 'ý' => 'y', 'þ' => 'th', 'ÿ' => 'y',
		];
		$value = strtr($value, $transliteration);

		if (function_exists('iconv')) {
			$converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
			if ($converted !== false) {
				$value = $converted;
			}
		}

		$value = strtolower($value);
		$value = (string) preg_replace('/[^a-z0-9]+/', '-', $value);
		$value = trim($value, '-');

		if ($value === '') {
			return 'item';
		}

		if (strlen($value) > 80) {
			$value = rtrim(substr($value, 0, 80), '-');
		}

		return $value;
	}

	/**
	 * Read the numeric id from an id-slug route segment
	 *
	 * @access public
	 * @param string $slug Segment like 5-herenhuis-korenmarkt
	 * @return int $id Numeric id or zero
	 */
	public static function id_from_slug(string $slug): int {
		if (preg_match('/^(\d+)(?:-|$)/', trim($slug), $matches) === 1) {
			return (int) $matches[1];
		}

		return 0;
	}

	/**
	 * Build an absolute URL on the public site
	 *
	 * @access public
	 * @param string $path Path and optional query string, starting with /
	 * @return string $url
	 */
	public static function site_url(string $path = '/'): string {
		$scheme = 'http';
		if (
			(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off')
			|| (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
		) {
			$scheme = 'https';
		}

		$host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : 'sgraffitobelgium.buysse.io';
		if ($host === '') {
			$host = 'sgraffitobelgium.buysse.io';
		}

		if ($path === '') {
			$path = '/';
		}
		if ($path[0] !== '/') {
			$path = '/' . $path;
		}

		return $scheme . '://' . $host . $path;
	}

	/**
	 * Redirect a non-canonical public path to its canonical URL
	 *
	 * Preserves an explicit language query parameter and leaves requests that
	 * already use the canonical path untouched.
	 *
	 * @access public
	 * @param string $path Canonical path, starting with /
	 */
	public static function redirect_to_canonical(string $path): void {
		$request_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
		if ($request_path === $path) {
			return;
		}

		$target = $path;
		if (isset($_GET['language']) && is_string($_GET['language']) && trim($_GET['language']) !== '') {
			$target .= '?language=' . rawurlencode(trim($_GET['language']));
		}

		header('Location: ' . $target, true, 301);
		exit;
	}

	/**
	 * Build navigation links for a public address
	 *
	 * Uses the coordinates when they are available and falls back to the
	 * address text. Returns an empty array when neither is present, so the
	 * navigation control only appears where there is an address to navigate to.
	 *
	 * @access public
	 * @param mixed $latitude Latitude value
	 * @param mixed $longitude Longitude value
	 * @param string $address Public address text
	 * @return array $links Provider name => URL
	 */
	public static function navigation_links($latitude, $longitude, string $address): array {
		$address = trim($address);
		$has_coordinates = is_numeric($latitude) && is_numeric($longitude);
		if ($has_coordinates) {
			$lat = (float) $latitude;
			$lng = (float) $longitude;
			$has_coordinates = $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && ($lat != 0 || $lng != 0);
		}

		if ($has_coordinates === false && $address === '') {
			return [];
		}

		if ($has_coordinates) {
			$coordinates = $lat . ',' . $lng;

			return [
				'OpenStreetMap' => 'https://www.openstreetmap.org/directions?to=' . rawurlencode($coordinates),
				'Google Maps' => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($coordinates),
				'Apple Maps' => 'https://maps.apple.com/?daddr=' . rawurlencode($coordinates) . '&dirflg=d',
				'Waze' => 'https://www.waze.com/ul?ll=' . rawurlencode($coordinates) . '&navigate=yes',
			];
		}

		return [
			'OpenStreetMap' => 'https://www.openstreetmap.org/search?query=' . rawurlencode($address),
			'Google Maps' => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address),
			'Apple Maps' => 'https://maps.apple.com/?daddr=' . rawurlencode($address) . '&dirflg=d',
			'Waze' => 'https://www.waze.com/ul?q=' . rawurlencode($address) . '&navigate=yes',
		];
	}
}
