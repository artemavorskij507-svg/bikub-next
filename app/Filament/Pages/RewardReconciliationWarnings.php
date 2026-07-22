<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\Rewards\RewardReconciliationService;
use Filament\Pages\Page;

final class RewardReconciliationWarnings extends Page
{
    protected static ?string $navigationLabel = 'Reconciliation warnings';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static ?string $title = 'Reward reconciliation warnings';
    protected string $view = 'filament.pages.reward-reconciliation-warnings';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('rewards.view');
    }

    protected function getViewData(): array
    {
        return ['report' => app(RewardReconciliationService::class)->reconcile()];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }}
