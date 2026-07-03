<?php

declare(strict_types=1);

/**
 * Batch-optimize uploads: resize masters, generate AVIF/WebP, width variants.
 * Writes data/image-optimization-report.json with per-file savings.
 *
 * Run: php scripts/optimize-all-images.php
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once SPANGLE_ROOT . '/includes/ImageOptimizer.php';

$dir = SPANGLE_ROOT . '/uploads';
$reportPath = SPANGLE_ROOT . '/data/image-optimization-report.json';
$entries = [];
$totals = ['masters' => 0, 'before' => 0, 'after_delivery' => 0, 'skipped' => 0, 'errors' => 0];

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $path = $file->getPathname();
    if (preg_match('/-\d+w\.(jpe?g|png|webp|avif)$/i', $path) || preg_match('/\.(webp|avif)$/i', $path)) {
        continue;
    }
    if (!ImageOptimizer::isSupported($path)) {
        $totals['skipped']++;

        continue;
    }

    $before = (int) @filesize($path);
    $rel = ltrim(str_replace('\\', '/', substr($path, strlen(SPANGLE_ROOT) + 1)), '/');
    try {
        ImageOptimizer::resizeToMaxWidth($path, ImageOptimizer::MAX_MASTER_WIDTH);
        ImageOptimizer::generateModernSiblings($path);
        if (ImageOptimizer::variantsEnabled()) {
            ImageOptimizer::generateVariants($path);
        }
        $afterMaster = (int) @filesize($path);
        $delivery = $afterMaster;
        foreach (['webp', 'avif'] as $ext) {
            $sibling = preg_replace('/\.(jpe?g|png)$/i', '.' . $ext, $path);
            if ($sibling && is_file($sibling)) {
                $delivery = min($delivery, (int) @filesize($sibling));
            }
        }
        foreach (ImageOptimizer::VARIANT_WIDTHS as $width) {
            foreach (['avif', 'webp', 'jpg'] as $ext) {
                $variantRel = $ext === 'jpg'
                    ? ImageOptimizer::variantRelativePath($rel, $width)
                    : ImageOptimizer::variantRelativePath($rel, $width, $ext);
                $variantAbs = SPANGLE_ROOT . '/' . $variantRel;
                if (is_file($variantAbs)) {
                    $delivery = min($delivery, (int) @filesize($variantAbs));
                }
            }
        }
        $saved = max(0, $before - $delivery);
        $pct = $before > 0 ? round(($saved / $before) * 100, 1) : 0.0;
        $entries[] = [
            'file' => $rel,
            'before_bytes' => $before,
            'after_master_bytes' => $afterMaster,
            'best_delivery_bytes' => $delivery,
            'saved_bytes' => $saved,
            'saved_percent' => $pct,
        ];
        $totals['masters']++;
        $totals['before'] += $before;
        $totals['after_delivery'] += $delivery;
    } catch (Throwable $e) {
        $totals['errors']++;
    }
}

usort($entries, static fn (array $a, array $b): int => $b['saved_bytes'] <=> $a['saved_bytes']);

$report = [
    'generated_at' => gmdate('c'),
    'totals' => $totals,
    'estimated_page_savings_bytes' => max(0, $totals['before'] - $totals['after_delivery']),
    'files' => $entries,
];

file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

echo 'Optimized masters: ' . $totals['masters'] . PHP_EOL;
echo 'Skipped: ' . $totals['skipped'] . PHP_EOL;
echo 'Errors: ' . $totals['errors'] . PHP_EOL;
echo 'Original masters total: ' . number_format($totals['before']) . ' bytes' . PHP_EOL;
echo 'Best modern delivery total: ' . number_format($totals['after_delivery']) . ' bytes' . PHP_EOL;
echo 'Report: ' . $reportPath . PHP_EOL;

if (isset($pdo) && $pdo instanceof PDO) {
    content_sync_site_json($pdo);
    echo "Site JSON refreshed.\n";
}
