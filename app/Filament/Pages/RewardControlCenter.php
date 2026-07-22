<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use App\Services\Rewards\RewardProgramPolicyResolver;
use Filament\Pages\Page;

final class RewardControlCenter extends Page
{
    protected static ?string $navigationLabel = 'Policy dashboard';
    protected static string|\UnitEnum|null $navigationGroup = 'Rewards';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $title = 'Rewards policy dashboard';
    protected string $view = 'filament.pages.reward-control-center';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('rewards.view');
    }

    protected function getViewData(): array
    {
        $policies = RewardProgramPolicyVersion::query()->latest('version')->get();
        $actorIds = $policies->flatMap(fn (RewardProgramPolicyVersion $policy): array => [
            $policy->created_by,
            $policy->submitted_by,
            $policy->approved_by,
            $policy->activated_by,
            $policy->retired_by,
        ])->filter()->unique()->values();

        return [
            'resolved' => app(RewardProgramPolicyResolver::class)->resolve(),
            'policies' => $policies,
            'actors' => User::query()->whereIn('id', $actorIds)->pluck('name', 'id'),
            'legacy' => config('rewards'),
        ];
    }
}
