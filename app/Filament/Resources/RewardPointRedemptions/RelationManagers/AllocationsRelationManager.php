<?php

declare(strict_types=1);

namespace App\Filament\Resources\RewardPointRedemptions\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class AllocationsRelationManager extends RelationManager
{
    protected static string $relationship = 'allocations';
    protected static ?string $title = 'FEFO grant allocations';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('sequence')->label('FEFO sequence')->numeric()->sortable(),
            TextColumn::make('grant.uuid')->label('Grant')->limit(12)->tooltip(fn ($state) => $state),
            TextColumn::make('points_allocated')->label('Points')->numeric(),
            TextColumn::make('grant.expires_at')->label('Grant expiry')->dateTime()->sortable(),
            TextColumn::make('grant.state')->label('Grant state')->badge(),
            TextColumn::make('allocation_key')->label('Allocation key')->limit(16)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')->label('Allocated at')->dateTime(),
        ])->defaultSort('sequence')->headerActions([])->recordActions([])->toolbarActions([]);
    }
}
