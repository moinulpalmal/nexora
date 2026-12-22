<?php

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCategory;
use App\Models\ProjectManagement\TenderType;
use App\Models\ProjectManagement\VerificationItem;
use Database\Seeders\ProjectManagement\DemoProjectDataSeeder;
use Illuminate\Database\Eloquent\Model;

/*
|--------------------------------------------------------------------------
| Projects → Settings demo data
|--------------------------------------------------------------------------
|
| `DemoProjectDataSeeder` fills the setup lists with invented rows outside
| production (owner, 2026-12-22). It is idempotent and additive like
| `UnitSeeder`, and writes each company's rows with an explicit company id.
|
*/

/**
 * @param  class-string<Model>  $model
 */
function demoRowCount(string $model, ?Company $company = null): int
{
    $query = $model::query()->withoutGlobalScopes();

    return $company === null ? $query->count() : $query->where('company_id', $company->id)->count();
}

test('every company gets its own full set and the group-wide lists are filled once', function () {
    [$first, $second] = Company::factory()->count(2)->create();

    $this->seed(DemoProjectDataSeeder::class);

    expect(demoRowCount(SupplierCategory::class))->toBe(count(DemoProjectDataSeeder::SUPPLIER_CATEGORIES))
        ->and(demoRowCount(TenderType::class))->toBe(count(DemoProjectDataSeeder::TENDER_TYPES));

    foreach ([$first, $second] as $company) {
        expect(demoRowCount(ProductCategory::class, $company))->toBe(count(AddProductCategoryStarterSetCommand::STARTER))
            ->and(demoRowCount(Client::class, $company))->toBe(count(DemoProjectDataSeeder::CLIENTS))
            ->and(demoRowCount(Product::class, $company))->toBe(count(DemoProjectDataSeeder::PRODUCTS))
            ->and(demoRowCount(Supplier::class, $company))->toBe(count(DemoProjectDataSeeder::SUPPLIERS))
            ->and(demoRowCount(VerificationItem::class, $company))->toBe(count(DemoProjectDataSeeder::VERIFICATION_ITEMS));
    }
});

test('each product sits in an active category of its own company and each supplier in an active supplier category', function () {
    [$first, $second] = Company::factory()->count(2)->create();

    $this->seed(DemoProjectDataSeeder::class);

    foreach ([$first, $second] as $company) {
        Product::query()->withoutGlobalScopes()->where('company_id', $company->id)->get()->each(function (Product $product) use ($company): void {
            $category = ProductCategory::query()->withoutGlobalScopes()->findOrFail($product->product_category_id);

            expect($category->company_id)->toBe($company->id)
                ->and($category->status)->toBe(RecordStatus::Active);
        });
    }

    Supplier::query()->withoutGlobalScopes()->get()->each(function (Supplier $supplier): void {
        expect(SupplierCategory::query()->findOrFail($supplier->supplier_category_id)->status)->toBe(RecordStatus::Active);
    });
});

test('a few rows are inactive and the rest are active', function () {
    Company::factory()->create();

    $this->seed(DemoProjectDataSeeder::class);

    foreach ([Client::class, Product::class, Supplier::class, SupplierCategory::class, TenderType::class, VerificationItem::class] as $model) {
        $inactive = $model::query()->withoutGlobalScopes()->where('status', RecordStatus::Inactive->value)->count();

        expect($inactive)->toBeGreaterThan(0)
            ->and($inactive)->toBeLessThan(demoRowCount($model));
    }
});

test('running it again adds nothing', function () {
    Company::factory()->create();

    $this->seed(DemoProjectDataSeeder::class);

    $counts = fn (): array => collect([SupplierCategory::class, TenderType::class, ProductCategory::class, Client::class, Product::class, Supplier::class, VerificationItem::class])
        ->map(fn (string $model): int => demoRowCount($model))
        ->all();
    $before = $counts();

    $this->seed(DemoProjectDataSeeder::class);

    expect($counts())->toBe($before);
});

