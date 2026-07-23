<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class PaymentEventPostgresConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing',app()->environment());
        $this->assertSame('pgsql',DB::getDriverName());
        $this->assertSame('bikube_test',DB::connection()->getDatabaseName());
        Artisan::call('migrate:fresh',['--force'=>true]);
    }
    public function test_independent_process_identical_same_key_retries_return_same_row(): void
    {
        [$a,$b]=$this->race('identical',hash('sha256','same'),500,hash('sha256','same'),500);
        $this->assertSame('ok',$a['status']); $this->assertSame('ok',$b['status']); $this->assertSame($a['id'],$b['id']);
        $this->assertSame(1,DB::table('payment_events')->count());
    }
    public function test_independent_process_divergent_same_key_has_stable_conflict(): void
    {
        [$a,$b]=$this->race('divergent',hash('sha256','a'),500,hash('sha256','b'),600);
        $statuses=[$a['status'],$b['status']]; sort($statuses);
        $this->assertSame(['error','ok'],$statuses);
        $error=$a['status']==='error'?$a:$b;
        $this->assertSame('payment_event_idempotency_conflict',$error['reason']);
        $this->assertSame(1,DB::table('payment_events')->count());
    }
    private function race(string $key,string $hashA,int $amountA,string $hashB,int $amountB): array
    {
        $barrier=sys_get_temp_dir().'/payment-event-barrier-'.bin2hex(random_bytes(8));
        $env=['APP_ENV'=>'testing','DB_CONNECTION'=>'pgsql','DB_DATABASE'=>'bikube_test'];
        $worker=base_path('tests/Fixtures/Payments/payment_event_worker.php');
        $a=new Process([PHP_BINARY,$worker,$barrier,$key,$hashA,(string)$amountA],base_path(),$env); $b=new Process([PHP_BINARY,$worker,$barrier,$key,$hashB,(string)$amountB],base_path(),$env);
        $a->start(); $b->start(); touch($barrier); $a->wait(); $b->wait(); @unlink($barrier);
        $this->assertTrue($a->isSuccessful(),$a->getErrorOutput()); $this->assertTrue($b->isSuccessful(),$b->getErrorOutput());
        return [json_decode($a->getOutput(),true,flags:JSON_THROW_ON_ERROR),json_decode($b->getOutput(),true,flags:JSON_THROW_ON_ERROR)];
    }
}
