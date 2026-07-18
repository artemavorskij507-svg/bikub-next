<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardAdminAudits;

use App\Models\RewardAdminAudit;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class RewardAdminAuditResource extends Resource
{
    protected static ?string $model = RewardAdminAudit::class;
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static ?string $navigationLabel = 'Audit Log';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    public static function canAccess(): bool { return (bool) auth()->user()?->can('rewards.view'); }
    public static function table(Table $table): Table { return $table->columns([TextColumn::make('created_at')->dateTime()->sortable(),TextColumn::make('actor.name')->label('Actor')->searchable(),TextColumn::make('action')->searchable(),TextColumn::make('entity_type')->label('Entity')->toggleable(),TextColumn::make('entity_id')->toggleable(),TextColumn::make('reason_code')->badge(),TextColumn::make('correlation_id')->limit(16)->toggleable()])->filters([Tables\Filters\SelectFilter::make('action')])->actions([])->bulkActions([]); }
    public static function getPages(): array { return ['index' => Pages\ListRewardAdminAudits::route('/')]; }
}
