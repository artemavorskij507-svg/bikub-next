<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerProfile;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerProfilePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerProfile');
    }

    public function view(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('View:WorkerProfile');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerProfile');
    }

    public function update(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('Update:WorkerProfile');
    }

    public function delete(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('Delete:WorkerProfile');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerProfile');
    }

    public function restore(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('Restore:WorkerProfile');
    }

    public function forceDelete(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('ForceDelete:WorkerProfile');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerProfile');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerProfile');
    }

    public function replicate(AuthUser $authUser, WorkerProfile $workerProfile): bool
    {
        return $authUser->can('Replicate:WorkerProfile');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerProfile');
    }

}