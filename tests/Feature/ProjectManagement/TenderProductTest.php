<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use App\Models\User;
use App\Notifications\ProjectManagement\TenderProductChanged;
use Database\Seeders\Admin\RolePermissionSeeder;
use Illuminate\Support\Facades\Notification;

/*
|--------------------------------------------------------------------------
| Projects → Management → a project's tender products
|--------------------------------------------------------------------------
|
| The goods a tender asks for (owner, 2026-12-23), written from the details
| page: only while the project is Upcoming, only by its manager or a member of
| its team (a super admin may always), quantities and prices kept as decimal
| strings, and the whole story written on the *project's* history
| (ARCHITECTURE.md §9.3).
|
*/

/**
 * A signed-in user working in the company, holding the given tender-product
 * actions and the right to see projects, optionally linked to an employee.
 *
 * @param  list<string>  $actions
 */
function tpActor(Company $company, array $actions = [], ?Employee $employee = null): User
{
    $user = userWithPermissions('projects.management.projects.view', ...array_map(fn (string $action): string => "projects.management.tender-products.{$action}", $actions));
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    $employee?->forceFill(['user_id' => $user->id])->saveQuietly();

    return $user;
}

function tpSuperAdmin(Company $company): User
{
    $admin = superAdmin();
    $admin->companies()->attach($company);
    $admin->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $admin;
}

function tpRoute(ProjectStage $stage, string $verb, Project $project, ?TenderProduct $line = null): string
{
    return route("projects.management.{$stage->value}.tender-products.{$verb}", array_filter([$project, $line]));
}

/**
 * A valid payload for the project's company: a fresh active product and a
 * two-decimal unit, unless the overrides name others.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function tpPayload(Company $company, array $overrides = []): array
{
    return [
        'product_id' => Product::factory()->create(['company_id' => $company->id])->id,
        'unit_id' => Unit::factory()->create(['decimal_places' => 2])->id,
        'quantity' => '12.5',
        'unit_price' => '40.00',
        'description' => 'Grade A',
        'delivery_timeline' => 'Within 30 days',
        'remarks' => null,
        ...$overrides,
    ];
}

/**
 * The payload of an edit that changes only the quantity of a line.
 *
 * @return array<string, mixed>
 */
function tpEditPayload(TenderProduct $line, string $quantity): array
{
    return [
        'product_id' => $line->product_id,
        'unit_id' => $line->unit_id,
        'quantity' => $quantity,
        'unit_price' => '',
        'description' => '',
        'delivery_timeline' => '',
        'remarks' => '',
    ];
}

function tpAudits(Project $project)
{
    return AuditLog::where('event', 'tender-products-changed')->where('auditable_type', 'project')->where('auditable_id', $project->id)->get();
}

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->project = Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create();
    // The manager's own account: it may write, and it is who the bell tells.
    $this->managerUser = tpActor($this->company, ['create', 'update', 'delete'], $this->project->manager);
});

/*
| The details page
*/

test('the details page carries the lines in the order added, each total and the grand total', function () {
    $kilogram = Unit::factory()->create(['symbol' => 'kg', 'decimal_places' => 3]);
    $piece = Unit::factory()->create(['symbol' => null, 'code' => 'PCS01', 'decimal_places' => 0]);
    $cement = Product::factory()->create(['company_id' => $this->company->id]);
    $first = TenderProduct::factory()->for($this->project)->create(['product_id' => $cement->id, 'unit_id' => $kilogram->id, 'quantity' => '12.5000', 'unit_price' => '40.00', 'description' => 'Grade A']);
    $second = TenderProduct::factory()->unpriced()->for($this->project)->create(['unit_id' => $piece->id, 'quantity' => '3']);
    TenderProduct::factory()->for($this->project)->create(['quantity' => '2', 'unit_price' => '0.25']);

    $this->actingAs($this->managerUser)
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page
            ->component('projects/management/projects/show')
            ->has('tenderProducts', 3)
            ->where('tenderProducts.0.id', $first->id)
            ->where('tenderProducts.0.product_id', $cement->id)
            ->where('tenderProducts.0.product_code', $cement->code)
            ->where('tenderProducts.0.product_name', $cement->name)
            ->where('tenderProducts.0.unit_symbol', 'kg')
            ->where('tenderProducts.0.unit_decimal_places', 3)
            ->where('tenderProducts.0.quantity', '12.5')
            ->where('tenderProducts.0.unit_price', '40.00')
            ->where('tenderProducts.0.line_total', '500.00')
            ->where('tenderProducts.0.description', 'Grade A')
            ->where('tenderProducts.1.id', $second->id)
            ->where('tenderProducts.1.unit_symbol', 'PCS01')
            ->where('tenderProducts.1.quantity', '3')
            ->where('tenderProducts.1.unit_price', null)
            ->where('tenderProducts.1.line_total', null)
            ->where('tenderProducts.2.line_total', '0.50')
            ->where('tenderProductsTotal', '500.50')
            ->where('tenderProductsEditable', true)
            ->where('tenderProductsMayWrite', true));
});

