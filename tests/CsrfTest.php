<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase {

	protected function setUp(): void {
		$_SESSION = [];
	}

	public function testGetTokenCreatesTokenOnce(): void {
		$token = Csrf::get_token();

		$this->assertNotEmpty($token);
		$this->assertSame($token, Csrf::get_token());
	}

	public function testValidateAcceptsMatchingToken(): void {
		$token = Csrf::get_token();

		$this->assertTrue(Csrf::validate($token));
	}

	public function testValidateRejectsWrongToken(): void {
		Csrf::get_token();

		$this->assertFalse(Csrf::validate('wrong'));
	}

	public function testValidateRejectsMissingToken(): void {
		Csrf::get_token();

		$this->assertFalse(Csrf::validate(null));
		$this->assertFalse(Csrf::validate(''));
	}

	public function testValidateRejectsWithoutSessionToken(): void {
		$this->assertFalse(Csrf::validate('anything'));
	}

}