test('an edited row is not overwritten and a deleted row keeps its code and name reserved', function () {
    $company = Company::factory()->create();
    $firstClient = DemoProjectDataSeeder::CLIENTS[0];
    $secondClient = DemoProjectDataSeeder::CLIENTS[1];

    $this->seed(DemoProjectDataSeeder::class);

    Client::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('code', $firstClient['code'])->update(['name' => 'Renamed client']);
    Client::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('code', $secondClient['code'])->delete();

    $this->seed(DemoProjectDataSeeder::class);

    $clients = Client::query()->withoutGlobalScopes()->where('company_id', $company->id);

    expect((clone $clients)->where('code', $firstClient['code'])->sole()->name)->toBe('Renamed client')
        ->and((clone $clients)->where('name', $firstClient['name'])->exists())->toBeFalse()
        ->and((clone $clients)->where('code', $secondClient['code'])->count())->toBe(1)
        ->and($clients->count())->toBe(count(DemoProjectDataSeeder::CLIENTS));
});

test('without a company only the group-wide lists are filled', function () {
    $this->seed(DemoProjectDataSeeder::class);

    expect(demoRowCount(SupplierCategory::class))->toBe(count(DemoProjectDataSeeder::SUPPLIER_CATEGORIES))
        ->and(demoRowCount(TenderType::class))->toBe(count(DemoProjectDataSeeder::TENDER_TYPES))
        ->and(demoRowCount(Client::class))->toBe(0)
        ->and(demoRowCount(Product::class))->toBe(0)
        ->and(demoRowCount(Supplier::class))->toBe(0)
        ->and(demoRowCount(VerificationItem::class))->toBe(0);
});

test('a product is skipped, not misfiled, when its category is inactive', function () {
    $company = Company::factory()->create();

    app(AddProductCategoryStarterSetCommand::class)->handle($company);
    ProductCategory::query()->withoutGlobalScopes()->where('company_id', $company->id)->where('code', 'STAT')->update(['status' => RecordStatus::Inactive->value]);

    $this->seed(DemoProjectDataSeeder::class);

    $products = Product::query()->withoutGlobalScopes()->where('company_id', $company->id);

    expect((clone $products)->where('code', 'PRD-001')->exists())->toBeFalse()
        ->and($products->count())->toBe(count(DemoProjectDataSeeder::PRODUCTS) - 1);
});

test('the sample values satisfy the same rules the forms enforce', function () {
    $codePattern = '/^[A-Z0-9]+(?:[-_][A-Z0-9]+)*$/';

    foreach ([...DemoProjectDataSeeder::SUPPLIER_CATEGORIES, ...DemoProjectDataSeeder::TENDER_TYPES, ...DemoProjectDataSeeder::CLIENTS, ...DemoProjectDataSeeder::PRODUCTS, ...DemoProjectDataSeeder::SUPPLIERS] as $row) {
        expect($row['code'])->toMatch($codePattern)->and(strlen($row['code']))->toBeLessThanOrEqual(20);
    }

    foreach ([...DemoProjectDataSeeder::CLIENTS, ...DemoProjectDataSeeder::SUPPLIERS] as $row) {
        if (isset($row['phone'])) {
            expect($row['phone'])->toMatch('/^[0-9+()\-\s]*$/');
        }

        if (isset($row['email'])) {
            expect(filter_var($row['email'], FILTER_VALIDATE_EMAIL))->not->toBeFalse();
        }
    }

    foreach (DemoProjectDataSeeder::SUPPLIERS as $supplier) {
        expect($supplier['tin'] ?? '000000000000')->toMatch('/^[0-9]{12}$/')
            ->and($supplier['bin'] ?? '1')->toMatch('/^[0-9]+(?:-[0-9]+)*$/')
            ->and($supplier['bank_account_number'] ?? 'A1')->toMatch('/^[A-Z0-9\-\s]*$/')
            ->and($supplier['bank_routing_number'] ?? '1')->toMatch('/^[0-9]+$/');
    }
});
