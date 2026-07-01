<?php

namespace App\Filament\Resources\ApiKeys;

use App\Filament\Resources\ApiKeys\Pages\CreateApiKey;
use App\Filament\Resources\ApiKeys\Pages\EditApiKey;
use App\Filament\Resources\ApiKeys\Pages\ListApiKeys;
use App\Filament\Resources\ApiKeys\Pages\ViewApiKey;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApiKeyResource extends Resource
{
    protected static ?string $model = ApiKey::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'API Keys';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('admin.system.view') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('API key')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255),

                    Select::make('owner_type')
                        ->label('Owner type')
                        ->options([
                            'user' => 'User',
                            'partner' => 'Partner',
                            'service' => 'Service',
                        ])
                        ->required()
                        ->disabled(fn (?ApiKey $record) => $record !== null),

                    TextInput::make('owner_id')
                        ->label('Owner ID')
                        ->numeric()
                        ->disabled(fn (?ApiKey $record) => $record !== null),

                    Select::make('is_live')
                        ->label('Environment')
                        ->options([
                            0 => 'Test',
                            1 => 'Live',
                        ])
                        ->default(0)
                        ->required()
                        ->disabled(fn (?ApiKey $record) => $record !== null),

                    TagsInput::make('scopes')
                        ->label('Scopes')
                        ->helperText('Assign scopes to this key. Cannot be edited without rotation.')
                        ->disabled(fn (?ApiKey $record) => $record !== null)
                        ->columnSpanFull(),

                    DateTimePicker::make('expires_at')
                        ->label('Expires at')
                        ->helperText('Leave empty for no expiration.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->persistFiltersInSession()
            ->persistSortInSession()
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('key_prefix')
                    ->label('Key prefix')
                    ->copyable()
                    ->fontFamily('mono'),

                TextColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(fn (ApiKey $record) => app(ApiKeyService::class)->getStatus($record))
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success',
                        'expired' => 'warning',
                        'revoked' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('owner_type')
                    ->label('Owner type')
                    ->sortable(),

                TextColumn::make('owner_id')
                    ->label('Owner ID')
                    ->sortable(),

                TextColumn::make('scopes')
                    ->label('Scopes')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : $state)
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('last_used_at')
                    ->label('Last used')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('expires_at')
                    ->label('Expires at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('revoked_at')
                    ->label('Revoked at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'expired' => 'Expired',
                        'revoked' => 'Revoked',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'active' => $query->whereNull('revoked_at')
                                ->where(function (Builder $q) {
                                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                                }),
                            'expired' => $query->whereNull('revoked_at')->where('expires_at', '<=', now()),
                            'revoked' => $query->whereNotNull('revoked_at'),
                            default => $query,
                        };
                    }),

                SelectFilter::make('owner_type')
                    ->options([
                        'user' => 'User',
                        'partner' => 'Partner',
                        'service' => 'Service',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('rotate')
                    ->label('Rotate')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Rotate API key')
                    ->modalDescription('The current key will be revoked immediately and a new key issued in its place. Copy the new key now, it will not be shown again.')
                    ->visible(fn (ApiKey $record) => app(ApiKeyService::class)->isActive($record))
                    ->action(function (ApiKey $record) {
                        $result = app(ApiKeyService::class)->rotate($record);

                        Notification::make()
                            ->title('API key rotated')
                            ->body('New key for "'.$record->name.'": '.$result['api_key'].' Copy it now, it will not be shown again.')
                            ->success()
                            ->persistent()
                            ->send();
                    }),

                Action::make('revoke')
                    ->label('Revoke')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revoke API key')
                    ->modalDescription('This action cannot be undone. The key will be disabled immediately.')
                    ->visible(fn (ApiKey $record) => app(ApiKeyService::class)->isActive($record))
                    ->action(function (ApiKey $record) {
                        app(ApiKeyService::class)->revoke($record);

                        Notification::make()
                            ->title('API key revoked')
                            ->success()
                            ->send();
                    }),

                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApiKeys::route('/'),
            'create' => CreateApiKey::route('/create'),
            'view' => ViewApiKey::route('/{record}'),
            'edit' => EditApiKey::route('/{record}/edit'),
        ];
    }
}
