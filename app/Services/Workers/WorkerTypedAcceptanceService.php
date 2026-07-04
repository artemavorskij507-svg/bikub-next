<?php

namespace App\Services\Workers;

use App\Models\WorkerApplication;

class WorkerTypedAcceptanceService
{
    public const LABEL_PENDING = 'Typed acceptance pending — not BankID signature';
    public const LABEL_RECORDED = 'Typed acceptance recorded — not BankID signature';
    public const TERMS_VERSION = 'BIKUBE_CONTROLLED_PILOT_WORKER_TERMS_README + BIKUBE_V1_WORKER_AGREEMENT_DRAFT';
    public const SOP_VERSION = 'BIKUBE_V1_WORKER_SOP';
    public const SAFETY_RULES_VERSION = 'BIKUBE_V1_DELIVERY_BULKY_PILOT_SOP';

    public function preview(WorkerApplication $application): string
    {
        return self::LABEL_PENDING . "\n"
            . "Typed acceptance can be recorded only after real worker confirmation.\n"
            . "BankID not integrated. Not activation. Not dispatch eligibility. Not payout approval.\n\n"
            . "Required fields for a future guarded admin action:\n"
            . "- typed worker full name\n"
            . "- terms version: " . self::TERMS_VERSION . "\n"
            . "- SOP version: " . self::SOP_VERSION . "\n"
            . "- safety rules version: " . self::SAFETY_RULES_VERSION . "\n"
            . "- checkbox: worker accepted partner terms\n"
            . "- checkbox: worker accepted SOP/training\n"
            . "- checkbox: worker understands this is not BankID/e-sign, activation, dispatch eligibility, or payout approval\n"
            . "- admin note\n\n"
            . "Prepared event payload only (not recorded): worker.typed_acceptance_recorded\n"
            . collect($this->documentHashes())->map(fn ($hash, $key) => $key . '=' . $hash)->implode("\n");
    }

    public function documentHashes(): array
    {
        return [
            'terms_readme_hash' => $this->hash('docs/BIKUBE_CONTROLLED_PILOT_WORKER_TERMS_README.md'),
            'worker_agreement_hash' => $this->hash('docs/BIKUBE_V1_WORKER_AGREEMENT_DRAFT.md'),
            'sop_hash' => $this->hash('docs/BIKUBE_V1_WORKER_SOP.md'),
            'safety_rules_hash' => $this->hash('docs/BIKUBE_V1_DELIVERY_BULKY_PILOT_SOP.md'),
        ];
    }

    private function hash(string $relativePath): string
    {
        $path = base_path($relativePath);
        return file_exists($path) ? hash_file('sha256', $path) : 'missing';
    }
}
