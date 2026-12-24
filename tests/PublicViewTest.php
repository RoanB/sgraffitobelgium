<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Tests for the public front helpers: visibility rules, address privacy and
 * the small formatting utilities.
 */
final class PublicViewTest extends TestCase {

	/**
	 * Restore an English language so other tests are not influenced
	 */
	protected function tearDown(): void {
		$language = new Language();
		$language->name_short = 'en';
		Language::set($language);
	}

	public function testBuildingAddressShowsFullAddress(): void {
		$building = new Building();
		$building->street = 'Korenmarkt';
		$building->house_number = '1';
		$building->zip = '9000';
		$building->city = 'Gent';
		$building->address_visible = 1;

		$this->assertSame('Korenmarkt 1, 9000 Gent', Public_View::building_address($building));
	}

	public function testBuildingAddressIsEmptyWhenFlagIsOff(): void {
		$building = new Building();
		$building->street = 'Korenmarkt';
		$building->house_number = '1';
		$building->zip = '9000';
		$building->city = 'Gent';
		$building->address_visible = 0;

		$this->assertSame('', Public_View::building_address($building));
	}

	public function testBuildingNameFallsBackToAddress(): void {
		$building = new Building();
		$building->id = 7;
		$building->name = '';
		$building->street = 'Graslei';
		$building->house_number = '1';
		$building->zip = '';
		$building->city = 'Gent';
		$building->address_visible = 1;

		$this->assertSame('Graslei 1, Gent', Public_View::building_name($building));
	}

	public function testBuildingNameNeverLeaksAHiddenAddress(): void {
		$building = new Building();
		$building->id = 7;
		$building->name = '';
		$building->street = 'Graslei';
		$building->house_number = '1';
		$building->city = 'Gent';
		$building->address_visible = 0;

		$this->assertSame('Building #7', Public_View::building_name($building));
	}

	public function testTextPrefersTheCurrentLanguage(): void {
		$language = new Language();
		$language->name_short = 'nl';
		Language::set($language);

		$object = (object) [
			'text_en_description' => 'English text',
			'text_nl_description' => 'Nederlandse tekst',
		];

		$this->assertSame('Nederlandse tekst', Public_View::text($object, 'description'));
	}

	public function testTextFallsBackToEnglish(): void {
		$language = new Language();
		$language->name_short = 'fr';
		Language::set($language);

		$object = (object) [
			'text_en_description' => 'English text',
			'text_fr_description' => '',
		];

		$this->assertSame('English text', Public_View::text($object, 'description'));
	}

	public function testVisibleTextRespectsTheFlag(): void {
		$visible = (object) [
			'text_en_notes' => 'A note',
			'notes_visible' => 1,
		];
		$hidden = (object) [
			'text_en_notes' => 'A note',
			'notes_visible' => 0,
		];

		$this->assertSame('A note', Public_View::visible_text($visible, 'notes'));
		$this->assertSame('', Public_View::visible_text($hidden, 'notes'));
	}

	public function testPictureUrl(): void {
		$this->assertSame('/picture/show?id=5', Public_View::picture_url(5));
		$this->assertSame('/picture/show?id=5&size=160x160', Public_View::picture_url(5, '160x160'));
		$this->assertSame('', Public_View::picture_url(null));
	}

	public function testHasCoordinates(): void {
		$with = (object) [ 'latitude' => '51.05', 'longitude' => '3.72' ];
		$without = (object) [ 'latitude' => '', 'longitude' => '3.72' ];
		$invalid = (object) [ 'latitude' => 'abc', 'longitude' => '3.72' ];
		$hidden_address = (object) [ 'latitude' => '51.05', 'longitude' => '3.72', 'address_visible' => 0 ];
		$visible_address = (object) [ 'latitude' => '51.05', 'longitude' => '3.72', 'address_visible' => 1 ];

		$this->assertTrue(Public_View::has_coordinates($with));
		$this->assertFalse(Public_View::has_coordinates($without));
		$this->assertFalse(Public_View::has_coordinates($invalid));
		$this->assertFalse(Public_View::has_coordinates($hidden_address));
		$this->assertTrue(Public_View::has_coordinates($visible_address));
	}

	public function testSlugify(): void {
		$this->assertSame('herenhuis-korenmarkt', Public_View::slugify('Herenhuis Korenmarkt'));
		$this->assertSame('sgraffite-a-gand', Public_View::slugify('Sgraffite à Gand'));
		$this->assertSame('item', Public_View::slugify('!!!'));
	}

	public function testIdFromSlug(): void {
		$this->assertSame(12, Public_View::id_from_slug('12-herenhuis-korenmarkt'));
		$this->assertSame(7, Public_View::id_from_slug('7'));
		$this->assertSame(0, Public_View::id_from_slug('detail'));
	}

	public function testNavigationLinksUseCoordinatesWhenAvailable(): void {
		$links = Public_View::navigation_links('51.055388', '3.7222201', 'Korenmarkt 1, 9000 Gent');

		$this->assertArrayHasKey('OpenStreetMap', $links);
		$this->assertArrayHasKey('Google Maps', $links);
		$this->assertArrayHasKey('Apple Maps', $links);
		$this->assertArrayHasKey('Waze', $links);
		$this->assertStringContainsString('51.055388%2C3.7222201', $links['OpenStreetMap']);
		$this->assertStringContainsString('51.055388%2C3.7222201', $links['Waze']);
	}

	public function testNavigationLinksFallBackToAddress(): void {
		$links = Public_View::navigation_links('', '', 'Korenmarkt 1, 9000 Gent');

		$this->assertArrayHasKey('Google Maps', $links);
		$this->assertStringContainsString('Korenmarkt%201%2C%209000%20Gent', $links['Google Maps']);
		$this->assertSame([], Public_View::navigation_links('', '', ''));
	}

	public function testBuildingNavigationLinksRespectAddressVisibility(): void {
		$building = new Building();
		$building->id = 5;
		$building->name = 'Herenhuis';
		$building->street = 'Korenmarkt';
		$building->house_number = '1';
		$building->zip = '9000';
		$building->city = 'Gent';
		$building->latitude = '51.055388';
		$building->longitude = '3.7222201';
		$building->address_visible = 0;

		$this->assertSame([], $building->get_navigation_links());

		$building->address_visible = 1;
		$this->assertNotEmpty($building->get_navigation_links());
	}
}
