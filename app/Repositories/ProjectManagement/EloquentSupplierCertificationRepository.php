<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\SupplierCertificationData;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Support\Collection;

/**
 * The supplier_certifications table over Eloquent.
 *
 * Writes go through the model's own methods, so `ActorObserver` still stamps
 * `inserted_by` / `last_updated_by` (§9.3). The rows are not audited
 * themselves — a command on them would record the change on the supplier, as
 * `TenderDocument`'s does on its project.
 */
class EloquentSupplierCertificationRepository implements SupplierCertificationRepository
{
    public function forSupplier(Supplier $supplier): Collection
    {
        return SupplierCertification::query()
            ->where('supplier_id', $supplier->id)
            ->with(['certification.category', 'files.insertedBy:id,name'])
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();
    }

    public function create(Supplier $supplier, SupplierCertificationData $data): SupplierCertification
    {
        $certification = new SupplierCertification($this->attributes($data));
        $certification->supplier_id = $supplier->id;
        $certification->company_id = $supplier->company_id;
        $certification->save();

        return $certification;
    }

    public function update(SupplierCertification $certification, SupplierCertificationData $data): SupplierCertification
    {
        $certification->update($this->attributes($data));

        return $certification;
    }

    public function delete(SupplierCertification $certification): void
    {
        $certification->delete();
    }

    public function countForCertification(int $certificationId): int
    {
        return SupplierCertification::withoutGlobalScopes()->where('certification_id', $certificationId)->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SupplierCertificationData $data): array
    {
        return [
            'certification_id' => $data->certification_id,
            'certificate_no' => $data->certificate_no,
            'issued_on' => $data->issued_on,
            'expiry_date' => $data->expiry_date,
            'remarks' => $data->remarks,
        ];
    }
}
