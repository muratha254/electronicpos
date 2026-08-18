<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shop;

class ShopSwitchController extends Controller
{
    /**
     * Switch the current shop context
     */
    public function switch(Request $request, $shopId)
    {
        $shop = Shop::find($shopId);
        
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found'
            ], 404);
        }

        // Check if user has access to this shop
        $user = auth()->user();
        
        // Super admins and admins can access all shops
        // Regular users can only access their assigned shop
        if (!$user->isSuperAdmin() && !$user->hasRole('admin')) {
            if ($user->shop_id && $user->shop_id != $shopId) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this shop'
                ], 403);
            }
        }

        // Set the shop in session
        session(['current_shop_id' => $shopId]);

        return response()->json([
            'success' => true,
            'message' => 'Shop switched successfully',
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->shop_name,
                'code' => $shop->shop_code
            ]
        ]);
    }

    /**
     * Get current shop
     */
    public function current()
    {
        $shopId = session('current_shop_id');
        
        if (!$shopId) {
            return response()->json([
                'success' => false,
                'message' => 'No shop selected'
            ], 404);
        }

        $shop = Shop::find($shopId);
        
        if (!$shop) {
            return response()->json([
                'success' => false,
                'message' => 'Shop not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'shop' => [
                'id' => $shop->id,
                'name' => $shop->shop_name,
                'code' => $shop->shop_code
            ]
        ]);
    }

    /**
     * Get list of available shops for current user
     */
    public function available()
    {
        $user = auth()->user();
        
        // Super admins and admins can see all shops
        if ($user->isSuperAdmin() || $user->hasRole('admin')) {
            $shops = Shop::orderBy('shop_name')->get();
        } else {
            // Regular users can only see their assigned shop
            if ($user->shop_id) {
                $shops = Shop::where('id', $user->shop_id)->get();
            } else {
                $shops = collect([]);
            }
        }

        return response()->json([
            'success' => true,
            'shops' => $shops->map(function ($shop) {
                return [
                    'id' => $shop->id,
                    'name' => $shop->shop_name,
                    'code' => $shop->shop_code
                ];
            })
        ]);
    }
}









