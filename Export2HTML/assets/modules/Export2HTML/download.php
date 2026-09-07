<?php
/**
 * ダウンロード
 */

if (!isset($_GET['dl'])) exit;

$archiveFilePath = $moduleDir.'archives/'.$_GET['dl'].$archiveExt;

if (!file_exists($archiveFilePath)) exit;

$fileSize = filesize($archiveFilePath);

if ($fileSize > 0) {
	$fileName = basename($archiveFilePath);
	mb_http_output('pass');
	header('Pragma: public');
	header('Content-Type: application/zip; name="'.$fileName.'"');
	header('Content-Transfer-Encoding: Binary');
	header('Content-Length: '.$fileSize);
	header('Content-Disposition: attachment; filename="'.$fileName.'"');
	ob_end_clean();
	readfile($archiveFilePath);
}

exit;
?>
