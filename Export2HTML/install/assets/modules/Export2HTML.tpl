//<?php
/**
 * HTMLへ書き出し
 *
 * リソースをHTMLへ書き出すための機能を提供するモジュールです。
 *
 * @category   module
 * @version    0.1.0
 * @license    GNU General Public License (GPL), https://www.gnu.org/licenses/gpl-3.0.html
 * @author     Yu.No (https://github.com/yuno25211415)
 * @lastupdate 2026/03/31
 * @internal @modx_category Custom
 * @internal @guid export2html
 * @internal @shareparams 1
 * @internal @dependencies requires files located at assets/modules/Export2HTML/
 * @internal @installset base, sample
 * @internal @properties &optExportTree=ツリーでの出力機能;list;有効,無効;無効;;リソースの出力でツリーから出力を行えるようにするかどうかを設定します。;
 */

require_once evo()->config['rb_base_dir'].'modules/Export2HTML/core.php';
