<?php

namespace Database\Seeders;

use Database\Seeders\Admin\CountrySeeder;
use Database\Seeders\Admin\DemoUserSeeder;
use Database\Seeders\Admin\RolePermissionSeeder;
use Database\Seeders\Admin\SuperAdminSeeder;
use Database\Seeders\ProjectManagement\CertificationCategorySeeder;
use Database\Seeders\ProjectManagement\CertificationSeeder;
use Database\Seeders\ProjectManagement\DemoProjectDataSeeder;
use Database\Seeders\ProjectManagement\ProductCategorySeeder;
use Database\Seeders\ProjectManagement\ProjectTaskSeeder;
use Database\Seeders\ProjectManagement\TenderDocumentSeeder;
use Database\Seeders\ProjectManagement\TenderProductSeeder;
use Database\Seeders\ProjectManagement\UnitSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Every seeder here is idempotent, so `db:seed` is safe to re-run.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
            CountrySeeder::class,
            UnitSeeder::class,
            CertificationCategorySeeder::class,
            CertificationSeeder::class,
            ProductCategorySeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                DemoUserSeeder::class,
                DemoProjectDataSeeder::class,
                TenderDocumentSeeder::class,
                TenderProductSeeder::class,
                ProjectTaskSeeder::class,
            ]);
        }
    }
}
