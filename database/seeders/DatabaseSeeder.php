<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use App\Models\AdminSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Vendor
        $vendor = User::create([
            'name' => 'Vendor User',
            'email' => 'vendor@test.com',
            'password' => Hash::make('password'),
            'role' => 'vendor',
            'stripe_account_id' => 'acct_12345fake', // Placeholder: Update with real ID for testing
            'stripe_account_enabled' => true,
        ]);

        // Customer
        User::create([
            'name' => 'Customer User',
            'email' => 'customer@test.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'stripe_customer_id' => 'cus_12345fake', // Placeholder: Update with real ID for testing
        ]);

        // Products
        Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Laptop',
            'price' => 1000.00,
        ]);

        Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Phone',
            'price' => 500.00,
        ]);

         // Admin Settings
         AdminSetting::create(['key' => 'commission_percent', 'value' => '2']);
    }
}
