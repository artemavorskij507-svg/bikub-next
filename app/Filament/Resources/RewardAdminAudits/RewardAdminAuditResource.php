<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardAdminAudits;

use App\Models\RewardAdminAudit;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class RewardAdminAuditResource extends Resource
{
    protected static ?string $model = RewardAdminAudit::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Audit Log';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    public static function canAccess(): bool { return (bool) auth()->user()?->can('viewAny', RewardAdminAudit::class); }
    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('created_at')->dateTime()->sortable(),TextColumn::make('actor.name')->label('Actor')->searchable(),TextColumn::make('action')->searchable(),TextColumn::make('entity_type')->label('Entity')->toggleable(),TextColumn::make('entity_id')->toggleable(),TextColumn::make('reason_code')->badge(),TextColumn::make('correlation_id')->limit(16)->toggleable()])->filters([Tables\Filters\SelectFilter::make('actor_id')->relationship('actor','name')->label('Actor'),Tables\Filters\SelectFilter::make('action'),Tables\Filters\SelectFilter::make('entity_type'),Filter::make('entity_id')->form([\Filament\Forms\Components\TextInput::make('entity_id')])->query(fn (Builder $query, array $data): Builder => filled($data['entity_id'] ?? null) ? $query->where('entity_id', $data['entity_id']) : $query),Filter::make('created_at')->form([\Filament\Forms\Components\DatePicker::make('from'),\Filament\Forms\Components\DatePicker::make('to')])->query(fn (Builder $query, array $data): Builder => $query->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at','>=',$date))->when($data['to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at','<=',$date)) )])->actions([])->bulkActions([]); }
    public static function getPages(): array { return ['index' => Pages\ListRewardAdminAudits::route('/')]; }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}