test('the total is null while no line has a price, and an empty list is empty', function () {
    $this->actingAs($this->managerUser)
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tenderProducts', [])->where('tenderProductsTotal', null));

    TenderProduct::factory()->unpriced()->for($this->project)->create();

    $this->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->has('tenderProducts', 1)->where('tenderProductsTotal', null));
});

test('on any other stage the lines are shown but not editable, and no options are sent', function () {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Evaluation)->create();
    TenderProduct::factory()->for($project)->create();

    $this->actingAs(tpActor($this->company, ['create', 'update', 'delete'], $project->manager))
        ->get(route('projects.management.evaluation.show', $project))
        ->assertInertia(fn ($page) => $page
            ->has('tenderProducts', 1)
            ->where('tenderProductsEditable', false)
            ->where('tenderProductsMayWrite', true)
            ->where('productCategoryOptions', [])
            ->where('unitOptions', []));
});

test('a deleted project is not editable', function () {
    $this->project->delete();

    $this->actingAs($this->managerUser)
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tenderProductsEditable', false)->where('productCategoryOptions', []));
});

test('someone who is not on the team sees the lines and total but may not write, and gets no options', function () {
    TenderProduct::factory()->for($this->project)->create(['quantity' => '2', 'unit_price' => '10.00']);
    Product::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs(tpActor($this->company, ['create', 'update', 'delete']))
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page
            ->has('tenderProducts', 1)
            ->where('tenderProductsTotal', '20.00')
            ->where('tenderProductsEditable', true)
            ->where('tenderProductsMayWrite', false)
            ->where('productCategoryOptions', [])
            ->where('unitOptions', []));
});

test('a team member without a tender-product permission gets no options', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    Product::factory()->create(['company_id' => $this->company->id]);

    $this->actingAs(tpActor($this->company, [], $member->employee))
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page->where('tenderProductsMayWrite', true)->where('productCategoryOptions', [])->where('unitOptions', []));
});

test('a writer is offered the active product categories and active units, plus any inactive unit a line already names', function () {
    $active = ProductCategory::factory()->create(['company_id' => $this->company->id, 'name' => 'Active category']);
    ProductCategory::factory()->inactive()->create(['company_id' => $this->company->id, 'name' => 'Inactive category']);
    ProductCategory::factory()->create(['company_id' => Company::factory()->create()->id, 'name' => 'Other company category']);
    $activeUnit = Unit::factory()->create(['name' => 'Active unit', 'symbol' => 'au', 'decimal_places' => 1]);
    $namedUnit = Unit::factory()->inactive()->create(['name' => 'Named unit', 'symbol' => null, 'code' => 'NMD01']);
    Unit::factory()->inactive()->create(['name' => 'Unused inactive unit']);
    TenderProduct::factory()->for($this->project)->create(['unit_id' => $namedUnit->id]);

    $this->actingAs($this->managerUser)
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(function ($page) use ($active, $activeUnit, $namedUnit) {
            $props = $page->toArray()['props'];
            $categories = collect($props['productCategoryOptions'])->keyBy('value');
            $units = collect($props['unitOptions'])->keyBy('value');

            expect($categories->pluck('label')->all())->toContain('Active category')
                ->and($categories->pluck('label')->all())->not->toContain('Inactive category', 'Other company category')
                ->and($categories[$active->id])->toMatchArray(['label' => 'Active category', 'hint' => $active->code])
                // Products themselves are no longer shipped with the page (owner, 2026-12-26).
                ->and($props)->not->toHaveKey('productOptions')
                ->and($units->pluck('label')->all())->toContain('Active unit', 'Named unit')
                ->and($units->pluck('label')->all())->not->toContain('Unused inactive unit')
                ->and($units[$activeUnit->id])->toMatchArray(['hint' => 'au', 'decimal_places' => 1, 'status' => 'A'])
                ->and($units[$namedUnit->id])->toMatchArray(['hint' => 'NMD01', 'status' => 'I']);
        });
});

