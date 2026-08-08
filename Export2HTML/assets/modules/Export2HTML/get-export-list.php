<?php
$tmpDir = $moduleDir.'tmp';

$resources = new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS);

$results = [];

foreach ($resources as $resource) {
	if (!$resource->isDir()) continue;

	$results[] = basename($resource->getPathname());
}

header('Content-Type:application/json; charset=utf-8');
echo json_encode($results);
exit;
?>
