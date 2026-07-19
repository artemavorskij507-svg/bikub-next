<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Services\Finance\CanonicalQuoteChargeAllocation as CanonicalAllocation;
use App\Services\Finance\CanonicalQuoteChargeAllocator;
use App\Services\Finance\DecimalOreConverter;
use App\Services\Finance\QuoteAllocationChecksumBuilder;
use App\Services\Finance\QuoteTotalReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class QuoteAllocationReconciliationTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Decimal conversion ----------

    #[DataProvider('validDecimalProvider')]
    public function test_decimal_to_ore_valid(int|string $input, int $expected): void
    {
        $this->assertSame($expected, DecimalOreConverter::toOre($input));
    }

    public static function validDecimalProvider(): array
    {
        return [
            'zero string' => ['0', 0],
            'zero int' => [0, 0],
            'integer' => ['1', 100],
            'one decimal' => ['1.2', 120],
            'two decimals' => ['1.23', 123],
            'large two decimals' => ['999999999.99', 99999999999],
        ];
    }

    #[DataProvider('rejectedDecimalProvider')]
    public function test_decimal_to_ore_rejected(mixed $input): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalOreConverter::toOre($input);
    }

    public static function rejectedDecimalProvider(): array
    {
        return [
            'float' => [1.23],
            'scientific notation' => ['1.2e3'],
            'scientific upper' => ['1E2'],
            'three decimals' => ['1.234'],
            'negative' => ['-1.23'],
            'negative int' => [-5],
            'malformed letters' => ['abc'],
            'malformed mixed' => ['1.2.3'],
            'empty' => [''],
            'just dot' => ['.'],
            'internal whitespace' => ['1 000.00'],
            'overflow' => ['2000000000000'], // > 1e12 units
        ];
    }

    public function test_leading_zeros_accepted(): void
    {
        // Leading zeros are valid decimal notation; explicit acceptance (no silent rounding).
        $this->assertSame(123, DecimalOreConverter::toOre('001.23'));
    }

    public function test_whitespace_trimming_accepted(): void
    {
        $this->assertSame(123, DecimalOreConverter::toOre('  1.23  '));
    }

    // ---------- Reconciliation ----------

    private function allocator(): CanonicalQuoteChargeAllocator
    {
        return new CanonicalQuoteChargeAllocator();
    }

    private function buildAllocation(int $netTotal, int $discount = 0): CanonicalAllocation
    {
        $lines = [
            ['code' => 'service', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => $netTotal, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
        ];
        if ($discount > 0) {
            $lines[] = ['code' => 'disc', 'label' => 'Discount', 'category' => 'internal_discount', 'amount_ore' => -$discount, 'revenue_owner' => 'bikube', 'rewards_eligible' => false, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []];
        }
        return $this->allocator()->resolve($lines);
    }

    public function test_valid_equation(): void
    {
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 10000, 'fees' => 500, 'discounts' => 1000, 'tax' => 2000, 'total' => 11500,
        ]);
        $this->assertTrue(true);
    }

    public function test_zero_value_quote_valid(): void
    {
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 0, 'fees' => 0, 'discounts' => 0, 'tax' => 0, 'total' => 0,
        ]);
        $this->assertTrue(true);
    }

    public function test_subtotal_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 9999, 'fees' => 500, 'discounts' => 1000, 'tax' => 2500, 'total' => 11700,
        ]);
    }

    public function test_fee_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 10000, 'fees' => 999, 'discounts' => 1000, 'tax' => 2500, 'total' => 11700,
        ]);
    }

    public function test_discount_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 10000, 'fees' => 500, 'discounts' => 1, 'tax' => 2500, 'total' => 11700,
        ]);
    }

    public function test_tax_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 10000, 'fees' => 500, 'discounts' => 1000, 'tax' => 9, 'total' => 11700,
        ]);
    }

    public function test_total_mismatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 10000, 'fees' => 500, 'discounts' => 1000, 'tax' => 2500, 'total' => 9999,
        ]);
    }

    public function test_canonical_allocation_contradiction(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $alloc = $this->buildAllocation(5000); // canonical net = 5000
        (new QuoteTotalReconciler())->reconcileCanonicalConsistency([
            'subtotal' => 10000, 'fees' => 0, 'discounts' => 0, 'tax' => 0, 'total' => 10000,
        ], $alloc);
    }

    public function test_canonical_consistency_valid_with_discount(): void
    {
        $alloc = $this->buildAllocation(8000, 2000); // net = 8000 - 2000 = 6000
        (new QuoteTotalReconciler())->reconcileCanonicalConsistency([
            'subtotal' => 6000, 'fees' => 0, 'discounts' => 0, 'tax' => 0, 'total' => 6000,
        ], $alloc);
        $this->assertTrue(true);
    }

    public function test_no_domain_mutations(): void
    {
        $alloc = $this->buildAllocation(5000);
        (new QuoteTotalReconciler())->reconcileQuoteEquation([
            'subtotal' => 5000, 'fees' => 0, 'discounts' => 0, 'tax' => 0, 'total' => 5000,
        ]);
        (new QuoteTotalReconciler())->reconcileCanonicalConsistency([
            'subtotal' => 5000, 'fees' => 0, 'discounts' => 0, 'tax' => 0, 'total' => 5000,
        ], $alloc);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 0);
    }

    // ---------- Checksum ----------

    private function payload(array $over = []): array
    {
        $base = [
            'order_id' => 7,
            'quote_id' => 42,
            'quote_version_identity' => 'v3',
            'accepted_at' => '2026-07-19T20:00:00+00:00',
            'calculation_version' => 'v1',
            'canonical_lines' => [
                ['code' => 'service', 'category' => 'service_fee', 'revenue_owner' => 'bikube', 'amount_ore' => 10000, 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
                ['code' => 'delivery', 'category' => 'delivery_fee', 'revenue_owner' => 'bikube', 'amount_ore' => 500, 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
            ],
            'gross_eligible_ore' => 10500,
            'discount_ore' => 0,
            'points_redemption_ore' => 0,
            'final_eligible_ore' => 10500,
            'quote_subtotal_ore' => 10500,
            'quote_fees_ore' => 0,
            'quote_discounts_ore' => 0,
            'quote_tax_ore' => 0,
            'quote_total_ore' => 10500,
            'source' => 'test',
            'metadata' => ['a' => 1, 'b' => ['x' => 2]],
        ];
        return array_merge($base, $over);
    }

    public function test_checksum_same_payload_same_hash(): void
    {
        $h1 = QuoteAllocationChecksumBuilder::build($this->payload());
        $h2 = QuoteAllocationChecksumBuilder::build($this->payload());
        $this->assertSame($h1, $h2);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $h1);
    }

    public function test_checksum_line_order_invariant(): void
    {
        $a = $this->payload();
        $b = $this->payload();
        [$b['canonical_lines'][0], $b['canonical_lines'][1]] = [$b['canonical_lines'][1], $b['canonical_lines'][0]]; // swap
        $this->assertSame(
            QuoteAllocationChecksumBuilder::build($a),
            QuoteAllocationChecksumBuilder::build($b)
        );
    }

    public function test_checksum_metadata_key_order_invariant(): void
    {
        $a = $this->payload(['metadata' => ['a' => 1, 'b' => 2]]);
        $b = $this->payload(['metadata' => ['b' => 2, 'a' => 1]]);
        $this->assertSame(
            QuoteAllocationChecksumBuilder::build($a),
            QuoteAllocationChecksumBuilder::build($b)
        );
    }

    /** @param callable(array):array $mutate */
    private function assertHashChanges(callable $mutate): void
    {
        $base = QuoteAllocationChecksumBuilder::build($this->payload());
        $changed = QuoteAllocationChecksumBuilder::build($mutate($this->payload()));
        $this->assertNotSame($base, $changed);
    }

    public function test_checksum_amount_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['canonical_lines'][0]['amount_ore'] = 9999));
    }

    public function test_checksum_category_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['canonical_lines'][0]['category'] = 'platform_fee'));
    }

    public function test_checksum_owner_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['canonical_lines'][0]['revenue_owner'] = 'retailer'));
    }

    public function test_checksum_version_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['calculation_version'] = 'v2'));
    }

    public function test_checksum_accepted_at_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['accepted_at'] = '2026-07-20T20:00:00+00:00'));
    }

    public function test_checksum_source_change_changes_hash(): void
    {
        $this->assertHashChanges(fn($p) => tap($p, fn(&$x) => $x['source'] = 'production'));
    }

    public function test_checksum_output_format(): void
    {
        $h = QuoteAllocationChecksumBuilder::build($this->payload());
        $this->assertSame(64, strlen($h));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $h);
        $this->assertSame($h, strtolower($h));
    }
}
