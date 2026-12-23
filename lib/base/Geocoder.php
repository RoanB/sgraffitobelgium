<?php
/**
 * Geocoder class
 *
 * Resolves coordinates for a postal address through Nominatim, the free
 * OpenStreetMap geocoding service. Its usage policy allows light, identified
 * traffic: always send a User-Agent, never call it in a loop without pausing,
 * and cache the result (the coordinates are stored on the building).
 *
 * @author Roan Buysse <roan@buysse.be>
 */

class Geocoder {

	/**
	 * Base URL of the geocoding service
	 *
	 * @access private
	 * @var string $service_url
	 */
	private static string $service_url = 'https://nominatim.openstreetmap.org/search';

	/**
	 * Geocode an address
	 *
	 * @access public
	 * @param string $street
	 * @param string $house_number
	 * @param string $zip
	 * @param string $city
	 * @param string $country
	 * @return ?array Coordinates as ['latitude' => string, 'longitude' => string]
	 */
	public static function geocode(string $street, string $house_number, string $zip, string $city, string $country = 'Belgium'): ?array {
		$address = trim(implode(' ', array_filter([$street, $house_number, $zip, $city, $country])));

		if ($address === '') {
			return null;
		}

		$url = self::$service_url . '?' . http_build_query([
			'q' => $address,
			'format' => 'jsonv2',
			'limit' => 1,
		]);

		$context = stream_context_create([
			'http' => [
				'method' => 'GET',
				'header' => "User-Agent: SgraffitoBelgium/1.0 (https://sgraffitobelgium.buysse.io)\r\nAccept: application/json\r\n",
				'timeout' => 5,
			],
		]);

		$response = @file_get_contents($url, false, $context);
		if ($response === false) {
			return null;
		}

		$data = json_decode($response, true);
		if (is_array($data) === false || count($data) === 0) {
			return null;
		}

		$result = $data[0];
		if (isset($result['lat']) === false || isset($result['lon']) === false) {
			return null;
		}

		return [
			'latitude' => (string) $result['lat'],
			'longitude' => (string) $result['lon'],
		];
	}

	/**
	 * Fill in the coordinates of a building when they are still empty
	 *
	 * @access public
	 * @param Building $building
	 * @return bool True when coordinates were found and saved
	 */
	public static function apply_to_building(\Building $building): bool {
		$coordinates = self::geocode(
			(string) $building->street,
			(string) $building->house_number,
			(string) $building->zip,
			(string) $building->city
		);

		if ($coordinates === null) {
			return false;
		}

		$building->latitude = $coordinates['latitude'];
		$building->longitude = $coordinates['longitude'];
		$building->save();

		return true;
	}
}
