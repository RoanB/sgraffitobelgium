<?php

declare(strict_types=1);

/**
 * Corrective migration for seed data and schema defects in 20251017_170550_init
 *
 * Fixes forward (the init migration is never edited after it has run):
 * - sgraffito.figurative_decorative enum value 'decoractive' corrected to 'decorative'
 * - building.lattitude column renamed to latitude
 * - duplicated neo_renaissance style removed (children are re-pointed first)
 * - typos in seeded identifiers and translations corrected
 * - missing townhouse building type seeded
 * - all Belgian provinces seeded with NL/EN/FR names
 * - user table gains reset_token/reset_expires columns for password recovery
 */

use \Skeleton\Database\Database;

class Migration_20261223_150000_Fix_Seed_Data_And_Schema extends \Skeleton\Database\Migration {

	/**
	 * Migrate up
	 *
	 * @access public
	 */
	public function up(): void {
		$db = Database::get();

		/**
		 * 1. Fix the figurative_decorative enum
		 *
		 * The stored value 'decoractive' must be converted before the value can be
		 * removed from the enum, so the enum is first widened, then updated, then
		 * narrowed again.
		 */
		$db->query("ALTER TABLE `sgraffito` MODIFY `figurative_decorative` enum('figurative','decorative','decoractive') NOT NULL");
		$db->query("UPDATE `sgraffito` SET `figurative_decorative` = 'decorative' WHERE `figurative_decorative` = 'decoractive'");
		$db->query("ALTER TABLE `sgraffito` MODIFY `figurative_decorative` enum('figurative','decorative') NOT NULL");

		/**
		 * 2. Rename the misspelled building.lattitude column
		 */
		$db->query("ALTER TABLE `building` CHANGE `lattitude` `latitude` varchar(128) NULL");

		/**
		 * 3. Remove the duplicated neo_renaissance style
		 *
		 * The first seeded row (lowest id) is kept. Actors and sgraffiti that point
		 * at a duplicate are re-pointed first, then the duplicate and its object_text
		 * rows are removed.
		 */
		$style_ids = $db->get_column("SELECT id FROM `style` WHERE `identifier` = 'neo_renaissance' ORDER BY id");
		if (count($style_ids) > 1) {
			$keep_id = array_shift($style_ids);
			foreach ($style_ids as $duplicate_id) {
				$db->query("UPDATE `actor` SET `style_id` = ? WHERE `style_id` = ?", [$keep_id, $duplicate_id]);
				$db->query("UPDATE `sgraffito` SET `style_id` = ? WHERE `style_id` = ?", [$keep_id, $duplicate_id]);
				$db->query("DELETE FROM `object_text` WHERE `classname` = 'Style' AND `object_id` = ?", [$duplicate_id]);
				$db->query("DELETE FROM `style` WHERE `id` = ?", [$duplicate_id]);
			}
		}

		/**
		 * 4. Correct seeded typos
		 */
		$db->query("UPDATE `actor_functionality` SET `identifier` = 'architect' WHERE `identifier` = 'arhitect'");

		$decorator_id = $db->get_one("SELECT id FROM `actor_functionality` WHERE `identifier` = 'decorator'");
		if ($decorator_id !== null) {
			$this->set_text('Actor_Functionality', (int)$decorator_id, 'name', 'nl', 'Decorateur');
		}

		$db->query("UPDATE `object_text` SET `content` = 'Followers' WHERE `classname` = 'Actor_Role' AND `label` = 'name' AND `content` = 'Followes'");
		$db->query("UPDATE `object_text` SET `content` = 'Bon état' WHERE `classname` = 'Sgraffito_Condition' AND `label` = 'name' AND `content` = 'Bonne état'");
		$db->query("UPDATE `object_text` SET `content` = 'Later geplaatst' WHERE `classname` = 'Application_Method' AND `label` = 'name' AND `content` = 'Later in geplaatst'");
		$db->query("UPDATE `object_text` SET `content` = 'Entrepôt' WHERE `classname` = 'Building_Type' AND `label` = 'name' AND `content` = 'Entrepot'");

		/**
		 * 5. Ensure the English language row exists
		 *
		 * The language migration only seeded French and Dutch, while all seeds
		 * and templates use text_en_ fields. This must happen before any seed
		 * that writes text_en_ values, because saving those resolves the
		 * language row.
		 */
		$english_id = $db->get_one("SELECT id FROM `language` WHERE `name_short` = 'en'");
		if ($english_id === null) {
			$db->query("INSERT INTO `language` (`name`, `name_local`, `name_short`) VALUES ('English', 'English', 'en')");
		}

		/**
		 * 6. Seed the missing townhouse building type
		 */
		$townhouse_id = $db->get_one("SELECT id FROM `building_type` WHERE `identifier` = 'townhouse'");
		if ($townhouse_id === null) {
			$building_type = new \Building_Type();
			$building_type->identifier = 'townhouse';
			$building_type->text_en_name = 'Townhouse';
			$building_type->text_nl_name = 'Burgerhuis';
			$building_type->text_fr_name = 'Maison de ville';
			$building_type->save();
		}

		/**
		 * 7. Seed all Belgian provinces
		 *
		 * east_flanders already exists from the init migration: its names are
		 * corrected and the missing French name is added. The remaining provinces
		 * are inserted when not present.
		 */
		$belgium_id = $db->get_one("SELECT id FROM `country` WHERE `code` = 'BE'");
		if ($belgium_id === null) {
			throw new \Exception('Country BE not found, cannot seed provinces');
		}

		$provinces = [
			'east_flanders' => ['Oost-Vlaanderen', 'East Flanders', 'Flandre-Orientale'],
			'antwerp' => ['Antwerpen', 'Antwerp', 'Anvers'],
			'flemish_brabant' => ['Vlaams-Brabant', 'Flemish Brabant', 'Brabant flamand'],
			'west_flanders' => ['West-Vlaanderen', 'West Flanders', 'Flandre-Occidentale'],
			'limburg' => ['Limburg', 'Limburg', 'Limbourg'],
			'brussels' => ['Brussels Hoofdstedelijk Gewest', 'Brussels-Capital Region', 'Région de Bruxelles-Capitale'],
			'walloon_brabant' => ['Waals-Brabant', 'Walloon Brabant', 'Brabant wallon'],
			'hainaut' => ['Henegouwen', 'Hainaut', 'Hainaut'],
			'liege' => ['Luik', 'Liège', 'Liège'],
			'namur' => ['Namen', 'Namur', 'Namur'],
			'luxembourg' => ['Luxemburg', 'Luxembourg', 'Luxembourg'],
		];

		foreach ($provinces as $identifier => $names) {
			$province_id = $db->get_one("SELECT id FROM `province` WHERE `identifier` = ?", [$identifier]);
			if ($province_id === null) {
				$province = new \Province();
				$province->identifier = $identifier;
				$province->country_id = (int)$belgium_id;
				$province->text_nl_name = $names[0];
				$province->text_en_name = $names[1];
				$province->text_fr_name = $names[2];
				$province->save();
			} else {
				$this->set_text('Province', (int)$province_id, 'name', 'nl', $names[0]);
				$this->set_text('Province', (int)$province_id, 'name', 'en', $names[1]);
				$this->set_text('Province', (int)$province_id, 'name', 'fr', $names[2]);
			}
		}

		/**
		 * 8. Password recovery columns on user
		 */
		$db->query("ALTER TABLE `user` ADD `reset_token` varchar(64) NULL, ADD `reset_expires` datetime NULL");
		$db->query("ALTER TABLE `user` ADD KEY `reset_token` (`reset_token`)");
	}

