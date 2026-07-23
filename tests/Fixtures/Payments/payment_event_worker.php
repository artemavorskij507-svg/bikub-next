<?php

declare(strict_types=1);

use App\Services\Payments\PaymentEventIdempotencyService;

require dirname(__DIR__,3).'/vendor/autoload.php';
$app=require dirname(__DIR__,3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (app()->environment()!=='testing' || config('database.default')!=='pgsql' || config('database.connections.pgsql.database')!=='bikube_test') { fwrite(STDERR,"unsafe_test_database\n"); exit(90); }
[$barrier,$key,$payload,$amount]=array_slice($argv,1);
$deadline=microtime(true)+15;
while (!is_file($barrier)) { if (microtime(true)>$deadline) exit(91); usleep(10000); }
try {
    $event=app(PaymentEventIdempotencyService::class)->record('concurrency-provider',$key,$payload,['event_type'=>'refund_recorded','amount_ore'=>(int)$amount]);
    echo json_encode(['status'=>'ok','id'=>$event->id],JSON_THROW_ON_ERROR);
} catch (DomainException $e) {
    echo json_encode(['status'=>'error','reason'=>$e->getMessage()],JSON_THROW_ON_ERROR);
}
