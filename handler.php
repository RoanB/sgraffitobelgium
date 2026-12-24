<?php
/**
 * Initialize the application
 *
 * @author Roan Buysse <roan@buysse.io>
 */
require_once 'lib/base/Bootstrap.php';
Bootstrap::boot();

/*
 * PHP parse_url() returns false when a path segment contains a colon followed
 * by digits, as in the IIIF Image API size pct:70. The Skeleton HTTP handler
 * parses REQUEST_URI with parse_url(), so encode the colon in that case and
 * let the IIIF module decode its path parameters again.
 */
$request_uri = $_SERVER['REQUEST_URI'] ?? '/';
if (parse_url($request_uri) === false) {
	$parts = explode('?', $request_uri, 2);
	$path = str_replace(':', '%3A', $parts[0]);
	$_SERVER['REQUEST_URI'] = $path . (isset($parts[1]) ? '?' . $parts[1] : '');
}

\Skeleton\Core\Http\Handler::Run();
