<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PaymentWebhookEvent;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaymentWebhookEventPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PaymentWebhookEvent');
    }

    public function view(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('View:PaymentWebhookEvent');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PaymentWebhookEvent');
    }

    public function update(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('Update:PaymentWebhookEvent');
    }

    public function delete(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('Delete:PaymentWebhookEvent');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PaymentWebhookEvent');
    }

    public function restore(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('Restore:PaymentWebhookEvent');
    }

    public function forceDelete(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('ForceDelete:PaymentWebhookEvent');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PaymentWebhookEvent');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PaymentWebhookEvent');
    }

    public function replicate(AuthUser $authUser, PaymentWebhookEvent $paymentWebhookEvent): bool
    {
        return $authUser->can('Replicate:PaymentWebhookEvent');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PaymentWebhookEvent');
    }

}