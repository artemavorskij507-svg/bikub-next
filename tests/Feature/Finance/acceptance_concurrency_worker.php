<?php

/**
 * Standalone concurrency worker for ManualQuoteService::accept() atomic-snapshot tests.
 * Boots Laravel with the TESTING environment and accepts the quote once.
 * Prints a single line: SNAP:<id> on success, or ERR:<reasonCode> on SnapshotDomainException,
 * or VALIDATION:<msg> on ValidationException, or FAIL:<message> on any other throw.
 * No production data touched.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Finance\SnapshotDomainException;

$orderId = (int) ($argv[1] ?? 0);
$quoteId = (int) ($argv[2] ?? 0);
$userId  = (int) ($argv[3] ?? 0);
$mode    = $argv[4] ?? 'identical'; // identical | divergent
$variant = $argv[5] ?? '';           // a | b

$order = Order::findOrFail($orderId);
$quote = OrderPriceQuote::findOrFail($quoteId);
$user  = User::findOrFail($userId);

if ($mode === 'divergent' && $variant === 'b') {
    // Divergent path: wait for the concurrent 'a' worker to accept the prepared
    // quote first, then tamper the persisted canonical line so this acceptance
    // carries different content. Keep the amount equal to the quote total so
    // reconciliation still passes; the conflict surfaces at the immutable snapshot
    // checksum level (duplicate_content_conflict), proving no overwrite occurs.
    sleep(1);
    $alloc = $quote->canonical_allocation ?? [];
    $lines = $alloc['lines'] ?? [];
    if (! isset($lines[0])) {
        $lines[0] = ['code' => 'svc_1', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'manual_quote_preparation', 'calculation_version' => 'v1', 'metadata' => []];
    }
    $lines[0]['code'] = 'svc_2';
    $lines[0]['amount_ore'] = 10000;
    $alloc['lines'] = $lines;
    $quote->update(['canonical_allocation' => $alloc]);
}

try {
    $accepted = app(ManualQuoteService::class)->accept($order, $user);
    $snap = \App\Models\OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $accepted->id)->first();
    if ($snap === null) {
        echo 'FAIL:no_snapshot' . PHP_EOL;
        exit(0);
    }
    echo 'SNAP:' . $snap->id . PHP_EOL;
} catch (SnapshotDomainException $e) {
    echo 'ERR:' . $e->reasonCode . PHP_EOL;
} catch (Illuminate\Validation\ValidationException $e) {
    echo 'VALIDATION:' . collect($e->errors())->flatten()->first() . PHP_EOL;
} catch (\Throwable $e) {
    echo 'FAIL:' . get_class($e) . ':' . $e->getMessage() . PHP_EOL;
}
