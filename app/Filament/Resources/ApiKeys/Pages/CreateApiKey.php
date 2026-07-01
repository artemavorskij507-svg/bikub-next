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
        $expiresAt = $data['expires_at'] ?? null;
        $expiresInDays = $expiresAt
            ? now()->diffInDays($expiresAt, false) > 0
                ? (int) ceil(now()->diffInDays($expiresAt, false))
                : null
            : null;

        $result = app(ApiKeyService::class)->generate(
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
