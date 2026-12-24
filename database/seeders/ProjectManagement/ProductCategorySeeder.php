<?php

namespace Database\Seeders\ProjectManagement;

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Models\Admin\Company;
use Illuminate\Database\Seeder;

/**
 * Back-fills the product-category starter set into every company that exists
 * (owner, 2026-11-03; ARCHITECTURE.md §9.14) — the first seeded master that is
 * kept per company. A company created later gets the set from
 * `Admin\CreateCompanyCommand` instead, so on a fresh install, where no company
 * exists yet, this adds nothing.
 *
 * **Idempotent and additive**, as `UnitSeeder`: a starter category whose code
 * or name is already taken in the company — a deleted one included, ignoring
 * case — is skipped ({@see AddProductCategoryStarterSetCommand}). Deleted
 * companies are left alone. Seeder rows are console writes, so they are not
 * audited (§9.3).
 */
class ProductCategorySeeder extends Seeder
{
    public function run(AddProductCategoryStarterSetCommand $starterSet): void
    {
        Company::query()->each(fn (Company $company) => $starterSet->handle($company));
    }
}
