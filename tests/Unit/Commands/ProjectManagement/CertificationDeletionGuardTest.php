<?php

use App\Commands\ProjectManagement\BulkDeleteCertificationsCommand;
use App\Commands\ProjectManagement\CertificationDeletionGuard;
use App\Commands\ProjectManagement\DeleteCertificationCommand;
use App\Commands\ProjectManagement\ForceDeleteCertificationCommand;
use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Collection;

/*
|--------------------------------------------------------------------------
| Deleting a certification — the guard, without a database
|--------------------------------------------------------------------------
|
| A certification a supplier holds cannot be deleted, softly or for good
| (ARCHITECTURE.md §9.14). That the rule is reached over HTTP is
| `CertificationTest`'s job, and that the count is right is the repository
| test's.
|
*/

/**
 * An unsaved certification standing in for a row; nothing here touches the
 * database.
 */
function certificationDouble(int $id = 1, string $code = 'ISO9001'): Certification
{
    return (new Certification)->forceFill(['id' => $id, 'code' => $code]);
}

test('a certification no supplier holds is deleted', function () {
    $certification = certificationDouble();

    $supplierCertifications = Mockery::mock(SupplierCertificationRepository::class);
    $supplierCertifications->shouldReceive('countForCertification')->once()->with(1)->andReturn(0);

    $certifications = Mockery::mock(CertificationRepository::class);
    $certifications->shouldReceive('delete')->once()->with($certification);

    $guard = new CertificationDeletionGuard($supplierCertifications);
    $result = (new DeleteCertificationCommand($certifications, $guard))->handle($certification);

    expect($result->ok)->toBeTrue();
});

test('a certification a supplier holds is refused, and nothing is written', function () {
    $supplierCertifications = Mockery::mock(SupplierCertificationRepository::class);
    $supplierCertifications->shouldReceive('countForCertification')->once()->andReturn(3);

    $certifications = Mockery::mock(CertificationRepository::class);
    $certifications->shouldNotReceive('delete');

    $guard = new CertificationDeletionGuard($supplierCertifications);
    $result = (new DeleteCertificationCommand($certifications, $guard))->handle(certificationDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toBe('Held by 3 suppliers. Remove it from them, or deactivate this one instead.');
});

test('the refusal names one supplier in the singular', function () {
    $supplierCertifications = Mockery::mock(SupplierCertificationRepository::class);
    $supplierCertifications->shouldReceive('countForCertification')->once()->andReturn(1);

    expect((new CertificationDeletionGuard($supplierCertifications))->blocker(certificationDouble()))
        ->toBe('Held by one supplier. Remove it from that supplier, or deactivate this one instead.');
});

test('a permanent delete is refused too, and deletes nothing', function () {
    $supplierCertifications = Mockery::mock(SupplierCertificationRepository::class);
    $supplierCertifications->shouldReceive('countForCertification')->once()->andReturn(2);

    $certifications = Mockery::mock(CertificationRepository::class);
    $certifications->shouldNotReceive('forceDelete');

    $guard = new CertificationDeletionGuard($supplierCertifications);
    $result = (new ForceDeleteCertificationCommand($certifications, $guard, new AuditRecorder))
        ->handle(certificationDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toContain('Held by 2 suppliers');
});

test('a bulk delete writes the rows it may and names the rest by code', function () {
    $free = certificationDouble(1, 'ISO9001');
    $busy = certificationDouble(2, 'BSCI');

    $supplierCertifications = Mockery::mock(SupplierCertificationRepository::class);
    $supplierCertifications->shouldReceive('countForCertification')->with(1)->andReturn(0);
    $supplierCertifications->shouldReceive('countForCertification')->with(2)->andReturn(2);

    $certifications = Mockery::mock(CertificationRepository::class);
    $certifications->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$free, $busy]));
    $certifications->shouldReceive('delete')->once()->with($free);

    $guard = new CertificationDeletionGuard($supplierCertifications);
    $result = (new BulkDeleteCertificationsCommand($certifications, new DeleteCertificationCommand($certifications, $guard)))->handle([1, 2]);

    expect($result->done)->toBe(1)
        ->and($result->type)->toBe('warning')
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('BSCI: ');
});
