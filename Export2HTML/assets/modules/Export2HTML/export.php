<?php
/**
 * HTMLへ出力
 */
$id        = time();
$tmpDir    = $moduleDir.'tmp/'.$id;
$assetsDir = evo()->getConfig('rb_base_dir');

require_once $moduleDir.'functions.php';
require_once $moduleDir.'curl.php';

$resultData = [
	'id'      => $id,
	'error'   => false,
	'message' => '',
	'urls'    => []
];

$docIds = [];

$isRoot     = isset($_GET['root']) && $_GET['root'] == 1;
$ignoreZero = isset($_GET['ignore-zero']) && $_GET['ignore-zero'] == 1;
$withImgs   = isset($_GET['with-images']) && $_GET['with-images'] == 1;
$withFiles  = isset($_GET['with-files']) && $_GET['with-files'] == 1;
$mode       = $_GET['mode'];

if (!in_array($mode, ['all', 'select', 'tree'])) {
	$resultData['error'] = true;
	$resultData['message'] = 'リクエストが不正です。';
	goto end;
}

// evo()->addLog('リクエスト情報', [
// 	'root'       => $isRoot,
// 	'ignoreZero' => $ignoreZero,
// 	'mode'       => $mode
// ]);

if ($mode === 'all') {
	$docs = \EvolutionCMS\Models\SiteContent::query()->where([
		['published', '=', 1],
		['deleted', '=', 0],
		['alias', '!=', null],
		['alias', '!=', '']
	])->get(['id'])->toArray();

	$docIds = array_map(fn ($x) => $x['id'], $docs);
} else if ($mode === 'select' || $mode === 'tree') {
	if (!isset($_GET['documents']) || empty($_GET['documents'])) {
		$resultData['error'] = true;
		$resultData['message'] = '対象となるリソースIDの指定がありません。';
		goto end;
	}

	$docIds = explode(',', $_GET['documents']);
}

foreach ($docIds as $docId) {
	$path = evo()->makeURL($docId);

	if ($isRoot) {
		$path = $tmpDir.preg_replace(
			'/^'.str_replace(['/', '.'], ['\\/', '\\.'], evo()->config['base_url']).'/',
			'/',
			$path
		);
	} else {
		$path = $tmpDir.$path;
	}

	$fullPath = preg_replace('/\/$/', '/index'.$modx->config['friendly_url_suffix'], $path);
	$url      = evo()->makeURL($docId, '', '', 'full');

	$res = curl_single($url, [
		'userAgent' => isset($_SERVER['HTTP_USER_AGENT']) && !empty($_SERVER['HTTP_USER_AGENT']) ?
			$_SERVER['HTTP_USER_AGENT'] :
			'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36'
	]);

	// evo()->addLog('ページ: '.$docId, [
	// 	'path'     => $path,
	// 	'fullPath' => $fullPath,
	// 	'url'      => $url,
	// 	'response' => $res,
	// 	'outout'   => evo()->outputContent()
	// ]);

	if (isset($res['response_body'])) {
		if (!$ignoreZero || $res['download_content_length'] > 0 || ($res['download_content_length'] == -1 && $res['size_download'] > 0)) {
			mkdir(dirname($fullPath), 0777, true);
			file_put_contents($fullPath, $res['response_body']);
		}
	}

	$resultData['urls'][$docId] = $url;
}

// 画像ファイルを含める
if ($withImgs) {
	$copyResults = [];

	copyDir(
		preg_replace('/\/$/', '', $assetsDir).'/images',
		$tmpDir.'/'.basename($assetsDir),
		['/\.(htaccess|html)$/'],
		$copyResults
	);

	// evo()->addLog('画像ファイル', $copyResults);
}

// その他のファイルを含める
if ($withFiles) {
	$copyResults = [];

	copyDir(
		preg_replace('/\/$/', '', $assetsDir).'/files',
		$tmpDir.'/'.basename($assetsDir),
		['/\.(htaccess|html)$/'],
		$copyResults
	);

	// evo()->addLog('その他ファイル', $copyResults);
}

end:

header('Content-Type:application/json; charset=utf-8');
echo json_encode($resultData);
exit;
?>
