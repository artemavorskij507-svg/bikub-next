<?php

declare(strict_types=1);

// Real PostgreSQL two-process concurrency worker for CompletedOrderGrant.
// Builds the trusted completed-order scenario, then attempts to create the
// pending grant. Usage: php tests/Feature/Rewards/grant_concurrency_worker.php <orderId> <sleep>
//
// Runs as a standalone process, so it must be pointed at the test database
// explicitly (it does not inherit the PHPUnit --env=testing context).

require __DIR__ . '/../../../vendor/autoload.php';

// Load the testing DB connection so workers hit bikube_test, not production.
$testingEnv = __DIR__ . '/../../../.env.testing';
if (is_file($testingEnv)) {
    foreach (file($testingEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v);
        putenv(trim($k) . '=' . trim($v));
    }
}

$app = require __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardProgramPolicyVersion;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\CompletedOrderGrantService;

$orderId = (int) ($argv[1] ?? 0);
$sleep = (float) ($argv[2] ?? 0);
sleep((int) $sleep);

$grantService = $app->make(CompletedOrderGrantService::class);
$order = Order::find($orderId);
if (! $order) {
    fwrite(STDERR, "WORKER order not found $orderId\n");
    exit(2);
}

$result = $grantService->createPendingGrant($order);
if (! $result['ok']) {
    fwrite(STDERR, "WORKER reason=" . ($result['reason'] ?? 'unknown') . "\n");
    exit(1);
}
$created = ! empty($result['created']);
fwrite(STDERR, "WORKER created=" . var_export($created, true) . " grant=" . $result['grant']->id . "\n");
exit(0);
