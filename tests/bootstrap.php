<?php
/**
 * Test bootstrap
 *
 * Registers the Composer autoloader (framework packages) and the project's
 * own lib/ classes, which are not covered by a PSR-4 mapping.
 */

$composer_autoloader = __DIR__ . '/../lib/external/packages/autoload.php';

if (file_exists($composer_autoloader)) {
	require_once $composer_autoloader;
}

$project_classes = [
	'Validation' => '/../lib/base/Validation.php',
	'Csrf' => '/../lib/base/Csrf.php',
	'Util' => '/../lib/base/Util.php',
];

spl_autoload_register(function (string $classname) use ($project_classes) {
	if (isset($project_classes[$classname])) {
		require_once __DIR__ . $project_classes[$classname];
	}
});
