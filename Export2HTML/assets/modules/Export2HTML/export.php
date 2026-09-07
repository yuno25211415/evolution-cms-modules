<?php
/**
 * HTMLへ出力
 */
$id          = time();
$tmpDir      = $moduleDir.'tmp/'.$id;
$archiveFile = $moduleDir.'archives/'.$id.$archiveExt;
$assetsDir   = evo()->getConfig('rb_base_dir');

$siteStartDocId        = evo()->getConfig('site_start');
$errorPageDocId        = evo()->getConfig('error_page');
$unauthorizedPageDocId = evo()->getConfig('unauthorized_page');

ini_set('max_execution_time', 300);

$startTime = time();

require_once $moduleDir.'functions.php';
require_once $moduleDir.'curl.php';

$resultData = [
	'id'          => $id,
	'error'       => false,
	'message'     => '',
	'urls'        => [],
	'elapsedTime' => 0
];

$docIds = [];

$withErrDoc   = isset($_GET['with-error-doc']) && $_GET['with-error-doc'] == 1;
$isRoot       = isset($_GET['root']) && $_GET['root'] == 1;
$ignoreZero   = isset($_GET['ignore-zero']) && $_GET['ignore-zero'] == 1;
$withImgs     = isset($_GET['with-images']) && $_GET['with-images'] == 1;
$withFiles    = isset($_GET['with-files']) && $_GET['with-files'] == 1;
$mode         = $_GET['mode'];
$currentQuery = http_build_query($_GET);

if (!in_array($mode, ['all', 'select', 'tree'])) {
	$resultData['error'] = true;
	$resultData['message'] = 'リクエストが不正です。';
	goto end;
}

evo()->addLog('['.$moduleName.'] '.$id.': リクエスト情報', [
	'optExportTree' => $optExportTree,
	'optRequest'    => $optRequest,
	'withErrDoc'    => $withErrDoc,
	'root'          => $isRoot,
	'ignoreZero'    => $ignoreZero,
	'withImgs'      => $withImgs,
	'withFiles'     => $withFiles,
	'mode'          => $mode
]);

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

	$output = '';

	if ($optRequest == 'URL') {
		$url = evo()->makeURL($docId, '', '', 'full');

		$res = curl_single($url, [
			'userAgent' => isset($_SERVER['HTTP_USER_AGENT']) && !empty($_SERVER['HTTP_USER_AGENT']) ?
				$_SERVER['HTTP_USER_AGENT'] :
				'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/151.0.0.0 Safari/537.36'
		]);

		// evo()->addLog('['.$moduleName.'] '.$id.': ページ: '.$docId, [
		// 	'path'     => $path,
		// 	'fullPath' => $fullPath,
		// 	'url'      => $url,
		// 	'response' => $res
		// ]);

		if (isset($res['response_body'])) {
			if (!$ignoreZero || $res['download_content_length'] > 0 || ($res['download_content_length'] == -1 && $res['size_download'] > 0)) {
				$output = $res['response_body'];
			}
		}

		unset($res);
	} else if ($optRequest == '内部処理') {
		$docInfo = evo()->getDocumentObject('id', $docId);

		$modx->documentIdentifier = $docId;
		$modx->documentObject = $docInfo;

		if ($docInfo['template'] == 0) {
			$tmplCode = '[*content*]';
		} else {
			$tmplCode = TemplateProcessor::getTemplateCodeFromDB($docInfo['template']);
		}

		unset($docInfo);

		$output = $modx->parseDocumentSource($tmplCode);
		$output = $modx->cleanUpMODXTags($output);
		$output = $modx->rewriteUrls($output);

		// DocListerのページネーション機能を使用すると、
		// ページネーションのリンクに管理画面用のクエリ文字列が反映されてしまうため、
		// 管理画面用のクエリ文字列を削除する。
		$output = str_replace($currentQuery.'&', '', $output);

		// evo()->addLog('['.$moduleName.'] '.$id.': ページ: '.$docId, [
		// 	'path'     => $path,
		// 	'fullPath' => $fullPath,
		// 	'url'      => htmlspecialchars($output)
		// ]);
	}

	if ($ignoreZero && empty($output)) continue;

	mkdir(dirname($fullPath), 0777, true);
	file_put_contents($fullPath, $output);

	unset($output);

	$resultData['urls'][$docId] = $url;
}

unset($docIds);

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

// ファイルを取得
$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator(
		$tmpDir,
		FilesystemIterator::SKIP_DOTS
	), RecursiveIteratorIterator::LEAVES_ONLY
);

// アーカイブの作成
$zip = new ZipArchive();
$res = $zip->open($archiveFile, ZipArchive::CREATE);

if ($res !== true) {
	unlink($archiveFile);
	goto end;
}

// 出力したファイルをアーカイブに追加
foreach ($files as $file) {
	$path = $file->getRealPath();

	$addPath = str_replace('\\', '/', $path);
	$addPath = str_replace(str_replace('\\', '/', $tmpDir), '', $addPath);
	$addPath = preg_replace('/^(\/|\\\)/', '', $addPath);

	$zip->addFile($path, $addPath);

	// evo()->addLog('archive path', [
	// 	'tmpDir' => $tmpDir,
	// 	'path' => $path,
	// 	'addPath' => $addPath
	// ]);
}

$zip->close();

// 出力したファイルを削除
$files = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS),
	RecursiveIteratorIterator::CHILD_FIRST
);

foreach ($files as $file) {
	if ($file->isDir()) {
		rmdir($file->getPathname());
	} else {
		unlink($file->getPathname());
	}
}

rmdir($tmpDir);

end:

$resultData['elapsedTime'] = time() - $startTime;

evo()->addLog('['.$moduleName.'] '.$id.': 書き出し結果', $resultData);

header('Content-Type:application/json; charset=utf-8');
echo json_encode($resultData);
exit;
?>
