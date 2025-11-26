<?php
/**
 * ダウンロード
 */

if (!isset($_GET['dl'])) exit;

$id     = $_GET['dl'];
$tmpDir = $moduleDir.'tmp/'.$id;

if (!file_exists($tmpDir)) exit;

$tmpFile = tempnam(sys_get_temp_dir(), $id);

$zip = new ZipArchive();
$res = $zip->open($tmpFile, ZipArchive::CREATE);

if ($res !== true) exit;

/**
 * ファイルを検索
 * @param string $dir 検索先ディレクトリ
 * @return array ファイル一覧を返す
 */
function getFiles($dir) {
	$files = scandir($dir);

	$list = [];

	foreach ($files as $file) {
		$path = $dir.(!preg_match('/\/$/', $dir) ? '/' : '').$file;

		if (preg_match('/^\.{1,2}$/', $file)) continue;

		$ext = pathinfo($file, PATHINFO_EXTENSION);

		if (is_dir($path)) {
			$list = array_merge($list, getFiles($path));
		} else {
			$list[] = $path;
		}
	}

	return $list;
}

$files = getFiles($tmpDir);

$resultData = [];

foreach ($files as $path) {
	$addPath = preg_replace('/^'.str_replace(['\\', '.', '/'], ['/', '\\.', '\\/'], $tmpDir).'/', '', $path);
	$addPath = preg_replace('/^\//', '', $addPath);

	$zip->addFile($path, $addPath);

	$resultData[] = $addPath;
}

$zip->close();

$filesize = filesize($tmpFile);

if ($filesize > 0) {
	$zipFileName = $id.'.zip';
	mb_http_output('pass');
	header('Pragma: public');
	header('Content-Type: application/zip; name="'.$zipFileName.'"');
	header('Content-Transfer-Encoding: Binary');
	header('Content-Length: '.$filesize);
	header('Content-Disposition: attachment; filename="'.$zipFileName.'"');
	ob_end_clean();
	readfile($tmpFile);
}

unlink($tmpFile);

exit;
?>
