<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PaymentRecord;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentRecordPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PaymentRecord');
    }

    public function view(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('View:PaymentRecord');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PaymentRecord');
    }

    public function update(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('Update:PaymentRecord');
    }

    public function delete(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('Delete:PaymentRecord');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PaymentRecord');
    }

    public function restore(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('Restore:PaymentRecord');
    }

    public function forceDelete(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('ForceDelete:PaymentRecord');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PaymentRecord');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PaymentRecord');
    }

    public function replicate(AuthUser $authUser, PaymentRecord $paymentRecord): bool
    {
        return $authUser->can('Replicate:PaymentRecord');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PaymentRecord');
    }

}