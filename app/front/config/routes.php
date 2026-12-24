<?php
return [
	'routes' => [
		'\\App\\Front\\Module\\Sgraffito\\Detail' => [
			'/sgraffito/detail',
			'/sgraffito/$slug',
		],
		'\\App\\Front\\Module\\Building\\Detail' => [
			'/building/detail',
			'/building/$slug',
		],
		'\\App\\Front\\Module\\Actor\\Detail' => [
			'/actor/detail',
			'/actor/$slug',
		],
		'\\App\\Front\\Module\\Sitemap' => [
			'/sitemap.xml',
		],
	],
];

