<?php

/*
 * profile3.php — measures full controller dispatch time without HTTP transport.
 * Simulates real production PHP-FPM/OPcache behaviour.
 *
 * Run: php profile3.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Create a real user + token for the request
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;

$user  = User::first() ?? User::factory()->create();
$token = $user->createToken('bench')->plainTextToken;

function dispatch(Illuminate\Contracts\Http\Kernel $kernel, string $method, string $uri, string $token, int $runs = 5, int $target = 200): void
{
    $times = [];

    for ($i = 0; $i < $runs; $i++) {
        $request = Request::create($uri, $method, [], [], [], [
            'HTTP_AUTHORIZATION' => "Bearer {$token}",
            'HTTP_ACCEPT'        => 'application/json',
        ]);

        $start = microtime(true);
        $response = $kernel->handle($request);
        $ms = round((microtime(true) - $start) * 1000, 2);
        $kernel->terminate($request, $response);

        $times[] = $ms;
    }

    $avg  = round(array_sum($times) / count($times), 2);
    $min  = min($times);
    $max  = max($times);
    $pass = $avg <= $target;
    $flag = $pass ? '✅' : '❌';

    echo "\n─────────────────────────────────────────────────────────────\n";
    echo "{$flag} {$method} {$uri}\n";
    echo "   Runs: {$runs}x | avg: {$avg}ms  min: {$min}ms  max: {$max}ms  (target: <{$target}ms)\n";
}

echo "=============================================================\n";
echo "  Full dispatch benchmark (no HTTP transport overhead)\n";
echo "=============================================================\n";

dispatch($kernel, 'GET', '/api/translations',                        $token, 5, 200);
dispatch($kernel, 'GET', '/api/translations?tag=mobile',             $token, 5, 200);
dispatch($kernel, 'GET', '/api/translations?tag=web&key=key.1',      $token, 5, 200);
dispatch($kernel, 'GET', '/api/export',                              $token, 3, 500);
dispatch($kernel, 'GET', '/api/export?locale=en',                    $token, 3, 500);

echo "\n=============================================================\n";
echo "  Done.\n";
echo "=============================================================\n";
