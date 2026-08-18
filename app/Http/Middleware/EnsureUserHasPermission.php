<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403, 'Unauthorized');
        }

        // If user is an admin or super admin, always allow access
        if ($user->hasRole(User::ROLE_ADMIN)) {
            return $next($request);
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return $next($request);
        }

        $permission = strtolower(trim($permission));

        // OR logic: permission:sales.read|inventory.read
        if (str_contains($permission, '|')) {
            foreach (explode('|', $permission) as $perm) {
                $perm = strtolower(trim($perm));
                if ($perm !== '' && $this->userHasSinglePermission($user, $perm)) {
                    return $next($request);
                }
            }
            abort(403, 'You do not have the required permission.');
        }

        if (!$this->userHasSinglePermission($user, $permission)) {
            abort(403, 'You do not have the required permission.');
        }

        return $next($request);
    }

    protected function userHasSinglePermission($user, string $permission): bool
    {
        // Support module.action format, e.g., inventory.create
        if (strpos($permission, '.') !== false) {
            [$module, $action] = explode('.', $permission, 2);
            if (method_exists($user, 'hasModulePermission') && $user->hasModulePermission($module, $action)) {
                return true;
            }

            // POS staff: same idea as `level:1,2` — they use the till even when `sal_read` was left off on the user form.
            if ($module === 'sales' && in_array($action, ['read', 'create'], true) && method_exists($user, 'canUsePosCounter') && $user->canUsePosCounter()) {
                return true;
            }

            return false;
        }

        $map = [
            'create' => 'can_create',
            'read' => 'can_read',
            'update' => 'can_update',
            'delete' => 'can_delete',
        ];
        $key = $map[$permission] ?? null;
        if ($key && (bool) ($user->{$key} ?? false)) {
            return true;
        }

        return false;
    }
}
