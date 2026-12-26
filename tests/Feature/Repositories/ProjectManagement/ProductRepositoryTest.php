<?php

use App\Models\Admin\Company;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Repositories\ProjectManagement\ProductRepository;

/*
|--------------------------------------------------------------------------
| The products repository, against the database
|--------------------------------------------------------------------------
|
| `searchInCategory` is what the tender product dialog's second combobox reads
| (owner, 2026-12-26). What a mocked repository cannot prove: that the search is
| really confined to the selected company (ARCHITECTURE.md §9.10), that a typed
| wildcard is really a literal on both drivers (§8.6), and that the cap really
| holds.
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->category = ProductCategory::factory()->create(['company_id' => $this->company->id]);
    $this->products = app(ProductRepository::class);
});

/** A product of the test's company and category unless told otherwise. */
function aProduct(array $attributes = []): Product
{
    return Product::factory()->create([
        'company_id' => test()->company->id,
        'product_category_id' => test()->category->id,
        ...$attributes,
    ]);
}

test('it returns the category active products in name order', function () {
    $zinc = aProduct(['name' => 'Zinc sheet']);
    $allen = aProduct(['name' => 'Allen key']);

    expect(test()->products->searchInCategory(test()->category->id, '')->pluck('id')->all())
        ->toBe([$allen->id, $zinc->id]);
});

test('it leaves out an inactive, a deleted, another category and another company row', function () {
    aProduct(['name' => 'Kept']);
    aProduct(['name' => 'Inactive', 'status' => 'I']);
    aProduct(['name' => 'Deleted'])->delete();
    aProduct(['name' => 'Other category', 'product_category_id' => ProductCategory::factory()->create(['company_id' => test()->company->id])->id]);

    $foreign = ProductCategory::factory()->create(['company_id' => test()->other->id]);
    Product::factory()->create(['company_id' => test()->other->id, 'product_category_id' => $foreign->id, 'name' => 'Other company']);

    expect(test()->products->searchInCategory(test()->category->id, '')->pluck('name')->all())->toBe(['Kept']);
});

test('the search is confined to the selected company even when the category is another company', function () {
    $foreign = ProductCategory::factory()->create(['company_id' => test()->other->id]);
    Product::factory()->create(['company_id' => test()->other->id, 'product_category_id' => $foreign->id]);

    expect(test()->products->searchInCategory($foreign->id, ''))->toBeEmpty();
});

test('the term matches the name or the code, anywhere and either case', function (string $term, string $expected) {
    aProduct(['name' => 'Gate valve', 'code' => 'GV-100']);
    aProduct(['name' => 'Copper pipe', 'code' => 'CP-200']);

    expect(test()->products->searchInCategory(test()->category->id, $term)->pluck('name')->all())->toBe([$expected]);
})->with([
    'the middle of a name' => ['valve', 'Gate valve'],
    'a name in the other case' => ['GATE', 'Gate valve'],
    'the middle of a code' => ['200', 'Copper pipe'],
    'a padded term' => ['  pipe  ', 'Copper pipe'],
]);

test('a wildcard the user typed is a literal, not a pattern', function (string $term, string $expected) {
    aProduct(['name' => 'Ordinary']);
    aProduct(['name' => '100% cotton']);
    aProduct(['name' => 'A_B spacer']);

    expect(test()->products->searchInCategory(test()->category->id, $term)->pluck('name')->all())->toBe([$expected]);
})->with([
    'a percent' => ['%', '100% cotton'],
    'an underscore' => ['_', 'A_B spacer'],
]);

test('a term that matches nothing returns nothing', function () {
    aProduct(['name' => 'Gate valve']);

    expect(test()->products->searchInCategory(test()->category->id, 'nothing like it'))->toBeEmpty();
});

test('the limit caps the rows', function () {
    Product::factory()->count(5)->create([
        'company_id' => test()->company->id,
        'product_category_id' => test()->category->id,
    ]);

    expect(test()->products->searchInCategory(test()->category->id, '', 3))->toHaveCount(3);
});
