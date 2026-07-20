<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Finance\CanonicalQuoteChargeAllocator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class CanonicalQuoteChargeAllocationTest extends TestCase
{
    private CanonicalQuoteChargeAllocator $allocator;

    protected function setUp(): void { parent::setUp(); $this->allocator = new CanonicalQuoteChargeAllocator(); }

    /** @return array<string,mixed> */
    private function line(array $overrides = []): array
    {
        return array_replace(['code'=>'service','label'=>'Service','category'=>'service_fee','amount_ore'=>10000,'revenue_owner'=>'bikube','rewards_eligible'=>true,'refundable'=>false,'source'=>'unit','calculation_version'=>'v1','metadata'=>[]], $overrides);
    }

    public function test_includes_only_non_refundable_eligible_bikube_fee_categories(): void
    {
        $result = $this->allocator->resolve([$this->line(), $this->line(['code'=>'delivery','category'=>'delivery_fee','amount_ore'=>2000]), $this->line(['code'=>'platform','category'=>'platform_fee','amount_ore'=>500]), $this->line(['code'=>'other','category'=>'other','amount_ore'=>300]), $this->line(['code'=>'goods','category'=>'retailer_goods','revenue_owner'=>'retailer','amount_ore'=>9000]), $this->line(['code'=>'tip','category'=>'tip','revenue_owner'=>'worker','amount_ore'=>1000]), $this->line(['code'=>'tax','category'=>'tax','revenue_owner'=>'tax_authority','amount_ore'=>2500]), $this->line(['code'=>'fee','category'=>'payment_fee','revenue_owner'=>'payment_provider','amount_ore'=>100])]);
        $this->assertSame(12800, $result->eligible_bikube_owned_amount_ore);
        $this->assertSame(['delivery','other','platform','service'], $result->included_line_codes);
        $this->assertContains('goods', $result->excluded_line_codes);
    }

    public function test_deductions_reduce_eligible_and_clamp_to_zero(): void
    {
        $result = $this->allocator->resolve([$this->line(['amount_ore'=>1000]), $this->line(['code'=>'discount','category'=>'internal_discount','amount_ore'=>-600,'rewards_eligible'=>false]), $this->line(['code'=>'points','category'=>'points_redemption','amount_ore'=>-900,'rewards_eligible'=>false])]);
        $this->assertSame(1000, $result->gross_bikube_eligible_ore);
        $this->assertSame(600, $result->internal_discount_ore);
        $this->assertSame(900, $result->points_redemption_ore);
        $this->assertSame(0, $result->eligible_bikube_owned_amount_ore);
    }

    #[DataProvider('invalidLines')]
    public function test_rejects_invalid_canonical_lines(array $line): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->allocator->resolve([$line]);
    }

    public static function invalidLines(): array
    {
        $base=['code'=>'service','label'=>'Service','category'=>'service_fee','amount_ore'=>100,'revenue_owner'=>'bikube','rewards_eligible'=>true,'refundable'=>false,'source'=>'unit','calculation_version'=>'v1','metadata'=>[]];
        return [
            [array_diff_key($base,['code'=>true])],
            [array_replace($base,['category'=>'bogus'])],
            [array_replace($base,['revenue_owner'=>'bogus'])],
            [array_replace($base,['amount_ore'=>'100'])],
            [array_replace($base,['amount_ore'=>100.0])],
            [array_replace($base,['amount_ore'=>-1])],
            [array_replace($base,['category'=>'internal_discount','amount_ore'=>1])],
            [array_replace($base,['source'=>' '])],
            [array_replace($base,['metadata'=>'x'])],
            [array_replace($base,['rewards_eligible'=>1])],
        ];
    }

    public function test_rejects_duplicate_code_and_is_deterministic_regardless_of_input_order(): void
    {
        $a=$this->line(); $b=$this->line(['code'=>'delivery','category'=>'delivery_fee','amount_ore'=>50]);
        $one=$this->allocator->resolve([$a,$b]); $two=$this->allocator->resolve([$b,$a]);
        $this->assertEquals($one, $two);
        $this->expectException(InvalidArgumentException::class);
        $this->allocator->resolve([$a,$a]);
    }

    // ---------------------------------------------------------------------
    // worker_compensation regression (C1.5)
    // ---------------------------------------------------------------------

    public function test_worker_compensation_is_accepted_category(): void
    {
        $result = $this->allocator->resolve([
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => 5000, 'revenue_owner' => 'worker']),
        ]);
        // worker_compensation is excluded from eligible, so owned eligible stays 0.
        $this->assertSame(0, $result->eligible_bikube_owned_amount_ore);
        $this->assertContains('wk', $result->excluded_line_codes);
    }

    public function test_worker_compensation_requires_positive_integer(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->allocator->resolve([
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => -1, 'revenue_owner' => 'worker']),
        ]);
    }

    public function test_worker_compensation_zero_amount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->allocator->resolve([
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => 0, 'revenue_owner' => 'worker']),
        ]);
    }

    public function test_worker_owner_is_accepted(): void
    {
        $result = $this->allocator->resolve([
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => 4000, 'revenue_owner' => 'worker', 'rewards_eligible' => false]),
            $this->line(['code' => 'svc', 'category' => 'service_fee', 'amount_ore' => 6000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true]),
        ]);
        $this->assertSame(6000, $result->eligible_bikube_owned_amount_ore);
        $this->assertContains('wk', $result->excluded_line_codes);
        $this->assertNotContains('wk', $result->included_line_codes);
    }

    public function test_worker_compensation_excluded_even_when_rewards_eligible_true(): void
    {
        $result = $this->allocator->resolve([
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => 7000, 'revenue_owner' => 'worker', 'rewards_eligible' => true]),
            $this->line(['code' => 'svc', 'category' => 'service_fee', 'amount_ore' => 3000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true]),
        ]);
        // worker_compensation must NEVER count toward eligible even if caller lies.
        $this->assertSame(3000, $result->eligible_bikube_owned_amount_ore);
        $this->assertContains('wk', $result->excluded_line_codes);
        $this->assertNotContains('wk', $result->included_line_codes);
    }

    public function test_existing_category_behaviour_unchanged_with_worker_mixed(): void
    {
        $result = $this->allocator->resolve([
            $this->line(['code' => 'svc', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true]),
            $this->line(['code' => 'wk', 'category' => 'worker_compensation', 'amount_ore' => 8000, 'revenue_owner' => 'worker', 'rewards_eligible' => false]),
            $this->line(['code' => 'goods', 'category' => 'retailer_goods', 'amount_ore' => 3000, 'revenue_owner' => 'retailer', 'rewards_eligible' => false]),
        ]);
        $this->assertSame(10000, $result->eligible_bikube_owned_amount_ore);
        $this->assertSame(['svc'], $result->included_line_codes);
        $this->assertSame(['goods', 'wk'], $result->excluded_line_codes);
    }
}
