<?php
/**
 * Building_Type class
 *
 * @author Roan Buysse <roan@buysse.io>
 */

use \Skeleton\Database\Database;

class Building_Type {
	use \Skeleton\Object\Model;
	use \Skeleton\Object\Get;
	use \Skeleton\Object\Save;
	use \Skeleton\Object\Delete;
	use \Skeleton\Pager\Page;

	/**
	 * Text fields
	 *
	 * @access private
	 * @var array $text_fields
	 */
	private static $object_text_fields = [ 'name' ];

	/**
	 * Tabler icons offered in the admin
	 *
	 * Only names that exist in the bundled Tabler Icons stylesheet are
	 * listed, so the dropdown can never store an icon the front cannot draw.
	 *
	 * @access public
	 * @return array $options Icon name => label
	 */
	public static function get_icon_options(): array {
		return [
			'building' => 'Building (default)',
			'home' => 'House',
			'home-2' => 'House (alt)',
			'building-arch' => 'Townhouse / arch',
			'building-cottage' => 'Cottage',
			'building-estate' => 'Estate',
			'building-castle' => 'Castle',
			'building-fortress' => 'Fortress',
			'tower' => 'Tower',
			'building-church' => 'Church',
			'school' => 'School',
			'school-bell' => 'School with bell',
			'building-warehouse' => 'Warehouse',
			'building-factory' => 'Factory',
			'building-factory-2' => 'Factory (alt)',
			'building-store' => 'Shop / store',
			'building-bank' => 'Bank / public building',
			'building-community' => 'Community building',
			'building-hospital' => 'Hospital',
			'building-monument' => 'Monument',
			'building-pavilion' => 'Pavilion',
			'building-skyscraper' => 'Skyscraper',
			'building-tunnel' => 'Tunnel',
			'building-bridge' => 'Bridge',
			'building-bridge-2' => 'Bridge (alt)',
			'windmill' => 'Windmill',
			'tent' => 'Tent / temporary',
			'trees' => 'Park / garden',
		];
	}

	/**
	 * Clean a submitted icon name
	 *
	 * Falls back to an empty value when the name is not in the offered list,
	 * so a forged request cannot inject arbitrary CSS classes in the front.
	 *
	 * @access public
	 * @param mixed $icon Submitted icon name
	 * @return string $icon Valid icon name or empty string
	 */
	public static function sanitize_icon($icon): string {
		$icon = trim((string) $icon);
		if ($icon === '') {
			return '';
		}

		$options = self::get_icon_options();
		if (isset($options[$icon]) === false) {
			return '';
		}

		return $icon;
	}

	/**
	 * Get the configured icon with a generic building fallback
	 *
	 * @access public
	 * @return string $icon
	 */
	public function get_icon(): string {
		$icon = self::sanitize_icon($this->icon);

		if ($icon === '') {
			return 'building';
		}

		return $icon;
	}
}
