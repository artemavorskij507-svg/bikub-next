<?php

declare(strict_types=1);

namespace App\Services\Finance;

final class CanonicalQuoteChargeAllocation
{
    /** @param array<int,array<string,mixed>> $canonical_lines @param array<int,string> $included_line_codes @param array<int,string> $excluded_line_codes */
    public function __construct(
        public readonly array $canonical_lines,
        public readonly int $gross_bikube_eligible_ore,
        public readonly int $internal_discount_ore,
        public readonly int $points_redemption_ore,
        public readonly int $eligible_bikube_owned_amount_ore,
        public readonly array $included_line_codes,
        public readonly array $excluded_line_codes,
        public readonly string $calculation_version,
    ) {}
}

final class CanonicalQuoteChargeAllocator
{
    private const CATEGORIES = ['service_fee','delivery_fee','platform_fee','worker_compensation','retailer_goods','tax','tip','payment_fee','refundable_deposit','third_party_pass_through','internal_discount','points_redemption','other'];
    private const OWNERS = ['bikube','retailer','worker','tax_authority','payment_provider','third_party','customer'];
    private const ELIGIBLE = ['service_fee','delivery_fee','platform_fee','other'];
    private const DEDUCTIONS = ['internal_discount','points_redemption'];

    /** @param array<int,array<string,mixed>> $lines */
    public function resolve(array $lines): CanonicalQuoteChargeAllocation
    {
        $seen=[]; $canonical=[]; $included=[]; $excluded=[]; $gross=0; $discount=0; $redemption=0; $version=null;
        foreach ($lines as $line) {
            $this->assertLine($line);
            if (isset($seen[$line['code']])) throw new \InvalidArgumentException('CANONICAL_CHARGE_CODE_DUPLICATE');
            $seen[$line['code']]=true;
            if ($version !== null && $version !== $line['calculation_version']) throw new \InvalidArgumentException('CANONICAL_CHARGE_VERSION_MISMATCH');
            $version=$line['calculation_version']; $canonical[]=$line;
            if (in_array($line['category'], self::DEDUCTIONS, true)) {
                if ($line['category']==='internal_discount') $discount += -$line['amount_ore']; else $redemption += -$line['amount_ore'];
                $excluded[]=$line['code']; continue;
            }
            if ($line['revenue_owner']==='bikube' && $line['rewards_eligible'] && !$line['refundable'] && in_array($line['category'], self::ELIGIBLE, true)) { $gross += $line['amount_ore']; $included[]=$line['code']; } else $excluded[]=$line['code'];
        }
        usort($canonical, fn(array $a,array $b)=>$a['code']<=>$b['code']); sort($included); sort($excluded);
        return new CanonicalQuoteChargeAllocation($canonical,$gross,$discount,$redemption,max(0,$gross-$discount-$redemption),$included,$excluded,$version ?? '');
    }

    /** @param array<string,mixed> $line */
    private function assertLine(array $line): void
    {
        $required=['code','label','category','amount_ore','revenue_owner','rewards_eligible','refundable','source','calculation_version','metadata'];
        foreach ($required as $key) if (!array_key_exists($key,$line)) throw new \InvalidArgumentException('CANONICAL_CHARGE_FIELD_REQUIRED:'.$key);
        foreach (['code','label','source','calculation_version'] as $key) if (!is_string($line[$key]) || trim($line[$key])==='') throw new \InvalidArgumentException('CANONICAL_CHARGE_STRING_INVALID:'.$key);
        if (!in_array($line['category'],self::CATEGORIES,true)) throw new \InvalidArgumentException('CANONICAL_CHARGE_CATEGORY_INVALID');
        if (!in_array($line['revenue_owner'],self::OWNERS,true)) throw new \InvalidArgumentException('CANONICAL_CHARGE_OWNER_INVALID');
        if (!is_int($line['amount_ore'])) throw new \InvalidArgumentException('CANONICAL_CHARGE_ORE_INTEGER_REQUIRED');
        if (in_array($line['category'],self::DEDUCTIONS,true) ? $line['amount_ore'] >= 0 : $line['amount_ore'] <= 0) throw new \InvalidArgumentException('CANONICAL_CHARGE_SIGN_INVALID');
        if (!is_bool($line['rewards_eligible']) || !is_bool($line['refundable']) || !is_array($line['metadata'])) throw new \InvalidArgumentException('CANONICAL_CHARGE_FIELD_INVALID');
    }
}
