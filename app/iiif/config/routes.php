<?php

return [
	'routes' => [
		'\\App\\Iiif\\Module\\Picture\\Redirect' => [
			'/picture/$id',
		],
		'\\App\\Iiif\\Module\\Picture\\Info' => [
			'/picture/$id/info.json',
		],
		'\\App\\Iiif\\Module\\Picture\\Image' => [
			'/picture/$id/$region/$size/$rotation/$file',
		],
		'\\App\\Iiif\\Module\\Sgraffito\\Manifest' => [
			'/sgraffito/$id/manifest',
		],
		'\\App\\Iiif\\Module\\Building\\Manifest' => [
			'/building/$id/manifest',
		],
		'\\App\\Iiif\\Module\\Actor\\Manifest' => [
			'/actor/$id/manifest',
		],
		'\\App\\Iiif\\Module\\Collection\\Show' => [
			'/collection',
			'/collection/$type',
		],
		'\\App\\Iiif\\Module\\Canvas\\Show' => [
			'/$type[sgraffito,building,actor]/$id/canvas/$picture',
		],
		'\\App\\Iiif\\Module\\Canvas\\Page' => [
			'/$type[sgraffito,building,actor]/$id/canvas/$picture/page',
		],
		'\\App\\Iiif\\Module\\Canvas\\Annotation' => [
			'/$type[sgraffito,building,actor]/$id/canvas/$picture/page/annotation',
		],
		'\\App\\Iiif\\Module\\Favicon' => [
			'/favicon.ico',
		],
	],
];
