<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * All environments: default shipping method and editable content pages.
     * Real products, prices and the admin user are created from the admin panel /
     * `php artisan ilnia:make-admin`, never with fake data.
     */
    public function run(): void
    {
        $this->call(ShippingMethodSeeder::class);
        $this->call(PageSeeder::class);

        // Sample catalog («نمونه») — local development only.
        if (app()->environment('local')) {
            $this->call(DevSampleSeeder::class);
        }
    }
}
