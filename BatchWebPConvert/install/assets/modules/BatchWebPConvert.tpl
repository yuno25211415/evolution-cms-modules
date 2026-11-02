//<?php
/**
 * WebP形式一括変換
 *
 * assets/images配下の画像ファイルをWebP形式へ一括変換する。
 *
 * @category   module
 * @version    0.1.0
 * @license    GNU General Public License (GPL), https://www.gnu.org/licenses/gpl-3.0.html
 * @author     Yu.No (https://github.com/yuno25211415)
 * @lastupdate 2026/08/07
 * @internal @modx_category Custom
 * @internal @icon fa fa-file-image-o
 * @internal @guid batchwebpconvert
 * @internal @shareparams 1
 * @internal @dependencies requires files located at assets/modules/BatchWebPConvert/
 * @internal @installset base, sample
 * @internal @disabled 1
 * @todo Evolution CMSの`WebPConvert::convert`の機能を使用している。
 */

require_once MODX_BASE_PATH.'assets/modules/BatchWebPConvert/core.php';
