<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SeoMetadata;
use Illuminate\Auth\Access\HandlesAuthorization;

class SeoMetadataPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SeoMetadata');
    }

    public function view(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('View:SeoMetadata');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SeoMetadata');
    }

    public function update(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('Update:SeoMetadata');
    }

    public function delete(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('Delete:SeoMetadata');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SeoMetadata');
    }

    public function restore(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('Restore:SeoMetadata');
    }

    public function forceDelete(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('ForceDelete:SeoMetadata');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SeoMetadata');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SeoMetadata');
    }

    public function replicate(AuthUser $authUser, SeoMetadata $seoMetadata): bool
    {
        return $authUser->can('Replicate:SeoMetadata');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SeoMetadata');
    }

}