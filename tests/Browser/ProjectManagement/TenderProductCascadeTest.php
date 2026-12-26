<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Project;

/*
|--------------------------------------------------------------------------
| The tender product dialog's two-step picker, driven in a real browser
|--------------------------------------------------------------------------
|
| A category first, then the product (owner, 2026-12-26). This is the
| application's first use of `Combobox`'s `searchUrl` (ARCHITECTURE.md §8.5),
| so the thing under test is the wiring a feature test cannot see: that the
| Product box is dead until a category is chosen, that choosing one really
| fetches that category's products over the wire, and that changing the
| category drops the product already chosen. §13.2 otherwise keeps this suite
| to shared standards; this one earns its place as the only proof the cascade
| works at all.
|
*/

/**
 * A signed-in super admin on an Upcoming project, with two categories holding
 * one product each.
 *
 * @return array{0: string, 1: ProductCategory, 2: ProductCategory}
 */
function cascadeFixture(): array
{
    $company = Company::factory()->create();
    $actor = superAdmin();
    $actor->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    test()->actingAs($actor);

    $pipes = ProductCategory::factory()->create(['company_id' => $company->id, 'name' => 'Pipes and fittings']);
    $cables = ProductCategory::factory()->create(['company_id' => $company->id, 'name' => 'Cables']);

    Product::factory()->create(['company_id' => $company->id, 'product_category_id' => $pipes->id, 'name' => 'Copper pipe']);
    Product::factory()->create(['company_id' => $company->id, 'product_category_id' => $cables->id, 'name' => 'Armoured cable']);

    $project = Project::factory()->for($company)->tendered()->inStage(ProjectStage::Upcoming)->create();

    return [
        route('projects.management.upcoming.show', $project, absolute: false).'?tab=products',
        $pipes,
        $cables,
    ];
}

test('the product box is dead until a category is chosen, and then offers only that category', function () {
    [$url] = cascadeFixture();

    $page = visit($url)
        ->click('[data-test="add-tender-product"]')
        ->assertVisible('dialog[open]')
        ->assertSee('Choose a category first')
        ->assertDisabled('[data-test="tender-product-product"]');

    $page->click('[data-test="tender-product-category"]')
        ->click('li[role="option"]:has-text("Pipes and fittings")')
        ->assertDontSee('Choose a category first')
        ->assertEnabled('[data-test="tender-product-product"]');

    $page->click('[data-test="tender-product-product"]')
        ->waitForText('Copper pipe')
        ->assertDontSee('Armoured cable')
        ->assertNoJavaScriptErrors();
});

test('changing the category clears the product already chosen', function () {
    [$url] = cascadeFixture();

    $page = visit($url)
        ->click('[data-test="add-tender-product"]')
        ->click('[data-test="tender-product-category"]')
        ->click('li[role="option"]:has-text("Pipes and fittings")')
        ->click('[data-test="tender-product-product"]')
        ->waitForText('Copper pipe')
        ->click('li[role="option"]:has-text("Copper pipe")');

    expect((string) $page->script('(() => document.querySelector("form [name=\'product_id\']")?.value ?? "")();'))
        ->not->toBe('');

    // `script()` does not retry, so wait for the box to empty before reading it.
    $page->click('[data-test="tender-product-category"]')
        ->click('li[role="option"]:has-text("Cables")')
        ->assertSee('Choose a product');

    expect((string) $page->script('(() => document.querySelector("form [name=\'product_id\']")?.value ?? "")();'))
        ->toBe('');

    $page->assertNoJavaScriptErrors();
});
