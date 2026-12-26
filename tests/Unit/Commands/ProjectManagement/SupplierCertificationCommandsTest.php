<?php

use App\Commands\ProjectManagement\CreateSupplierCertificationCommand;
use App\Commands\ProjectManagement\DeleteSupplierCertificationCommand;
use App\Commands\ProjectManagement\ForceDeleteSupplierCommand;
use App\Commands\ProjectManagement\RecordSupplierCertificateAccessCommand;
use App\Commands\ProjectManagement\RemoveSupplierCertificationFileCommand;
use App\Commands\ProjectManagement\UpdateSupplierCertificationCommand;
use App\Commands\ProjectManagement\UploadSupplierCertificationFilesCommand;
use App\Data\ProjectManagement\SupplierCertificationData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\ProjectFileStorage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

/*
|--------------------------------------------------------------------------
| A supplier's certifications and their files — the commands, without a
| database
|--------------------------------------------------------------------------
|
| Each write against repository and storage doubles (ARCHITECTURE.md §7).
| That a write is reached over HTTP, and that it is recorded on the
| supplier's history, is `SupplierTest`'s job.
|
*/

function scSupplier(int $id = 1, string $code = 'SUP-001'): Supplier
{
    return (new Supplier)->forceFill(['id' => $id, 'company_id' => 1, 'code' => $code, 'name' => 'Acme Textiles']);
}

function scCatalogue(int $id = 10, string $code = 'ISO9001'): Certification
{
    return (new Certification)->forceFill(['id' => $id, 'code' => $code, 'name' => 'ISO 9001']);
}

/**
 * An unsaved supplier certification, with its supplier and catalogue
 * certification already loaded so `auditLabel()` needs no database.
 */
function scCertification(Supplier $supplier, Certification $catalogue, int $id = 1, ?string $certificateNo = 'CERT-1'): SupplierCertification
{
    $certification = (new SupplierCertification)->forceFill([
        'id' => $id,
        'supplier_id' => $supplier->id,
        'certification_id' => $catalogue->id,
        'certificate_no' => $certificateNo,
    ]);
    $certification->setRelation('supplier', $supplier);
    $certification->setRelation('certification', $catalogue);

    return $certification;
}

function scFile(SupplierCertification $certification, int $id = 1, string $path = 'supplier-certifications/abc.pdf', string $name = 'certificate.pdf'): SupplierCertificationFile
{
    $file = (new SupplierCertificationFile)->forceFill([
        'id' => $id,
        'supplier_certification_id' => $certification->id,
        'path' => $path,
        'original_name' => $name,
        'mime' => 'application/pdf',
        'size' => 1024,
    ]);
    $file->setRelation('certification', $certification);

    return $file;
}

function scUpload(string $name = 'certificate.pdf'): UploadedFile
{
    $upload = Mockery::mock(UploadedFile::class);
    $upload->shouldReceive('getClientOriginalName')->andReturn($name);

    return $upload;
}

/*
| Create
*/

test('a certification is added to the supplier', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $data = new SupplierCertificationData($catalogue->id, 'CERT-1', '2026-01-01', '2028-01-01', null);

    $repository = Mockery::mock(SupplierCertificationRepository::class);
    $repository->shouldReceive('create')->once()->with($supplier, $data)->andReturn($certification);

    $result = (new CreateSupplierCertificationCommand($repository, new AuditRecorder))->handle($supplier, $data);

    expect($result->ok)->toBeTrue()
        ->and($result->model)->toBe($certification);
});

/*
| Update
*/

test('a certification is updated, using the repository\'s returned row for the after label', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue, certificateNo: 'CERT-OLD');
    $updated = scCertification($supplier, $catalogue, certificateNo: 'CERT-NEW');
    $data = new SupplierCertificationData($catalogue->id, 'CERT-NEW', '2026-01-01', '2028-01-01', null);

    $repository = Mockery::mock(SupplierCertificationRepository::class);
    $repository->shouldReceive('update')->once()->with($certification, $data)->andReturn($updated);

    $result = (new UpdateSupplierCertificationCommand($repository, new AuditRecorder))->handle($certification, $data);

    expect($result->ok)->toBeTrue()
        ->and($result->model)->toBe($updated);
});

/*
| Delete
*/

test('deleting a certification sweeps its files from disk after the row goes', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $file = scFile($certification, path: 'supplier-certifications/one.pdf');
    $certification->setRelation('files', new Collection([$file]));

    $repository = Mockery::mock(SupplierCertificationRepository::class);
    $repository->shouldReceive('delete')->once()->with($certification);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with(['supplier-certifications/one.pdf']);

    $result = (new DeleteSupplierCertificationCommand($repository, $storage, new AuditRecorder))->handle($certification);

    expect($result->ok)->toBeTrue();
});

