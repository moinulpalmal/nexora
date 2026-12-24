<?php

use App\Data\ProjectManagement\TenderProductData;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\TenderProductRepository;

/*
|--------------------------------------------------------------------------
| The tender product repository, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company (ARCHITECTURE.md §9.10), that a write really stamps its actor
| (§9.3), and that the two usage counts ignore every scope (§9.14).
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->lines = app(TenderProductRepository::class);
});

test('a project\'s lines list in the order they were added, with their product, category and unit, and only its own', function () {
    $project = Project::factory()->for($this->company)->create();
    $first = TenderProduct::factory()->for($project)->create();
    $second = TenderProduct::factory()->for($project)->create();
    TenderProduct::factory()->for(Project::factory()->for($this->company)->create())->create();

    $listed = $this->lines->forProject($project);

    expect($listed->pluck('id')->all())->toBe([$first->id, $second->id])
        ->and($listed->first()->relationLoaded('product'))->toBeTrue()
        ->and($listed->first()->product->relationLoaded('category'))->toBeTrue()
        ->and($listed->first()->relationLoaded('unit'))->toBeTrue();
});

test('another company\'s lines are hidden by the company scope', function () {
    $theirs = Project::factory()->for($this->other)->create();
    TenderProduct::factory()->for($theirs)->create();

    expect($this->lines->forProject($theirs))->toHaveCount(0)
        ->and(TenderProduct::query()->count())->toBe(0);
});

test('a created line takes the project\'s company and the actor', function () {
    $project = Project::factory()->for($this->company)->create();
    $product = Product::factory()->create(['company_id' => $this->company->id]);
    $unit = Unit::factory()->create(['decimal_places' => 2]);

    $line = $this->lines->create($project, new TenderProductData($product->id, $unit->id, '12.50', '3.25', 'Spec', '30 days', 'Note'));

    expect($line->company_id)->toBe($this->company->id)
        ->and($line->project_id)->toBe($project->id)
        ->and($line->product_id)->toBe($product->id)
        ->and($line->unit_id)->toBe($unit->id)
        ->and($line->inserted_by)->toBe($this->user->id)
        ->and($line->refresh()->quantity)->toBe('12.5000')
        ->and($line->unit_price)->toBe('3.25')
        ->and($line->description)->toBe('Spec')
        ->and($line->delivery_timeline)->toBe('30 days')
        ->and($line->remarks)->toBe('Note');
});

test('an update changes the fields and stamps the actor', function () {
    $project = Project::factory()->for($this->company)->create();
    $line = TenderProduct::factory()->for($project)->create(['inserted_by' => null, 'last_updated_by' => null]);
    $product = Product::factory()->create(['company_id' => $this->company->id]);
    $unit = Unit::factory()->create(['decimal_places' => 0]);

    $this->lines->update($line, new TenderProductData($product->id, $unit->id, '7', null, null, null, null));

    expect($line->refresh()->product_id)->toBe($product->id)
        ->and($line->unit_id)->toBe($unit->id)
        ->and($line->unit_price)->toBeNull()
        ->and($line->description)->toBeNull()
        ->and($line->last_updated_by)->toBe($this->user->id);
});

test('a deleted line is gone', function () {
    $line = TenderProduct::factory()->for(Project::factory()->for($this->company)->create())->create();

    $this->lines->delete($line);

    expect(TenderProduct::withoutGlobalScopes()->whereKey($line->id)->exists())->toBeFalse();
});

test('the same product may be on two lines of one project', function () {
    $project = Project::factory()->for($this->company)->create();
    $product = Product::factory()->create(['company_id' => $this->company->id]);
    $unit = Unit::factory()->create(['decimal_places' => 2]);

    $this->lines->create($project, new TenderProductData($product->id, $unit->id, '1', null, 'Grade A', null, null));
    $this->lines->create($project, new TenderProductData($product->id, $unit->id, '2', null, 'Grade B', null, null));

    expect($this->lines->forProject($project))->toHaveCount(2);
});

test('the usage counts cross companies and ignore the company scope', function () {
    $mine = Project::factory()->for($this->company)->create();
    $theirs = Project::factory()->for($this->other)->create();
    $product = Product::factory()->create(['company_id' => $this->other->id]);
    $unit = Unit::factory()->create(['decimal_places' => 2]);

    TenderProduct::factory()->for($mine)->create(['product_id' => $product->id, 'unit_id' => $unit->id]);
    TenderProduct::factory()->for($theirs)->count(2)->create(['product_id' => $product->id, 'unit_id' => $unit->id]);
    TenderProduct::factory()->for($mine)->create();

    expect($this->lines->countUsingProduct($product->id))->toBe(3)
        ->and($this->lines->countUsingUnit($unit->id))->toBe(3)
        ->and($this->lines->countUsingProduct($product->id + 9999))->toBe(0)
        ->and($this->lines->countUsingUnit($unit->id + 9999))->toBe(0);
});
