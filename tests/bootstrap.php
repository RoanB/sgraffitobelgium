<?php
/**
 * Test bootstrap
 *
 * Registers the Composer autoloader (framework packages), the project's own
 * lib/ classes and the model classes, which are not covered by a PSR-4
 * mapping.
 */

$composer_autoloader = __DIR__ . '/../lib/external/packages/autoload.php';

if (file_exists($composer_autoloader)) {
	require_once $composer_autoloader;
}

// Project base classes
$project_classes = [
	'Validation' => '/../lib/base/Validation.php',
	'Csrf' => '/../lib/base/Csrf.php',
	'Util' => '/../lib/base/Util.php',
	'List_Filter' => '/../lib/base/List/Filter.php',
	'Public_View' => '/../lib/base/Public/View.php',
	'Iiif_Service' => '/../lib/base/Iiif/Service.php',
	'Iiif_Image' => '/../lib/base/Iiif/Image.php',
	'Iiif_Presentation' => '/../lib/base/Iiif/Presentation.php',
];

spl_autoload_register(function (string $classname) use ($project_classes) {
	if (isset($project_classes[$classname])) {
		require_once __DIR__ . $project_classes[$classname];
		return;
	}

	// Model classes: Sgraffito, Actor_Role, Application_Method, ...
	// The Pager passes lowercase class names, so normalise each part
	$parts = explode('_', $classname);
	$parts = array_map('ucfirst', $parts);
	$model_file = __DIR__ . '/../lib/model/' . implode('/', $parts) . '.php';
	if (file_exists($model_file)) {
		require_once $model_file;
	}
});
