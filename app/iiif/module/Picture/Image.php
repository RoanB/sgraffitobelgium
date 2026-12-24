<?php

declare(strict_types=1);

/**
 * IIIF Image API image response
 *
 * Serves the requested region, size, rotation, quality and format for a
 * public picture. Generated derivatives are cached under tmp/iiif/.
 *
 * @author Roan Buysse <roan@buysse.io>
 */

namespace App\Iiif\Module\Picture;

use App\Iiif\Module\Base;
use Skeleton\Core\Config;

class Image extends Base {

	/**
	 * Display an image request
	 *
	 * @access public
	 */
	public function display(): void {
		$id = (int) ($_GET['id'] ?? 0);
		$region = isset($_GET['region']) && is_string($_GET['region']) ? rawurldecode($_GET['region']) : '';
		$size = isset($_GET['size']) && is_string($_GET['size']) ? rawurldecode($_GET['size']) : '';
		$rotation = isset($_GET['rotation']) && is_string($_GET['rotation']) ? rawurldecode($_GET['rotation']) : '';
		$file = isset($_GET['file']) && is_string($_GET['file']) ? rawurldecode($_GET['file']) : '';

		if ($id <= 0) {
			$this->not_found('Picture not found');
		}

		if ($region === '' || $size === '' || $rotation === '' || $file === '') {
			$this->error_json(400, 'Invalid image request');
		}

		if (\Public_View::is_public_picture($id) === false) {
			$this->not_found('Picture not found');
		}

		$file_parts = explode('.', $file);
		if (count($file_parts) !== 2 || $file_parts[0] === '' || $file_parts[1] === '') {
			$this->error_json(400, 'Invalid quality or format');
		}
		$quality = $file_parts[0];
		$format = $file_parts[1];

		try {
			$picture = \Skeleton\File\File::get_by_id($id);
			if (($picture instanceof \Skeleton\File\Picture\Picture) === false) {
				$this->not_found('Picture not found');
			}
			$path = $picture->get_path();
			$mime_type = (string) $picture->mime_type;
			$dimensions = \Iiif_Image::dimensions($path, $mime_type);
			if ($dimensions === null) {
				$this->not_found('Picture not found');
			}
			$parsed = \Iiif_Service::parse_image_request(
				$region,
				$size,
				$rotation,
				$quality,
				$format,
				$dimensions['width'],
				$dimensions['height']
			);
		} catch (\InvalidArgumentException $e) {
			$this->error_json(400, $e->getMessage());
		} catch (\Exception $e) {
			$this->not_found('Picture not found');
		}

		$content_types = [
			'jpeg' => 'image/jpeg',
			'png' => 'image/png',
			'gif' => 'image/gif',
			'webp' => 'image/webp',
		];
		$content_type = $content_types[$parsed['format']] ?? 'application/octet-stream';

		$cache_directory = rtrim((string) Config::get()->tmp_path, '/') . '/iiif/';
		$cache_key = sha1(implode('|', [
			$id,
			@filemtime($path) ?: 0,
			$region,
			$size,
			$rotation,
			$quality,
			$format,
			'v1',
		]));
		$cache_path = $cache_directory . substr($cache_key, 0, 2) . '/' . $cache_key;

		header('Content-Type: ' . $content_type);
		header('Cache-Control: public, max-age=86400');

		if (is_file($cache_path) === true) {
			header('Content-Length: ' . filesize($cache_path));
			if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
				exit;
			}
			readfile($cache_path);
			exit;
		}

		try {
			$contents = \Iiif_Image::transform($path, $mime_type, $parsed);
		} catch (\Throwable $e) {
			$this->error_json(500, 'Image could not be generated');
		}

		$cache_subdirectory = dirname($cache_path);
		if (is_dir($cache_subdirectory) === false) {
			@mkdir($cache_subdirectory, 0755, true);
		}
		$temporary_path = $cache_path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
		if (@file_put_contents($temporary_path, $contents) !== false) {
			@rename($temporary_path, $cache_path);
		} else {
			@unlink($temporary_path);
		}

		header('Content-Length: ' . strlen($contents));
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
			exit;
		}
		echo $contents;
		exit;
	}
}
