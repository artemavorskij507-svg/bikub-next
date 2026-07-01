<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ServiceScenario;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServiceScenarioPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ServiceScenario');
    }

    public function view(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('View:ServiceScenario');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ServiceScenario');
    }

    public function update(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('Update:ServiceScenario');
    }

    public function delete(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('Delete:ServiceScenario');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ServiceScenario');
    }

    public function restore(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('Restore:ServiceScenario');
    }

    public function forceDelete(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('ForceDelete:ServiceScenario');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ServiceScenario');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ServiceScenario');
    }

    public function replicate(AuthUser $authUser, ServiceScenario $serviceScenario): bool
    {
        return $authUser->can('Replicate:ServiceScenario');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ServiceScenario');
    }

}