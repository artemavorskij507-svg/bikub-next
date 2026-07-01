<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PublicSitePage;
use Illuminate\Auth\Access\HandlesAuthorization;

class PublicSitePagePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PublicSitePage');
    }

    public function view(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('View:PublicSitePage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PublicSitePage');
    }

    public function update(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('Update:PublicSitePage');
    }

    public function delete(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('Delete:PublicSitePage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PublicSitePage');
    }

    public function restore(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('Restore:PublicSitePage');
    }

    public function forceDelete(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('ForceDelete:PublicSitePage');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PublicSitePage');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PublicSitePage');
    }

    public function replicate(AuthUser $authUser, PublicSitePage $publicSitePage): bool
    {
        return $authUser->can('Replicate:PublicSitePage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PublicSitePage');
    }

}