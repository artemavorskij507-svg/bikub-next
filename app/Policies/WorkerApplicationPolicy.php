<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerApplication;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerApplicationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerApplication');
    }

    public function view(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('View:WorkerApplication');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerApplication');
    }

    public function update(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('Update:WorkerApplication');
    }

    public function delete(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('Delete:WorkerApplication');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerApplication');
    }

    public function restore(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('Restore:WorkerApplication');
    }

    public function forceDelete(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('ForceDelete:WorkerApplication');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerApplication');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerApplication');
    }

    public function replicate(AuthUser $authUser, WorkerApplication $workerApplication): bool
    {
        return $authUser->can('Replicate:WorkerApplication');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerApplication');
    }

}