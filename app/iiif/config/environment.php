<?php

declare(strict_types=1);

return [
	// The IIIF app lives under /iiif on the main catalogue hostname. The
	// framework picks the application with the longest matching base_uri.
	// Image API requests end in .jpg or .png, so static media detection must
	// stay off: every request is an IIIF route.
	'hostnames' => ['sgraffitobelgium.buysse.io'],
	'base_uri' => '/iiif',
	'detect_media' => false,
];
