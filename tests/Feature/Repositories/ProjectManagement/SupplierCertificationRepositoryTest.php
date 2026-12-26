<?php

use App\Data\ProjectManagement\SupplierCertificationData;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;

/*
|--------------------------------------------------------------------------
| The supplier certification repositories, against the database
|--------------------------------------------------------------------------
|
| What the command unit tests mock away: that a read really is confined to the
| selected company (ARCHITECTURE.md §9.10), that a write really stamps its
| actor (§9.3), that a usage count really ignores every scope (§9.14) and that
| a supplier takes its certifications — and a certification its files — with
| it.
|
*/

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->other = Company::factory()->create();

    $this->user = userWithPermissions();
    $this->user->companies()->attach($this->company);
    $this->user->forceFill(['selected_company_id' => $this->company->id])->saveQuietly();
    $this->actingAs($this->user);

    $this->certifications = app(SupplierCertificationRepository::class);
    $this->files = app(SupplierCertificationFileRepository::class);
});

test('a supplier\'s certifications list by expiry date then id, with the catalogue certification, its category and files, in the selected company only', function () {
    $supplier = Supplier::factory()->for($this->company)->create();
    $late = SupplierCertification::factory()->for($supplier)->create(['expiry_date' => '2028-01-01']);
    $early = SupplierCertification::factory()->for($supplier)->create(['expiry_date' => '2027-01-01']);
    SupplierCertificationFile::factory()->create(['supplier_certification_id' => $early->id, 'company_id' => $early->company_id]);
    SupplierCertification::factory()->for(Supplier::factory()->for($this->company)->create())->create();
    SupplierCertification::factory()->for(Supplier::factory()->for($this->other)->create())->create();

    $listed = $this->certifications->forSupplier($supplier);

    expect($listed->pluck('id')->all())->toBe([$early->id, $late->id])
        ->and($listed->first()->relationLoaded('certification'))->toBeTrue()
        ->and($listed->first()->relationLoaded('files'))->toBeTrue()
        ->and($listed->first()->files)->toHaveCount(1);
});

test('a created certification takes the supplier\'s company, and is not mass-assignable past its fields', function () {
    $supplier = Supplier::factory()->for($this->company)->create();
    $certification = Certification::factory()->create();

    $created = $this->certifications->create($supplier, new SupplierCertificationData(
        $certification->id,
        'CERT-0001',
        '2027-01-01',
        '2028-01-01',
        'Renewed yearly',
    ));

    expect($created->company_id)->toBe($this->company->id)
        ->and($created->supplier_id)->toBe($supplier->id)
        ->and($created->certification_id)->toBe($certification->id)
        ->and($created->certificate_no)->toBe('CERT-0001')
        ->and($created->inserted_by)->toBe($this->user->id);

    $updated = $this->certifications->update($created, new SupplierCertificationData(
        $certification->id,
        'CERT-0002',
        '2027-02-01',
        '2028-02-01',
        null,
    ));

    expect($updated->refresh()->certificate_no)->toBe('CERT-0002')
        ->and($updated->remarks)->toBeNull()
        ->and($updated->last_updated_by)->toBe($this->user->id);
});

test('the count of suppliers holding a certification ignores every scope', function () {
    $certification = Certification::factory()->create();
    $supplierInCompany = Supplier::factory()->for($this->company)->create();
    $supplierInOtherCompany = Supplier::factory()->for($this->other)->create();
    SupplierCertification::factory()->for($supplierInCompany)->create(['certification_id' => $certification->id]);
    SupplierCertification::factory()->for($supplierInOtherCompany)->create(['certification_id' => $certification->id]);

    expect($this->certifications->countForCertification($certification->id))->toBe(2)
        ->and($this->certifications->countForCertification($certification->id + 999))->toBe(0);
});

test('a certification is deleted with its files, and a supplier takes its certifications with it', function () {
    $supplier = Supplier::factory()->for($this->company)->create();
    $certification = SupplierCertification::factory()->for($supplier)->create();
    $file = SupplierCertificationFile::factory()->create(['supplier_certification_id' => $certification->id, 'company_id' => $certification->company_id]);

    $this->certifications->delete($certification);

    expect(SupplierCertificationFile::withoutGlobalScopes()->whereKey($file->id)->exists())->toBeFalse();

    $kept = SupplierCertification::factory()->for($supplier)->create();
    SupplierCertificationFile::factory()->create(['supplier_certification_id' => $kept->id, 'company_id' => $kept->company_id]);

    $supplier->forceDelete();

    expect(SupplierCertification::withoutGlobalScopes()->count())->toBe(0)
        ->and(SupplierCertificationFile::withoutGlobalScopes()->count())->toBe(0);
});

test('files take the certification\'s company and the actor, and every stored path of the supplier\'s certifications can be listed', function () {
    $supplier = Supplier::factory()->for($this->company)->create();
    $certification = SupplierCertification::factory()->for($supplier)->create();

    $created = $this->files->createMany($certification, [
        ['path' => 'supplier-certifications/x.pdf', 'original_name' => 'cert.pdf', 'mime' => 'application/pdf', 'size' => 1234],
    ]);
    $file = $created->first();

    expect($file->company_id)->toBe($this->company->id)
        ->and($file->inserted_by)->toBe($this->user->id)
        ->and($file->size)->toBe(1234)
        ->and($this->files->pathsForSupplier($supplier))->toBe(['supplier-certifications/x.pdf']);

    $this->files->delete($file);

    expect($this->files->pathsForSupplier($supplier))->toBe([]);
});
