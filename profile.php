<?php

/*
 * Profile script — runs EXPLAIN on the slow queries and shows the query plans.
 * Run: php profile.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

function explain(string $label, string $sql, array $bindings = []): void
{
    echo "\n" . str_repeat('─', 72) . "\n";
    echo "EXPLAIN: {$label}\n";
    echo "SQL: " . $sql . "\n\n";

    $rows = DB::select('EXPLAIN ' . $sql, $bindings);
    $headers = array_keys((array) $rows[0]);
    $widths  = array_fill_keys($headers, 0);

    foreach ($headers as $h) {
        $widths[$h] = max(strlen($h), 4);
    }
    foreach ($rows as $row) {
        foreach ((array) $row as $k => $v) {
            $widths[$k] = max($widths[$k], strlen((string) $v));
        }
    }

    // Print header
    $line = '';
    foreach ($headers as $h) {
        $line .= str_pad($h, $widths[$h] + 2);
    }
    echo $line . "\n";
    echo str_repeat('-', strlen($line)) . "\n";

    foreach ($rows as $row) {
        $line = '';
        foreach ((array) $row as $k => $v) {
            $line .= str_pad((string) $v, $widths[$k] + 2);
        }
        echo $line . "\n";
    }
}

function timedQuery(string $label, string $sql, array $bindings = [], int $runs = 3): void
{
    echo "\n" . str_repeat('─', 72) . "\n";
    echo "TIME: {$label} ({$runs} runs)\n";

    $times = [];
    for ($i = 0; $i < $runs; $i++) {
        $start   = microtime(true);
        DB::select($sql, $bindings);
        $times[] = round((microtime(true) - $start) * 1000, 2);
    }
    $avg = round(array_sum($times) / count($times), 2);
    echo "avg: {$avg}ms  min: " . min($times) . "ms  max: " . max($times) . "ms\n";
}

// ── 1. Paginate COUNT — full table scan? ─────────────────────────────────────
explain(
    'Paginate COUNT(*) — full table',
    'SELECT COUNT(*) FROM `translations` WHERE `deleted_at` IS NULL'
);
timedQuery(
    'Paginate COUNT(*)',
    'SELECT COUNT(*) FROM `translations` WHERE `deleted_at` IS NULL'
);

// ── 2. Tag filter (whereHas subquery) ────────────────────────────────────────
explain(
    'Tag filter with whereHas (mobile)',
    "SELECT `id`,`locale_code`,`key`,`value`,`created_at`,`updated_at`
     FROM `translations`
     WHERE `deleted_at` IS NULL
       AND EXISTS (
           SELECT * FROM `translation_tag`
           INNER JOIN `tags` ON `tags`.`id` = `translation_tag`.`tag_id`
           WHERE `translation_tag`.`translation_id` = `translations`.`id`
             AND `tags`.`name` = 'mobile'
       )
     LIMIT 25"
);
timedQuery(
    'Tag filter LIMIT 25',
    "SELECT `id`,`locale_code`,`key`,`value`,`created_at`,`updated_at`
     FROM `translations`
     WHERE `deleted_at` IS NULL
       AND EXISTS (
           SELECT * FROM `translation_tag`
           INNER JOIN `tags` ON `tags`.`id` = `translation_tag`.`tag_id`
           WHERE `translation_tag`.`translation_id` = `translations`.`id`
             AND `tags`.`name` = 'mobile'
       )
     LIMIT 25",
    [],
    5
);

// ── 3. Export — single locale cursor query ────────────────────────────────────
explain(
    'Export locale=en cursor query',
    "SELECT `locale_code`,`key`,`value` FROM `translations`
     WHERE `deleted_at` IS NULL AND `locale_code` = 'en'"
);
timedQuery(
    'Export locale=en (full result set fetch)',
    "SELECT `locale_code`,`key`,`value` FROM `translations`
     WHERE `deleted_at` IS NULL AND `locale_code` = 'en'"
);

// ── 4. Export — all locales ───────────────────────────────────────────────────
explain(
    'Export all locales cursor query',
    'SELECT `locale_code`,`key`,`value` FROM `translations` WHERE `deleted_at` IS NULL'
);
timedQuery(
    'Export all locales (full result set fetch)',
    'SELECT `locale_code`,`key`,`value` FROM `translations` WHERE `deleted_at` IS NULL'
);

// ── 5. Show current indexes on translations ───────────────────────────────────
echo "\n" . str_repeat('─', 72) . "\n";
echo "SHOW INDEXES FROM translations\n\n";
$idxRows = DB::select('SHOW INDEXES FROM `translations`');
foreach ($idxRows as $r) {
    $r = (array) $r;
    printf(
        "  Key: %-30s  Col: %-15s  Unique: %s  Cardinality: %s\n",
        $r['Key_name'],
        $r['Column_name'],
        $r['Non_unique'] ? 'no' : 'yes',
        $r['Cardinality'] ?? '?'
    );
}

echo "\n";
