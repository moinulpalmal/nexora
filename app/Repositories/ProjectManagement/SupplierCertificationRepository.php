<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\SupplierCertificationData;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCertification;
use Illuminate\Support\Collection;

/**
 * Every supplier_certifications table read and write (ARCHITECTURE.md §7). The
 * row is part of its supplier, as {@see TenderDocumentRepository}
 * is part of its project: the repository copies the supplier's company onto
 * the row, and the supplier is the route's.
 *
 * Reads are the selected company's through the model's `company` scope, except
 * the one that answers a deletion guard, which removes every scope
 * ({@see self::countForCertification()}).
 */
interface SupplierCertificationRepository
{
    /**
     * A supplier's held certifications, by expiry date then id, each with the
     * catalogue certification (and its category) and its files (and who
     * uploaded them).
     *
     * @return Collection<int, SupplierCertification>
     */
    public function forSupplier(Supplier $supplier): Collection;

    public function create(Supplier $supplier, SupplierCertificationData $data): SupplierCertification;

    public function update(SupplierCertification $certification, SupplierCertificationData $data): SupplierCertification;

    public function delete(SupplierCertification $certification): void;

    /**
     * How many suppliers hold the certification, for `CertificationDeletionGuard`
     * (§9.14) — every scope removed.
     */
    public function countForCertification(int $certificationId): int;
}
