<?php

declare(strict_types=1);

return [
	// Same hostname as the public front, but served under /admin. The
	// framework picks the application with the longest matching base_uri.
	'hostnames' => ['sgraffitobelgium.buysse.io'],
	'base_uri' => '/admin',
];
