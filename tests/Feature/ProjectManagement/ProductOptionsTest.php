<?php

use App\Models\Admin\Company;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Projects → Settings → Products → the tender product dialog's lookup
|--------------------------------------------------------------------------
|
| `GET projects/settings/products/options?category=&q=` (owner, 2026-12-26):
| the JSON behind the second combobox of the two-step product picker. Not a
| screen — it answers `{data: […]}` for `Combobox`'s `searchUrl`
| (ARCHITECTURE.md §8.5) and is gated by the *project's* view permission, so a
| project manager who cannot open the Products master still gets a picker.
|
*/

/** A signed-in user working in the company, allowed to see projects. */
function poActor(Company $company): User
{
    $user = userWithPermissions('projects.management.projects.view');
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $user;
}

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->category = ProductCategory::factory()->create(['company_id' => $this->company->id]);
});

function poGet(array $query): TestResponse
{
    return test()->get(route('projects.settings.products.options', $query));
}

/*
| Access
*/

test('a guest is sent to the sign-in page', function () {
    poGet(['category' => $this->category->id])->assertRedirect(route('login'));
});

test('a user without the project view permission is refused', function () {
    $user = userWithPermissions('projects.settings.products.view');
    $user->companies()->attach($this->company);
    $user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();

    $this->actingAs($user)
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertForbidden();
});

test('the project view permission alone is enough — the Products master is not needed', function () {
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id]);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

/*
| What it returns
*/

test('it returns the value, name and code of the category active products, by name', function () {
    $second = Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Zinc sheet', 'code' => 'ZS1']);
    $first = Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Allen key', 'code' => 'AK1']);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertOk()
        ->assertExactJson(['data' => [
            ['value' => $first->id, 'label' => 'Allen key', 'hint' => 'AK1'],
            ['value' => $second->id, 'label' => 'Zinc sheet', 'hint' => 'ZS1'],
        ]]);
});

test('another category of the same company is not returned', function () {
    $other = ProductCategory::factory()->create(['company_id' => $this->company->id]);
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $other->id, 'name' => 'Elsewhere']);
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Here']);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Here');
});

test('another company category is rejected rather than listed', function () {
    $foreign = Company::factory()->create();
    $category = ProductCategory::factory()->create(['company_id' => $foreign->id]);
    Product::factory()->create(['company_id' => $foreign->id, 'product_category_id' => $category->id]);

    $this->actingAs(poActor($this->company))
        ->getJson(route('projects.settings.products.options', ['category' => $category->id]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('category');
});

test('an inactive product is not offered', function () {
    Product::factory()->inactive()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Retired']);
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Live']);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', 'Live');
});

test('a deleted product is not offered', function () {
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Gone'])->delete();

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertJsonCount(0, 'data');
});

/*
| The search term
*/

test('the term matches the name or the code, anywhere in it and either case', function (string $term, string $expected) {
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Gate valve', 'code' => 'GV-100']);
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Copper pipe', 'code' => 'CP-200']);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id, 'q' => $term]))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.label', $expected);
})->with([
    'the middle of a name' => ['valve', 'Gate valve'],
    'a name in the other case' => ['GATE', 'Gate valve'],
    'a whole code' => ['CP-200', 'Copper pipe'],
    'the middle of a code' => ['200', 'Copper pipe'],
]);

test('a wildcard in the term is a literal, not a pattern', function () {
    Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => 'Ordinary']);
    $literal = Product::factory()->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id, 'name' => '100% cotton']);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id, 'q' => '%']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.value', $literal->id);
});

test('a blank term returns the category products', function () {
    Product::factory()->count(3)->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id]);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id, 'q' => '']))
        ->assertJsonCount(3, 'data');
});

test('no more than fifty rows come back', function () {
    Product::factory()->count(55)->create(['company_id' => $this->company->id, 'product_category_id' => $this->category->id]);

    $this->actingAs(poActor($this->company))
        ->get(route('projects.settings.products.options', ['category' => $this->category->id]))
        ->assertJsonCount(50, 'data');
});

test('the category is required', function () {
    $this->actingAs(poActor($this->company))
        ->getJson(route('projects.settings.products.options'))
        ->assertStatus(422)
        ->assertJsonValidationErrors('category');
});
