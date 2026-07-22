<?php

declare(strict_types=1);

require __DIR__.'/../../../vendor/autoload.php';

$testingEnv = __DIR__.'/../../../.env.testing';
if (! is_file($testingEnv)) {
    fwrite(STDERR, ".env.testing is required\n");
    exit(2);
}
foreach (file($testingEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $key = trim($key);
    $value = trim($value, " \t\n\r\0\x0B\"'");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv($key.'='.$value);
}
putenv('APP_ENV=testing');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\RewardProgramPolicyVersion;
use App\Services\Rewards\RewardPilotCohortService;
use App\Services\Rewards\RewardSafetyGateService;
use App\Services\Rewards\RewardSafetyOperationGate;
use App\Services\Rewards\RewardSafetyStateService;
use Illuminate\Support\Facades\DB;

$environment = app()->environment();
$driver = DB::getDriverName();
$database = DB::connection()->getDatabaseName();
if ($environment !== 'testing' || $driver !== 'pgsql' || $database !== 'bikube_test') {
    fwrite(STDERR, "Unsafe worker environment: env={$environment} driver={$driver} database={$database}\n");
    exit(2);
}

$startFile = (string) ($argv[1] ?? '');
$readyFile = (string) ($argv[2] ?? '');
$action = (string) ($argv[3] ?? '');
if ($startFile === '' || $readyFile === '' || $action === '') {
    fwrite(STDERR, "Worker arguments missing\n");
    exit(2);
}
if (@file_put_contents($readyFile, (string) getmypid(), LOCK_EX) === false) {
    fwrite(STDERR, "Unable to signal readiness\n");
    exit(2);
}
$deadline = microtime(true) + 10;
while (! is_file($startFile) && microtime(true) < $deadline) {
    usleep(5_000);
}
if (! is_file($startFile)) {
    fwrite(STDERR, "Start barrier timed out\n");
    exit(2);
}

$result = ['ok' => false, 'reason' => 'exception'];
try {
    if ($action === 'reserve') {
        $policy = RewardProgramPolicyVersion::findOrFail((int) $argv[4]);
        $delayMs = (int) ($argv[8] ?? 0);
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
        $result = app(RewardSafetyGateService::class)->reserveEarning(
            $policy,
            (int) $argv[5],
            (int) $argv[6],
            (int) $argv[7],
        );
    } elseif ($action === 'approve') {
        $policy = RewardProgramPolicyVersion::findOrFail((int) $argv[4]);
        $userClass = 'App\\Models\\User';
        $participant = $userClass::findOrFail((int) $argv[5]);
        $actor = $userClass::findOrFail((int) $argv[6]);
        $delayMs = (int) ($argv[8] ?? 0);
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
        $result = app(RewardPilotCohortService::class)->approve($policy, $participant, $actor, 'concurrency_test', (string) $argv[7]);
        unset($result['participant']);
    } elseif ($action === 'engage') {
        $policy = RewardProgramPolicyVersion::findOrFail((int) $argv[4]);
        $userClass = 'App\\Models\\User';
        $actor = $userClass::findOrFail((int) $argv[5]);
        $delayMs = (int) ($argv[7] ?? 0);
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
        $state = app(RewardSafetyStateService::class)->setKillSwitch($policy, $actor, true, 'concurrency_test', (string) $argv[6]);
        $result = ['ok' => true, 'reason' => 'kill_switch_engaged', 'generation' => (int) $state->generation];
    } elseif ($action === 'check') {
        $policy = RewardProgramPolicyVersion::findOrFail((int) $argv[4]);
        $delayMs = (int) ($argv[6] ?? 0);
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
        $result = app(RewardSafetyOperationGate::class)->check($policy, (string) $argv[5]);
    } else {
        throw new RuntimeException('Unsupported worker action.');
    }
} catch (Throwable $exception) {
    $result = [
        'ok' => false,
        'reason' => 'exception',
        'exception' => $exception::class,
        'message' => $exception->getMessage(),
    ];
}

$result['environment'] = $environment;
$result['driver'] = $driver;
$result['database'] = $database;
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
exit(0);
