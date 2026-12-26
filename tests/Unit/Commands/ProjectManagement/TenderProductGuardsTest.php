<?php

use App\Commands\ProjectManagement\CreateTenderProductCommand;
use App\Commands\ProjectManagement\DeleteTenderProductCommand;
use App\Commands\ProjectManagement\TenderProductGuard;
use App\Commands\ProjectManagement\UpdateTenderProductCommand;
use App\Data\ProjectManagement\TenderProductData;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\RecordStatus;
use App\Models\Admin\Role;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\Unit;
use App\Models\User;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Repositories\ProjectManagement\UnitRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderProductNotifier;
use Illuminate\Database\Eloquent\Collection;

/*
|--------------------------------------------------------------------------
| The tender-product rules, without a database
|--------------------------------------------------------------------------
|
| Each rule of the guard, and each command's refusal, against repository doubles
| (ARCHITECTURE.md §7). That the rules are reached over HTTP, bind a super admin
| (the team lock excepted) and write the project's history is
| `tests/Feature/ProjectManagement/TenderProductTest.php`'s job.
|
*/

function tpProject(ProjectStage $stage = ProjectStage::Upcoming): Project
{
    return (new Project)->forceFill([
        'id' => 1,
        'company_id' => 1,
        'stage' => $stage,
        'manager_employee_id' => 100,
    ]);
}

function tpData(int $productId = 11, int $unitId = 21, string $quantity = '10', ?string $unitPrice = '12.50'): TenderProductData
{
    return new TenderProductData($productId, $unitId, $quantity, $unitPrice, null, null, null);
}

function tpProduct(int $id = 11, RecordStatus $status = RecordStatus::Active, int $companyId = 1): Product
{
    return (new Product)->forceFill(['id' => $id, 'company_id' => $companyId, 'name' => 'Cement', 'code' => 'CEM', 'status' => $status]);
}

