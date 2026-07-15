<?php

/*
 * Isolate PHP-side json_encode overhead for the export response.
 * Run: php profile2.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

function time_ms(): float { return microtime(true) * 1000; }

// ── 1. Fetch + encode single locale ──────────────────────────────────────────
echo "── Export locale=en ─────────────────────────────────────────\n";

$t0   = time_ms();
$pdo  = DB::getPdo();
$stmt = $pdo->prepare(
    'SELECT `key`, `value` FROM `translations` WHERE `deleted_at` IS NULL AND `locale_code` = ?'
);
$stmt->execute(['en']);
$t1 = time_ms();
printf("  SQL execute:   %.2fms\n", $t1 - $t0);

$translations = [];
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $translations[$row[0]] = $row[1];
}
$stmt->closeCursor();
$t2 = time_ms();
printf("  PHP fetch loop: %.2fms  (%d rows)\n", $t2 - $t1, count($translations));

$json = json_encode(['locale' => 'en', 'translations' => $translations],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$t3 = time_ms();
printf("  json_encode:   %.2fms  (%d bytes)\n", $t3 - $t2, strlen($json));
printf("  TOTAL PHP:     %.2fms\n\n", $t3 - $t0);

// ── 2. Fetch + encode all locales ─────────────────────────────────────────────
echo "── Export all locales ───────────────────────────────────────\n";

$t0 = time_ms();
$pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
$stmt = $pdo->prepare(
    'SELECT `locale_code`, `key`, `value` FROM `translations` WHERE `deleted_at` IS NULL ORDER BY `locale_code`, `key`'
);
$stmt->execute();
$t1 = time_ms();
printf("  SQL execute:   %.2fms\n", $t1 - $t0);

$grouped = [];
$n = 0;
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $grouped[$row[0]][$row[1]] = $row[2];
    $n++;
}
$stmt->closeCursor();
$pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
$t2 = time_ms();
printf("  PHP fetch loop: %.2fms  (%d rows)\n", $t2 - $t1, $n);

$json = json_encode($grouped, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$t3 = time_ms();
printf("  json_encode:   %.2fms  (%d bytes / %.1f MB)\n", $t3 - $t2, strlen($json), strlen($json)/1024/1024);
printf("  TOTAL PHP:     %.2fms\n\n", $t3 - $t0);

// Memory
printf("Peak memory: %.1f MB\n", memory_get_peak_usage(true) / 1024 / 1024);
