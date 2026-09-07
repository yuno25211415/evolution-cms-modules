<?php
$tmpDir = $moduleDir.'archives';

$archives = new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS);

$results = [];
$ids = [];

foreach ($archives as $archive) {
	if (!$archive->isFile()) continue;

	$id = (int)basename($archive->getPathname(), $archiveExt);

	$results[] = [
		'id'   => $id,
		'size' => filesize($archive->getPathname())
	];

	$ids[] = $id;
}

array_multisort($ids, SORT_DESC, $results);

header('Content-Type:application/json; charset=utf-8');
echo json_encode($results);
exit;
?>
