<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ServicePage;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServicePagePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ServicePage');
    }

    public function view(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('View:ServicePage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ServicePage');
    }

    public function update(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('Update:ServicePage');
    }

    public function delete(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('Delete:ServicePage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ServicePage');
    }

    public function restore(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('Restore:ServicePage');
    }

    public function forceDelete(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('ForceDelete:ServicePage');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ServicePage');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ServicePage');
    }

    public function replicate(AuthUser $authUser, ServicePage $servicePage): bool
    {
        return $authUser->can('Replicate:ServicePage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ServicePage');
    }

}