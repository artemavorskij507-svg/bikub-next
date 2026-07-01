<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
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

        return $data;
    }
}
