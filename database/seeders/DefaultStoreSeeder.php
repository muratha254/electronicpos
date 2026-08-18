<?php

namespace Database\Seeders;

use App\Models\Shop;
use Illuminate\Database\Seeder;

/**
 * Creates the central stock “store” location if none is marked yet.
 * Safe to run multiple times — does nothing if a store already exists.
 */
class DefaultStoreSeeder extends Seeder
{
    public function run(): void
    {
        if (Shop::query()->where('is_main_warehouse', true)->exists()) {
            $this->command?->info('A store (central stock) already exists — skipped.');

            return;
        }

        $byCode = Shop::query()->where('shop_code', 'STORE')->first();
        if ($byCode) {
            Shop::query()->update(['is_main_warehouse' => false]);
            $byCode->is_main_warehouse = true;
            $byCode->save();
            $this->command?->info('Marked existing location "STORE" as central stock (store).');

            return;
        }

        Shop::query()->create([
            'shop_code' => 'STORE',
            'shop_name' => 'Main store',
            'address' => null,
            'phone' => null,
            'email' => null,
            'is_main_warehouse' => true,
        ]);

        $this->command?->info('Created "Main store" (code STORE) as central stock.');
    }
}
