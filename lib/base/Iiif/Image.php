<?php
/**
 * IIIF image manipulation
 *
 * Applies region extraction, resizing, rotation, mirroring, quality changes
 * and format conversion with PHP GD. The image server is only loaded when an
 * image request is handled, so info.json and manifest endpoints also work in
 * environments without GD.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

class Iiif_Image {

	/**
	 * Read the oriented image dimensions
	 *
	 * JPEG photos can carry an EXIF orientation tag. The image service applies
	 * that orientation before serving, so the dimensions must reflect it.
	 *
	 * @access public
	 * @param string $path Path to the original file
	 * @param string $mime_type MIME type of the file
	 * @return array{ width: int, height: int }|null $dimensions
	 */
	public static function dimensions(string $path, string $mime_type): ?array {
		if (is_file($path) === false) {
			return null;
		}

		$info = @getimagesize($path);
		if ($info === false || empty($info[0]) || empty($info[1])) {
			return null;
		}

		$width = (int) $info[0];
		$height = (int) $info[1];
		$orientation = self::jpeg_orientation($path, $mime_type);
		if (in_array($orientation, [ 5, 6, 7, 8 ], true)) {
			return [ 'width' => $height, 'height' => $width ];
		}

		return [ 'width' => $width, 'height' => $height ];
	}

	/**
	 * Render one IIIF image request to binary image data
	 *
	 * @access public
	 * @param string $path Path to the original image
	 * @param string $mime_type MIME type of the original image
	 * @param array $request Parsed request from Iiif_Service::parse_image_request()
	 * @return string $contents Binary image data
	 * @throws \RuntimeException When the image cannot be loaded or rendered
	 */
	public static function transform(string $path, string $mime_type, array $request): string {
		if (function_exists('imagecreatetruecolor') === false) {
			throw new \RuntimeException('The GD extension is required for IIIF image requests');
		}

		$source = self::open($path, $mime_type);

		$source_width = imagesx($source);
		$source_height = imagesy($source);
		$region = $request['region'];
		if (
			$region['x'] < 0 || $region['y'] < 0
			|| $region['width'] <= 0 || $region['height'] <= 0
			|| ($region['x'] + $region['width']) > $source_width
			|| ($region['y'] + $region['height']) > $source_height
		) {
			imagedestroy($source);
			throw new \RuntimeException('Requested region is outside the image');
		}

		$cropped = imagecrop($source, [
			'x' => $region['x'],
			'y' => $region['y'],
			'width' => $region['width'],
			'height' => $region['height'],
		]);
		imagedestroy($source);
		if ($cropped === false) {
			throw new \RuntimeException('Could not crop the image');
		}

		$output_width = (int) $request['width'];
		$output_height = (int) $request['height'];
		if ($output_width !== imagesx($cropped) || $output_height !== imagesy($cropped)) {
			$resized = self::resize($cropped, $output_width, $output_height, $request['format']);
			imagedestroy($cropped);
			if ($resized === false) {
				throw new \RuntimeException('Could not resize the image');
			}
			$image = $resized;
		} else {
			$image = $cropped;
		}

		if ($request['mirror'] === true) {
			imageflip($image, IMG_FLIP_HORIZONTAL);
		}

		$angle = (float) $request['angle'];
		if ($angle > 0.0) {
			$background = imagecolorallocate($image, 255, 255, 255);
			if ($background === false) {
				$background = 0;
			}
			$rotated = imagerotate($image, -$angle, $background);
			if ($rotated === false) {
				imagedestroy($image);
				throw new \RuntimeException('Could not rotate the image');
			}
			imagedestroy($image);
			$image = $rotated;
		}

		if ($request['quality'] === 'gray') {
			imagefilter($image, IMG_FILTER_GRAYSCALE);
		} elseif ($request['quality'] === 'bitonal') {
			imagefilter($image, IMG_FILTER_GRAYSCALE);
			self::bitonal($image);
		}

		$contents = self::encode($image, $request['format']);
		imagedestroy($image);

		return $contents;
	}

	/**
	 * Open an image file with GD, applying its EXIF orientation
	 *
	 * @access private
	 * @param string $path Path to the original image
	 * @param string $mime_type MIME type
	 * @return mixed $image GD image resource
	 * @throws \RuntimeException When the image cannot be opened
	 */
	private static function open(string $path, string $mime_type) {
		if (is_file($path) === false) {
			throw new \RuntimeException('Image file not found');
		}

		$image = false;
		switch (strtolower($mime_type)) {
			case 'image/jpeg':
			case 'image/jpg':
				if (function_exists('imagecreatefromjpeg') === false) {
					throw new \RuntimeException('JPEG support is unavailable');
				}
				$image = @imagecreatefromjpeg($path);
				break;
			case 'image/png':
				if (function_exists('imagecreatefrompng') === false) {
					throw new \RuntimeException('PNG support is unavailable');
				}
				$image = @imagecreatefrompng($path);
				break;
			case 'image/gif':
				if (function_exists('imagecreatefromgif') === false) {
					throw new \RuntimeException('GIF support is unavailable');
				}
				$image = @imagecreatefromgif($path);
				break;
			case 'image/webp':
				if (function_exists('imagecreatefromwebp') === false) {
					throw new \RuntimeException('WebP support is unavailable');
				}
				$image = @imagecreatefromwebp($path);
				break;
			default:
				throw new \RuntimeException('Unsupported image type');
		}

		if ($image === false) {
			throw new \RuntimeException('Could not read the image');
		}

		if (in_array(strtolower($mime_type), [ 'image/jpeg', 'image/jpg' ], true) === true) {
			$image = self::apply_exif_orientation($image, $path, $mime_type);
		}

		return $image;
	}

	/**
	 * Read the EXIF orientation tag
	 *
	 * @access private
	 * @param string $path Path to the image
	 * @param string $mime_type MIME type
	 * @return int $orientation EXIF orientation value, 1 when unknown
	 */
	private static function jpeg_orientation(string $path, string $mime_type): int {
		if (in_array(strtolower($mime_type), [ 'image/jpeg', 'image/jpg' ], true) === false) {
			return 1;
		}
		if (function_exists('exif_read_data') === false) {
			return 1;
		}

		$exif = @exif_read_data($path);
		if (is_array($exif) === false || empty($exif['Orientation'])) {
			return 1;
		}

		return (int) $exif['Orientation'];
	}

	/**
	 * Apply the EXIF orientation to a GD image
	 *
	 * @access private
	 * @param mixed $image GD image resource
	 * @param string $path Path to the image
	 * @param string $mime_type MIME type
	 * @return mixed $image
	 */
	private static function apply_exif_orientation($image, string $path, string $mime_type) {
		$orientation = self::jpeg_orientation($path, $mime_type);
		switch ($orientation) {
			case 2:
				imageflip($image, IMG_FLIP_HORIZONTAL);
				break;
			case 3:
				$image = imagerotate($image, 180, 0);
				break;
			case 4:
				imageflip($image, IMG_FLIP_VERTICAL);
				break;
			case 5:
				imageflip($image, IMG_FLIP_HORIZONTAL);
				$image = imagerotate($image, -90, 0);
				break;
			case 6:
				$image = imagerotate($image, -90, 0);
				break;
			case 7:
				imageflip($image, IMG_FLIP_HORIZONTAL);
				$image = imagerotate($image, 90, 0);
				break;
			case 8:
				$image = imagerotate($image, 90, 0);
				break;
		}

		return $image;
	}

	/**
	 * Resize an image to exactly the requested dimensions
	 *
	 * @access private
	 * @param mixed $source GD image resource
	 * @param int $width Target width
	 * @param int $height Target height
	 * @param string $format Output format
	 * @return mixed|false $image
	 */
	private static function resize($source, int $width, int $height, string $format) {
		$source_width = imagesx($source);
		$source_height = imagesy($source);
		$destination = imagecreatetruecolor($width, $height);
		if ($destination === false) {
			return false;
		}

		imagealphablending($destination, false);
		imagesavealpha($destination, true);
		if ($format === 'jpeg') {
			$background = imagecolorallocate($destination, 255, 255, 255);
		} else {
			$background = imagecolorallocatealpha($destination, 0, 0, 0, 127);
		}
		if ($background !== false) {
			imagefilledrectangle($destination, 0, 0, $width, $height, $background);
		}

		$result = imagecopyresampled(
			$destination,
			$source,
			0,
			0,
			0,
			0,
			$width,
			$height,
			$source_width,
			$source_height
		);
		if ($result === false) {
			imagedestroy($destination);
			return false;
		}

		return $destination;
	}

	/**
	 * Turn a grayscale GD image into a black and white image
	 *
	 * @access private
	 * @param mixed $image GD image resource
	 */
	private static function bitonal($image): void {
		$width = imagesx($image);
		$height = imagesy($image);
		for ($y = 0; $y < $height; $y++) {
			for ($x = 0; $x < $width; $x++) {
				$color = imagecolorat($image, $x, $y);
				$red = ($color >> 16) & 0xFF;
				$value = $red < 128 ? 0x000000 : 0xFFFFFF;
				imagesetpixel($image, $x, $y, $value);
			}
		}
	}

	/**
	 * Encode a GD image to the requested format
	 *
	 * @access private
	 * @param mixed $image GD image resource
	 * @param string $format Normalized format (jpeg, png, gif or webp)
	 * @return string $contents
	 * @throws \RuntimeException When the format cannot be encoded
	 */
	private static function encode($image, string $format): string {
		ob_start();
		$ok = false;
		switch ($format) {
			case 'jpeg':
				$ok = imagejpeg($image, null, 90);
				break;
			case 'png':
				$ok = imagepng($image);
				break;
			case 'gif':
				$ok = imagegif($image);
				break;
			case 'webp':
				$ok = imagewebp($image, null, 90);
				break;
		}
		$contents = ob_get_clean();
		if ($ok === false) {
			throw new \RuntimeException('Could not encode the image');
		}

		return (string) $contents;
	}
}
