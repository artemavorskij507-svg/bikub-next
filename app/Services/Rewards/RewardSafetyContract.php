<?php

declare(strict_types=1);

namespace App\Services\Rewards;

final class RewardSafetyContract
{
    public function __construct(private readonly RewardProgramPolicyRulesValidator $validator)
    {
    }

    /** @return array<string, mixed> */
    public function safety(array $rules): array
    {
        $this->validator->validateForActivation($rules);
        $safety = $rules['safety'] ?? null;
        if (! is_array($safety)) {
            throw new RewardPolicyLifecycleException('SAFETY_CONTRACT_INVALID');
        }

        return $safety;
    }

    public function checksum(array $rules): string
    {
        $safety = $this->canonical($this->safety($rules));

        return hash('sha256', json_encode($safety, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function canonical(array $value): array
    {
        ksort($value);
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonical($item);
            }
        }

        return $value;
    }
}
