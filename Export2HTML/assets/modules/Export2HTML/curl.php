<?php
/**
 * curl簡単操作関数
 *
 * curlを簡単に操作可能にするための関数。
 *
 * @author Yu.No (https://github.com/yuno25211415)
 * @param string arg1 リクエストするURL
 * @param string|array arg2 メソッド（GET、POST、PUT）またはオプション
 * @param array arg3 オプション
 * @return array ヘッダー情報とレスポンスボディを返す
 * @example $result = curl_single('https://www.example.co.jp/');
 * @example $result = curl_single('https://www.example.co.jp/', ['timeout' => 120]);
 * @example $result = curl_single('https://www.example.co.jp/', 'POST', [
 *     'data' => [
 *         'foo' => 123,
 *         'bar' => 'abc'
 *     ]
 * ]);
 */
function curl_single() {
	$args = func_get_args();

	$url = $args[0];

	if (isset($args[1]) && !is_array($args[1]) && preg_match('/^(get|post|put)$/i', $args[1])) {
		$method = strtoupper($args[1]);
	} else {
		$method = 'GET';
	}

	$options = [];
	if (isset($args[1]) && is_array($args[1])) {
		$options = $args[1];
	} else if (isset($args[2]) && is_array($args[2])) {
		$options = $args[2];
	}

	if (empty($url)) {
		trigger_error('URLが指定されていません。', E_USER_ERROR);
		return [];
	} else if (!preg_match('/^https?:\/\//', $url)) {
		trigger_error('URLはhttpまたはhttpsで始まっている必要があります。', E_USER_ERROR);
		return [];
	}

	/**
	 * 初期設定にユーザー設定を上書き
	 * @property string basic Basic認証のアカウントとパスワード（書式：「username:password」）
	 * @property integer timeout タイムアウト（秒）
	 * @property string proxy プロキシ（書式：「url:port」）
	 * @property string userAgent ユーザーエージェント
	 * @property string referer リファラー
	 * @property array data 送るデータ（連想配列）
	 * @property array headers 追加するヘッダー
	 * @property string cookie 送るクッキー
	 */
	$options = array_merge([
		'basic'     => '',
		'timeout'   => 60,
		'proxy'     => '',
		'userAgent' => '',
		'referer'   => '',
		'data'      => [],
		'headers'   => [],
		'cookie'    => ''
	], $options);

	$url = str_replace('&amp;', '&', $url);

	if (gettype($options['data']) === 'string') {
		$query = $options['data'];
	} else if (gettype($options['data']) === 'array') {
		$query = http_build_query($options['data']);
	} else {
		$query = '';
	}

	$headers = array_merge(['Accept-language: ja'], $options['headers']);

	$ch = curl_init();

	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLINFO_HEADER_OUT, true);
	curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout']);

	if (!empty($options['basic'])) {
		curl_setopt($ch, CURLOPT_USERPWD, $options['basic']);
	}

	if (!empty($options['proxy'])) {
		curl_setopt($ch, CURLOPT_PROXY, $options['proxy']);
	}

	if (!empty($options['userAgent'])) {
		curl_setopt($ch, CURLOPT_USERAGENT, $options['userAgent']);
	}

	if (!empty($options['referer'])) {
		curl_setopt($ch, CURLOPT_REFERER, $options['referer']);
	}

	curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	if (!empty($options['cookie'])) {
		curl_setopt($ch, CURLOPT_COOKIE, $options['cookie']);
	}

	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

	if ($method == 'POST' || $method == 'PUT') {
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $query);
	}

	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
	curl_setopt($ch, CURLOPT_VERBOSE, true);
	curl_setopt($ch, CURLOPT_FILETIME, true);

	$result = curl_exec($ch);

	$info = curl_getinfo($ch);

	if (!curl_errno($ch)) {
		$results = array_merge($info, ['response_body' => $result]);
	} else {
		$results = $info;
	}

	curl_close($ch);

	return $results;
}
?>
