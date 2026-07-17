<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateApiKey extends CreateRecord
{
    protected static string $resource = ApiKeyResource::class;

    protected function handleRecordCreation(array $data): ApiKey
    {
        $apiKeys = app(ApiKeyService::class);

        // Provider-managed credential path: store encrypted at rest.
        if (filled($data['provider'] ?? null) && filled($data['secret_plain'] ?? null)) {
            $result = $apiKeys->storeProviderCredential(
                provider: $data['provider'],
                environment: $data['environment'] ?? 'production',
                secret: $data['secret_plain'],
                name: $data['name'],
                baseUrl: $data['base_url'] ?? null,
                cacheTtl: isset($data['cache_ttl']) ? (int) $data['cache_ttl'] : null,
                credentialType: $data['credential_type'] ?? 'secret',
                publicId: $data['public_id'] ?? null,
                purpose: $data['purpose'] ?? null,
            );

            $this->plaintextKey = $result['masked'];

            return ApiKey::findOrFail($result['id']);
        }

        // Standard API key path.
        $expiresAt = $data['expires_at'] ?? null;
        $expiresInDays = $expiresAt
            ? (now()->diffInDays($expiresAt, false) > 0
                ? (int) ceil(now()->diffInDays($expiresAt, false))
                : null)
            : null;

        $result = $apiKeys->generate(
            $data['owner_type'],
            $data['owner_id'] !== null && $data['owner_id'] !== '' ? (int) $data['owner_id'] : null,
            $data['name'],
            $data['scopes'] ?? [],
            $expiresInDays,
            (bool) ($data['is_live'] ?? false)
        );

        $this->plaintextKey = $result['api_key'];

        return ApiKey::findOrFail($result['id']);
    }

    protected string $plaintextKey = '';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->title('API key created')
            ->body('New key for "'.$this->record->name.'": '.$this->plaintextKey.' Copy it now, it will not be shown again.')
            ->success()
            ->persistent();
    }
}
