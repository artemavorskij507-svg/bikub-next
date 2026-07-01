<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerDocument;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerDocumentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerDocument');
    }

    public function view(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('View:WorkerDocument');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerDocument');
    }

    public function update(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('Update:WorkerDocument');
    }

    public function delete(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('Delete:WorkerDocument');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerDocument');
    }

    public function restore(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('Restore:WorkerDocument');
    }

    public function forceDelete(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('ForceDelete:WorkerDocument');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerDocument');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerDocument');
    }

    public function replicate(AuthUser $authUser, WorkerDocument $workerDocument): bool
    {
        return $authUser->can('Replicate:WorkerDocument');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerDocument');
    }

}