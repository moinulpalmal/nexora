<?php

use App\Commands\ProjectManagement\BulkDeleteUnitsCommand;
use App\Commands\ProjectManagement\DeleteUnitCommand;
use App\Commands\ProjectManagement\ForceDeleteUnitCommand;
use App\Commands\ProjectManagement\UnitDeletionGuard;
use App\Models\ProjectManagement\Unit;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Repositories\ProjectManagement\UnitRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Collection;

/*
|--------------------------------------------------------------------------
| Deleting a unit of measure — the guard, without a database
|--------------------------------------------------------------------------
|
| A unit on a project's tender list cannot be deleted, softly or for good
| (ARCHITECTURE.md §9.14). That the rule is reached over HTTP is `UnitTest`'s
| job, and that the count is right is the repository test's.
|
*/

/**
 * An unsaved unit standing in for a row; nothing here touches the database.
 */
function tenderUnitDouble(int $id = 1, string $code = 'KG'): Unit
{
    return (new Unit)->forceFill(['id' => $id, 'code' => $code]);
}

test('a unit on no tender list is deleted', function () {
    $unit = tenderUnitDouble();

    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingUnit')->once()->with(1)->andReturn(0);

    $units = Mockery::mock(UnitRepository::class);
    $units->shouldReceive('delete')->once()->with($unit);

    $result = (new DeleteUnitCommand($units, new UnitDeletionGuard($lines)))->handle($unit);

    expect($result->ok)->toBeTrue();
});

test('a unit on a tender list is refused, and nothing is written', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingUnit')->once()->andReturn(3);

    $units = Mockery::mock(UnitRepository::class);
    $units->shouldNotReceive('delete');

    $result = (new DeleteUnitCommand($units, new UnitDeletionGuard($lines)))->handle(tenderUnitDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toBe('Used on 3 tender products. Remove them first.');
});

test('the refusal names one tender product in the singular', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingUnit')->once()->andReturn(1);

    expect((new UnitDeletionGuard($lines))->blocker(tenderUnitDouble()))
        ->toBe('Used on one tender product. Remove it first.');
});

test('a permanent delete is refused too, and deletes nothing', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingUnit')->once()->andReturn(2);

    $units = Mockery::mock(UnitRepository::class);
    $units->shouldNotReceive('forceDelete');

    $result = (new ForceDeleteUnitCommand($units, new UnitDeletionGuard($lines), new AuditRecorder))
        ->handle(tenderUnitDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toContain('Used on 2 tender products');
});

test('a bulk delete writes the rows it may and names the rest by code', function () {
    $free = tenderUnitDouble(1, 'KG');
    $busy = tenderUnitDouble(2, 'TON');

    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingUnit')->with(1)->andReturn(0);
    $lines->shouldReceive('countUsingUnit')->with(2)->andReturn(2);

    $units = Mockery::mock(UnitRepository::class);
    $units->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$free, $busy]));
    $units->shouldReceive('delete')->once()->with($free);

    $guard = new UnitDeletionGuard($lines);
    $result = (new BulkDeleteUnitsCommand($units, new DeleteUnitCommand($units, $guard)))->handle([1, 2]);

    expect($result->done)->toBe(1)
        ->and($result->type)->toBe('warning')
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('TON: ');
});
