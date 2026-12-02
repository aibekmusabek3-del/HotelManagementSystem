<?php
namespace App\Policies;
use App\Models\User;
class AccessPolicy {
    public function permission(User $user, string $permission): bool { return $user->is_active && $user->hasAccess($permission); }
}
