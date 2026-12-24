<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ValidationTest extends TestCase {

	public function testRequiredDetectsMissingFields(): void {
		$errors = Validation::required([], ['firstname', 'lastname']);

		$this->assertSame(['firstname', 'lastname'], array_keys($errors));
		$this->assertSame('mandatory', $errors['firstname']);
	}

	public function testRequiredAcceptsPresentFields(): void {
		$data = ['firstname' => 'Jos', 'lastname' => '  '];

		$errors = Validation::required($data, ['firstname', 'lastname']);

		$this->assertSame(['lastname'], array_keys($errors));
	}

	public function testLatitudeAcceptsEmptyString(): void {
		$this->assertTrue(Validation::latitude(''));
	}

	public function testLatitudeAcceptsValidValues(): void {
		$this->assertTrue(Validation::latitude('51.0543'));
		$this->assertTrue(Validation::latitude('90'));
		$this->assertTrue(Validation::latitude('-90'));
	}

	public function testLatitudeRejectsInvalidValues(): void {
		$this->assertFalse(Validation::latitude('not a number'));
		$this->assertFalse(Validation::latitude('90.1'));
		$this->assertFalse(Validation::latitude('-91'));
	}

	public function testLongitudeAcceptsValidValues(): void {
		$this->assertTrue(Validation::longitude('3.7174'));
		$this->assertTrue(Validation::longitude('180'));
		$this->assertTrue(Validation::longitude('-180'));
	}

	public function testLongitudeRejectsInvalidValues(): void {
		$this->assertFalse(Validation::longitude('180.1'));
		$this->assertFalse(Validation::longitude('-181'));
		$this->assertFalse(Validation::longitude('four'));
	}

	public function testEmail(): void {
		$this->assertTrue(Validation::email('roan@buysse.io'));
		$this->assertFalse(Validation::email('not-an-email'));
	}

	public function testDate(): void {
		$this->assertTrue(Validation::date('1898-05-02'));
		$this->assertFalse(Validation::date('1898-13-02'));
		$this->assertFalse(Validation::date('02-05-1898'));
	}

}
