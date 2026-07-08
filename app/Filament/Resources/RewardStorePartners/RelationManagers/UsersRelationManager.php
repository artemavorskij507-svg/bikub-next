<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardStorePartners\RelationManagers;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Links existing Users to a RewardStorePartner (no new user creation).
 *
 * No-fake: this manager only manages access/role. It grants NO money,
 * NO payout, NO wallet, and NO automatic redemption. Actual redemption
 * is gated later by R2C3 (POST route + canRedeemForPartner check).
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Linked users';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Auth::user()?->hasAnyRole(['owner', 'admin', 'support', 'security_manager']) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('role')
                ->label('Role')
                ->options([
                    'owner' => 'Owner',
                    'operator' => 'Operator',
                    'viewer' => 'Viewer',
                ])
                ->default('viewer')
                ->required(),
            Select::make('status')
                ->label('Status')
                ->options([
                    'active' => 'Active',
                    'paused' => 'Paused',
                    'revoked' => 'Revoked',
                ])
                ->default('active')
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('pivot.role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'owner' => 'Owner',
                        'operator' => 'Operator',
                        'viewer' => 'Viewer',
                        default => (string) $state,
                    }),
                TextColumn::make('pivot.status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success',
                        'paused' => 'warning',
                        'revoked' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('pivot.created_at')
                    ->label('Linked at')
                    ->since()
                    ->toggleable(),
            ])
            ->defaultSort('pivot.created_at', 'desc')
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'email'])
                    ->label('Link user')
                    ->form([
                        Select::make('recordId')
                            ->label('User')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $q) => User::where('name', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->limit(50)
                                ->pluck('name', 'id'))
                            ->getOptionLabelUsing(fn ($value) => User::find($value)?->name ?? 'Unknown')
                            ->required(),
                        Select::make('role')
                            ->label('Role')
                            ->options([
                                'owner' => 'Owner',
                                'operator' => 'Operator',
                                'viewer' => 'Viewer',
                            ])
                            ->default('viewer')
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'paused' => 'Paused',
                                'revoked' => 'Revoked',
                            ])
                            ->default('active')
                            ->required(),
                    ])
                    ->after(function (Model $record, array $data): void {
                        // Ensure pivot fields are persisted (defensive; AttachAction
                        // already writes withPivot columns when present).
                        $record->pivot?->update([
                            'role' => $data['role'] ?? 'viewer',
                            'status' => $data['status'] ?? 'active',
                        ]);
                    }),
            ])
            ->recordActions([
                Action::make('editLink')
                    ->label('Edit link')
                    ->icon('heroicon-o-pencil-square')
                    ->form([
                        Select::make('role')
                            ->label('Role')
                            ->options([
                                'owner' => 'Owner',
                                'operator' => 'Operator',
                                'viewer' => 'Viewer',
                            ])
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'paused' => 'Paused',
                                'revoked' => 'Revoked',
                            ])
                            ->required(),
                    ])
                    ->fillForm(fn (Model $record): array => [
                        'role' => $record->pivot?->role ?? 'viewer',
                        'status' => $record->pivot?->status ?? 'active',
                    ])
                    ->action(function (Model $record, array $data): void {
                        $record->pivot?->update([
                            'role' => $data['role'],
                            'status' => $data['status'],
                        ]);
                    }),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Model $record): void {
                        $record->pivot?->update(['status' => 'revoked']);
                    }),
                DetachAction::make()
                    ->label('Unlink')
                    ->requiresConfirmation(),
            ])
            ->bulkActions([]);
    }
}
