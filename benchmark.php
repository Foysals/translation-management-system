<?php

/*
 * Benchmark script for the Translation Management Service.
 *
 * Usage (from project root, with php artisan serve running):
 *   php benchmark.php
 *
 * Requires: php artisan serve running on http://localhost:8000
 *           A seeded database (php artisan translations:seed --count=100000)
 */

$baseUrl  = 'http://localhost:8000/api';
$email    = 'bench@example.com';
$password = 'benchmark123';

// ── Helpers ──────────────────────────────────────────────────────────────────

function request(string $method, string $url, array $data = [], string $token = ''): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));

    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token !== '') {
        $headers[] = "Authorization: Bearer {$token}";
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if ($data !== []) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $start    = microtime(true);
    $body     = curl_exec($ch);
    $elapsed  = (microtime(true) - $start) * 1000; // ms
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'status'  => $httpCode,
        'ms'      => round($elapsed, 2),
        'body'    => json_decode($body, true),
    ];
}

function bench(string $label, string $method, string $url, array $data, string $token, int $runs = 3, ?int $target = null): void
{
    $times = [];
    $last  = null;

    for ($i = 0; $i < $runs; $i++) {
        $last    = request($method, $url, $data, $token);
        $times[] = $last['ms'];
    }

    $avg = round(array_sum($times) / count($times), 2);
    $min = min($times);
    $max = max($times);
    $pass = $target === null || $avg <= $target;
    $flag = $pass ? '✅' : '❌';
    $targetStr = $target !== null ? " (target: <{$target}ms)" : '';

    echo PHP_EOL;
    echo "─────────────────────────────────────────────────────────────\n";
    echo "{$flag} {$label}\n";
    echo "   URL    : {$method} {$url}\n";
    echo "   HTTP   : {$last['status']}\n";
    echo "   Runs   : {$runs}x  |  avg: {$avg}ms  min: {$min}ms  max: {$max}ms{$targetStr}\n";
}

// ── Setup: register or login ──────────────────────────────────────────────────

echo "=============================================================\n";
echo "  Translation Management Service — Benchmark\n";
echo "=============================================================\n";

// Try register first; fall back to login if email already exists.
$reg = request('POST', "{$baseUrl}/auth/register", [
    'name'                  => 'Benchmarker',
    'email'                 => $email,
    'password'              => $password,
    'password_confirmation' => $password,
]);

if ($reg['status'] === 201) {
    $token = $reg['body']['token'];
    echo "\n  Auth: registered new user.\n";
} else {
    $login = request('POST', "{$baseUrl}/auth/login", [
        'email'    => $email,
        'password' => $password,
    ]);
    $token = $login['body']['token'] ?? '';
    echo "\n  Auth: logged in as existing user.\n";
}

echo "  Token: " . substr($token, 0, 20) . "...\n";

// ── Benchmark 1: GET /translations (no filter) ───────────────────────────────

bench(
    'GET /api/translations (no filter, default 25/page)',
    'GET',
    "{$baseUrl}/translations",
    [],
    $token,
    5,
    200
);

// ── Benchmark 2: GET /translations?tag=mobile ────────────────────────────────

bench(
    'GET /api/translations?tag=mobile (tag filter, 25/page)',
    'GET',
    "{$baseUrl}/translations?tag=mobile",
    [],
    $token,
    5,
    200
);

// ── Benchmark 3: GET /translations?tag=web&key=key.1 ─────────────────────────

bench(
    'GET /api/translations?tag=web&key=key.1 (combined filter)',
    'GET',
    "{$baseUrl}/translations?tag=web&key=key.1",
    [],
    $token,
    5,
    200
);

// ── Benchmark 4: GET /api/export (all locales, full dataset) ─────────────────

bench(
    'GET /api/export (all locales, 100k+ rows)',
    'GET',
    "{$baseUrl}/export",
    [],
    $token,
    3,
    500
);

// ── Benchmark 5: GET /api/export?locale=en (single locale) ───────────────────

bench(
    'GET /api/export?locale=en (single locale, ~20k rows)',
    'GET',
    "{$baseUrl}/export?locale=en",
    [],
    $token,
    3,
    500
);

echo PHP_EOL;
echo "=============================================================\n";
echo "  Done.\n";
echo "=============================================================\n";
