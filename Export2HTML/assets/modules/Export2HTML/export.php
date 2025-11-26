<?php
/**
 * HTMLへ出力
 */
$id     = time();
$tmpDir = $moduleDir.'tmp/'.$id;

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

if ($_GET['mode'] === 'all') {
	$docs = \EvolutionCMS\Models\SiteContent::query()->where([
		['published', '=', 1],
		['deleted', '=', 0],
		['alias', '!=', null],
		['alias', '!=', '']
	])->get(['id'])->toArray();

	$docIds = array_map(fn ($x) => $x['id'], $docs);
} else if ($_GET['mode'] === 'select') {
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

	$res = curl_single($url);

	if (isset($res['response_body'])) {
		if (!$ignoreZero || $res['download_content_length'] > 0) {
			mkdir(dirname($fullPath), 0777, true);
			file_put_contents($fullPath, $res['response_body']);
		}
	}

	$resultData['urls'][$docId] = $url;
}

end:

header('Content-Type:application/json; charset=utf-8');
echo json_encode($resultData);
exit;
?>
