<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Tests for the IIIF image parameter parser and document builders.
 */
final class IiifServiceTest extends TestCase {

	public function testInfoJsonAdvertisesLevel2AndDimensions(): void {
		$info = Iiif_Service::info_json(12, 1200, 800, 'https://example.org/iiif');

		$this->assertSame('http://iiif.io/api/image/3/context.json', $info['@context']);
		$this->assertSame('https://example.org/iiif/picture/12', $info['id']);
		$this->assertSame('ImageService3', $info['type']);
		$this->assertSame('http://iiif.io/api/image', $info['protocol']);
		$this->assertSame('level2', $info['profile']);
		$this->assertSame(1200, $info['width']);
		$this->assertSame(800, $info['height']);
		$this->assertNotEmpty($info['sizes']);
		$this->assertSame(1200, $info['sizes'][0]['width']);
		$this->assertSame(800, $info['sizes'][0]['height']);
		$this->assertSame(512, $info['tiles'][0]['width']);
		$this->assertSame(1, $info['tiles'][0]['scaleFactors'][0]);
	}

	public function testPictureImageUrl(): void {
		$url = Iiif_Service::picture_image_url(12, 'full', '!200,200', '90', 'gray', 'png', 'https://example.org/iiif');
		$this->assertSame('https://example.org/iiif/picture/12/full/!200,200/90/gray.png', $url);
	}

	public function testManifestAndCollectionUrls(): void {
		$this->assertSame(
			'https://example.org/iiif/sgraffito/5/manifest',
			Iiif_Service::manifest_url('sgraffito', 5, 'https://example.org/iiif')
		);
		$this->assertSame(
			'https://example.org/iiif/collection/all',
			Iiif_Service::collection_url('all', 'https://example.org/iiif')
		);
	}

	public function testParseRegionFullAndSquare(): void {
		$this->assertSame(
			[ 'x' => 0, 'y' => 0, 'width' => 1200, 'height' => 800 ],
			Iiif_Service::parse_region('full', 1200, 800)
		);
		$this->assertSame(
			[ 'x' => 200, 'y' => 0, 'width' => 800, 'height' => 800 ],
			Iiif_Service::parse_region('square', 1200, 800)
		);
	}

	public function testParseRegionByPixelsAndPercent(): void {
		$this->assertSame(
			[ 'x' => 100, 'y' => 50, 'width' => 300, 'height' => 200 ],
			Iiif_Service::parse_region('100,50,300,200', 1200, 800)
		);
		$this->assertSame(
			[ 'x' => 0, 'y' => 0, 'width' => 600, 'height' => 400 ],
			Iiif_Service::parse_region('pct:0,0,50,50', 1200, 800)
		);
		$this->assertSame(
			[ 'x' => 600, 'y' => 400, 'width' => 600, 'height' => 400 ],
			Iiif_Service::parse_region('pct:50,50,50,50', 1200, 800)
		);
	}

	public function testParseRegionRejectsInvalidInput(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_region('900,0,400,100', 1200, 800);
	}

	public function testParseRegionRejectsZeroWidth(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_region('0,0,0,100', 1200, 800);
	}

	public function testParseSize(): void {
		$this->assertSame([ 'width' => 600, 'height' => 400 ], Iiif_Service::parse_size('max', 600, 400));
		$this->assertSame([ 'width' => 300, 'height' => 200 ], Iiif_Service::parse_size('pct:50', 600, 400));
		$this->assertSame([ 'width' => 300, 'height' => 200 ], Iiif_Service::parse_size('300,', 600, 400));
		$this->assertSame([ 'width' => 300, 'height' => 200 ], Iiif_Service::parse_size(',200', 600, 400));
		$this->assertSame([ 'width' => 300, 'height' => 200 ], Iiif_Service::parse_size('!300,300', 600, 400));
		$this->assertSame([ 'width' => 300, 'height' => 300 ], Iiif_Service::parse_size('300,300', 600, 400));
	}

