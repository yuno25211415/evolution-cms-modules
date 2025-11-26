<?php
$moduleDir = str_replace('\\', '/', dirname(__FILE__)).'/';

// HTMLへ出力
if (isset($_GET['mode'])) require_once $moduleDir.'export.php';

// ダウンロード
if (isset($_GET['dl'])) require_once $moduleDir.'download.php';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>HTMLへ書き出し</title>
	<style>
		/* フィールド */
		.fields {
			margin: 20px 0 0;
			padding: 0;
			list-style: none;

			li {
				&:nth-child(n + 2) {
					margin-top: 0.5em;
				}

				input:not([type]) {
					appearance: none;
					border: 1px solid #333;
					padding: 5px;
				}

				input:disabled {
					border: 1px solid #999;
					padding: 5px;
					background-color: #f5f5f5;
					color: #999;
				}
			}
		}

		/* ボタン */
		.buttons {
			display: flex;
			gap: 10px;
			margin-top: 20px;

			button {
				border: 1px solid #666;
				padding: 0.5em 1em;
				background-color: #f5f5f5;
				cursor: pointer;

				&:disabled {
					border: 1px solid #999;
					background-color: #eee;
					color: #999;
					cursor: default;
					opacity: 0.5;
				}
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
	</style>
	<script>
		(() => {
			window.addEventListener('DOMContentLoaded', () => {
				const modeFieldElems   = document.querySelectorAll('[name="mode"]');
				const docFieldElem     = document.querySelector('[name="documents"]');
				const rootFieldElem    = document.querySelector('[name="root"]');
				const ignore0FieldElem = document.querySelector('[name="ignore-zero"]');
				const exportBtnElem    = document.querySelector('.export');
				const dlBtnElem        = document.querySelector('.download');
				const processingElem   = document.querySelector('.processing');

				let dlId = -1;

				modeFieldElems.forEach(elem => {
					elem.addEventListener('change', event => {
						if (event.target.value === 'all' && event.target.checked) {
							docFieldElem.disabled = true;
						} else if (event.target.value === 'select' && !event.target.checked) {
							docFieldElem.disabled = true;
						} else {
							docFieldElem.disabled = false;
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
						}
					});

					if (isError) {
						alert(message);
						return;
					}

					if (confirm('HTMLへ書き出しを開始します。よろしいですか？')) {
						const url = new URL(location.href);

						dlId = -1;
						dlBtnElem.disabled = true;
						exportBtnElem.disabled = true;
						processingElem.classList.remove('hide');

						modeFieldElems.forEach(elem => {
							if (elem.checked) url.searchParams.set('mode', elem.value);

							if (elem.value === 'select' && elem.checked) {
								url.searchParams.set('documents', docFieldElem.value);
							}
						});

						if (isError) {
							alert(message);
							return;
						}

						if (rootFieldElem.checked) {
							url.searchParams.set('root', 1);
						}

						if (ignore0FieldElem.checked) {
							url.searchParams.set('ignore-zero', 1);
						}

						fetch(url.toString()).then(res => res.json()).then(res => {
							exportBtnElem.disabled = false;
							processingElem.classList.add('hide');

							if (res.error) {
								alert(res.message);
							} else {
								dlId = res.id;
								dlBtnElem.disabled = false;

								if (confirm('HTMLへの書き出しが完了しました。ダウンロードしますか？')) {
									dlBtnElem.dispatchEvent(new Event('click'));
								}
							}
						});
					}
				});

				// ダウンロードボタンを押した時
				dlBtnElem.addEventListener('click', () => {
					dlBtnElem.disabled = true;

					const url = new URL(location.href);

					url.searchParams.set('dl', dlId);

					fetch(url.toString()).then(res => res.blob()).then(blob => {
						const pattern     = /^.*name="([^"]+)".*$/;
						const contentType = blob.type;
						const filename    = contentType.match(pattern) ? contentType.replace(pattern, '$1') : '';

						dlBtnElem.disabled = false;

						const anchorElem = document.createElement('a');
						anchorElem.href = URL.createObjectURL(blob);
						anchorElem.download = filename ? filename : dlId + '.zip';
						anchorElem.click();
					});
				});

				dlBtnElem.disabled = true;
			});
		})();
	</script>
</head>
<body>
	<h1>HTMLへ書き出し</h1>

	<ul class="fields">
		<li><input type="radio" name="mode" value="all" id="field-mode-all" checked><label for="field-mode-all">すべてのリソース</label> / <input type="radio" name="mode" value="select" id="field-mode-select"><label for="field-mode-select" popovertarget="popover-resource">リソースを指定</label>：<input name="documents" required>
			<div id="popover-resource" popover="hint">
				リソースIDを指定する。<br>
				複数指定したい場合はカンマ区切りで指定する。
			</div>
		</li>
		<li><input type="checkbox" name="root" value="1" id="field-root" checked><label for="field-root" popovertarget="popover-root">ホームディレクトリとみなす</label>
			<div id="popover-root" popover="hint">
				Evolution CMSのインストールディレクトリがルート以外のサブディレクトリの場合、サブディレクトリを除いてルートとみなした状態で出力するかどうか。
			</div>
		</li>
		<li><input type="checkbox" name="ignore-zero" value="1" id="field-ignore-zero" checked><label for="field-ignore-zero">空のリソースは出力しない</label></li>
		<li><input type="checkbox" name="with-image" value="1" id="field-with-image"><label for="field-with-image">画像ファイルを含める</label>（未実装）</li>
		<li><input type="checkbox" name="with-other-files" value="1" id="field-with-other-files"><label for="field-with-other-files">その他ファイルを含める</label>（未実装）</li>
	</ul>

	<div class="buttons">
		<button type="button" class="export">書き出し</button>
		<button type="button" class="download">ダウンロード</button>
	</div>

	<div class="processing hide">
		<p>書き出し中です。そのままでしばらくお待ちください。</p>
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