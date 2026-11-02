<?php
use WebPConvert\WebPConvert;

$imageBaseDir = evo()->getConfig('base_path').evo()->getConfig('rb_base_url').'images/';

$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator(
		$imageBaseDir,
		FilesystemIterator::SKIP_DOTS
	), RecursiveIteratorIterator::LEAVES_ONLY
);
$files = new RegexIterator($iterator, '/\.(jpe?g|png|bmp|gif)$/', RecursiveRegexIterator::MATCH);

$resultData = [
	'results' => [],
	'error'   => false
];

if (!isset($_GET['quality'])) {
	$resultData['error'] = true;
} else if (!isset($_GET['encoding']) || !in_array($_GET['encoding'], ['auto'])) {
	$resultData['error'] = true;
} else if (!isset($_GET['overwrite'])) {
	$resultData['error'] = true;
}

$optQuality  = $_GET['quality'];
$optEncoding = $_GET['encoding'];
$overwrite   = $_GET['overwrite'] == '1' ? true : false;

/**
 * WebPConvertのオプション
 *
 * @property int quality 品質
 * @property string encoding エンコーディング
 * @property bool overwrite 上書きするかどうか
 */
$opts = [];

if (preg_match('/^[0-9]{1,3}$/', $optQuality) && (int)$optQuality > 0 && (int)$optQuality <= 100) {
	$opts['quality'] = (int)$optQuality;
}

if (in_array($optEncoding, ['auto', 'lossless', 'lossy'])) {
	$opts['png'] = [
		'encoding' => $optEncoding
	];
}

foreach ($files as $file) {
	if (!$file->isFile()) continue;

	$srcPath = $file->getRealPath();
	$outPath = preg_replace('/\.[^.]+$/i', '.webp', $srcPath);
	$size    = getimagesize($srcPath);

	$result = [
		'srcPath'   => str_replace(['\\', $imageBaseDir], ['/', ''], $srcPath),
		'mimeType'  => $size['mime'],
		'outPath'   => str_replace(['\\', $imageBaseDir], ['/', ''], $outPath),
		'overwrite' => false,
		'success'   => false,
		'message'   => ''
	];

	if ($file->getSize() == 0) {
		$result['message'] = 'ファイル容量が0です。';
	} else if (!isset($size['mime']) || !preg_match('/^image\/(jpeg|png|bmp|gif)$/', $size['mime'])) {
		$result['message'] = 'MIMEタイプが不正です。';
	} else if (!$overwrite && file_exists($outPath)) {
		$result['message'] = 'ソースファイルの形式が既にWebPです';
	}

	if (empty($result['message'])) {
		WebPConvert::convert($srcPath, $outPath, $opts);
		$result['overwrite'] = $overwrite && file_exists($outPath);
		$result['success'] = file_exists($outPath);
	}

	$resultData['results'][] = $result;
}

header('Content-Type:application/json; charset=utf-8');
echo json_encode($resultData, JSON_UNESCAPED_UNICODE);