test('each line names its product category, so the edit dialog opens on it', function () {
    $line = TenderProduct::factory()->for($this->project)->create();

    $this->actingAs($this->managerUser)
        ->get(route('projects.management.upcoming.show', $this->project))
        ->assertInertia(fn ($page) => $page
            ->where('tenderProducts.0.product_category_id', $line->product->product_category_id)
            ->where('tenderProducts.0.product_category_name', $line->product->category->name));
});

/*
| Access
*/

test('each write is refused without its own permission', function (string $method, string $verb, bool $needsLine) {
    $line = TenderProduct::factory()->for($this->project)->create();

    $this->actingAs(tpActor($this->company))
        ->{$method}(tpRoute(ProjectStage::Upcoming, $verb, $this->project, $needsLine ? $line : null), tpPayload($this->company))
        ->assertForbidden();
})->with([
    'add' => ['post', 'store', false],
    'change' => ['put', 'update', true],
    'remove' => ['delete', 'destroy', true],
]);

test('the project-manager role may manage tender products and the viewer may not', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create()->assignRole('project-manager');
    $viewer = User::factory()->create()->assignRole('viewer');

    foreach (['create', 'update', 'delete'] as $action) {
        expect($manager->can("projects.management.tender-products.{$action}"))->toBeTrue()
            ->and($viewer->can("projects.management.tender-products.{$action}"))->toBeFalse();
    }
});

/*
| Writing the list
*/

test('a line is added with exact values, stamped with the company, and the project\'s history says so', function () {
    $this->actingAs($this->managerUser);
    config(['audit.console' => true]);

    $unit = Unit::factory()->create(['symbol' => 'kg', 'decimal_places' => 2]);
    $payload = tpPayload($this->company, ['unit_id' => $unit->id, 'quantity' => '12.50', 'unit_price' => '40.5', 'remarks' => '  Pack in bags ']);

    $response = $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), $payload);

    assertToast($response, 'success');

    $line = TenderProduct::query()->sole();

    expect($line->project_id)->toBe($this->project->id)
        ->and($line->company_id)->toBe($this->company->id)
        ->and($line->product_id)->toBe($payload['product_id'])
        ->and($line->unit_id)->toBe($unit->id)
        ->and($line->quantity)->toBe('12.5000')
        ->and($line->unit_price)->toBe('40.50')
        ->and($line->description)->toBe('Grade A')
        ->and($line->delivery_timeline)->toBe('Within 30 days')
        ->and($line->remarks)->toBe('Pack in bags')
        ->and($line->inserted_by)->toBe($this->managerUser->id)
        ->and($line->lineTotal())->toBe('506.25');

    $audit = tpAudits($this->project)->sole();

    expect($audit->old_values)->toBe([])
        ->and($audit->new_values['tender_product'])->toContain($line->product->name)
        ->and($audit->new_values['unit'])->toBe('kg')
        ->and($audit->new_values['quantity'])->toBe('12.5000')
        ->and($audit->user_id)->toBe($this->managerUser->id);
});

test('a line may be added with no price and blank text, which are stored as null', function () {
    $this->actingAs($this->managerUser);

    $response = $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['unit_price' => '', 'description' => '', 'delivery_timeline' => '  ', 'remarks' => '']));

    assertToast($response, 'success');

    $line = TenderProduct::query()->sole();

    expect($line->unit_price)->toBeNull()
        ->and($line->description)->toBeNull()
        ->and($line->delivery_timeline)->toBeNull()
        ->and($line->remarks)->toBeNull()
        ->and($line->lineTotal())->toBeNull();
});

test('the same product may be on several lines', function () {
    $this->actingAs($this->managerUser);
    $product = Product::factory()->create(['company_id' => $this->company->id]);

    foreach (['Lot 1', 'Lot 2'] as $lot) {
        assertToast($this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['product_id' => $product->id, 'description' => $lot])), 'success');
    }

    expect(TenderProduct::query()->where('product_id', $product->id)->count())->toBe(2);
});

