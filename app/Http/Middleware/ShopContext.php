<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Shop;

class ShopContext
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        Shop::ensureDefaultShop();

        $user = auth()->user();
        $isAdminLike = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        
        // Non-admin users are locked to their assigned shop (branch)
        if ($user && !$isAdminLike && $user->shop_id) {
            $userShop = Shop::find($user->shop_id);
            
            // If user has assigned shop and it exists, use it (override session)
            if ($userShop) {
                session(['current_shop_id' => $user->shop_id]);
            } else {
                session()->forget('current_shop_id');
                if ($user->shop_id) {
                    $defaultShop = Shop::ensureDefaultShop();
                    if ($defaultShop) {
                        $user->shop_id = $defaultShop->id;
                        $user->save();
                        session(['current_shop_id' => $defaultShop->id]);
                    }
                }
            }
        } else {
            // User doesn't have assigned shop or not logged in
            // If no shop is selected in session, set default shop (for admins/super admins)
            if (!session()->has('current_shop_id')) {
                // Only admins/super admins can access all shops
                if ($isAdminLike) {
                    // Prefer admin's assigned shop (if any), else retail / only shop
                    if ($user && $user->shop_id && Shop::whereKey($user->shop_id)->exists()) {
                        session(['current_shop_id' => $user->shop_id]);
                    } else {
                        $defaultShopId = Shop::preferredSessionShopId();
                        if ($defaultShopId) {
                            session(['current_shop_id' => $defaultShopId]);
                        }
                    }
                }
            }
        }

        // Verify the current shop exists and user has access
        $currentShopId = session('current_shop_id');
        if ($currentShopId) {
            $shop = Shop::find($currentShopId);
            
            if (!$shop) {
                // Shop doesn't exist, reset based on user
                if ($user && $user->shop_id) {
                    $userShop = Shop::find($user->shop_id);
                    if ($userShop) {
                        session(['current_shop_id' => $user->shop_id]);
                    } else {
                        session()->forget('current_shop_id');
                    }
                } else {
                    // For admins, try to get first available shop
                    if ($user && ($user->isSuperAdmin() || $user->hasRole('admin'))) {
                        $defaultShopId = Shop::preferredSessionShopId();
                        if ($defaultShopId) {
                            session(['current_shop_id' => $defaultShopId]);
                        } else {
                            session()->forget('current_shop_id');
                        }
                    } else {
                        session()->forget('current_shop_id');
                    }
                }
            } else {
                // Shop exists - verify user has access
                if ($user && !$isAdminLike) {
                    // Regular users can only access their assigned shop
                    if ($user->shop_id && $user->shop_id != $currentShopId) {
                        // User trying to access different shop - reset to their assigned shop
                        if ($user->shop_id) {
                            $userShop = Shop::find($user->shop_id);
                            if ($userShop) {
                                session(['current_shop_id' => $user->shop_id]);
                            } else {
                                session()->forget('current_shop_id');
                            }
                        } else {
                            session()->forget('current_shop_id');
                        }
                    }
                }
            }
        }

        // Single-shop / single-retail setups: keep session on the retail shop, not main warehouse
        $finalShopId = session('current_shop_id');
        if ($finalShopId && ! Shop::showBranchSwitcher()) {
            $preferredId = Shop::preferredSessionShopId();
            if ($preferredId && (int) $finalShopId !== (int) $preferredId) {
                session(['current_shop_id' => $preferredId]);
            }
        }

        // Make current shop available to all views
        $finalShopId = session('current_shop_id');
        if ($finalShopId) {
            $currentShop = Shop::find($finalShopId);
            if ($currentShop) {
                view()->share('currentShop', $currentShop);
            }
        }

        return $next($request);
    }
}

