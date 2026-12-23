<?php

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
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

test('every Management stage list gets projects, each with a company manager and a generated code', function () {
    $company = Company::factory()->create(['short_code' => 'DEMO']);
    $manager = Employee::factory()->create(['company_id' => $company->id]);

    $this->seed(DemoProjectDataSeeder::class);

    $projects = Project::query()->withoutGlobalScopes()->where('company_id', $company->id);

    expect((clone $projects)->count())->toBe(count(DemoProjectDataSeeder::PROJECTS));

    foreach (ProjectStage::cases() as $stage) {
        expect((clone $projects)->where('stage', $stage->value)->count())->toBeGreaterThanOrEqual(3);
    }

    $year = now()->year;

    expect((clone $projects)->pluck('manager_employee_id')->unique()->all())->toBe([$manager->id])
        ->and((clone $projects)->orderBy('id')->first()->code)->toBe("DEMO-PRJ-{$year}-0001")
        ->and((clone $projects)->pluck('code')->unique()->count())->toBe(count(DemoProjectDataSeeder::PROJECTS))
        ->and((clone $projects)->onlyTrashed()->count())->toBe(1)
        ->and((clone $projects)->where('status', RecordStatus::Inactive->value)->count())->toBeGreaterThan(0);
});

test('a project is not seeded when the company has no active employee to manage it', function () {
    $company = Company::factory()->create();
    Employee::factory()->inactive()->create(['company_id' => $company->id]);

    $this->seed(DemoProjectDataSeeder::class);

    expect(demoRowCount(Project::class, $company))->toBe(0);
});

test('seeding projects again adds none and the next number continues after them', function () {
    $company = Company::factory()->create(['short_code' => 'DEMO']);
    Employee::factory()->create(['company_id' => $company->id]);

    $this->seed(DemoProjectDataSeeder::class);
    $this->seed(DemoProjectDataSeeder::class);

    expect(demoRowCount(Project::class, $company))->toBe(count(DemoProjectDataSeeder::PROJECTS));

    $last = Project::query()->withoutGlobalScopes()->where('company_id', $company->id)->orderByDesc('id')->first();

    expect($last->code)->toBe(sprintf('DEMO-PRJ-%d-%04d', now()->year, count(DemoProjectDataSeeder::PROJECTS)));
});

test('every demo project names a client and tender type the seeder also creates', function () {
    $clientCodes = array_column(DemoProjectDataSeeder::CLIENTS, 'code');
    $inactiveClients = array_column(array_filter(DemoProjectDataSeeder::CLIENTS, fn (array $row): bool => ($row['status'] ?? 'A') === 'I'), 'code');
    $tenderCodes = array_column(array_filter(DemoProjectDataSeeder::TENDER_TYPES, fn (array $row): bool => ($row['status'] ?? 'A') === 'A'), 'code');

    foreach (DemoProjectDataSeeder::PROJECTS as $project) {
        expect($clientCodes)->toContain($project['client'])
            ->and($inactiveClients)->not->toContain($project['client']);

        if (isset($project['tender'])) {
            expect($tenderCodes)->toContain($project['tender']);
        }

        if (isset($project['start'], $project['end'])) {
            expect($project['end'])->toBeGreaterThanOrEqual($project['start']);
        }
    }
});

test('a tendered demo project has the three fields a tender type requires', function () {
    $company = Company::factory()->create();
    Employee::factory()->for($company)->create();

    $this->seed(DemoProjectDataSeeder::class);

    $tendered = Project::query()->withoutGlobalScopes()->whereNotNull('tender_type_id')->get();

    expect($tendered)->not->toBeEmpty();

    $tendered->each(fn (Project $project) => expect($project->tender_security_amount)->not->toBeNull()
        ->and($project->tender_submission_at)->not->toBeNull()
        ->and($project->tender_description)->not->toBeNull());
});

test('demo teams never hold the manager, a duplicate or a deleted project, and are not refilled', function () {
    $company = Company::factory()->create();
    Employee::factory()->for($company)->count(4)->create();

    $this->seed(DemoProjectDataSeeder::class);

    $teams = ProjectMember::query()->withoutGlobalScopes()->where('company_id', $company->id);

    expect((clone $teams)->count())->toBeGreaterThan(0)
        ->and((clone $teams)->pluck('role')->unique()->diff(DemoProjectDataSeeder::TEAM_ROLES)->all())->toBe([]);

    foreach (Project::query()->withoutGlobalScopes()->where('company_id', $company->id)->get() as $project) {
        $members = ProjectMember::query()->withoutGlobalScopes()->where('project_id', $project->id)->pluck('employee_id');

        expect($members->contains($project->manager_employee_id))->toBeFalse()
            ->and($members->unique()->count())->toBe($members->count())
            ->and($project->trashed() ? $members->count() : 0)->toBe(0);
    }

    $before = (clone $teams)->count();
    $this->seed(DemoProjectDataSeeder::class);

    expect((clone $teams)->count())->toBe($before);
});
