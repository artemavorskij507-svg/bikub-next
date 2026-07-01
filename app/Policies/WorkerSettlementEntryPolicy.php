<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerSettlementEntry;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerSettlementEntryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerSettlementEntry');
    }

    public function view(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('View:WorkerSettlementEntry');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerSettlementEntry');
    }

    public function update(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('Update:WorkerSettlementEntry');
    }

    public function delete(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('Delete:WorkerSettlementEntry');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerSettlementEntry');
    }

    public function restore(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('Restore:WorkerSettlementEntry');
    }

    public function forceDelete(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('ForceDelete:WorkerSettlementEntry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerSettlementEntry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerSettlementEntry');
    }

    public function replicate(AuthUser $authUser, WorkerSettlementEntry $workerSettlementEntry): bool
    {
        return $authUser->can('Replicate:WorkerSettlementEntry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerSettlementEntry');
    }

}