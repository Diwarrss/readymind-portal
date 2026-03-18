<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('code', 'MX')->first();
        if ($tenant) {
            Customer::updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'email' => 'cliente@readymind.com',
                ],
                [
                    'name' => 'Cliente Demo',
                    'password' => bcrypt('password'),
                ]
            );
        }
    }
}
