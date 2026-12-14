<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EcommerceCmsPolicy
{
    use HandlesAuthorization;

    public function manage(User $user): bool
    {
        $permission = Permission::where('name', 'ecommerce_cms_manage')->first()
            ?? Permission::where('name', 'Store_settings_view')->first();

        if (! $permission) {
            return false;
        }

        return $user->hasRole($permission->roles);
    }
}
