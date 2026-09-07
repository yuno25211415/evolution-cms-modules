<?php
$moduleDir = str_replace('\\', '/', dirname(__FILE__)).'/';

$moduleName = 'HTMLへ書き出し';
$archiveExt = '.zip';

// HTMLへ出力
if (isset($_GET['mode'])) {
	require_once $moduleDir.'export.php';
	exit;
}

// ダウンロード
if (isset($_GET['dl'])) {
	require_once $moduleDir.'download.php';
	exit;
}

// 書き出しデータの一覧取得
if (isset($_GET['list'])) {
	require_once $moduleDir.'get-export-list.php';
	exit;
}

if ($optExportTree == '有効') $docIds = evo()->getChildIds(0);

function createTreeHTML($docIds) {
	$html = '';

	foreach ($docIds as $docId) {
		$id       = 'field-tree-documents-'.sprintf('%04d', $docId);
		$title    = evo()->getDocument($docId, 'pagetitle')['pagetitle'];
		$parentCount = count(evo()->getParentIds($docId)) + 1;

		if ($docId == evo()->getConfig('site_start')) $parentCount = 0;

		$classes = [];
		if ($parentCount > 0) $classes[] = 'indent-'.$parentCount;
		$class = count($classes) > 0 ? ' class="'.implode(' ', $classes).'"' : '';

		$html .= '<li'.$class.'><input type="checkbox" name="tree-documents[]" value="'.$docId.'" id="'.$id.'"><label for="'.$id.'"> '.$title.'('.$docId.')</label></li>';
	}

	return '<div class="tree"><ul>'.$html.'</ul></div>';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $moduleName; ?></title>
	<style>
		body {
			margin: 20px;
		}

		h1 {
			margin-top: 0;
		}

		h2 {
			margin-top: 0;
		}

		section {
			margin-top: 50px;

			&:first-of-type {
				margin-top: 0;
			}
		}

		button {
			border: 1px solid #666;
			padding: 0.4em 1em;
			background-color: #f5f5f5;
			cursor: pointer;

			&:disabled {
				border: 1px solid #999;
				background-color: #eee;
				color: #999;
				cursor: default;
				opacity: 0.5;
			}

			&:not(:disabled):hover {
				border: 1px solid #1976d2;
				background-color: #edf5fd;
				color: #0a4886;
			}
		}

		.global-settings {
			border-collapse: collapse;
			border-spacing: 0;

			:where(th, td) {
				border: 1px solid #ccc;
				padding: 10px;
			}

			th {
				background-color: #eee;
			}

			td {
				background-color: #fff;
			}
		}

		.notes {
			margin: 0;
			padding: 0;
			font-size: 80%;

			li {
				margin: 0;
				padding: 0;
				list-style: none;
			}
		}

		#options {
			display: grid;
			grid-template: "heading heading" "field-options field-tree" / auto 1fr;
			align-items: start;
			gap: 0 20px;

			h2 {
				grid-area: heading;
			}

			.options {
				grid-area: field-options;
			}

			.tree {
				grid-area: field-tree;
			}
		}

		/* フィールド */
		.options {
			display: grid;
			grid-template-columns: auto 1fr;
			margin: 0;
			border: 1px solid #ccc;
			width: fit-content;
			max-width: 100%;

			:is(dt, dd) {
				padding: 10px;

				&:nth-of-type(n + 2) {
					border-top: 1px solid #ccc;
				}
			}

			dt {
				background-color: #eee;
				font-weight: bold;
			}

			dd {
				margin: 0;
				background-color: #fff;

				/* ラジオボタン */
				.radio-buttons {
					padding: 0;
					list-style: none;

					li {
						&:nth-child(n + 2) {
							margin-top: 5px;
						}
					}
				}

				input:not([type]) {
					appearance: none;
					border: 1px solid #333;
					padding: 5px;
				}

				/* 無効化 */
				input:disabled {
					border: 1px solid #999;
					padding: 5px;
					background-color: #f5f5f5;
					color: #999;

					+ label {
						color: #999;
					}
				}
			}
		}

		/* ツリー */
		.tree {
			overflow-y: scroll;
			box-sizing: border-box;
			padding: 0 10px;

			ul {
				margin: 0;
				padding: 0;
				list-style: none;

				li {
					--indent: 0;
					margin: 0 0 0 calc(var(--indent) * 1em);

					&.indent-1 {
						--indent: 1;
					}

					&.indent-2 {
						--indent: 2;
					}

					&.indent-3 {
						--indent: 3;
					}

					&.indent-4 {
						--indent: 4;
					}

					&.indent-5 {
						--indent: 5;
					}

					input:disabled {
						& + label {
							opacity: 0.3;
						}
					}
				}
			}
		}

		/* 補足テキスト */
		.note {
			margin: 0.5em 0 0;
			font-size: 0.8rem;
			color: #777;
		}

		/* ボタン */
		.buttons {
			display: flex;
			gap: 10px;
			margin: 20px 0 0;
			background-color: rgba(236, 240, 241, 0.7);

			button {
				padding-block: 0.5em;
			}
		}

		/* 処理中 */
		.processing {
			position: fixed;
			inset: 0;
			display: grid;
			place-content: center;
			place-items: center;
			background-color: #fff6;
			backdrop-filter: blur(3px);

			&.hide {
				display: none;
			}
		}

		/* 書き出し一覧 */
		.export-list {
			&:empty {
				&::before {
					content: "アーカイブは1つもありません。";
				}
			}

			ul {
				display: inline-grid;
				grid-template-columns: 1fr auto auto;
				gap: 10px 30px;
				margin: 0;
				padding: 0;

				li {
					display: grid;
					grid-template-columns: subgrid;
					grid-column: span 3;
					align-items: center;

					p {
						margin: 0;

						&.size {
							text-align: right;
						}
					}
				}
			}
		}
	</style>
	<script>
		(() => {
			window.addEventListener('DOMContentLoaded', () => {
				const modeFieldElems      = document.querySelectorAll('[name="mode"]');
				const docFieldElem        = document.querySelector('[name="documents"]');
				const treeDocFieldElems   = document.querySelectorAll('[name^="tree-documents"]');
				const withErrDocFieldElem = document.querySelector('[name="with-error-doc"]');
				const rootFieldElem       = document.querySelector('[name="root"]');
				const ignore0FieldElem    = document.querySelector('[name="ignore-zero"]');
				const withImageFieldElem  = document.querySelector('[name="with-image"]');
				const withFilesFieldElem  = document.querySelector('[name="with-other-files"]');
				const exportBtnElem       = document.querySelector('.export');
				const processingElem      = document.querySelector('.processing');

				let dlId = -1;

				const strings = {
					exportMessage: '書き出し中です。そのままでしばらくお待ちください。',
					downloadMessage: 'ダウンロード中です。そのままでしばらくお待ちください。'
				};

				/**
				 * 書き出した内容の一覧を更新
				 */
				const reloadExplortList = () => {
					const exportListElem = document.querySelector('.export-list');

					exportListElem.classList.add('processing');

					const url = new URL(location.href);
					url.searchParams.set('list', 1);

					fetch(url.toString()).then(res => res.json()).then(list => {
						exportListElem.innerHTML = '';

						if (list.length) {
							list.sort((a, b) =>  a < b ? 1 : (a > b ? -1 : 0));

							const listElem = document.createElement('ul');
							const datetime = new Date();

							list.forEach(data => {
								const itemElem   = document.createElement('li');
								const dateElem   = document.createElement('p');
								const sizeElem   = document.createElement('p');
								const dlBtnElem  = document.createElement('button');
								const delBtnElem = document.createElement('button');

								datetime.setTime(Number(data.id + '000'));

								dateElem.classList.add('datetime');
								dateElem.textContent = toDate(datetime);

								sizeElem.classList.add('size');
								sizeElem.textContent = byteFormat(data.size);

								dlBtnElem.setAttribute('type', 'button');
								dlBtnElem.value = data.id;
								dlBtnElem.textContent = 'ダウンロード';

								dlBtnElem.addEventListener('click', event => {
									execDownload(event.target.value);
								});

								delBtnElem.setAttribute('type', 'button');
								delBtnElem.value = data.id;
								delBtnElem.textContent = '削除';

								dlBtnElem.addEventListener('click', event => {
									if (confirm(toDate(event.target.value) + 'のデータを削除します。よろしいですか？')) {
										execDelete(event.target.value);
									}
								});

								itemElem.appendChild(dateElem);
								itemElem.appendChild(sizeElem);
								itemElem.appendChild(dlBtnElem);
								listElem.appendChild(itemElem);
							});

							exportListElem.insertAdjacentElement('afterbegin', listElem);
						}

						exportListElem.classList.remove('processing');
					}).catch(() => {
						exportListElem.classList.remove('processing');
					});
				};

				/**
				 * Dateオブジェクトから書式変換
				 * @param {Date} dateObj 変換元のDateオブジェクト
				 * @returns {string} 書式変換された文字列を返す
				 */
				const toDate = dateObj => {
					let dateYear    = dateObj.getFullYear();
					let dateMonth   = dateObj.getMonth() + 1;
					let dateDay     = dateObj.getDate();
					let timeHour    = dateObj.getHours();
					let timeMinutes = dateObj.getMinutes();
					let timeSeconds = dateObj.getSeconds();

					// if (dateMonth < 10)   dateMonth   = '0' + dateMonth;
					// if (dateDay < 10)     dateDay     = '0' + dateDay;
					if (timeHour < 10)    timeHour    = '0' + timeHour;
					if (timeMinutes < 10) timeMinutes = '0' + timeMinutes;
					if (timeSeconds < 10) timeSeconds = '0' + timeSeconds;

					return `${dateYear}年${dateMonth}月${dateDay}日 ${timeHour}時${timeMinutes}分${timeSeconds}秒`;
				};

				/**
				 * バイト書式変換
				 * @param {number} number 適用する数値
				 * @param {number} [point=0] 小数点の桁数
				 * @param {number} [com=1024] 1KBあたりのバイト数
				 * @return {string} 書式化された値を返す
				 */
				const byteFormat = (number, point = 0, com = 1024) => {
					if (typeof number === 'undefined') throw '適用する数値が指定されていません。';
					if (!String(number).match(/^[0-9][0-9\.]+?/)) throw '適用する数値に誤りがあります。';

					const bytes  = Number(number);
					const suffix = ['Byte', 'KB', 'MB', 'GB', 'TB', 'PB', 'ZB', 'YB'];
					const target = Math.floor(Math.log(bytes) / Math.log(com));

					return (bytes / Math.pow(com, Math.floor(target))).toFixed(point) + ' ' + suffix[target];
				};

				/**
				 * 秒を時分秒に変換
				 * @param {number} time 秒
				 * @returns {string} 変換された時間を返す
				 */
				const timeToFormat = time => {
					const hour   = ('0' + Math.floor(time % (60 * 60 * 24) / (60 * 60))).slice(-2); // 時
					const minute = ('0' + Math.floor(time % (60 * 60) / 60)).slice(-2); // 分
					const second = ('0' + Math.floor(time % 60)).slice(-2); // 秒

					return `${hour}:${minute}:${second}`;
				};

				/**
				 * ダウンロードを実行
				 * @param {number} target ダウンロードする対象のID
				 */
				const execDownload = target => {
					switchProcessing('start', 'download');

					const url = new URL(location.href);

					url.searchParams.set('dl', target);

					return fetch(url.toString()).then(res => res.blob()).then(blob => {
						if (blob.size === 0) {
							alert('データが存在しないか、書き出しに失敗している可能性があります。\n必要に応じてシステム管理者へお問い合わせください。');
							return false;
						}

						const pattern     = /^.*name="([^"]+)".*$/;
						const contentType = blob.type;
						const filename    = contentType.match(pattern) ? contentType.replace(pattern, '$1') : '';

						const anchorElem = document.createElement('a');
						anchorElem.href = URL.createObjectURL(blob);
						anchorElem.download = filename ? filename : target + '.zip';
						anchorElem.click();

						switchProcessing('end');

						return true;
					});
				};

				/**
				 * 削除を実行
				 * @param {number} target 削除する対象のID
				 */
				const execDelete = target => {

				};

				const switchProcessing = (mode, type) => {
					if (mode === 'start') {
						processingElem.classList.remove('hide');
						processingElem.querySelector('.message').textContent = type === 'export' ? strings.exportMessage : strings.downloadMessage;
					} else {
						processingElem.classList.add('hide');
						processingElem.querySelector('.message').textContent = '';
					}
				};

				modeFieldElems.forEach(elem => {
					elem.addEventListener('change', event => {
						if (event.target.value === 'all' && event.target.checked) {
							docFieldElem.disabled = true;
							withErrDocFieldElem.disabled = false;
							treeDocFieldElems.forEach(elem => elem.disabled = true);
						} else if (event.target.value === 'tree' && event.target.checked) {
							docFieldElem.disabled = true;
							withErrDocFieldElem.disabled = true;
							treeDocFieldElems.forEach(elem => elem.disabled = false);
						} else if (event.target.value === 'select' && event.target.checked) {
							docFieldElem.disabled = false;
							withErrDocFieldElem.disabled = true;
							treeDocFieldElems.forEach(elem => elem.disabled = true);
						} else {
							docFieldElem.disabled = true;
							withErrDocFieldElem.disabled = true;
							treeDocFieldElems.forEach(elem => elem.disabled = true);
						}
					});

					elem.dispatchEvent(new Event('change'));
				});

				// 書き出しボタンを押した時
				exportBtnElem.addEventListener('click', () => {
					let isError = false;
					let message = '';

					modeFieldElems.forEach(elem => {
						if (elem.value === 'select' && elem.checked) {
							if (!docFieldElem.value.match(/^[0-9,]+$/)) {
								isError = true;
								message = '書き出す対象となるリソースIDを指定してください。';
								return true;
							}
						} else if (elem.value === 'tree' && elem.checked) {
							let docIds = [];
							treeDocFieldElems.forEach(elem => {
								if (elem.checked) docIds.push(elem.value);
							});
							if (!docIds.length) {
								isError = true;
								message = '書き出す対象となるリソースIDを指定してください。';
								return true;
							}
						}
					});

					if (isError) {
						alert(message);
						return;
					}

					if (confirm('HTMLへ書き出しを開始します。よろしいですか？')) {
						const url = new URL(location.href);

						dlId = -1;
						exportBtnElem.disabled = true;
						switchProcessing('start', 'export');

						modeFieldElems.forEach(elem => {
							if (elem.checked) url.searchParams.set('mode', elem.value);

							// 特定のリソース
							if (elem.value === 'select' && elem.checked) {
								url.searchParams.set('documents', docFieldElem.value);
							}

							// ツリー
							if (elem.value === 'tree' && elem.checked) {
								let docIds = [];

								treeDocFieldElems.forEach(elem => {
									if (elem.checked) docIds.push(elem.value);
								});

								url.searchParams.set('documents', docIds.join(','));
							}
						});

						if (isError) {
							alert(message);
							return;
						}

						if (withErrDocFieldElem.checked) {
							url.searchParams.set('with-error-doc', 1);
						}

						if (rootFieldElem.checked) {
							url.searchParams.set('root', 1);
						}

						if (ignore0FieldElem.checked) {
							url.searchParams.set('ignore-zero', 1);
						}

						if (withImageFieldElem.checked) {
							url.searchParams.set('with-images', 1);
						}

						if (withFilesFieldElem.checked) {
							url.searchParams.set('with-files', 1);
						}

						fetch(url.toString()).then(res => res.json()).then(res => {
							exportBtnElem.disabled = false;
							switchProcessing('end');

							if (res.error) {
								alert(res.message);
							} else {
								dlId = res.id;

								reloadExplortList();

								// 処理時間
								const elapsedTime = timeToFormat(res.elapsedTime);

								if (confirm(`HTMLへの書き出しが完了しました。ダウンロードしますか？\n\n処理時間: ${elapsedTime}`)) {
									execDownload(dlId);
								}
							}
						});
					}
				});

				reloadExplortList();
			});

			/**
			 * 高さを合わせる
			 */
			window.addEventListener('DOMContentLoaded', () => {
				const optionsAreaElem = document.querySelector('.options');
				const treeAreaElem    = document.querySelector('.tree');

				if (treeAreaElem) treeAreaElem.style.height = optionsAreaElem.clientHeight + 'px';
			});
		})();
	</script>
