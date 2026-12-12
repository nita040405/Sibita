<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

$basePath = dirname(__DIR__, 2);
$dosenId = (int) ($argv[1] ?? 0);
$token = (string) ($argv[2] ?? '');
$barrierDirectory = (string) ($argv[3] ?? '');
$workerId = (string) ($argv[4] ?? '');

try {
    require $basePath.'/vendor/autoload.php';
    $app = require $basePath.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    $app['db']->connection()->select('select 1');

    if ($barrierDirectory !== '' && $workerId !== '') {
        touch($barrierDirectory.'/ready-'.$workerId);
        $deadline = microtime(true) + 30;
        while (! is_file($barrierDirectory.'/release') && microtime(true) < $deadline) {
            usleep(10000);
        }
        if (! is_file($barrierDirectory.'/release')) {
            throw new RuntimeException('Concurrent reservation barrier timed out.');
        }
    }

    $request = Request::create(
        '/api/mahasiswa/pengajuan',
        'POST',
        [],
        [],
        [],
        [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_HOST' => 'localhost',
        ],
        json_encode([
            'judul' => 'Pengajuan paralel '.$workerId,
            'deskripsi' => 'Pengajuan paralel untuk menguji reservasi slot terakhir.',
            'dosen_pilihan_id' => $dosenId,
        ], JSON_THROW_ON_ERROR),
    );
    $response = $kernel->handle($request);
    echo json_encode([
        'status' => $response->getStatusCode(),
        'body' => $response->getContent(),
    ], JSON_THROW_ON_ERROR);
    $kernel->terminate($request, $response);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(1);
}
