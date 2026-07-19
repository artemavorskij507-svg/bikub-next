<?php
/**
 * Standalone concurrency worker for AcceptedQuoteAllocationSnapshot concurrency tests.
 * Boots Laravel with the TESTING environment and calls the creation service once.
 * Prints a single line: SNAP:<id> on success, or ERR:<reasonCode> on SnapshotDomainException,
 * or FAIL:<message> on any other throw. No production data touched.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';
$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\User;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use App\Services\Finance\CanonicalQuoteChargeAllocator;
use App\Services\Finance\DecimalOreConverter;
use App\Services\Finance\QuoteAllocationChecksumBuilder;
use App\Services\Finance\QuoteTotalReconciler;
use App\Services\Finance\SnapshotDomainException;

$orderId = (int) ($argv[1] ?? 0);
$quoteId = (int) ($argv[2] ?? 0);
$userId  = (int) ($argv[3] ?? 0);
$mode    = $argv[4] ?? 'identical'; // identical | divergent
$variant = $argv[5] ?? '';           // a | b (used for divergent to make the two requests differ)

$order = Order::findOrFail($orderId);
$quote = OrderPriceQuote::findOrFail($quoteId);
$user  = User::findOrFail($userId);

$service = new AcceptedQuoteAllocationSnapshotService(
    new DecimalOreConverter(),
    new CanonicalQuoteChargeAllocator(),
    new QuoteTotalReconciler(),
    new QuoteAllocationChecksumBuilder(),
);

$lines = [
    ['code' => 'service', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
];
if ($mode === 'divergent') {
    // Each concurrent request uses different content so exactly one wins and the other
    // must fail closed with duplicate_content_conflict.
    $lines[0]['category'] = ($variant === 'b') ? 'delivery_fee' : 'platform_fee';
}

try {
    $snap = $service->create($order, $quote, $user, $lines, 'test');
    echo 'SNAP:' . $snap->id . PHP_EOL;
} catch (SnapshotDomainException $e) {
    echo 'ERR:' . $e->reasonCode . PHP_EOL;
} catch (\Throwable $e) {
    echo 'FAIL:' . get_class($e) . ':' . $e->getMessage() . PHP_EOL;
}