test('a line is changed, and the history keeps before and after', function () {
    $line = TenderProduct::factory()->for($this->project)->create(['quantity' => '10', 'unit_price' => '5.00', 'description' => 'Old spec']);
    $this->actingAs($this->managerUser);
    config(['audit.console' => true]);

    $response = $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), [...tpEditPayload($line, '12.25'), 'description' => 'New spec']);

    assertToast($response, 'success');

    $line->refresh();

    expect($line->quantity)->toBe('12.2500')
        ->and($line->unit_price)->toBeNull()
        ->and($line->description)->toBe('New spec')
        ->and($line->last_updated_by)->toBe($this->managerUser->id);

    $audit = tpAudits($this->project)->sole();

    expect($audit->old_values['quantity'])->toBe('10.0000')
        ->and($audit->new_values['quantity'])->toBe('12.2500')
        ->and($audit->old_values['unit_price'])->toBe('5.00')
        ->and($audit->new_values['unit_price'])->toBeNull()
        ->and($audit->old_values['description'])->toBe('Old spec')
        ->and($audit->new_values['description'])->toBe('New spec');
});

test('saving a line unchanged writes no history and tells nobody', function () {
    $line = TenderProduct::factory()->for($this->project)->create(['quantity' => '10', 'unit_price' => '5.00', 'description' => null]);
    $member = ProjectMember::factory()->for($this->project)->create();
    Notification::fake();
    $this->actingAs(tpActor($this->company, ['update'], $member->employee));
    config(['audit.console' => true]);

    $response = $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), [...tpEditPayload($line, '10'), 'unit_price' => '5.00']);

    assertToast($response, 'success');
    expect(tpAudits($this->project))->toHaveCount(0);
    Notification::assertNothingSent();
});

test('a line is removed, and the history names what it was', function () {
    $line = TenderProduct::factory()->for($this->project)->create(['quantity' => '4', 'unit_price' => '3.00']);
    $name = $line->product->name;
    $this->actingAs($this->managerUser);
    config(['audit.console' => true]);

    assertToast($this->delete(tpRoute(ProjectStage::Upcoming, 'destroy', $this->project, $line)), 'success');

    expect(TenderProduct::withoutGlobalScopes()->count())->toBe(0);

    $audit = tpAudits($this->project)->sole();

    expect($audit->new_values)->toBe([])
        ->and($audit->old_values['tender_product'])->toContain($name)
        ->and($audit->old_values['quantity'])->toBe('4.0000');
});

/*
| The team lock
*/

test('only the manager or a member of the team may write; a super admin always may', function (string $who, bool $allowed) {
    $member = ProjectMember::factory()->for($this->project)->create();
    $line = TenderProduct::factory()->for($this->project)->create(['quantity' => '1']);

    $actor = match ($who) {
        'member' => tpActor($this->company, ['create', 'update', 'delete'], $member->employee),
        'manager' => $this->managerUser,
        'outsider' => tpActor($this->company, ['create', 'update', 'delete'], Employee::factory()->create(['company_id' => $this->company->id])),
        'no employee' => tpActor($this->company, ['create', 'update', 'delete']),
        'super admin' => tpSuperAdmin($this->company),
    };

    $this->actingAs($actor);

    $store = $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company));
    $update = $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), tpEditPayload($line, '99'));
    $destroy = $this->delete(tpRoute(ProjectStage::Upcoming, 'destroy', $this->project, $line));

    foreach ([$store, $update, $destroy] as $response) {
        assertToast($response, $allowed ? 'success' : 'warning');
    }

    if ($allowed) {
        expect(TenderProduct::query()->count())->toBe(1)
            ->and(TenderProduct::query()->whereKey($line->id)->exists())->toBeFalse();
    } else {
        expect(TenderProduct::query()->count())->toBe(1)
            ->and($line->refresh()->quantity)->toBe('1.0000');
    }
})->with([
    'a member' => ['member', true],
    'the manager' => ['manager', true],
    'a super admin who is not on the team' => ['super admin', true],
    'an employee who is not on the team' => ['outsider', false],
    'an account with no employee' => ['no employee', false],
]);

