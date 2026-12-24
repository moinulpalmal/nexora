<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use Database\Seeders\ProjectManagement\TenderProductSeeder;

/*
|--------------------------------------------------------------------------
| Tender products demo data
|--------------------------------------------------------------------------
|
| `TenderProductSeeder` gives every Upcoming project that has no tender product
| yet two to four invented lines from its own company's active products
| (owner, 2026-12-23). Idempotent and additive; a console write, so each row
| carries an explicit company and project.
|
*/

function seededProducts(Project $project)
{
    return TenderProduct::query()->withoutGlobalScopes()->where('project_id', $project->id)->orderBy('id')->get();
}

function upcomingProjectWithProducts(?Company $company = null, int $products = 3): Project
{
    $company ??= Company::factory()->create();
    Product::factory()->count($products)->create(['company_id' => $company->id]);

    return Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create();
}

beforeEach(function () {
    Unit::factory()->create(['decimal_places' => 0]);
    Unit::factory()->create(['decimal_places' => 3]);
});

test('an upcoming project with products gets two to four lines, priced but for the last', function () {
    $project = upcomingProjectWithProducts();

    $this->seed(TenderProductSeeder::class);

    $lines = seededProducts($project);

    expect($lines->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(4)
        ->and($lines->pluck('unit_price')->last())->toBeNull()
        ->and($lines->slice(0, -1)->every(fn (TenderProduct $line): bool => $line->unit_price !== null))->toBeTrue()
        ->and($lines->every(fn (TenderProduct $line): bool => $line->description !== null && $line->delivery_timeline !== null && (float) $line->quantity > 0))->toBeTrue()
        ->and($lines->pluck('company_id')->unique()->all())->toBe([$project->company_id]);
});

test('every line names a product of the project company, in every company', function () {
    $mine = upcomingProjectWithProducts();
    $theirs = upcomingProjectWithProducts();

    $this->seed(TenderProductSeeder::class);

    foreach ([$mine, $theirs] as $project) {
        $lines = seededProducts($project);
        $companyProducts = Product::query()->withoutGlobalScopes()->where('company_id', $project->company_id)->pluck('id');

        expect($lines)->not->toBeEmpty()
            ->and($lines->every(fn (TenderProduct $line): bool => $companyProducts->contains($line->product_id)))->toBeTrue();
    }
});

test('only active and undeleted products are used', function () {
    $company = Company::factory()->create();
    $inactive = Product::factory()->inactive()->create(['company_id' => $company->id]);
    $deleted = tap(Product::factory()->create(['company_id' => $company->id]))->delete();
    $usable = Product::factory()->create(['company_id' => $company->id]);
    $project = Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create();

    $this->seed(TenderProductSeeder::class);

    $used = seededProducts($project)->pluck('product_id')->unique()->all();

    expect($used)->toBe([$usable->id])
        ->and($used)->not->toContain($inactive->id, $deleted->id);
});

test('quantities keep to the unit decimal places', function () {
    foreach (range(1, 6) as $ignored) {
        upcomingProjectWithProducts();
    }

    $this->seed(TenderProductSeeder::class);

    $lines = TenderProduct::query()->withoutGlobalScopes()->with('unit')->get();

    expect($lines)->not->toBeEmpty();

    foreach ($lines as $line) {
        $decimals = strlen(explode('.', rtrim((string) $line->quantity, '0'))[1] ?? '');

        expect($decimals)->toBeLessThanOrEqual($line->unit->decimal_places);
    }
});

test('a project whose company has no products is skipped', function () {
    $project = Project::factory()->inStage(ProjectStage::Upcoming)->create();
    upcomingProjectWithProducts();

    $this->seed(TenderProductSeeder::class);

    expect(seededProducts($project))->toHaveCount(0);
});

test('nothing is seeded while there is no active unit', function () {
    Unit::query()->delete();
    $project = upcomingProjectWithProducts();

    $this->seed(TenderProductSeeder::class);

    expect(seededProducts($project))->toHaveCount(0);
});

test('other stages, deleted projects and projects with lines are left alone', function () {
    $company = Company::factory()->create();
    Product::factory()->count(3)->create(['company_id' => $company->id]);
    $running = Project::factory()->for($company)->inStage(ProjectStage::Running)->create();
    $deleted = tap(Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create())->delete();
    $started = Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create();
    $own = TenderProduct::factory()->for($started)->create(['description' => 'Own line']);

    $this->seed(TenderProductSeeder::class);

    expect(seededProducts($running))->toHaveCount(0)
        ->and(seededProducts($deleted))->toHaveCount(0)
        ->and(seededProducts($started)->pluck('id')->all())->toBe([$own->id]);
});

test('running it again adds nothing', function () {
    upcomingProjectWithProducts();

    $this->seed(TenderProductSeeder::class);
    $once = TenderProduct::query()->withoutGlobalScopes()->count();
    $this->seed(TenderProductSeeder::class);

    expect($once)->toBeGreaterThanOrEqual(2)
        ->and(TenderProduct::query()->withoutGlobalScopes()->count())->toBe($once);
});

test('it does nothing in production', function () {
    upcomingProjectWithProducts();
    app()->detectEnvironment(fn (): string => 'production');

    (new TenderProductSeeder)->run();

    expect(TenderProduct::query()->withoutGlobalScopes()->count())->toBe(0);
});
