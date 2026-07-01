<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WorkerPayoutReview;
use Illuminate\Auth\Access\HandlesAuthorization;

class WorkerPayoutReviewPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WorkerPayoutReview');
    }

    public function view(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('View:WorkerPayoutReview');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WorkerPayoutReview');
    }

    public function update(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('Update:WorkerPayoutReview');
    }

    public function delete(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('Delete:WorkerPayoutReview');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WorkerPayoutReview');
    }

    public function restore(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('Restore:WorkerPayoutReview');
    }

    public function forceDelete(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('ForceDelete:WorkerPayoutReview');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WorkerPayoutReview');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WorkerPayoutReview');
    }

    public function replicate(AuthUser $authUser, WorkerPayoutReview $workerPayoutReview): bool
    {
        return $authUser->can('Replicate:WorkerPayoutReview');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WorkerPayoutReview');
    }

}