test('deleting a certification with no files sweeps nothing', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $certification->setRelation('files', new Collection([]));

    $repository = Mockery::mock(SupplierCertificationRepository::class);
    $repository->shouldReceive('delete')->once()->with($certification);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with([]);

    $result = (new DeleteSupplierCertificationCommand($repository, $storage, new AuditRecorder))->handle($certification);

    expect($result->ok)->toBeTrue();
});

/*
| Upload
*/

test('uploading stores each file then writes the rows in one call', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $uploads = [scUpload('a.pdf'), scUpload('b.pdf')];
    $metaA = ['path' => 'supplier-certifications/a.pdf', 'original_name' => 'a.pdf', 'mime' => 'application/pdf', 'size' => 10];
    $metaB = ['path' => 'supplier-certifications/b.pdf', 'original_name' => 'b.pdf', 'mime' => 'application/pdf', 'size' => 20];

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('store')->once()->with($uploads[0], ProjectFileStorage::SUPPLIER_CERTIFICATIONS_DIRECTORY)->andReturn($metaA);
    $storage->shouldReceive('store')->once()->with($uploads[1], ProjectFileStorage::SUPPLIER_CERTIFICATIONS_DIRECTORY)->andReturn($metaB);
    $storage->shouldNotReceive('delete');

    $files = Mockery::mock(SupplierCertificationFileRepository::class);
    $files->shouldReceive('createMany')->once()->with($certification, [$metaA, $metaB])->andReturn(new Collection);

    $result = (new UploadSupplierCertificationFilesCommand($files, $storage, new AuditRecorder))->handle($certification, $uploads);

    expect($result->ok)->toBeTrue()
        ->and($result->done)->toBe(2);
});

test('uploading nothing is refused before any collaborator is touched', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldNotReceive('store');

    $files = Mockery::mock(SupplierCertificationFileRepository::class);
    $files->shouldNotReceive('createMany');

    $result = (new UploadSupplierCertificationFilesCommand($files, $storage, new AuditRecorder))->handle($certification, []);

    expect($result->ok)->toBeFalse();
});

test('a row that cannot be written deletes the bytes already stored', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $uploads = [scUpload('a.pdf')];
    $meta = ['path' => 'supplier-certifications/a.pdf', 'original_name' => 'a.pdf', 'mime' => 'application/pdf', 'size' => 10];

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('store')->once()->andReturn($meta);
    $storage->shouldReceive('delete')->once()->with(['supplier-certifications/a.pdf']);

    $files = Mockery::mock(SupplierCertificationFileRepository::class);
    $files->shouldReceive('createMany')->once()->andThrow(new RuntimeException('row refused'));

    expect(fn () => (new UploadSupplierCertificationFilesCommand($files, $storage, new AuditRecorder))->handle($certification, $uploads))
        ->toThrow(RuntimeException::class);
});

/*
| Remove one file
*/

test('removing a file deletes its row then its bytes', function () {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $file = scFile($certification, path: 'supplier-certifications/one.pdf');

    $files = Mockery::mock(SupplierCertificationFileRepository::class);
    $files->shouldReceive('delete')->once()->with($file);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with(['supplier-certifications/one.pdf']);

    $result = (new RemoveSupplierCertificationFileCommand($files, $storage, new AuditRecorder))->handle($file);

    expect($result->ok)->toBeTrue();
});

/*
| Recording a read
*/

test('viewing or downloading a certificate file is recorded on the supplier', function (AuditEvent $event) {
    $supplier = scSupplier();
    $catalogue = scCatalogue();
    $certification = scCertification($supplier, $catalogue);
    $file = scFile($certification);

    $result = (new RecordSupplierCertificateAccessCommand(new AuditRecorder))->handle($file, $event);

    expect($result->ok)->toBeTrue()
        ->and($result->model)->toBe($file);
})->with([
    'viewed' => [AuditEvent::SupplierCertificateViewed],
    'downloaded' => [AuditEvent::SupplierCertificateDownloaded],
]);

/*
| Force-deleting a supplier sweeps every certificate file first
*/

test('force-deleting a supplier sweeps its certificate files from disk', function () {
    $supplier = scSupplier();
    $paths = ['supplier-certifications/one.pdf', 'supplier-certifications/two.pdf'];

    $suppliers = Mockery::mock(SupplierRepository::class);
    $suppliers->shouldReceive('forceDelete')->once()->with($supplier);

    $certificationFiles = Mockery::mock(SupplierCertificationFileRepository::class);
    $certificationFiles->shouldReceive('pathsForSupplier')->once()->with($supplier)->andReturn($paths);

    $storage = Mockery::mock(ProjectFileStorage::class);
    $storage->shouldReceive('delete')->once()->with($paths);

    $result = (new ForceDeleteSupplierCommand($suppliers, $certificationFiles, $storage, new AuditRecorder))->handle($supplier);

    expect($result->ok)->toBeTrue();
});
