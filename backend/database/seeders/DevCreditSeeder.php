<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Services\CreditService;
use Illuminate\Database\Seeder;

class DevCreditSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Organization::all() as $organization) {
            app(CreditService::class)->grant($organization, 5000, 'اعتبار محیط توسعه', 'dev-credit-'.$organization->id);
        }
    }
}
