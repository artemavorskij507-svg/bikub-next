<?php

namespace App\Policies;

use App\Models\ApiKey;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ApiKeyPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('admin.system.view');
    }

    public function view(AuthUser $authUser, ApiKey $apiKey): bool
    {
        return $authUser->can('admin.system.view');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('admin.system.manage');
    }

    public function update(AuthUser $authUser, ApiKey $apiKey): bool
    {
        return $authUser->can('admin.system.manage');
    }

    public function delete(AuthUser $authUser, ApiKey $apiKey): bool
    {
        return $authUser->can('admin.system.manage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('admin.system.manage');
    }

    public function restore(AuthUser $authUser, ApiKey $apiKey): bool
    {
        return $authUser->can('admin.system.manage');
    }

    public function forceDelete(AuthUser $authUser, ApiKey $apiKey): bool
    {
        return $authUser->can('admin.system.manage');
    }
}
