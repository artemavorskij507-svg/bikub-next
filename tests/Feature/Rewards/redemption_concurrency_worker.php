<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardPointRedemption;
use App\Services\Rewards\RewardGrantLifecycleService;
use App\Services\Rewards\RewardGrantRedemptionService;
use App\Services\Rewards\RewardGrantReversalBasis;
use App\Services\Rewards\RewardGrantReversalService;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'pgsql' || DB::connection()->getDatabaseName() !== 'bikube_test') {
    fwrite(STDERR, "unsafe worker database\n");
    exit(2);
}
$action = $argv[1] ?? 'reserve';
$id = (int) ($argv[2] ?? 0);
if ($action === 'reserve') {
    $result = app(RewardGrantRedemptionService::class)->reserve(Order::findOrFail($id), (int) $argv[3]);
} elseif ($action === 'expire') {
    $result = app(RewardGrantLifecycleService::class)->expire($id);
} elseif ($action === 'release' || $action === 'spend') {
    $model = RewardPointRedemption::findOrFail($id);
    $result = ['redemption' => app(RewardGrantRedemptionService::class)->{$action}($model)];
} elseif ($action === 'reverse') {
    $key = (string) ($argv[3] ?? 'race-reversal');
    $basis = RewardGrantReversalBasis::trustedFullCancellation('order_cancellation_event', $key, $key);
    $result = app(RewardGrantReversalService::class)->reverse(RewardCompletedOrderGrant::findOrFail($id), $basis);
} else {
    throw new InvalidArgumentException('unknown action');
}
$ok = $action === 'reserve' ? (bool) ($result['ok'] ?? false) : true;
fwrite(STDOUT, json_encode(['ok' => $ok, 'reason' => $result['reason'] ?? null], JSON_THROW_ON_ERROR));
exit(0);
