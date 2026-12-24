<?php

declare(strict_types=1);

/**
 * Test data: buildings, actors and sgraffiti
 *
 * Fills the catalogue with a realistic test set: geocoded buildings around
 * Ghent (plus a few in Antwerp, Bruges and Brussels, and the house of the
 * project owner), actors and a lot of sgraffiti linked to them.
 *
 * Pictures come from migration/assets/pictures (Wikimedia Commons, see the
 * CREDITS.md there) and are stored through the file store.
 *
 * The taxonomy is not touched: the general objects are already seeded.
 */

use \Skeleton\Database\Database;

class Migration_20261223_190000_Test_Data extends \Skeleton\Database\Migration {

	/**
	 * Buildings: name, street, number, zip, city, province identifier,
	 * building type identifier, latitude, longitude, picture asset
	 *
	 * Coordinates come from Nominatim (OpenStreetMap) for the real address.
	 *
	 * @var array $buildings
	 */
	private static array $buildings = [
		['Herenhuis Korenmarkt', 'Korenmarkt', '1', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0553880', '3.7222201', 'sgraffito-facade-cerdanyola.jpg'],
		['Gildehuis Graslei', 'Graslei', '1', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0555239', '3.7211517', 'sgraffito-fuhrenweg.jpg'],
		['Woning Sint-Baafsplein', 'Sint-Baafsplein', '1', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0533285', '3.7260628', 'sgraffito-pardubice.jpg'],
		['Poortershuis Vrijdagmarkt', 'Vrijdagmarkt', '10', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0577121', '3.7253048', 'sgraffito-janska.jpg'],
		['Gravensteen', 'Sint-Veerleplein', '11', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0571809', '3.7207652', 'sgraffito-gryf.jpg'],
		['Hotel Kouter', 'Kouter', '1', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0502506', '3.7252807', 'sgraffito-ettor.jpg'],
		['Stadswoning Veldstraat', 'Veldstraat', '60', '9000', 'Gent', 'east_flanders', 'small_house', '51.0523616', '3.7218725', 'sgraffito-hartford.jpg'],
		['Patersholhuis', 'Lange Steenstraat', '14', '9000', 'Gent', 'east_flanders', 'small_house', '51.0587825', '3.7217775', 'sgraffito-kindergarten.jpg'],
		['Huis Burgstraat', 'Burgstraat', '17', '9000', 'Gent', 'east_flanders', 'small_house', '51.0564198', '3.7189794', 'sgraffito-chiaravalle-027.jpg'],
		['Prinsenhof', 'Prinsenhof', '8', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0579724', '3.7182229', 'sgraffito-chiaravalle-028.jpg'],
		['Universiteitsgebouw', 'Sint-Pietersnieuwstraat', '41', '9000', 'Gent', 'east_flanders', 'school', '51.0463524', '3.7280263', 'sgraffito-immigration.jpg'],
		['Vleeshuis', 'Oude Beestenmarkt', '1', '9000', 'Gent', 'east_flanders', 'warehouse', '51.0542824', '3.7314669', 'sgraffito-marxgrun.jpg'],
		['Dok Noord loods', 'Snoekstraat', '2', '9000', 'Gent', 'east_flanders', 'warehouse', '51.0477473', '3.7414603', 'sgraffito-process.jpg'],
		['School Sint-Amandsberg', 'Antwerpsesteenweg', '1', '9040', 'Sint-Amandsberg', 'east_flanders', 'school', '51.0686528', '3.7636344', 'sgraffito-casa-natale.jpg'],
		['Woning Ledeberg', 'Hundelgemsesteenweg', '1', '9050', 'Ledeberg', 'east_flanders', 'small_house', '51.0374841', '3.7385689', 'sgraffito-facade-cerdanyola.jpg'],
		['Dorpswoning Lochristi', 'Dorpsstraat', '1', '9080', 'Lochristi', 'east_flanders', 'small_house', '51.1045102', '3.8401060', 'sgraffito-fuhrenweg.jpg'],
		['Kerk Merelbeke', 'Kerkstraat', '1', '9820', 'Merelbeke', 'east_flanders', 'church', '50.9941864', '3.7446784', 'sgraffito-kindergarten.jpg'],
		['Villa Sint-Denijs', 'Sint-Denijslaan', '1', '9000', 'Gent', 'east_flanders', 'townhouse', '51.0336174', '3.7150765', 'sgraffito-chiaravalle-027.jpg'],
		['Huis Zwijnaarde', 'Zwijnaardsesteenweg', '1', '9000', 'Gent', 'east_flanders', 'small_house', '51.0370322', '3.7266614', 'sgraffito-janska.jpg'],
		['Woning Wondelgemstraat', 'Wondelgemstraat', '1', '9000', 'Gent', 'east_flanders', 'small_house', '51.0606410', '3.7103961', 'sgraffito-gryf.jpg'],
		['Boerderij Wondelgem', 'Evergemsesteenweg', '1', '9032', 'Wondelgem', 'east_flanders', 'townhouse', '51.0906706', '3.7159853', 'sgraffito-marxgrun.jpg'],
		['Landhuis Destelbergen', 'Dendermondsesteenweg', '1', '9070', 'Destelbergen', 'east_flanders', 'townhouse', '51.0519087', '3.7563614', 'sgraffito-ettor.jpg'],
		['Gemeentehuis Laarne', 'Markt', '1', '9280', 'Laarne', 'east_flanders', 'townhouse', '51.0244565', '3.8640059', 'sgraffito-hartford.jpg'],
		['Herenhuis Meir', 'Meir', '1', '2000', 'Antwerpen', 'antwerp', 'townhouse', '51.2186330', '4.4052237', 'sgraffito-pardubice.jpg'],
		['Huis op de Markt', 'Markt', '1', '8000', 'Brugge', 'west_flanders', 'townhouse', '51.2092401', '3.2250659', 'sgraffito-immigration.jpg'],
		['Gildehuis Grote Markt', 'Grand-Place', '1', '1000', 'Brussel', 'brussels', 'townhouse', '50.8471464', '4.3521093', 'sgraffito-casa-natale.jpg'],
		['Woning Roan Buysse', 'Sint-Franciscusstraat', '24', '1210', 'Sint-Joost-ten-Node', 'brussels', 'small_house', '50.8565777', '4.3647033', 'sgraffito-process.jpg'],
	];

	/**
	 * Actors: firstname, lastname, birth date, death date, style identifier,
	 * role identifier, functionality identifier
	 *
	 * @var array $actors
	 */
	private static array $actors = [
		['Pieter', 'Van den Broecke', '1898-03-12', '1965-11-02', 'neo_renaissance', 'pioneer', 'architect'],
		['Marie', 'De Smet', '1902-07-21', '1988-01-14', 'art_nouveau', 'masters', 'decorator'],
		['Karel', 'Verstraeten', '1875-05-04', '1940-09-30', 'neo_renaissance', 'masters', 'contractor'],
		['Anna', 'De Vos', '1910-02-18', '1992-06-07', 'art_nouveau', 'followers', 'architect'],
		['Jozef', 'Willems', '1881-10-09', '1955-04-23', 'neo_renaissance', 'pioneer', 'decorator'],
		['Louise', 'Van Damme', '1895-12-01', '1970-08-16', 'art_nouveau', 'heirs', 'client'],
		['Hendrik', 'Claus', '1868-04-27', '1932-03-11', 'neo_renaissance', 'followers', 'contractor'],
		['Emma', 'Peeters', '1905-09-15', '1981-12-05', 'art_nouveau', 'masters', 'architect'],
		['Gustave', 'Lammens', '1872-01-30', '1948-07-19', 'neo_renaissance', 'heirs', 'decorator'],
		['Camille', 'Boonen', '1888-06-06', '1962-02-28', 'art_nouveau', 'pioneer', 'architect'],
		['Rosa', 'Van Acker', '1901-11-11', '1975-05-05', 'neo_renaissance', 'followers', 'decorator'],
		['Victor', 'De Clercq', '1865-08-23', '1928-10-10', 'art_nouveau', 'masters', 'contractor'],
		['Julienne', 'Mahieu', '1893-03-17', '1968-09-09', 'neo_renaissance', 'heirs', 'client'],
		['Marcel', 'Roelandt', '1907-07-07', '1989-04-02', 'art_nouveau', 'followers', 'architect'],
		['Suzanne', 'De Wilde', '1899-10-25', '1977-06-13', 'neo_renaissance', 'pioneer', 'decorator'],
		['Willem', 'De Pauw', '1879-02-14', '1951-11-21', 'art_nouveau', 'heirs', 'contractor'],
	];

	/**
	 * Motifs used to generate the sgraffiti names
	 *
	 * @var array $motifs
	 */
	private static array $motifs = [
		'Ranken', 'Vogels', 'Wapenschild', 'Druiventros', 'Pauw',
		'Zonnebloemen', 'Wijnranken', 'Hertenjacht', 'Zeemeermin', 'Bloemfestoen',
		'Familiewapen', 'Dambordfries', 'Rozenrank', 'Uil', 'Vismotief',
		'Klimop', 'Leeuwenkop', 'Sterrenhemel', 'Korenschoven', 'Zwaan',
		'Vruchtenmand', 'Golvende lijnen', 'Kroonlijst', 'Geometrisch patroon', 'Cartouche',
	];

	/**
	 * Location phrases added to the sgraffito names
	 *
	 * @var array $qualifiers
	 */
	private static array $qualifiers = [
		'boven de deur', 'op de gevel', 'in het portaal', 'langs de kroonlijst', 'in de tuinmuur',
	];

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		// Safety net for a partially executed migration
		if ($db->get_one('SELECT id FROM building WHERE name = ?', ['Woning Roan Buysse']) !== null) {
			return;
		}

		$country_id = (int) $db->get_one('SELECT id FROM country WHERE code = ?', ['BE']);

		$province_ids = [];
		foreach ($db->get_all('SELECT id, identifier FROM province') as $row) {
			$province_ids[$row['identifier']] = (int) $row['id'];
		}

		$type_ids = [];
		foreach ($db->get_all('SELECT id, identifier FROM building_type') as $row) {
			$type_ids[$row['identifier']] = (int) $row['id'];
		}

		$role_ids = [];
		foreach ($db->get_all('SELECT id, identifier FROM actor_role') as $row) {
			$role_ids[$row['identifier']] = (int) $row['id'];
		}

		$functionality_ids = [];
		foreach ($db->get_all('SELECT id, identifier FROM actor_functionality') as $row) {
			$functionality_ids[$row['identifier']] = (int) $row['id'];
		}

		/**
		 * Pictures, stored once per asset and reused
		 */
		$picture_assets = array_unique(array_column(self::$buildings, 9));
		$picture_ids = [];
		foreach ($picture_assets as $asset) {
			$picture_ids[$asset] = $this->create_picture($asset);
		}

		/**
		 * Buildings
		 */
		$buildings = [];
		foreach (self::$buildings as $index => $data) {
			list($name, $street, $number, $zip, $city, $province, $type, $latitude, $longitude, $picture) = $data;

			$building = new \Building();
			$building->name = $name;
			$building->street = $street;
			$building->house_number = $number;
			$building->zip = $zip;
			$building->city = $city;
			$building->country_id = $country_id;
			$building->province_id = $province_ids[$province] ?? null;
			$building->building_type_id = $type_ids[$type] ?? null;
			$building->latitude = $latitude;
			$building->longitude = $longitude;
			$building->picture_id = $picture_ids[$picture];
			$building->address_visible = 1;
			$building->notes_visible = 0;
			$building->description_visible = 1;
			$building->text_en_description = 'Pand aan ' . $street . ' ' . $number . ', ' . $zip . ' ' . $city . '.';
			$building->text_nl_description = 'Pand aan ' . $street . ' ' . $number . ', ' . $zip . ' ' . $city . '.';
			$building->save();

			$buildings[] = $building;
		}

		// The owner's house gets a personal note
		$roan_building = end($buildings);
		$roan_building->text_en_notes = 'The house of the project owner, added for fun.';
		$roan_building->text_nl_notes = 'Het huis van de projecteigenaar, voor de fun toegevoegd.';
		$roan_building->text_fr_notes = 'La maison du propriétaire du projet, ajoutée pour le plaisir.';
		$roan_building->save();

		/**
		 * Actors
		 */
		$actors = [];
		$style_ids = [];
		foreach ($db->get_all('SELECT id, identifier FROM style WHERE archived IS NULL ORDER BY id') as $row) {
			if (isset($style_ids[$row['identifier']])) {
				continue;
			}
			$style_ids[$row['identifier']] = (int) $row['id'];
		}

		$actor_pictures = array_values($picture_ids);
		foreach (self::$actors as $index => $data) {
			list($firstname, $lastname, $birth_date, $death_date, $style, $role, $functionality) = $data;

			$actor = new \Actor();
			$actor->firstname = $firstname;
			$actor->lastname = $lastname;
			$actor->birth_date = $birth_date;
			$actor->death_date = $death_date;
			$actor->style_id = $style_ids[$style] ?? null;
			$actor->actor_role_id = $role_ids[$role] ?? null;
			$actor->actor_functionality_id = $functionality_ids[$functionality] ?? null;
			$actor->picture_id = $actor_pictures[$index % count($actor_pictures)];
			$actor->notes_visible = 0;
			$actor->description_visible = 1;
			$actor->text_en_description = $firstname . ' ' . $lastname . ', actief als ' . str_replace('_', ' ', $functionality) . '.';
			$actor->text_nl_description = $firstname . ' ' . $lastname . ', actief als ' . str_replace('_', ' ', $functionality) . '.';
			$actor->save();

			$actors[] = $actor;
		}

		/**
		 * Sgraffiti
		 */
		$style_identifiers = array_keys($style_ids);
		$theme_ids = $db->get_column('SELECT id FROM theme ORDER BY id');
		$method_ids = $db->get_column('SELECT id FROM application_method ORDER BY id');
		$placement_ids = $db->get_column('SELECT id FROM sgraffito_placement ORDER BY id');
		$condition_ids = $db->get_column('SELECT id FROM sgraffito_condition ORDER BY id');

		$kinds = ['figurative', 'decorative'];
		$sgraffito_count = 40;

		for ($i = 0; $i < $sgraffito_count; $i++) {
			$building = $buildings[$i % count($buildings)];
			$motif = self::$motifs[$i % count(self::$motifs)];
			$qualifier = self::$qualifiers[intdiv($i, count(self::$motifs)) % count(self::$qualifiers)];

			$sgraffito = new \Sgraffito();
			$sgraffito->name = $motif . ' ' . $qualifier;
			$sgraffito->figurative_decorative = $kinds[$i % count($kinds)];
			$sgraffito->style_id = $style_ids[$style_identifiers[$i % count($style_identifiers)]];
			$sgraffito->theme_id = $theme_ids[$i % count($theme_ids)];
			$sgraffito->application_method_id = $method_ids[$i % count($method_ids)];
			$sgraffito->sgraffito_placement_id = $placement_ids[$i % count($placement_ids)];
			$sgraffito->sgraffito_condition_id = $condition_ids[$i % count($condition_ids)];
			$sgraffito->picture_id = $actor_pictures[$i % count($actor_pictures)];
			$sgraffito->notes_visible = $i % 4 === 0 ? 1 : 0;
			$sgraffito->description_visible = 1;
			$sgraffito->text_en_description = 'Sgraffito met ' . strtolower($motif) . ' ' . $qualifier . '.';
			$sgraffito->text_nl_description = 'Sgraffito met ' . strtolower($motif) . ' ' . $qualifier . '.';
			if ($i % 4 === 0) {
				$sgraffito->text_en_notes = 'Probably restored in the 1990s.';
				$sgraffito->text_nl_notes = 'Waarschijnlijk gerestaureerd in de jaren 1990.';
			}
			$sgraffito->save();

			$sgraffito->add_building($building);
			$sgraffito->add_actor($actors[$i % count($actors)]);
			if ($i % 3 === 0) {
				$sgraffito->add_actor($actors[($i + 5) % count($actors)]);
			}
		}
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();

		// Generated sgraffiti, with their links and text
		for ($i = 0; $i < 40; $i++) {
			$motif = self::$motifs[$i % count(self::$motifs)];
			$qualifier = self::$qualifiers[intdiv($i, count(self::$motifs)) % count(self::$qualifiers)];
			$id = $db->get_one('SELECT id FROM sgraffito WHERE name = ?', [$motif . ' ' . $qualifier]);
			if ($id === null) {
				continue;
			}

			$db->query('DELETE FROM sgraffito_building WHERE sgraffito_id = ?', [$id]);
			$db->query('DELETE FROM sgraffito_actor WHERE sgraffito_id = ?', [$id]);
			$db->query('DELETE FROM object_picture WHERE classname = ? AND object_id = ?', ['Sgraffito', $id]);
			$db->query('DELETE FROM object_text WHERE classname = ? AND object_id = ?', ['Sgraffito', $id]);
			$db->query('DELETE FROM sgraffito WHERE id = ?', [$id]);
		}

		// Buildings
		foreach (self::$buildings as $data) {
			$id = $db->get_one('SELECT id FROM building WHERE name = ?', [$data[0]]);
			if ($id === null) {
				continue;
			}

			$db->query('DELETE FROM sgraffito_building WHERE building_id = ?', [$id]);
			$db->query('DELETE FROM object_picture WHERE classname = ? AND object_id = ?', ['Building', $id]);
			$db->query('DELETE FROM object_text WHERE classname = ? AND object_id = ?', ['Building', $id]);
			$db->query('DELETE FROM building WHERE id = ?', [$id]);
		}

		// Actors
		foreach (self::$actors as $data) {
			$id = $db->get_one('SELECT id FROM actor WHERE firstname = ? AND lastname = ?', [$data[0], $data[1]]);
			if ($id === null) {
				continue;
			}

			$db->query('DELETE FROM sgraffito_actor WHERE actor_id = ?', [$id]);
			$db->query('DELETE FROM object_picture WHERE classname = ? AND object_id = ?', ['Actor', $id]);
			$db->query('DELETE FROM object_text WHERE classname = ? AND object_id = ?', ['Actor', $id]);
			$db->query('DELETE FROM actor WHERE id = ?', [$id]);
		}
	}

	/**
	 * Store a picture asset in the file store and return the picture id
	 *
	 * A picture id is the id of its file. Existing files with the same name
	 * are reused, so a re-run does not duplicate them.
	 *
	 * @access private
	 * @param string $asset Filename in migration/assets/pictures
	 * @return int $picture_id
	 */
	private function create_picture(string $asset): int {
		$db = Database::get();

		$existing = $db->get_one('SELECT id FROM file WHERE name = ? ORDER BY id LIMIT 1', [$asset]);
		if ($existing !== null) {
			return (int) $existing;
		}

		$path = __DIR__ . '/assets/pictures/' . $asset;
		if (!file_exists($path)) {
			throw new \Exception('Missing picture asset: ' . $asset);
		}

		$file = \Skeleton\File\File::upload(['tmp_name' => $path, 'name' => $asset]);
		$file->save();

		return (int) $file->id;
	}
}
