<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\RewardGrantReversal;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemption;
use App\Models\User;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Hidden drill-down surface. It is NOT registered in the navigation; it is
 * reached only via deep-link (?user_id=) from the Customers tab. Read-only.
 */
final class RewardCustomerDetail extends Page
{
    protected static ?string $navigationLabel = null;
    protected static ?string $title = 'Customer rewards detail';
    protected static ?string $slug = 'rewards-customer-detail';
    protected string $view = 'filament.pages.reward-customer-detail';

    #[Url]
    public int $userId = 0;

    public ?User $customer = null;
    public ?RewardLoyaltyBalance $balance = null;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('rewards.view');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->customer = User::query()->findOrFail($this->userId);
        $this->balance = RewardLoyaltyBalance::query()->where('user_id', $this->userId)->first();

        $this->data = [
            'grants' => \App\Models\RewardCompletedOrderGrant::query()->with('order')
                ->where('user_id', $this->userId)->latest()->get(),
            'ledger' => RewardPointLedger::query()->where('user_id', $this->userId)->latest()->limit(100)->get(),
            'redemptions' => RewardPointRedemption::query()->with('order')
                ->where('user_id', $this->userId)->latest()->get(),
            'reversals' => RewardGrantReversal::query()->where('user_id', $this->userId)->latest()->get(),
        ];
    }
}
