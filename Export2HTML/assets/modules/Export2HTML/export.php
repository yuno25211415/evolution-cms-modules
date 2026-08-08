<?php
/**
 * HTMLへ出力
 */
$id        = time();
$tmpDir    = $moduleDir.'tmp/'.$id;
$assetsDir = evo()->getConfig('rb_base_dir');

$siteStartDocId        = evo()->getConfig('site_start');
$errorPageDocId        = evo()->getConfig('error_page');
$unauthorizedPageDocId = evo()->getConfig('unauthorized_page');

ini_set('max_execution_time', 300);

require_once $moduleDir.'functions.php';

$resultData = [
	'id'      => $id,
	'error'   => false,
	'message' => '',
	'urls'    => []
];

$docIds = [];

$withErrDoc = isset($_GET['with-error-doc']) && $_GET['with-error-doc'] == 1;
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
	// エラー用リソースを除外
	if (!$withErrDoc) {
		if ($docId == $errorPageDocId && $errorPageDocId != $siteStartDocId) {
			continue;
		} else if ($docId == $unauthorizedPageDocId && $unauthorizedPageDocId != $siteStartDocId) {
			continue;
		}
	}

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

	if (!evo()->getDocument($docId)) continue;

	$docInfo = evo()->getDocumentObject('id', $docId);

	$modx->documentIdentifier = $docId;
	$modx->documentObject = $docInfo;

	if ($docInfo['template'] == 0) {
		$tmplCode = '[*content*]';
	} else {
		$tmplCode = TemplateProcessor::getTemplateCodeFromDB($docInfo['template']);
	}

	$output = $modx->parseDocumentSource($tmplCode);
	$output = $modx->cleanUpMODXTags($output);
	$output = $modx->rewriteUrls($output);

	// evo()->addLog('ページ: '.$docId, [
	// 	'path'     => $path,
	// 	'fullPath' => $fullPath,
	// 	'url'      => htmlspecialchars($output)
	// ]);

	if ($ignoreZero && empty($output)) continue;

	mkdir(dirname($fullPath), 0777, true);
	file_put_contents($fullPath, $output);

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

// 画像ファイルを含める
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
