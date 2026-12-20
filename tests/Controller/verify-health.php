<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;

(new Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');
$kernel = new App\Kernel('test', true);
try {
    $request = Request::create('/api/health', 'GET');
    $response = $kernel->handle($request);
    $data = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    if ($response->getStatusCode() !== 200 || ($data['success'] ?? null) !== true) {
        throw new RuntimeException('GET /api/health ne retourne pas le résultat attendu.');
    }
    $kernel->terminate($request, $response);
    $request = Request::create('/api/health', 'POST');
    $response = $kernel->handle($request);
    if ($response->getStatusCode() !== 405) {
        throw new RuntimeException('POST /api/health devrait être refusé.');
    }
    $kernel->terminate($request, $response);
    echo "OK HTTP : GET /api/health retourne 200 JSON ; POST retourne 405.\n";
} finally {
    $kernel->shutdown();
}
