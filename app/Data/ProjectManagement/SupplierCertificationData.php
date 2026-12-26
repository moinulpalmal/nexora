<?php

namespace App\Data\ProjectManagement;

/**
 * The validated input of one supplier-certification write (ARCHITECTURE.md
 * §7): which catalogue certification a supplier holds, its certificate
 * number, when it was issued, when it expires, and remarks.
 *
 * It carries no supplier — the supplier is the route's, and the row takes its
 * company from it, as {@see TenderDocumentData} carries no project.
 * `issued_on` and `expiry_date` are `Y-m-d` dates, or `null` when not given.
 */
final readonly class SupplierCertificationData
{
    public function __construct(
        public int $certification_id,
        public ?string $certificate_no,
        public ?string $issued_on,
        public ?string $expiry_date,
        public ?string $remarks,
    ) {}
}
