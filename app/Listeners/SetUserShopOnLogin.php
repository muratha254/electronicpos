<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use App\Models\Shop;

class SetUserShopOnLogin
{
    /**
     * Handle the event.
     *
     * @param  \Illuminate\Auth\Events\Login  $event
     * @return void
     */
    public function handle(Login $event)
    {
        $user = $event->user;
        
        // If user has an assigned shop, set it as current shop
        if ($user && $user->shop_id) {
            $shop = Shop::find($user->shop_id);
            
            if ($shop) {
                // Set user's assigned shop as current shop
                session(['current_shop_id' => $user->shop_id]);
            } else {
                // User's assigned shop doesn't exist - clear session
                session()->forget('current_shop_id');
            }
        } else {
            // User doesn't have assigned shop
            // For admins/super admins, set first available shop
            if ($user && ($user->isSuperAdmin() || $user->hasRole('admin'))) {
                $defaultShop = Shop::first();
                if ($defaultShop) {
                    session(['current_shop_id' => $defaultShop->id]);
                } else {
                    session()->forget('current_shop_id');
                }
            } else {
                // Regular users without assigned shop - clear session
                session()->forget('current_shop_id');
            }
        }
    }
}









