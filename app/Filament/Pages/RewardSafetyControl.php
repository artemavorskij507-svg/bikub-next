<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\Rewards\RewardSafetyControlReadModel;
use Filament\Pages\Page;

final class RewardSafetyControl extends Page
{
    protected static ?string $navigationLabel = 'Safety control';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $title = 'Rewards Safety Control';
    protected string $view = 'filament.pages.reward-safety-control';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('rewards.view');
    }

    protected function getViewData(): array
    {
        return ['control' => app(RewardSafetyControlReadModel::class)->snapshot()];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}