	/**
	 * Migrate down
	 *
	 * @access public
	 */
	public function down(): void {
		$db = Database::get();

		$db->query("ALTER TABLE `user` DROP KEY `reset_token`");
		$db->query("ALTER TABLE `user` DROP `reset_token`, DROP `reset_expires`");
		$db->query("ALTER TABLE `building` CHANGE `latitude` `lattitude` varchar(128) NULL");
		$db->query("ALTER TABLE `sgraffito` MODIFY `figurative_decorative` enum('figurative','decoractive') NOT NULL");
	}

	/**
	 * Create or update an object_text row
	 *
	 * @access private
	 * @param string $classname Classname of the owner object
	 * @param int $object_id Id of the owner object
	 * @param string $label Text label
	 * @param string $language_short Language short name (en, nl, fr)
	 * @param string $content Text content
	 */
	private function set_text(string $classname, int $object_id, string $label, string $language_short, string $content): void {
		$db = Database::get();
		$language_id = $db->get_one('SELECT id FROM `language` WHERE `name_short` = ?', [$language_short]);

		if ($language_id === null) {
			// Language does not exist in this installation, nothing to update
			return;
		}

		$existing = $db->get_one('SELECT id FROM `object_text` WHERE `classname` = ? AND `object_id` = ? AND `label` = ? AND `language_id` = ?', [$classname, $object_id, $label, $language_id]);

		if ($existing === null) {
			$db->query('INSERT INTO `object_text` (`classname`, `object_id`, `label`, `language_id`, `content`, `created`) VALUES (?, ?, ?, ?, ?, NOW())', [$classname, $object_id, $label, $language_id, $content]);
		} else {
			$db->query('UPDATE `object_text` SET `content` = ? WHERE `id` = ?', [$content, $existing]);
		}
	}
}
