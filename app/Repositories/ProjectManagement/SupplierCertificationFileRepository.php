<?php

namespace App\Repositories\ProjectManagement;

use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use App\Models\ProjectManagement\SupplierCertificationFile;
use Illuminate\Support\Collection;

/**
 * Every supplier_certification_files table read and write (ARCHITECTURE.md
 * §7). The bytes live on a disk and are `ProjectFileStorage`'s; this is the
 * row.
 */
interface SupplierCertificationFileRepository
{
    /**
     * One row per uploaded file, in the order given.
     *
     * @param  list<array{path: string, original_name: string, mime: string, size: int}>  $files
     * @return Collection<int, SupplierCertificationFile>
     */
    public function createMany(SupplierCertification $certification, array $files): Collection;

    public function delete(SupplierCertificationFile $file): void;

    /**
     * The stored paths of every file of every certification the supplier
     * holds, for deleting the bytes before the rows go. Every scope removed.
     *
     * @return list<string>
     */
    public function pathsForSupplier(Supplier $supplier): array;
}
