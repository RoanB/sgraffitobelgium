<?php

declare(strict_types=1);

return [
	// OpenAPI application on the main catalogue hostname. The Swagger UI is
	// served at /api and the generated specification at /api/openapi.json.
	'application_type' => '\Skeleton\Application\Api',
	'hostnames' => ['sgraffitobelgium.buysse.io'],
	'base_uri' => '/api',
	'title' => 'Sgraffito Belgium API',
	'description' => 'Public export API for the Sgraffito Belgium catalogue.',
	'version' => '1.0.0',
	'contact' => [
		'name' => 'Roan Buysse',
		'email' => 'roan@buysse.io',
	],

	// API keys are configured per client application. The array key is the
	// secret key; the value carries the application name and description:
	//
	// 'api_keys' => [
	//     'the-secret-key' => [
	//         'name' => 'Example application',
	//         'description' => 'What this application uses the API for',
	//     ],
	// ],
	//
	// The keys can be added here or in the git-ignored root
	// config/environment.php. Keep real key values out of git.
];
