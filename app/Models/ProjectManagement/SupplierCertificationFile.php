<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Models\User;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\SupplierCertificationFileFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded file of a supplier certification (owner, 2026-12-26).
 * Company-scoped (ARCHITECTURE.md §9.10); audited on the supplier, not on
 * itself (§9.3), as {@see TenderDocumentFile} is audited on its project.
 *
 * Nothing is mass-assignable: the storage service writes every column from
 * the validated upload, never from a request body.
 *
 * @property int $id
 * @property int $company_id
 * @property int $supplier_certification_id
 * @property string $original_name
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SupplierCertification $certification
 * @property-read User|null $insertedBy
 */
#[ObservedBy(ActorObserver::class)]
class SupplierCertificationFile extends Model
{
    /** @use HasFactory<SupplierCertificationFileFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return BelongsTo<SupplierCertification, $this>
     */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(SupplierCertification::class, 'supplier_certification_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }

    /**
     * Whether a browser can show it inline — an image or a PDF. A DOCX cannot.
     */
    public function isViewable(): bool
    {
        return str_starts_with($this->mime, 'image/') || $this->mime === 'application/pdf';
    }
}
