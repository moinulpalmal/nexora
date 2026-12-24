<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Models\User;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\TenderDocumentFileFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded file of a tender document (owner, 2026-12-23). Company-scoped
 * (ARCHITECTURE.md §9.10); audited on the project, not on itself (§9.3).
 *
 * Nothing is mass-assignable: `TenderDocumentStorage` writes every column from
 * the validated upload, never from a request body.
 *
 * @property int $id
 * @property int $company_id
 * @property int $tender_document_id
 * @property string $original_name
 * @property string $path
 * @property string $mime
 * @property int $size
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TenderDocument $document
 * @property-read User|null $insertedBy
 */
#[ObservedBy(ActorObserver::class)]
class TenderDocumentFile extends Model
{
    /** @use HasFactory<TenderDocumentFileFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return BelongsTo<TenderDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TenderDocument::class, 'tender_document_id');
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