</head>
<body>
	<h1><?php echo $moduleName; ?></h1>

	<section>
		<h2>グローバル設定</h2>
		<table class="global-settings">
			<tbody>
				<tr>
					<th>コンテナ属性をフォルダとして</th>
					<td><?php echo evo()->getConfig('make_folders') ? 'みなす' : 'みなさない'; ?><br>
						<ul class="notes">
							<li>※ グローバル設定の「フレンドリーURL」にある「ディレクトリ表現」の内容</li>
						</ul>
					</td>
				</tr>
				<tr>
					<th>ファイルの拡張子</th>
					<td><?php echo evo()->getConfig('friendly_url_suffix'); ?><br>
						<ul class="notes">
							<li>※ グローバル設定の「フレンドリーURL」にある「サフィックス」の内容</li>
						</ul>
					</td>
				</tr>
			</tbody>
		</table>
	</section>

	<section id="options">
		<h2>オプション</h2>
		<dl class="options">
			<dt>出力リソース</dt>
			<dd>
				<ul class="radio-buttons">
					<li><input type="radio" name="mode" value="all" id="field-mode-all" checked><label for="field-mode-all">すべてのリソース</label></li>
					<li><input type="radio" name="mode" value="select" id="field-mode-select"><label for="field-mode-select">リソースを指定</label>：<input name="documents" required>
						<p class="note">
							※ 「リソースを指定」 ... リソースIDを指定する。<br>
							　 複数指定したい場合はカンマ区切りで指定する。</p>
					</li>
					<?php if ($optExportTree == '有効') { ?>
					<li><input type="radio" name="mode" value="tree" id="field-mode-tree"><label for="field-mode-tree">ツリーから選択</label></li>
					<?php } ?>
				</ul>
			</dd>
			<dt>エラー用リソース</dt>
			<dd><input type="checkbox" name="with-error-doc" value="1" id="field-with-error-doc"><label for="field-with-error-doc">含める</label>
				<p class="note">※ 404と401のリソースを出力に含めるかどうか。</p>
			</dd>
			<dt>ルートディレクトリ</dt>
			<dd>
				<input type="checkbox" name="root" value="1" id="field-root" checked><label for="field-root" popovertarget="popover-root">有効</label>
				<p class="note">※ Evolution CMSのインストールディレクトリがサブディレクトリの場合、サブディレクトリを除いてルートとみなした状態で出力するかどうか。<br>
				　 例：/develop/　→　/</p>
			</dd>
			<dt>空のリソース</dt>
			<dd><input type="checkbox" name="ignore-zero" value="1" id="field-ignore-zero" checked><label for="field-ignore-zero">出力しない</label>
				<p class="note">※ 出力するリソースのHTMLが空の場合に、出力から除外するかどうか。</p></dd>
			<dt>画像ファイル</dt>
			<dd><input type="checkbox" name="with-image" value="1" id="field-with-image"><label for="field-with-image">含める</label>
				<p class="note">※ 出力リソースに関係なくすべての画像（assets/images配下）を含める。</p>
			</dd>
			<dt>その他ファイル</dt>
			<dd><input type="checkbox" name="with-other-files" value="1" id="field-with-other-files"><label for="field-with-other-files">含める</label>
				<p class="note">※ 出力リソースに関係なくすべての画像以外のファイル（assets/files配下）を含める。</p>
			</dd>
		</dl>
		<? if ($optExportTree == '有効') { echo createTreeHTML($docIds); } ?>
	</section>

	<div class="buttons">
		<button type="button" class="export">書き出し</button>
	</div>

	<section>
		<h2>書き出し一覧</h2>
		<div class="export-list"></div>
	</section>

	<div class="processing hide">
		<p class="message">書き出し中です。そのままでしばらくお待ちください。</p>
		<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="48" height="48" viewBox="0 0 128 128" xml:space="preserve">
			<g>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.37" d="M117.6,89.2L95.6,76.5c-0.6,1.5-1.3,3-2.1,4.5
					c-0.9,1.5-1.9,2.8-2.9,4.1l22.1,12.8c2.4,1.4,5.4,0.5,6.8-1.9C120.8,93.6,120,90.6,117.6,89.2z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.37;1;0.91;0.82;0.73;0.64;0.55;0.46;0.37;0.37;0.37;0.37"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.37" d="M97.9,112.6L85.1,90.6c-1.3,1-2.6,2-4.1,2.9
					c-1.5,0.9-3,1.5-4.6,2.1l12.8,22.1c1.4,2.4,4.4,3.2,6.8,1.8C98.4,118,99.2,115,97.9,112.6z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.37;0.37;1;0.91;0.82;0.73;0.64;0.55;0.46;0.37;0.37;0.37"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.37" d="M69,123.1V96.6c-1.6,0.2-3.3,0.4-5,0.4
					s-3.4-0.1-5-0.4v26.4c0,2.7,2.2,4.9,5,4.9S69,125.8,69,123.1z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.37;0.37;0.37;1;0.91;0.82;0.73;0.64;0.55;0.46;0.37;0.37"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.37" d="M38.8,117.6L52,94.8c-1.5-0.6-3-1.3-4.5-2.2
					s-2.9-1.8-4.1-2.8l-13.2,22.9c-1.4,2.4-0.5,5.4,1.9,6.8C34.4,120.8,37.4,120,38.8,117.6z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.37;0.37;0.37;0.37;1;0.91;0.82;0.73;0.64;0.55;0.46;0.37"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.37" d="M15.4,97.9l22.9-13.2c-1-1.3-2-2.7-2.8-4.1
					s-1.6-3-2.2-4.5L10.4,89.2C8,90.6,7.2,93.6,8.6,96C10,98.4,13,99.2,15.4,97.9z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.37;0.37;0.37;0.37;0.37;1;0.91;0.82;0.73;0.64;0.55;0.46"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.46" d="M4.9,69h25.5c-0.3-1.6-0.4-3.3-0.4-5
					c0-1.7,0.2-3.4,0.4-5H4.9C2.2,59,0,61.2,0,64S2.2,69,4.9,69z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.46;0.37;0.37;0.37;0.37;0.37;1;0.91;0.82;0.73;0.64;0.55"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.55" d="M10.3,38.8l22.1,12.8c0.6-1.5,1.3-3,2.1-4.5
					c0.9-1.5,1.9-2.8,2.9-4.1L15.3,30.1C13,28.8,10,29.6,8.6,32C7.2,34.4,8,37.4,10.3,38.8z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.55;0.46;0.37;0.37;0.37;0.37;0.37;1;0.91;0.82;0.73;0.64"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.64" d="M30.1,15.3l12.8,22.1c1.3-1,2.6-2,4.1-2.9
					c1.5-0.8,3-1.5,4.6-2.1L38.8,10.3C37.4,8,34.4,7.2,32,8.6C29.6,10,28.8,13,30.1,15.3z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.64;0.55;0.46;0.37;0.37;0.37;0.37;0.37;1;0.91;0.82;0.73"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.73" d="M59,5v26.4c1.6-0.2,3.3-0.4,5-0.4s3.4,0.1,5,0.4
					V5c0-2.8-2.2-5-5-5S59,2.2,59,5z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.73;0.64;0.55;0.46;0.37;0.37;0.37;0.37;0.37;1;0.91;0.82"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.82" d="M89.2,10.4L76,33.3c1.5,0.6,3,1.3,4.5,2.2
					s2.9,1.8,4.1,2.8l13.2-22.9C99.2,13,98.4,10,96,8.6C93.6,7.2,90.5,8,89.2,10.4z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.82;0.73;0.64;0.55;0.46;0.37;0.37;0.37;0.37;0.37;1;0.91"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" fill-opacity="0.91" d="M112.6,30.2L89.8,43.4c1,1.3,2,2.7,2.8,4.1
					s1.6,3,2.2,4.5l22.9-13.2c2.4-1.4,3.2-4.4,1.8-6.8C118,29.6,115,28.8,112.6,30.2z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="0.91;0.82;0.73;0.64;0.55;0.46;0.37;0.37;0.37;0.37;0.37;1"/>
				</path>
				<path fill-rule="evenodd" clip-rule="evenodd" d="M123.1,59H97.6c0.2,1.6,0.4,3.3,0.4,5c0,1.7-0.2,3.4-0.4,5h25.5
					c2.7,0,4.9-2.2,4.9-5S125.8,59,123.1,59z">
					<animate attributeName="opacity" dur="1080ms" repeatCount="indefinite" values="1;0.91;0.82;0.73;0.64;0.55;0.46;0.37;0.37;0.37;0.37;0.37"/>
				</path>
			</g>
		</svg>
	</div>
</body>
</html>