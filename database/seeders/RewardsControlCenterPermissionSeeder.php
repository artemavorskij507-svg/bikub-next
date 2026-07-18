<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RewardsControlCenterPermissionSeeder extends Seeder
{
    private const MAP = [
        'owner' => ['rewards.view','rewards.manage','rewards.adjust','rewards.approve','referrals.review','referrals.manage','coupons.manage','benefits.manage','discount_cards.break_glass','notifications.manage'],
        'admin' => ['rewards.view','rewards.manage','rewards.adjust','rewards.approve','referrals.review','referrals.manage','coupons.manage','benefits.manage','notifications.manage'],
        'support' => ['rewards.view','referrals.review'],
        'security_manager' => ['rewards.view','referrals.review'],
    ];
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (self::MAP as $roleName => $permissions) { $role = Role::findOrCreate($roleName, 'web'); foreach ($permissions as $name) $role->givePermissionTo(Permission::findOrCreate($name, 'web')); }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