test('the team refusal says who may write', function () {
    $this->actingAs(tpActor($this->company, ['create']));

    $response = $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company));

    assertToast($response, 'warning');
    $response->assertSessionHas('inertia.flash_data.toast.message', 'Only the project manager or a member of the team can change the tender products.');
    expect(TenderProduct::query()->count())->toBe(0);
});

/*
| The stage lock
*/

test('lines are written only while the project is Upcoming, and a super admin is held to it too', function (bool $asSuperAdmin) {
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Evaluation)->create();
    $line = TenderProduct::factory()->for($project)->create(['quantity' => '1']);

    $this->actingAs($asSuperAdmin
        ? tpSuperAdmin($this->company)
        : tpActor($this->company, ['create', 'update', 'delete'], $project->manager));

    $store = $this->post(tpRoute(ProjectStage::Evaluation, 'store', $project), tpPayload($this->company));

    assertToast($store, 'warning');
    $store->assertSessionHas('inertia.flash_data.toast.message', 'Tender products can be changed only while the project is Upcoming.');
    assertToast($this->put(tpRoute(ProjectStage::Evaluation, 'update', $project, $line), tpEditPayload($line, '5')), 'warning');
    assertToast($this->delete(tpRoute(ProjectStage::Evaluation, 'destroy', $project, $line)), 'warning');

    expect(TenderProduct::query()->count())->toBe(1)
        ->and($line->refresh()->quantity)->toBe('1.0000');
})->with(['a manager' => [false], 'a super admin' => [true]]);

/*
| The data rules
*/

test('the quantity follows the unit\'s decimal places, is above zero, and the price is not negative', function (array $override, string $field) {
    $this->actingAs($this->managerUser);

    $unit = Unit::factory()->create(['decimal_places' => 1]);
    $whole = Unit::factory()->create(['decimal_places' => 0]);
    $override = array_map(fn ($value) => $value === '@whole' ? $whole->id : $value, $override);

    $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['unit_id' => $unit->id, ...$override]))
        ->assertSessionHasErrors($field);

    expect(TenderProduct::query()->count())->toBe(0);
})->with([
    'more decimals than the unit takes' => [['quantity' => '1.25'], 'quantity'],
    'a fraction of a whole unit' => [['quantity' => '1.5', 'unit_id' => '@whole'], 'quantity'],
    'zero' => [['quantity' => '0'], 'quantity'],
    'zero with decimals' => [['quantity' => '0.0'], 'quantity'],
    'negative' => [['quantity' => '-2'], 'quantity'],
    'not a number' => [['quantity' => 'abc'], 'quantity'],
    'too many decimals for any unit' => [['quantity' => '1.00001'], 'quantity'],
    'missing' => [['quantity' => ''], 'quantity'],
    'a negative price' => [['unit_price' => '-1.00'], 'unit_price'],
    'a price in fractions of a cent' => [['unit_price' => '1.005'], 'unit_price'],
    'a price that is not a number' => [['unit_price' => 'cheap'], 'unit_price'],
    'text too long' => [['description' => str_repeat('a', 2001)], 'description'],
    'a missing product' => [['product_id' => ''], 'product_id'],
    'a missing unit' => [['unit_id' => ''], 'unit_id'],
]);

test('a quantity within the unit\'s decimals is accepted, and a zero price is allowed', function () {
    $this->actingAs($this->managerUser);
    $unit = Unit::factory()->create(['decimal_places' => 3]);

    assertToast($this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['unit_id' => $unit->id, 'quantity' => '0.001', 'unit_price' => '0'])), 'success');

    expect(TenderProduct::query()->sole()->quantity)->toBe('0.0010');
});

test('a product that does not exist, belongs to another company or is inactive is refused on the product field', function (string $kind) {
    $this->actingAs($this->managerUser);

    $productId = match ($kind) {
        'unknown' => 999999,
        'another company' => Product::factory()->create(['company_id' => Company::factory()->create()->id])->id,
        'inactive' => Product::factory()->inactive()->create(['company_id' => $this->company->id])->id,
    };

    $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['product_id' => $productId]))
        ->assertSessionHasErrors('product_id');

    expect(TenderProduct::query()->count())->toBe(0);
})->with(['unknown', 'another company', 'inactive']);

