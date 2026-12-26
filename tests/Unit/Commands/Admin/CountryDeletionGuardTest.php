<?php

use App\Commands\Admin\BulkDeleteCountriesCommand;
use App\Commands\Admin\CountryDeletionGuard;
use App\Commands\Admin\DeleteCountryCommand;
use App\Commands\Admin\ForceDeleteCountryCommand;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Collection;

/*
|--------------------------------------------------------------------------
| Deleting a country — the guard, without a database
|--------------------------------------------------------------------------
|
| A country a supplier belongs to cannot be deleted, softly or for good
| (ARCHITECTURE.md §9.14). That the rule is reached over HTTP is
| `CountryTest`'s job, and that the count is right is the repository test's.
|
*/

/**
 * An unsaved country standing in for a row; nothing here touches the database.
 */
function countryDouble(int $id = 1, string $iso2 = 'BD'): Country
{
    return (new Country)->forceFill(['id' => $id, 'iso2' => $iso2]);
}

test('a country no supplier belongs to is deleted', function () {
    $country = countryDouble();

    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('countInCountry')->once()->with(1)->andReturn(0);

    $countries = Mockery::mock(CountryRepository::class);
    $countries->shouldReceive('delete')->once()->with($country);

    $result = (new DeleteCountryCommand($countries, new CountryDeletionGuard($suppliers)))->handle($country);

    expect($result->ok)->toBeTrue();
});

test('a country a supplier belongs to is refused, and nothing is written', function () {
    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('countInCountry')->once()->andReturn(3);

    $countries = Mockery::mock(CountryRepository::class);
    $countries->shouldNotReceive('delete');

    $result = (new DeleteCountryCommand($countries, new CountryDeletionGuard($suppliers)))->handle(countryDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toBe('3 suppliers belong to this country. Deactivate the country instead, or move them to another country first.');
});

test('the refusal names one supplier in the singular', function () {
    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('countInCountry')->once()->andReturn(1);

    expect((new CountryDeletionGuard($suppliers))->blocker(countryDouble()))
        ->toBe('One supplier belongs to this country. Deactivate the country instead, or move that supplier to another country first.');
});

test('a permanent delete is refused too, and deletes nothing', function () {
    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('countInCountry')->once()->andReturn(2);

    $countries = Mockery::mock(CountryRepository::class);
    $countries->shouldNotReceive('forceDelete');

    $result = (new ForceDeleteCountryCommand($countries, new CountryDeletionGuard($suppliers), new AuditRecorder))
        ->handle(countryDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toContain('2 suppliers belong to this country');
});

test('a bulk delete writes the rows it may and names the rest by code', function () {
    $free = countryDouble(1, 'BD');
    $busy = countryDouble(2, 'IN');

    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('countInCountry')->with(1)->andReturn(0);
    $suppliers->shouldReceive('countInCountry')->with(2)->andReturn(2);

    $countries = Mockery::mock(CountryRepository::class);
    $countries->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$free, $busy]));
    $countries->shouldReceive('delete')->once()->with($free);

    $guard = new CountryDeletionGuard($suppliers);
    $result = (new BulkDeleteCountriesCommand($countries, new DeleteCountryCommand($countries, $guard)))->handle([1, 2]);

    expect($result->done)->toBe(1)
        ->and($result->type)->toBe('warning')
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('IN: ');
});
