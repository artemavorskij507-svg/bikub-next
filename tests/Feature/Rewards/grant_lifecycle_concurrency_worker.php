<?php

declare(strict_types=1);
require __DIR__ . '/../../../vendor/autoload.php';
$testingEnv = __DIR__ . '/../../../.env.testing';
foreach (file($testingEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    if (! str_starts_with($line, '#') && str_contains($line, '=')) {
        [$k, $v] = explode('=', $line, 2); $_ENV[trim($k)] = trim($v); putenv(trim($k).'='.trim($v));
    }
}
$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$grantId = (int) ($argv[1] ?? 0); $action = (string) ($argv[2] ?? '');
$service = $app->make(App\Services\Rewards\RewardGrantLifecycleService::class);
$result = match ($action) { 'mature' => $service->mature($grantId), 'expire' => $service->expire($grantId), default => throw new InvalidArgumentException('action') };
fwrite(STDERR, json_encode(['transitioned' => $result['transitioned'], 'reason' => $result['reason']])."\n");
