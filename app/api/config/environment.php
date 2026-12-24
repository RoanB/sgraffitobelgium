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

	// API keys are managed in the admin interface at /admin/api/key. Each key
	// has a name, description and generated secret; only its hash is stored.
];