test('a unit that does not exist or is inactive is refused on the unit field', function (string $kind) {
    $this->actingAs($this->managerUser);

    $unitId = $kind === 'unknown' ? 999999 : Unit::factory()->inactive()->create()->id;

    $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company, ['unit_id' => $unitId]))
        ->assertSessionHasErrors('unit_id');

    expect(TenderProduct::query()->count())->toBe(0);
})->with(['unknown', 'inactive']);

test('a line may keep the inactive product and unit it already has, but cannot be moved onto another inactive one', function () {
    $product = Product::factory()->inactive()->create(['company_id' => $this->company->id]);
    $unit = Unit::factory()->inactive()->create(['decimal_places' => 2]);
    $line = TenderProduct::factory()->for($this->project)->create(['product_id' => $product->id, 'unit_id' => $unit->id, 'quantity' => '1']);
    $this->actingAs($this->managerUser);

    assertToast($this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), tpEditPayload($line, '7')), 'success');
    expect($line->refresh()->quantity)->toBe('7.0000');

    $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), [...tpEditPayload($line, '7'), 'product_id' => Product::factory()->inactive()->create(['company_id' => $this->company->id])->id])
        ->assertSessionHasErrors('product_id');
    $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), [...tpEditPayload($line, '7'), 'unit_id' => Unit::factory()->inactive()->create(['decimal_places' => 2])->id])
        ->assertSessionHasErrors('unit_id');
});

test('another project\'s line is a 404 on update and remove', function () {
    $other = Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create();
    $line = TenderProduct::factory()->for($other)->create();
    $this->actingAs($this->managerUser);

    $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), tpPayload($this->company))->assertNotFound();
    $this->delete(tpRoute(ProjectStage::Upcoming, 'destroy', $this->project, $line))->assertNotFound();

    expect(TenderProduct::query()->count())->toBe(1);
});

/*
| Notifications
*/

test('the manager is told through the bell when a team member adds, changes or removes a line, with the details page as the link', function () {
    $member = ProjectMember::factory()->for($this->project)->create();
    $line = TenderProduct::factory()->for($this->project)->create(['quantity' => '1']);
    Notification::fake();
    $this->actingAs(tpActor($this->company, ['create', 'update', 'delete'], $member->employee));

    $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company));
    $this->put(tpRoute(ProjectStage::Upcoming, 'update', $this->project, $line), tpEditPayload($line, '2'));
    $this->delete(tpRoute(ProjectStage::Upcoming, 'destroy', $this->project, $line));

    Notification::assertSentToTimes($this->managerUser, TenderProductChanged::class, 3);
    Notification::assertSentTo($this->managerUser, TenderProductChanged::class, function (TenderProductChanged $notification) {
        $data = $notification->toArray($this->managerUser);

        return $data['url'] === route('projects.management.upcoming.show', ['project' => $this->project, 'tab' => 'products'], absolute: false)
            && $data['title'] !== ''
            && $data['body'] !== '';
    });
    Notification::assertCount(3);
});

test('nobody is told when the manager writes', function () {
    Notification::fake();
    $this->actingAs($this->managerUser);

    assertToast($this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company)), 'success');

    Notification::assertNothingSent();
});

test('nobody is told when the manager has no sign-in account or it is not active', function (bool $inactiveAccount) {
    $manager = Employee::factory()->create(['company_id' => $this->company->id]);
    $project = Project::factory()->for($this->company)->inStage(ProjectStage::Upcoming)->create(['manager_employee_id' => $manager->id]);

    if ($inactiveAccount) {
        $manager->forceFill(['user_id' => User::factory()->inactive()->create()->id])->saveQuietly();
    }

    $member = ProjectMember::factory()->for($project)->create();
    Notification::fake();
    $this->actingAs(tpActor($this->company, ['create'], $member->employee));

    assertToast($this->post(tpRoute(ProjectStage::Upcoming, 'store', $project), tpPayload($this->company)), 'success');

    Notification::assertNothingSent();
})->with(['no account' => [false], 'an inactive account' => [true]]);

test('a refused write tells nobody', function () {
    Notification::fake();
    $this->actingAs(tpActor($this->company, ['create']));

    $this->post(tpRoute(ProjectStage::Upcoming, 'store', $this->project), tpPayload($this->company));

    Notification::assertNothingSent();
});
