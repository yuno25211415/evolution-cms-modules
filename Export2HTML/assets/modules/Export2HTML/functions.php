<?php
if (!function_exists('copyDir')) {
	/**
	 * ディレクトリを再帰的に複製
	 * @param string $src 複製する対象のディレクトリ
	 * @param string $dest 複製先のディレクトリ
	 * @param array $excludes 除外するファイル（正規表現で指定）
	 * @param array $results 複製先のディレクトリ
	 * @return boolean 複製に成功したかどうか
	 */
	function copyDir($src, $dest, $excludes = [], &$results = []) {
		if (!is_dir($src)) return false;

		$dest = preg_replace('/\/$/', '', $dest);
		if (!empty($dest)) $dest .= '/';

		$srcBaseDir = basename($src);

		try {
			$resouces = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			$result = false;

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
					$result = true;
					if (isset($results)) $results[] = [
						'path'    => $outRelativePath,
						'success' => true
					];
				} else {
					if (isset($results)) $results[] = [
						'path'    => $outRelativePath,
						'success' => false
					];
				}
			}

			return $result;
		} catch (Exception $e) {
			throw $e;
			return false;
		}
	}
}
?>
