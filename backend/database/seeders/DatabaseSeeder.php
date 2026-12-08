<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            PlanSeeder::class,
            ToolRegistrySeeder::class,
            WorkflowTemplateSeeder::class,
            FeatureFlagSeeder::class,
            AiCatalogSeeder::class,
            PaymentCardSeeder::class,
            BrandMockupTemplateSeeder::class,
            AdminSeeder::class,
        ]);
    }
}
