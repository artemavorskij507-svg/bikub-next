<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Backward-compatible alias for `provider:credential:health kassal`.
 */
class KassalCredentialHealthCommand extends Command
{
    protected $signature = 'kassal:credential:health';
    protected $description = 'Verify the Kassal credential readiness (alias of provider:credential:health kassal).';

    public function handle(): int
    {
        $this->call(ProviderCredentialHealthCommand::class, ['provider' => 'kassal']);
        return self::SUCCESS;
    }
}
