<?php

use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Projects → Settings → Suppliers → a supplier's held certifications
|--------------------------------------------------------------------------
|
| Any number of catalogue certifications a supplier holds (owner,
| 2026-12-26), managed from the Certifications dialog on Projects → Settings
| → Suppliers, not the supplier form itself. Every route needs only the
| supplier's own `view` (reads) or `update` (writes) permission — there is no
| separate certification permission — and the whole story is written on the
| *supplier's* history, not the certification's own (ARCHITECTURE.md §9.3),
| as TenderDocumentTest proves for a project.
|
*/

/**
 * A user holding the given permissions and working in the company.
 */
function scActor(Company $company, string ...$permissions): User
{
    $user = userWithPermissions(...$permissions);
    $user->companies()->attach($company);
    $user->forceFill(['selected_company_id' => $company->id])->saveQuietly();

    return $user;
}

function scRoute(string $verb, Supplier $supplier, ?SupplierCertification $certification = null, ?SupplierCertificationFile $file = null): string
{
    return route("projects.settings.suppliers.certifications.{$verb}", array_filter([$supplier, $certification, $file]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function scPayload(array $overrides = []): array
{
    return [
        'certification_id' => $overrides['certification_id'] ?? Certification::factory()->create()->id,
        'certificate_no' => 'CERT-1',
        'issued_on' => '2026-01-01',
        'expiry_date' => '2027-01-01',
        'remarks' => null,
        ...$overrides,
    ];
}

function scAudits(Supplier $supplier, string $event)
{
    return AuditLog::where('event', $event)->where('auditable_type', 'supplier')->where('auditable_id', $supplier->id)->get();
}

function scPdf(string $name = 'a.pdf', int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
}

beforeEach(function () {
    Storage::fake('local');

    $this->company = Company::factory()->create();
    $this->supplier = Supplier::factory()->for($this->company)->create();
});

/*
| Access
*/

test('each write is refused without its own permission', function (string $method, string $verb, bool $needsCertification, bool $needsFile) {
    $certification = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($certification, 'certification')->create();

    $this->actingAs(scActor($this->company))
        ->{$method}(scRoute($verb, $this->supplier, $needsCertification ? $certification : null, $needsFile ? $file : null), scPayload())
        ->assertForbidden();
})->with([
    'add' => ['post', 'store', false, false],
    'change' => ['put', 'update', true, false],
    'remove' => ['delete', 'destroy', true, false],
    'upload' => ['post', 'files.store', true, false],
    'remove a file' => ['delete', 'files.destroy', true, true],
]);

test('reads are refused without the view permission', function (string $verb, bool $needsFile) {
    $certification = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($certification, 'certification')->create();
    Storage::disk('local')->put($file->path, '%PDF');

    $this->actingAs(scActor($this->company))
        ->get(scRoute($verb, $this->supplier, $certification, $needsFile ? $file : null))
        ->assertForbidden();
})->with([
    'the list' => ['index', false],
    'viewing a file' => ['files.view', true],
    'downloading a file' => ['files.download', true],
]);

/*
| Adding a certification
*/

test('a certification is added to the supplier, stamped, and the history says so', function () {
    $certification = Certification::factory()->create(['code' => 'ISO9001-2015']);

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'));
    config(['audit.console' => true]);

    $response = $this->post(scRoute('store', $this->supplier), scPayload(['certification_id' => $certification->id]));

    assertToast($response, 'success');

    $row = SupplierCertification::query()->sole();

    expect($row->supplier_id)->toBe($this->supplier->id)
        ->and($row->company_id)->toBe($this->company->id)
        ->and($row->certification_id)->toBe($certification->id)
        ->and($row->inserted_by)->not->toBeNull();

    $audit = scAudits($this->supplier, 'certifications-changed')->sole();

    expect($audit->old_values)->toBe([])
        ->and($audit->new_values['added'][0])->toContain('ISO9001-2015');
});

test('a certification the rules refuse is named by its field', function (Closure $payload, string $field) {
    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->post(scRoute('store', $this->supplier), $payload())
        ->assertSessionHasErrors($field);

    expect(SupplierCertification::query()->count())->toBe(0);
})->with([
    'no certification' => [fn () => scPayload(['certification_id' => '']), 'certification_id'],
    'an unknown certification' => [fn () => scPayload(['certification_id' => 999999]), 'certification_id'],
    'an inactive certification' => [fn () => scPayload(['certification_id' => Certification::factory()->inactive()->create()->id]), 'certification_id'],
    'a deleted certification' => [function () {
        $certification = Certification::factory()->create();
        $certification->delete();

        return scPayload(['certification_id' => $certification->id]);
    }, 'certification_id'],
    'an expiry before the issue date' => [fn () => scPayload(['issued_on' => '2026-06-01', 'expiry_date' => '2026-01-01']), 'expiry_date'],
]);

test('a supplier cannot hold the same certification twice', function () {
    $certification = Certification::factory()->create();
    SupplierCertification::factory()->for($this->supplier)->create(['certification_id' => $certification->id]);

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->post(scRoute('store', $this->supplier), scPayload(['certification_id' => $certification->id]))
        ->assertSessionHasErrors(['certification_id' => 'This supplier already holds that certification.']);

    expect(SupplierCertification::query()->count())->toBe(1);
});

test('another supplier may hold the same certification', function () {
    $certification = Certification::factory()->create();
    SupplierCertification::factory()->create(['certification_id' => $certification->id]);

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->post(scRoute('store', $this->supplier), scPayload(['certification_id' => $certification->id]))
        ->assertSessionDoesntHaveErrors();

    expect(SupplierCertification::query()->where('supplier_id', $this->supplier->id)->count())->toBe(1);
});

/*
| Changing and removing
*/

test('a certification is changed on the supplier, and the history keeps before and after', function () {
    $certification = Certification::factory()->create(['code' => 'ISO9001-2015']);
    $other = Certification::factory()->create(['code' => 'CE']);
    $row = SupplierCertification::factory()->for($this->supplier)->create(['certification_id' => $certification->id, 'certificate_no' => 'CERT-1']);

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'));
    config(['audit.console' => true]);

    assertToast($this->put(scRoute('update', $this->supplier, $row), scPayload(['certification_id' => $other->id, 'certificate_no' => 'CERT-2'])), 'success');

    expect($row->refresh()->certification_id)->toBe($other->id)
        ->and($row->certificate_no)->toBe('CERT-2');

    $audit = scAudits($this->supplier, 'certifications-changed')->sole();

    expect($audit->old_values['certification'])->toContain('ISO9001-2015')
        ->and($audit->new_values['certification'])->toContain('CE');
});

test('deleting a certification removes it and its files from the disk, and the history says what it was', function () {
    $certification = Certification::factory()->create(['code' => 'ISO9001-2015']);
    $row = SupplierCertification::factory()->for($this->supplier)->create(['certification_id' => $certification->id]);
    $file = SupplierCertificationFile::factory()->for($row, 'certification')->create();
    Storage::disk('local')->put($file->path, 'bytes');

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'));
    config(['audit.console' => true]);

    assertToast($this->delete(scRoute('destroy', $this->supplier, $row)), 'success');

    expect(SupplierCertification::query()->count())->toBe(0)
        ->and(SupplierCertificationFile::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($file->path);

    $audit = scAudits($this->supplier, 'certifications-changed')->sole();
    expect($audit->old_values['removed'][0])->toContain('ISO9001-2015');
});

test('another supplier\'s certification is a 404', function () {
    $other = Supplier::factory()->for($this->company)->create();
    $foreign = SupplierCertification::factory()->for($other)->create();

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->put(scRoute('update', $this->supplier, $foreign), scPayload())
        ->assertNotFound();
});

/*
| Files
*/

test('files are uploaded to a certification, stamped, and the history names them', function () {
    $row = SupplierCertification::factory()->for($this->supplier)->create();

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'));
    config(['audit.console' => true]);

    $response = $this->post(scRoute('files.store', $this->supplier, $row), ['files' => [
        scPdf('cert.pdf', 100),
        UploadedFile::fake()->image('scan.png', 200, 200),
    ]]);

    assertToast($response, 'success');
    $response->assertSessionHas('inertia.flash_data.toast.message', '2 files uploaded.');

    $files = SupplierCertificationFile::query()->orderBy('id')->get();

    expect($files->pluck('original_name')->all())->toBe(['cert.pdf', 'scan.png'])
        ->and($files->first()->company_id)->toBe($this->company->id)
        ->and($files->first()->inserted_by)->not->toBeNull()
        ->and($files->first()->path)->toStartWith('supplier-certifications/');

    foreach ($files as $file) {
        Storage::disk('local')->assertExists($file->path);
    }

    expect(scAudits($this->supplier, 'certifications-changed')->sole()->new_values['files_uploaded'])->toBe(['cert.pdf', 'scan.png']);
});

test('a file the rules refuse is named by its field', function (Closure $files, string $field) {
    $row = SupplierCertification::factory()->for($this->supplier)->create();

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->post(scRoute('files.store', $this->supplier, $row), ['files' => $files()])
        ->assertSessionHasErrors($field);

    expect(SupplierCertificationFile::query()->count())->toBe(0);
})->with([
    'none' => [fn () => [], 'files'],
    'a text file' => [fn () => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], 'files.0'],
    'a file over 20 MB' => [fn () => [scPdf('big.pdf', 20481)], 'files.0'],
]);

test('removing a file deletes its bytes and the history says so', function () {
    $row = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($row, 'certification')->create();
    Storage::disk('local')->put($file->path, 'bytes');

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'));
    config(['audit.console' => true]);

    assertToast($this->delete(scRoute('files.destroy', $this->supplier, $row, $file)), 'success');

    Storage::disk('local')->assertMissing($file->path);
    expect(SupplierCertificationFile::query()->count())->toBe(0)
        ->and(scAudits($this->supplier, 'certifications-changed')->sole()->new_values['files_removed'])->toBe([$file->original_name]);
});

test('another certification\'s file is a 404', function () {
    $row = SupplierCertification::factory()->for($this->supplier)->create();
    $other = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($other, 'certification')->create();

    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.update'))
        ->delete(scRoute('files.destroy', $this->supplier, $row, $file))
        ->assertNotFound();
});

/*
| Opening and downloading
*/

test('a PDF is shown inline, safely, and the view is recorded on the supplier', function () {
    $row = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($row, 'certification')->create(['original_name' => 'cert.pdf']);
    Storage::disk('local')->put($file->path, '%PDF-1.4 fake');

    config(['audit.console' => true]);

    $response = $this->actingAs(scActor($this->company, 'projects.settings.suppliers.view'))
        ->get(scRoute('files.view', $this->supplier, $row, $file));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toContain('inline');

    $audit = scAudits($this->supplier, 'supplier-certificate-viewed')->sole();
    expect($audit->new_values['file'])->toBe('cert.pdf');
});

test('a DOCX certificate is not shown inline, but downloads, and the download is recorded', function () {
    $row = SupplierCertification::factory()->for($this->supplier)->create();
    $file = SupplierCertificationFile::factory()->for($row, 'certification')->create([
        'original_name' => 'cert.docx',
        'path' => 'supplier-certifications/abc.docx',
        'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);
    Storage::disk('local')->put($file->path, 'docx bytes');

    config(['audit.console' => true]);
    $this->actingAs(scActor($this->company, 'projects.settings.suppliers.view'));

    $this->get(scRoute('files.view', $this->supplier, $row, $file))->assertStatus(415);
    expect(scAudits($this->supplier, 'supplier-certificate-viewed'))->toHaveCount(0);

    $response = $this->get(scRoute('files.download', $this->supplier, $row, $file));

    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('cert.docx')
        ->and(scAudits($this->supplier, 'supplier-certificate-downloaded'))->toHaveCount(1);
});

/*
| The list
*/

test('the list returns a supplier\'s certifications ordered by expiry, even when the supplier is soft deleted', function () {
    $soonest = SupplierCertification::factory()->for($this->supplier)->create(['expiry_date' => now()->addMonth()->toDateString()]);
    $later = SupplierCertification::factory()->for($this->supplier)->create(['expiry_date' => now()->addYear()->toDateString()]);
    SupplierCertification::factory()->create();

    $this->supplier->delete();

    $response = $this->actingAs(scActor($this->company, 'projects.settings.suppliers.view'))
        ->getJson(scRoute('index', $this->supplier));

    $response->assertOk();
    $data = $response->json('certifications');

    expect($data)->toHaveCount(2)
        ->and($data[0]['id'])->toBe($soonest->id)
        ->and($data[1]['id'])->toBe($later->id)
        ->and($data[0])->toHaveKeys(['code', 'name', 'category_name', 'expired', 'files']);
});