function tpUnit(int $id = 21, int $decimals = 2, RecordStatus $status = RecordStatus::Active): Unit
{
    return (new Unit)->forceFill(['id' => $id, 'code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'decimal_places' => $decimals, 'status' => $status]);
}

/**
 * A guard whose repositories know the given product and unit (or none).
 */
function tpGuard(?Product $product = null, ?Unit $unit = null, array $teamEmployeeIds = [200]): TenderProductGuard
{
    $products = Mockery::mock(ProductRepository::class);
    $products->shouldReceive('activeByIds')->andReturnUsing(fn (array $ids) => new Collection(
        $product !== null && in_array($product->id, $ids, true) ? [$product] : []
    ));

    $units = Mockery::mock(UnitRepository::class);
    $units->shouldReceive('activeByIds')->andReturnUsing(fn (array $ids) => new Collection(
        $unit !== null && in_array($unit->id, $ids, true) ? [$unit] : []
    ));

    $members = Mockery::mock(ProjectMemberRepository::class);
    $members->shouldReceive('activeEmployeeIdsIn')->andReturn($teamEmployeeIds);

    return new TenderProductGuard($products, $units, $members);
}

function tpUser(?int $employeeId, bool $superAdmin = false): User
{
    $user = (new User)->forceFill(['id' => 50]);
    $user->setRelation('employee', $employeeId === null ? null : (new Employee)->forceFill(['id' => $employeeId]));
    $user->setRelation('roles', new Collection($superAdmin ? [(new Role)->forceFill(['id' => 1, 'name' => Role::SUPER_ADMIN, 'guard_name' => 'web'])] : []));

    return $user;
}

/**
 * An unsaved line of the project, already on product 11 and unit 21.
 */
function tpLine(Project $project): TenderProduct
{
    $line = (new TenderProduct)->forceFill(['id' => 7, 'project_id' => $project->id, 'product_id' => 11, 'unit_id' => 21]);
    $line->setRelation('project', $project);

    return $line;
}

/*
| The stage
*/

test('tender products are written only while the project is Upcoming', function (ProjectStage $stage, bool $blocked) {
    expect(tpGuard()->stageBlocker(tpProject($stage)) !== null)->toBe($blocked);
})->with([
    'Upcoming' => [ProjectStage::Upcoming, false],
    'Evaluation' => [ProjectStage::Evaluation, true],
    'Running' => [ProjectStage::Running, true],
    'On hold' => [ProjectStage::OnHold, true],
    'Completed' => [ProjectStage::Completed, true],
    'Cancelled' => [ProjectStage::Cancelled, true],
]);

/*
| The team
*/

test('only the manager or a member of the team may write', function (?int $employeeId, bool $allowed) {
    $blocker = tpGuard()->teamBlocker(tpProject(), tpUser($employeeId));

    $allowed ? expect($blocker)->toBeNull() : expect($blocker)->toBe('Only the project manager or a member of the team can change the tender products.');
})->with([
    'the manager' => [100, true],
    'a member' => [200, true],
    'an outsider' => [400, false],
    'no employee' => [null, false],
]);

test('a super admin passes the team lock, even with no employee; nobody signed in does not', function () {
    expect(tpGuard()->teamBlocker(tpProject(), tpUser(null, superAdmin: true)))->toBeNull()
        ->and(tpGuard()->teamBlocker(tpProject(), tpUser(400, superAdmin: true)))->toBeNull()
        ->and(tpGuard()->teamBlocker(tpProject(), null))->not->toBeNull();
});

/*
| The data
*/

test('the data rules: a live product and unit, a quantity the unit takes, a price of at most 2 decimals', function (Product $product, Unit $unit, TenderProductData $data, ?string $expected) {
    $blocker = tpGuard($product, $unit)->dataBlocker(tpProject(), $data);

    $expected === null ? expect($blocker)->toBeNull() : expect($blocker)->toContain($expected);
})->with([
    'all fine' => fn () => [tpProduct(), tpUnit(), tpData(quantity: '10.25'), null],
    'no price' => fn () => [tpProduct(), tpUnit(), tpData(unitPrice: null), null],
    'a zero price' => fn () => [tpProduct(), tpUnit(), tpData(unitPrice: '0'), null],
    'an inactive product' => fn () => [tpProduct(status: RecordStatus::Inactive), tpUnit(), tpData(), 'Choose an active product'],
    'a product of another company' => fn () => [tpProduct(companyId: 2), tpUnit(), tpData(), 'product of this project'],
    'a product that is not there' => fn () => [tpProduct(id: 99), tpUnit(), tpData(), 'product of this project'],
    'an inactive unit' => fn () => [tpProduct(), tpUnit(status: RecordStatus::Inactive), tpData(), 'Choose an active unit'],
    'a unit that is not there' => fn () => [tpProduct(), tpUnit(id: 99), tpData(), 'Choose a unit'],
    'zero quantity' => fn () => [tpProduct(), tpUnit(), tpData(quantity: '0'), 'greater than zero'],
    'a negative quantity' => fn () => [tpProduct(), tpUnit(), tpData(quantity: '-3'), 'greater than zero'],
    'too many decimals for the unit' => fn () => [tpProduct(), tpUnit(decimals: 2), tpData(quantity: '1.005'), 'at most 2 decimal places'],
    'a fraction of a whole-number unit' => fn () => [tpProduct(), tpUnit(decimals: 0), tpData(quantity: '1.5'), 'whole number'],
    'a negative price' => fn () => [tpProduct(), tpUnit(), tpData(unitPrice: '-1'), 'zero or more'],
    'a three-decimal price' => fn () => [tpProduct(), tpUnit(), tpData(unitPrice: '1.005'), 'at most 2 decimal places'],
]);

test('a product or unit that has gone inactive may stay on the line it is already on', function () {
    $project = tpProject();
    $guard = tpGuard(tpProduct(status: RecordStatus::Inactive), tpUnit(status: RecordStatus::Inactive));

    expect($guard->dataBlocker($project, tpData(), tpLine($project)))->toBeNull()
        ->and($guard->dataBlocker($project, tpData()))->not->toBeNull();
});

/*
| The commands refuse with the guard's sentence and write nothing
*/

/**
 * The collaborators of each command: a repository and notifier that must never
 * be written to (AuditRecorder is final; a unit run writes no audit).
 *
 * @return array{TenderProductRepository, AuditRecorder, TenderProductNotifier}
 */
function tpSilentCollaborators(): array
{
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldNotReceive('create');
    $lines->shouldNotReceive('update');
    $lines->shouldNotReceive('delete');

    $notifier = Mockery::mock(TenderProductNotifier::class);
    $notifier->shouldNotReceive('handle');

    return [$lines, new AuditRecorder, $notifier];
}

test('every command refuses a project that is not Upcoming', function () {
    $project = tpProject(ProjectStage::Running);
    [$lines, $audits, $notifier] = tpSilentCollaborators();
    $guard = tpGuard(tpProduct(), tpUnit());
    $manager = tpUser(100);
    $sentence = 'Tender products can be changed only while the project is Upcoming.';

    $created = (new CreateTenderProductCommand($lines, $guard, $audits, $notifier))->handle($project, tpData(), $manager);
    $updated = (new UpdateTenderProductCommand($lines, $guard, $audits, $notifier))->handle(tpLine($project), tpData(), $manager);
    $deleted = (new DeleteTenderProductCommand($lines, $guard, $audits, $notifier))->handle(tpLine($project), $manager);

    expect($created->ok)->toBeFalse()->and($created->message)->toBe($sentence)
        ->and($updated->ok)->toBeFalse()->and($updated->message)->toBe($sentence)
        ->and($deleted->ok)->toBeFalse()->and($deleted->message)->toBe($sentence);
});

test('every command refuses an actor outside the team', function () {
    $project = tpProject();
    [$lines, $audits, $notifier] = tpSilentCollaborators();
    $guard = tpGuard(tpProduct(), tpUnit());
    $outsider = tpUser(400);
    $sentence = 'Only the project manager or a member of the team can change the tender products.';

    $created = (new CreateTenderProductCommand($lines, $guard, $audits, $notifier))->handle($project, tpData(), $outsider);
    $updated = (new UpdateTenderProductCommand($lines, $guard, $audits, $notifier))->handle(tpLine($project), tpData(), $outsider);
    $deleted = (new DeleteTenderProductCommand($lines, $guard, $audits, $notifier))->handle(tpLine($project), $outsider);

    expect($created->message)->toBe($sentence)
        ->and($updated->message)->toBe($sentence)
        ->and($deleted->message)->toBe($sentence);
});

test('create and update refuse data the guard rejects', function () {
    $project = tpProject();
    [$lines, $audits, $notifier] = tpSilentCollaborators();
    $guard = tpGuard(tpProduct(), tpUnit());
    $manager = tpUser(100);
    $data = tpData(quantity: '0');

    $created = (new CreateTenderProductCommand($lines, $guard, $audits, $notifier))->handle($project, $data, $manager);
    $updated = (new UpdateTenderProductCommand($lines, $guard, $audits, $notifier))->handle(tpLine($project), $data, $manager);

    expect($created->ok)->toBeFalse()->and($created->message)->toContain('greater than zero')
        ->and($updated->ok)->toBeFalse()->and($updated->message)->toContain('greater than zero');
});
