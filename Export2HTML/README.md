# Export2HTML

MODXにあったリソースを静的HTMLに書き出すことのできるエクスポート機能を、Evolution CMSでも似たような機能を提供するためのモジュール。
現状は最低限と思える部分のみで、未完成なものもあるので、気が向いたらとりかかろうと思う。

## 基本機能

- 公開リソースをHTMLへ書き出し
- 書き出したHTMLをまとめて圧縮ファイル（ZIP）でダウンロード

## 必要なPHPモジュール

- ZipArchive
- curl

## 動作確認済み

| 項目 | バージョン |
|--|--|
| PHP | 8.2 |
| Evolution CMS | Community Edition 3.1.27 |
