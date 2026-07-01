<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerSettlementRule;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerSettlementRulePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerSettlementRule');
    }

    public function view(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('View:WorkerSettlementRule');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerSettlementRule');
    }

    public function update(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('Update:WorkerSettlementRule');
    }

    public function delete(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('Delete:WorkerSettlementRule');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerSettlementRule');
    }

    public function restore(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('Restore:WorkerSettlementRule');
    }

    public function forceDelete(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('ForceDelete:WorkerSettlementRule');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerSettlementRule');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerSettlementRule');
    }

    public function replicate(AuthUser $authUser, WorkerSettlementRule $workerSettlementRule): bool
    {
        return $authUser->can('Replicate:WorkerSettlementRule');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerSettlementRule');
    }

}