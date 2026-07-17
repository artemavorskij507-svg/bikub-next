<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Services\ApiKeyService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class EditApiKey extends EditRecord
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $currentScopes = $this->record->scopes ?? [];
        $submittedScopes = $data['scopes'] ?? [];

        if ($submittedScopes !== $currentScopes) {
            throw ValidationException::withMessages([
                'scopes' => 'Scopes cannot be changed without rotating the key. Use the Rotate action instead.',
            ]);
        }

        unset($data['owner_type'], $data['owner_id'], $data['is_live'], $data['scopes']);

        // Virtual / non-DB fields: never persist directly.
        unset($data['secret_plain'], $data['secret_masked'], $data['source_display']);

        // Provider credential: replace secret only when a new value is supplied.
        if ($this->record->provider && filled($data['provider'] ?? null)) {
            if (filled($data['secret_plain'] ?? '')) {
                $apiKeys = app(ApiKeyService::class);
                $plain = $data['secret_plain'];
                $data['encrypted_secret'] = Crypt::encryptString(is_array($plain) ? json_encode($plain) : $plain);
                $data['secret_masked'] = $apiKeys->maskSecret(is_array($plain) ? ($plain['secret'] ?? reset($plain)) : $plain);
            }
            // Blank secret_plain => keep existing encrypted value (preserve).
            unset($data['secret_plain']);
        }

        return $data;
    }
}
