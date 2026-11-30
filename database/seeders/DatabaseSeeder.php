<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenants = [
            'Square Pharma' => 'square',
            'Beximco' => 'beximco',
        ];

        foreach ($tenants as $name => $slug) {
            $apiKey = 'sk_live_'.Str::random(40);

            $tenant = Tenant::create([
                'name' => $name,
                'api_key_hash' => Tenant::hashKey($apiKey),
            ]);

            $tenant->users()->create([
                'name' => "$name Owner",
                'email' => "owner@$slug.test",
                'password' => 'password',
                'role' => 'owner',
            ]);
            
            $tenant->users()->create([
                'name' => "$name Staff",
                'email' => "staff@$slug.test",
                'password' => 'password',
                'role' => 'staff',
            ]);
            
            $tenant->sensors()->create([
                'sensor_uid' => 'fridge-01',
                'name' => "$name Fridge 1",
            ]);

            $this->command->info("$name API key: $apiKey");
        }
    }
}