	public function testParseSizeConfinedDoesNotUpscale(): void {
		$this->assertSame([ 'width' => 600, 'height' => 400 ], Iiif_Service::parse_size('!1200,1200', 600, 400));
	}

	public function testParseSizeRejectsInvalidInput(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_size('0,100', 600, 400);
	}

	public function testParseSizeRejectsUpscalingWithoutCaret(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_size('1200,1200', 600, 400);
	}

	public function testParseSizeRejectsUpscalingPercentageWithoutCaret(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_size('pct:200', 600, 400);
	}

	public function testParseSizeAllowsUpscalingWithCaret(): void {
		$this->assertSame([ 'width' => 1200, 'height' => 1200 ], Iiif_Service::parse_size('^1200,1200', 600, 400));
		$this->assertSame([ 'width' => 1200, 'height' => 800 ], Iiif_Service::parse_size('^1200,', 600, 400));
		$this->assertSame([ 'width' => 1200, 'height' => 800 ], Iiif_Service::parse_size('^,800', 600, 400));
		$this->assertSame([ 'width' => 1200, 'height' => 800 ], Iiif_Service::parse_size('^pct:200', 600, 400));
	}

	public function testParseSizeConfinedWithCaretUpscalesToBox(): void {
		$this->assertSame([ 'width' => 1200, 'height' => 800 ], Iiif_Service::parse_size('^!1200,1200', 600, 400));
		$this->assertSame([ 'width' => 450, 'height' => 300 ], Iiif_Service::parse_size('^!1200,300', 600, 400));
	}

	public function testParseSizeRejectsUpscalingByOneDimensionWithoutCaret(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_size('601,200', 600, 400);
	}

	public function testParseRotation(): void {
		$this->assertSame([ 'angle' => 0.0, 'mirror' => false ], Iiif_Service::parse_rotation('0'));
		$this->assertSame([ 'angle' => 90.0, 'mirror' => false ], Iiif_Service::parse_rotation('90'));
		$this->assertSame([ 'angle' => 270.0, 'mirror' => true ], Iiif_Service::parse_rotation('!270'));
		$this->assertSame([ 'angle' => 0.0, 'mirror' => false ], Iiif_Service::parse_rotation('360'));
	}

	public function testParseQualityAndFormat(): void {
		$this->assertSame('default', Iiif_Service::parse_quality('default'));
		$this->assertSame('gray', Iiif_Service::parse_quality('gray'));
		$this->assertSame('jpeg', Iiif_Service::parse_format('jpg'));
		$this->assertSame('jpeg', Iiif_Service::parse_format('jpeg'));
		$this->assertSame('png', Iiif_Service::parse_format('png'));
	}

	public function testParseQualityRejectsInvalidInput(): void {
		$this->expectException(\InvalidArgumentException::class);
		Iiif_Service::parse_quality('sepia');
	}

	public function testParseImageRequestCombinesParameters(): void {
		$parsed = Iiif_Service::parse_image_request('square', '!320,320', '90', 'gray', 'png', 1200, 800);

		$this->assertSame([ 'x' => 200, 'y' => 0, 'width' => 800, 'height' => 800 ], $parsed['region']);
		$this->assertSame(320, $parsed['width']);
		$this->assertSame(320, $parsed['height']);
		$this->assertSame(90.0, $parsed['angle']);
		$this->assertFalse($parsed['mirror']);
		$this->assertSame('gray', $parsed['quality']);
		$this->assertSame('png', $parsed['format']);
	}

	public function testPresentationLanguageMaps(): void {
		$this->assertSame([ 'none' => [ 'Title' ] ], Iiif_Presentation::language_map('Title'));
		$this->assertSame([ 'en' => [ 'Title' ] ], Iiif_Presentation::language_map('Title', 'en'));
		$this->assertSame(
			[ 'nl' => [ 'Huis' ], 'fr' => [ 'Maison' ] ],
			Iiif_Presentation::language_map_from_translations([ 'nl' => 'Huis', 'fr' => 'Maison', 'en' => '   ' ])
		);
	}
}
