<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardUserBonuses\Actions;

use App\Models\User;
use App\Services\Rewards\RewardBonusService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * R3D — Admin manual loyalty points grant.
 *
 * No-fake rules:
 *  - Grants BiKuBe loyalty points only, never money.
 *  - All mutations go through RewardBonusService + RewardLoyaltyService.
 *  - This action never updates reward_loyalty_balances directly.
 *  - Owner/admin only. support / security_manager may VIEW the resource
 *    (canAccess) but must NOT see the grant action.
 *  - No automatic triggers; explicit admin action only.
 */
class GrantLoyaltyPoints extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->name('grant_loyalty_points')
            ->label('Grant loyalty points')
            ->icon('heroicon-o-gift')
            ->visible(fn (): bool => Auth::user()?->hasAnyRole(['owner', 'admin']) ?? false)
            ->modalHeading('Grant loyalty points')
            ->modalDescription(
                'BiKuBe loyalty points only — not money or payment. '
                . 'Points are credited through the loyalty service and recorded in the point ledger.'
            )
            ->modalSubmitActionLabel('Grant points')
            ->requiresConfirmation()
            ->form([
                Select::make('user_id')
                    ->label('User')
                    ->options(fn () => User::query()->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->required(),
                TextInput::make('points_value')
                    ->label('Points to grant')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->maxLength(500),
                Textarea::make('internal_note')
                    ->label('Internal note (optional)')
                    ->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $admin = Auth::user();
                if (! $admin || ! $admin->hasAnyRole(['owner', 'admin'])) {
                    Notification::make()
                        ->danger()
                        ->title('Not authorized')
                        ->body('Only owner/admin can grant loyalty points.')
                        ->send();

                    return;
                }

                $userId = (int) $data['user_id'];
                $points = (int) $data['points_value'];
                $reason = $data['reason'];
                $note = $data['internal_note'] ?? null;

                $service = app(RewardBonusService::class);

                DB::transaction(function () use ($service, $admin, $userId, $points, $reason, $note) {
                    $user = User::findOrFail($userId);

                    $bonus = $service->assignManualBonus(
                        user: $user,
                        points: $points,
                        admin: $admin,
                        reason: $reason,
                        metadata: array_filter([
                            'source' => 'admin_manual_grant',
                            'actor_id' => $admin->id,
                            'internal_note' => $note,
                        ])
                    );

                    $service->approveBonus($bonus, $admin);
                    $service->applyBonusToLoyalty($bonus, $admin);
                });

                Notification::make()
                    ->success()
                    ->title('Loyalty points granted')
                    ->body("{$points} BiKuBe loyalty points granted to user #{$userId}.")
                    ->send();
            });
    }
}
