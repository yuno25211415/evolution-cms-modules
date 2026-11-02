<?php
if (isset($_GET['mode'])) {
	$moduleDir = str_replace('\\', '/', dirname(__FILE__)).'/';

	if ($_GET['mode'] == 'convert') {
		require_once $moduleDir.'convert.php';
	}

	exit;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>WebP一括変換</title>
	<style>
		/* フィールド */
		.options {
			display: grid;
			grid-template-columns: auto 1fr;
			box-sizing: border-box;
			margin: 0;
			border: 1px solid #ccc;
			width: fit-content;
			max-width: 100%;

			:is(dt, dd) {
				padding: 16px;

				&:nth-of-type(n + 2) {
					border-top: 1px solid #ccc;
				}
			}

			dt {
				background-color: #f5f5f5;
			}

			dd {
				margin-left: 0;
				border-left: 1px solid #ccc;
				background-color: #fff;

				input[type="number"] {
					border: 1px solid #999;
					border-radius: 6px;
					padding: 0.5em 1em;
					background-color: #fff;
					appearance: none;
					font-size: 1rem;
				}

				select {
					border: 1px solid #999;
					border-radius: 6px;
					padding: 0.5em calc(1em + 12px + 5px) 0.5em 1em;
					background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 26 12.3'%3E%3Cpolyline points='25 1 13 11 1 1' stroke-width='2' stroke-linecap='round' fill='none' stroke='currentColor' /%3E%3C/svg%3E") right 10px top 50% / 12px auto no-repeat;
					appearance: none;
					font-size: 1rem;
					cursor: pointer;
				}

				p.note {
					margin: 0.5em 0 0;
					font-size: 0.8rem;
					color: #555;
				}
			}
		}

		/* ボタン */
		button {
			display: block;
			border: 1px solid #999;
			border-radius: 6px;
			padding: 0.5em 1em;
			width: fit-content;
			background-color: #e9e9ed;
			appearance: none;
			font-size: 1rem;
			cursor: pointer;

			&:not(:disabled):hover {
				background-color: #d0d0d7;
			}

			&:disabled {
				cursor: default;
			}
		}
	</style>
	<script>
		(() => {
			window.addEventListener('DOMContentLoaded', () => {
				const qualityFieldElem   = document.querySelector('[name="quality"]');
				const encodingFieldElem  = document.querySelector('[name="encoding"]');
				const overwriteFieldElem = document.querySelector('[name="overwrite"]');
				const startBtnElem       = document.querySelector('#start');

				/**
				 * ボタンの状態を切り替える
				 * @param {"enable"|"disable"} mode 状態
				 */
				const switchBtnState = mode => {
					startBtnElem.disabled = mode === 'enable' ? false : true;
				};

				/**
				 * エラーチェック
				 * @returns {boolean} エラーならtrue、問題なければfalseを返す
				 */
				const validate = function() {
					if (qualityFieldElem.value && !qualityFieldElem.value.match(/^[0-9]{1,3}$/)) return true;
					if (!['auto', 'lossless', 'lossy'].includes(encodingFieldElem.value)) return true;
					if (overwriteFieldElem.checked && overwriteFieldElem.value !== '1') return true;
					return false;
				};

				switchBtnState(validate() ? 'disable' : 'enable');

				encodingFieldElem.addEventListener('change', () => {
					switchBtnState(validate() ? 'disable' : 'enable');
				});

				encodingFieldElem.addEventListener('change', () => {
					switchBtnState(validate() ? 'disable' : 'enable');
				});

				overwriteFieldElem.addEventListener('change', () => {
					switchBtnState(validate() ? 'disable' : 'enable');
				});

				startBtnElem.addEventListener('click', async () => {
					if (confirm('変換を開始します。よろしいですか？')) {
						switchBtnState('disable');

						const url = new URL(location.href);

						url.searchParams.set('mode', 'convert');
						url.searchParams.set('quality', qualityFieldElem.value);
						url.searchParams.set('encoding', encodingFieldElem.value);
						url.searchParams.set('overwrite', overwriteFieldElem.checked ? 1 : 0);

						const response = await fetch(url.toString()).then(res => res.json()).catch(() => {
							return {
								error : true
							};
						});

						switchBtnState('enable');

						if (response.error) {
							alert('変換処理にエラーが発生しました。\n管理者にお問い合わせください。');
						} else {
							alert('変換が完了しました。');
						}
					}
				});
			});
		})();
	</script>
</head>
<body>
	<h1>WebP一括変換</h1>

	<p>assets/images内の画像ファイルをWebPに一括変換します。</p>

	<dl class="options">
		<dt><label for="field-quality">品質</label></dt>
		<dd><input type="number" name="quality" min="0" max="100" value="0" id="field-quality">
			<p class="note">※ 0で初期値（JPEG:75　PNG:85）</p></dd>
		<dt><label for="field-encoding">エンコーディング</label></dt>
		<dd>
			<select name="encoding" id="field-encoding">
				<option value="auto" selected>auto</option>
				<option value="lossless">lossless</option>
				<option value="lossy">lossy</option>
			</select>
		</dd>
		<dt>既にWebPが存在</dt>
		<dd><input type="checkbox" name="overwrite" value="1" id="field-overwrite"><label for="field-overwrite">上書きする</label>
			<p class="note">※ チェックを入れると対象画像ファイルが既にWebPとして存在する場合に上書きします。</p></dd>
	</dl>

	<p><button type="button" id="start">変換を開始</button></p>
</body>
</html>
