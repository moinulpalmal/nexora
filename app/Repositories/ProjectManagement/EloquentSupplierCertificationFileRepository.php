<?php

namespace App\Repositories\ProjectManagement;

use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use Illuminate\Support\Collection;

/**
 * The supplier_certification_files table over Eloquent, written through the
 * model so `ActorObserver` stamps who uploaded each file.
 */
class EloquentSupplierCertificationFileRepository implements SupplierCertificationFileRepository
{
    public function createMany(SupplierCertification $certification, array $files): Collection
    {
        return collect($files)->map(function (array $file) use ($certification): SupplierCertificationFile {
            $record = new SupplierCertificationFile;
            $record->supplier_certification_id = $certification->id;
            $record->company_id = $certification->company_id;
            $record->original_name = $file['original_name'];
            $record->path = $file['path'];
            $record->mime = $file['mime'];
            $record->size = $file['size'];
            $record->save();

            return $record;
        });
    }

    public function delete(SupplierCertificationFile $file): void
    {
        $file->delete();
    }

    public function pathsForSupplier(Supplier $supplier): array
    {
        $certificationIds = SupplierCertification::withoutGlobalScopes()
            ->where('supplier_id', $supplier->id)
            ->pluck('id');

        return array_values(SupplierCertificationFile::withoutGlobalScopes()
            ->whereIn('supplier_certification_id', $certificationIds)
            ->pluck('path')
            ->all());
    }
}
