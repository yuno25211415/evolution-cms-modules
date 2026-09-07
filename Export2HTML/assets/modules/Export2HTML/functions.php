<?php
if (!function_exists('copyDir')) {
	/**
	 * ディレクトリを再帰的に複製
	 * @param string $src 複製する対象のディレクトリ
	 * @param string $dest 複製先のディレクトリ
	 * @param array $excludes 除外するファイル（正規表現で指定）
	 * @param array $results 複製先のディレクトリ
	 * @return array 複製したファイルの情報
	 */
	function copyDir($src, $dest, $excludes = []) {
		if (!is_dir($src)) return [];

		$results = [];

		$dest = preg_replace('/\/$/', '', $dest);
		if (!empty($dest)) $dest .= '/';

		$srcBaseDir = basename($src);

		try {
			$resouces = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			foreach ($resouces as $resouce) {
				if ($resouce->isDir()) continue;

				$srcPath = $resouce->getPathname();

				// 除外
				$isExclude = false;
				foreach ($excludes as $exclude) {
					if (!preg_match($exclude, $srcPath)) continue;
					$isExclude = true;
					break;
				}
				if ($isExclude) continue;

				$outRelativePath = preg_replace('/^'.preg_replace(['/\//', '/\./'], ['\\\/', '\\.'], $src).'/', $srcBaseDir, $srcPath);
				$outPath = $dest.$outRelativePath;

				$dirPath = dirname($outPath);

				if (!file_exists($dirPath)) mkdir($dirPath, 0777, true);

				if (copy($srcPath, $outPath)) {
					$results[] = [
						'path'    => $outRelativePath,
						'success' => true
					];
				} else {
					$results[] = [
						'path'    => $outRelativePath,
						'success' => false
					];
				}

				unset($dirPath);
			}

			return $results;
		} catch (Exception $e) {
			throw $e;
			return [];
		}
	}
}
?>
