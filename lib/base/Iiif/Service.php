<?php
/**
 * IIIF service helpers
 *
 * URL builders, image information documents and parsing of IIIF Image API
 * request parameters. Kept free of database access so the same rules can be
 * unit tested without a database connection.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Iiif_Service {

	/**
	 * IIIF Image API 3 context URL
	 *
	 * @access public
	 * @var string IMAGE_CONTEXT
	 */
	public const IMAGE_CONTEXT = 'http://iiif.io/api/image/3/context.json';

	/**
	 * IIIF Presentation API 3 context URL
	 *
	 * @access public
	 * @var string PRESENTATION_CONTEXT
	 */
	public const PRESENTATION_CONTEXT = 'http://iiif.io/api/presentation/3/context.json';

	/**
	 * Image service profile advertised in info.json
	 *
	 * @access public
	 * @var string IMAGE_PROFILE
	 */
	public const IMAGE_PROFILE = 'level2';

	/**
	 * Maximum output dimension accepted for an image request
	 *
	 * @access private
	 * @var int MAX_OUTPUT_DIMENSION
	 */
	private const MAX_OUTPUT_DIMENSION = 20000;

	/**
	 * Get the absolute base URL of the IIIF application
	 *
	 * Uses the mount point from the running application configuration when
	 * available, otherwise `/iiif`. An explicit base is used by tests.
	 *
	 * @access public
	 * @param string|null $base Optional base URL override
	 * @return string $base_url
	 */
	public static function base_url(?string $base = null): string {
		if ($base !== null) {
			return rtrim($base, '/');
		}

		$base_uri = '/iiif';
		try {
			$application = \Skeleton\Core\Application::get();
			if (isset($application->config->base_uri)) {
				$trimmed = trim((string) $application->config->base_uri, '/');
				if ($trimmed !== '') {
					$base_uri = '/' . $trimmed;
				}
			}
		} catch (\Exception $e) {
			// Console and tests have no application; use the documented mount point.
		}

		return rtrim(\Public_View::site_url($base_uri), '/');
	}

	/**
	 * Get the image service URL for a picture
	 *
	 * @access public
	 * @param int $picture_id Picture/file id
	 * @param string|null $base Optional base URL override
	 * @return string $url
	 */
	public static function picture_url(int $picture_id, ?string $base = null): string {
		return self::base_url($base) . '/picture/' . $picture_id;
	}

	/**
	 * Get a IIIF Image API request URL for a picture
	 *
	 * @access public
	 * @param int $picture_id Picture/file id
	 * @param string $region IIIF region parameter
	 * @param string $size IIIF size parameter
	 * @param string $rotation IIIF rotation parameter
	 * @param string $quality IIIF quality parameter
	 * @param string $format IIIF format extension
	 * @param string|null $base Optional base URL override
	 * @return string $url
	 */
	public static function picture_image_url(
		int $picture_id,
		string $region = 'full',
		string $size = 'max',
		string $rotation = '0',
		string $quality = 'default',
		string $format = 'jpg',
		?string $base = null
	): string {
		return self::picture_url($picture_id, $base)
			. '/' . $region
			. '/' . $size
			. '/' . $rotation
			. '/' . $quality . '.' . $format;
	}

	/**
	 * Get a manifest URL for a public catalogue object
	 *
	 * @access public
	 * @param string $type sgraffito, building or actor
	 * @param int $id Object id
	 * @param string|null $base Optional base URL override
	 * @return string $url
	 */
	public static function manifest_url(string $type, int $id, ?string $base = null): string {
		return self::base_url($base) . '/' . rawurlencode($type) . '/' . $id . '/manifest';
	}

	/**
	 * Get a collection URL
	 *
	 * @access public
	 * @param string $type all, sgraffito, building or actor
	 * @param string|null $base Optional base URL override
	 * @return string $url
	 */
	public static function collection_url(string $type = 'all', ?string $base = null): string {
		return self::base_url($base) . '/collection/' . rawurlencode($type);
	}

	/**
	 * Build the IIIF Image API 3 info.json document
	 *
	 * @access public
	 * @param int $picture_id Picture/file id
	 * @param int $width Original width in pixels
	 * @param int $height Original height in pixels
	 * @param string|null $base Optional base URL override
	 * @return array $info
	 */
	public static function info_json(int $picture_id, int $width, int $height, ?string $base = null): array {
		if ($width <= 0 || $height <= 0) {
			throw new \InvalidArgumentException('Image dimensions must be positive');
		}

		$info = [
			'@context' => self::IMAGE_CONTEXT,
			'id' => self::picture_url($picture_id, $base),
			'type' => 'ImageService3',
			'protocol' => 'http://iiif.io/api/image',
			'profile' => self::IMAGE_PROFILE,
			'width' => $width,
			'height' => $height,
			'sizes' => self::info_sizes($width, $height),
			'tiles' => self::info_tiles($width, $height),
			'extraQualities' => [ 'color', 'gray', 'bitonal' ],
			'extraFeatures' => [ 'mirroring', 'rotationArbitrary', 'sizeUpscaling' ],
		];

		$extra_formats = [];
		if (function_exists('imagegif')) {
			$extra_formats[] = 'gif';
		}
		if (function_exists('imagewebp')) {
			$extra_formats[] = 'webp';
		}
		if (count($extra_formats) > 0) {
			$info['extraFormats'] = $extra_formats;
		}

		return $info;
	}

	/**
	 * Build the sizes list advertised in info.json
	 *
	 * Includes the original size and a few proportional preview sizes that
	 * the image service is able to deliver.
	 *
	 * @access public
	 * @param int $width Original width
	 * @param int $height Original height
	 * @param array $boxes Box sizes to derive
	 * @return array $sizes
	 */
	public static function info_sizes(int $width, int $height, array $boxes = [ 1024, 512, 256 ]): array {
		if ($width <= 0 || $height <= 0) {
			return [];
		}

		$sizes = [];
		$seen = [];
		$add = static function (int $w, int $h) use (&$sizes, &$seen): void {
			$key = $w . 'x' . $h;
			if (isset($seen[$key])) {
				return;
			}
			$seen[$key] = true;
			$sizes[] = [ 'width' => $w, 'height' => $h ];
		};

		$add($width, $height);
		foreach ($boxes as $box) {
			if ($width <= $box && $height <= $box) {
				continue;
			}
			$scale = min($box / $width, $box / $height);
			$w = max(1, (int) round($width * $scale));
			$h = max(1, (int) round($height * $scale));
			$add($w, $h);
		}

		return $sizes;
	}

	/**
	 * Build the tiles list advertised in info.json
	 *
	 * @access public
	 * @param int $width Original width
	 * @param int $height Original height
	 * @param int $tile_size Tile dimension
	 * @return array $tiles
	 */
	public static function info_tiles(int $width, int $height, int $tile_size = 512): array {
		if ($width <= 0 || $height <= 0) {
			return [];
		}

		$max_dimension = max($width, $height);
		$scale_factors = [];
		$factor = 1;
		$scale_factors[] = $factor;
		while (($max_dimension / $factor) > $tile_size) {
			$factor *= 2;
			$scale_factors[] = $factor;
		}

		return [[
			'width' => $tile_size,
			'height' => $tile_size,
			'scaleFactors' => $scale_factors,
		]];
	}

	/**
	 * Parse a IIIF region parameter into source pixel coordinates
	 *
	 * Supports full, square, x,y,w,h and pct:x,y,w,h.
	 *
	 * @access public
	 * @param string $region Region parameter
	 * @param int $width Source width
	 * @param int $height Source height
	 * @return array{ x: int, y: int, width: int, height: int } $region
	 * @throws \InvalidArgumentException When the region is invalid
	 */
	public static function parse_region(string $region, int $width, int $height): array {
		if ($width <= 0 || $height <= 0) {
			throw new \InvalidArgumentException('Invalid image dimensions');
		}

		$region = trim($region);
		if ($region === 'full') {
			return [ 'x' => 0, 'y' => 0, 'width' => $width, 'height' => $height ];
		}
		if ($region === 'square') {
			$side = min($width, $height);
			return [
				'x' => (int) floor(($width - $side) / 2),
				'y' => (int) floor(($height - $side) / 2),
				'width' => $side,
				'height' => $side,
			];
		}

		$percentages = false;
		if (strpos($region, 'pct:') === 0) {
			$percentages = true;
			$region = substr($region, 4);
		}

		$parts = explode(',', $region);
		if (count($parts) !== 4) {
			throw new \InvalidArgumentException('Invalid region');
		}
		foreach ($parts as $index => $part) {
			$part = trim($part);
			if ($part === '' || is_numeric($part) === false) {
				throw new \InvalidArgumentException('Invalid region');
			}
			$parts[$index] = (float) $part;
		}

		[ $x, $y, $w, $h ] = $parts;
		if ($x < 0 || $y < 0 || $w <= 0 || $h <= 0) {
			throw new \InvalidArgumentException('Invalid region');
		}

		if ($percentages === true) {
			if (($x + $w) > 100.000001 || ($y + $h) > 100.000001) {
				throw new \InvalidArgumentException('Invalid region');
			}
			$x_px = (int) round($width * $x / 100);
			$x2_px = (int) round($width * min(100, $x + $w) / 100);
			$y_px = (int) round($height * $y / 100);
			$y2_px = (int) round($height * min(100, $y + $h) / 100);
			$w_px = $x2_px - $x_px;
			$h_px = $y2_px - $y_px;
			if ($w_px <= 0 || $h_px <= 0) {
				throw new \InvalidArgumentException('Invalid region');
			}

			return [ 'x' => $x_px, 'y' => $y_px, 'width' => $w_px, 'height' => $h_px ];
		}

		$x = (int) round($x);
		$y = (int) round($y);
		$w = (int) round($w);
		$h = (int) round($h);

		if ($w <= 0 || $h <= 0 || $x < 0 || $y < 0 || ($x + $w) > $width || ($y + $h) > $height) {
			throw new \InvalidArgumentException('Invalid region');
		}

		return [ 'x' => $x, 'y' => $y, 'width' => $w, 'height' => $h ];
	}

	/**
	 * Parse a IIIF size parameter into output dimensions
	 *
	 * Supports max, pct:n, w,, ,h, w,h and !w,h. In IIIF Image API 3.0,
	 * requests that would upscale the region require the ^ prefix; without
	 * it an upscaling request is rejected with an invalid argument.
	 *
	 * @access public
	 * @param string $size Size parameter
	 * @param int $region_width Region width
	 * @param int $region_height Region height
	 * @return array{ width: int, height: int } $size
	 * @throws \InvalidArgumentException When the size is invalid
	 */
	public static function parse_size(string $size, int $region_width, int $region_height): array {
		if ($region_width <= 0 || $region_height <= 0) {
			throw new \InvalidArgumentException('Invalid region dimensions');
		}

		$size = trim($size);
		$allow_upscale = false;
		if (strpos($size, '^') === 0) {
			$allow_upscale = true;
			$size = substr($size, 1);
		}

		$confined = false;
		if (strpos($size, '!') === 0) {
			$confined = true;
			$size = substr($size, 1);
		}

		if ($size === 'max') {
			return [ 'width' => $region_width, 'height' => $region_height ];
		}

		if (strpos($size, 'pct:') === 0) {
			$percentage = substr($size, 4);
			if ($percentage === '' || is_numeric($percentage) === false || (float) $percentage <= 0) {
				throw new \InvalidArgumentException('Invalid size');
			}
			$scale = (float) $percentage / 100;
			$out_width = max(1, (int) round($region_width * $scale));
			$out_height = max(1, (int) round($region_height * $scale));
			if (
				$allow_upscale === false
				&& ($out_width > $region_width || $out_height > $region_height)
			) {
				throw new \InvalidArgumentException('Invalid size');
			}
			return self::validate_output_size($out_width, $out_height);
		}

		$parts = explode(',', $size);
		if (count($parts) !== 2) {
			throw new \InvalidArgumentException('Invalid size');
		}

		$width_string = trim($parts[0]);
		$height_string = trim($parts[1]);
		if ($width_string === '' && $height_string === '') {
			throw new \InvalidArgumentException('Invalid size');
		}
		if ($width_string !== '' && is_numeric($width_string) === false) {
			throw new \InvalidArgumentException('Invalid size');
		}
		if ($height_string !== '' && is_numeric($height_string) === false) {
			throw new \InvalidArgumentException('Invalid size');
		}

		if ($width_string !== '' && $height_string !== '') {
			$width = (int) round((float) $width_string);
			$height = (int) round((float) $height_string);
			if ($width <= 0 || $height <= 0) {
				throw new \InvalidArgumentException('Invalid size');
			}

			if ($confined === true) {
				$scale = min($width / $region_width, $height / $region_height);
				if ($allow_upscale === false && $scale > 1) {
					$scale = 1;
				}
				$out_width = max(1, (int) round($region_width * $scale));
				$out_height = max(1, (int) round($region_height * $scale));
				$out_width = min($out_width, $width);
				$out_height = min($out_height, $height);
				return self::validate_output_size($out_width, $out_height);
			}

			if (
				$allow_upscale === false
				&& ($width > $region_width || $height > $region_height)
			) {
				throw new \InvalidArgumentException('Invalid size');
			}
			return self::validate_output_size($width, $height);
		}

		if ($width_string !== '') {
			$width = (int) round((float) $width_string);
			if ($width <= 0) {
				throw new \InvalidArgumentException('Invalid size');
			}
			$height = max(1, (int) round($region_height * ($width / $region_width)));
			if (
				$allow_upscale === false
				&& ($width > $region_width || $height > $region_height)
			) {
				throw new \InvalidArgumentException('Invalid size');
			}
			return self::validate_output_size($width, $height);
		}

		$height = (int) round((float) $height_string);
		if ($height <= 0) {
			throw new \InvalidArgumentException('Invalid size');
		}
		$width = max(1, (int) round($region_width * ($height / $region_height)));
		if (
			$allow_upscale === false
			&& ($width > $region_width || $height > $region_height)
		) {
			throw new \InvalidArgumentException('Invalid size');
		}
		return self::validate_output_size($width, $height);
	}

	/**
	 * Validate output dimensions and guard against oversized requests
	 *
	 * @access private
	 * @param int $width Output width
	 * @param int $height Output height
	 * @return array{ width: int, height: int } $size
	 * @throws \InvalidArgumentException When the dimensions are invalid
	 */
	private static function validate_output_size(int $width, int $height): array {
		if ($width <= 0 || $height <= 0 || $width > self::MAX_OUTPUT_DIMENSION || $height > self::MAX_OUTPUT_DIMENSION) {
			throw new \InvalidArgumentException('Invalid size');
		}

		return [ 'width' => $width, 'height' => $height ];
	}

	/**
	 * Parse a IIIF rotation parameter
	 *
	 * @access public
	 * @param string $rotation Rotation parameter, optionally prefixed with !
	 * @return array{ angle: float, mirror: bool } $rotation
	 * @throws \InvalidArgumentException When the rotation is invalid
	 */
	public static function parse_rotation(string $rotation): array {
		$rotation = trim($rotation);
		$mirror = false;
		if (strpos($rotation, '!') === 0) {
			$mirror = true;
			$rotation = substr($rotation, 1);
		}
		if ($rotation === '' || is_numeric($rotation) === false) {
			throw new \InvalidArgumentException('Invalid rotation');
		}
		$angle = (float) $rotation;
		if ($angle < 0) {
			throw new \InvalidArgumentException('Invalid rotation');
		}
		$angle = fmod($angle, 360.0);

		return [ 'angle' => $angle, 'mirror' => $mirror ];
	}

	/**
	 * Parse a IIIF quality parameter
	 *
	 * @access public
	 * @param string $quality Quality parameter
	 * @return string $quality Normalized quality
	 * @throws \InvalidArgumentException When the quality is unsupported
	 */
	public static function parse_quality(string $quality): string {
		$quality = strtolower(trim($quality));
		if (in_array($quality, [ 'default', 'color', 'gray', 'bitonal' ], true) === false) {
			throw new \InvalidArgumentException('Invalid quality');
		}

		return $quality;
	}

	/**
	 * Parse a IIIF format extension
	 *
	 * @access public
	 * @param string $format Format extension
	 * @return string $format Normalized format name
	 * @throws \InvalidArgumentException When the format is unsupported
	 */
	public static function parse_format(string $format): string {
		$format = strtolower(trim($format));
		if ($format === 'jpg' || $format === 'jpeg') {
			return 'jpeg';
		}
		if (in_array($format, [ 'png', 'gif', 'webp' ], true) === false) {
			throw new \InvalidArgumentException('Invalid format');
		}
		if ($format === 'gif' && function_exists('imagegif') === false) {
			throw new \InvalidArgumentException('Unsupported format');
		}
		if ($format === 'webp' && function_exists('imagewebp') === false) {
			throw new \InvalidArgumentException('Unsupported format');
		}

		return $format;
	}

	/**
	 * Parse and validate a complete IIIF image request
	 *
	 * @access public
	 * @param string $region Region parameter
	 * @param string $size Size parameter
	 * @param string $rotation Rotation parameter
	 * @param string $quality Quality parameter
	 * @param string $format Format parameter
	 * @param int $image_width Original image width
	 * @param int $image_height Original image height
	 * @return array $request Parsed request
	 * @throws \InvalidArgumentException When any parameter is invalid
	 */
	public static function parse_image_request(
		string $region,
		string $size,
		string $rotation,
		string $quality,
		string $format,
		int $image_width,
		int $image_height
	): array {
		$parsed_region = self::parse_region($region, $image_width, $image_height);
		$parsed_size = self::parse_size($size, $parsed_region['width'], $parsed_region['height']);
		$parsed_rotation = self::parse_rotation($rotation);
		$parsed_quality = self::parse_quality($quality);
		$parsed_format = self::parse_format($format);

		return [
			'region' => $parsed_region,
			'width' => $parsed_size['width'],
			'height' => $parsed_size['height'],
			'angle' => $parsed_rotation['angle'],
			'mirror' => $parsed_rotation['mirror'],
			'quality' => $parsed_quality,
			'format' => $parsed_format,
		];
	}
}
