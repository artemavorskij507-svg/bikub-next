<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BillingDocument;
use Illuminate\Auth\Access\HandlesAuthorization;

class BillingDocumentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BillingDocument');
    }

    public function view(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('View:BillingDocument');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BillingDocument');
    }

    public function update(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('Update:BillingDocument');
    }

    public function delete(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('Delete:BillingDocument');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BillingDocument');
    }

    public function restore(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('Restore:BillingDocument');
    }

    public function forceDelete(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('ForceDelete:BillingDocument');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BillingDocument');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BillingDocument');
    }

    public function replicate(AuthUser $authUser, BillingDocument $billingDocument): bool
    {
        return $authUser->can('Replicate:BillingDocument');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BillingDocument');
    }

}