<?php

namespace App\Models\ProjectManagement;

use App\Concerns\BelongsToCompany;
use App\Models\User;
use App\Observers\ActorObserver;
use Carbon\Carbon;
use Database\Factories\ProjectManagement\SupplierCertificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One certification a supplier holds (owner, 2026-12-26): the catalogue
 * {@see Certification}, its certificate number, issue and expiry dates and
 * remarks. Company-scoped (ARCHITECTURE.md §9.10). Removed, not retired —
 * there is no `status` column and no soft deletes — and a supplier holds a
 * given certification at most once.
 *
 * **Deliberately not `Audited`.** A certification is part of its supplier, so
 * what happened to it is written on the *supplier's* history — one entry
 * through `AuditRecorder` — rather than its own, as {@see ProjectMember} and
 * {@see TenderDocumentFile} (ARCHITECTURE.md §9.3). `ActorObserver` still
 * stamps who added and who last changed the row.
 *
 * `company_id` and `supplier_id` are never fillable: the repository copies the
 * supplier's company onto the row, and the supplier is the route's.
 *
 * @property int $id
 * @property int $company_id
 * @property int $supplier_id
 * @property int $certification_id
 * @property string|null $certificate_no
 * @property Carbon|null $issued_on
 * @property Carbon|null $expiry_date
 * @property string|null $remarks
 * @property int|null $inserted_by
 * @property int|null $last_updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Supplier $supplier
 * @property-read Certification $certification
 * @property-read Collection<int, SupplierCertificationFile> $files
 * @property-read User|null $insertedBy
 */
#[Fillable(['certification_id', 'certificate_no', 'issued_on', 'expiry_date', 'remarks'])]
#[ObservedBy(ActorObserver::class)]
class SupplierCertification extends Model
{
    /** @use HasFactory<SupplierCertificationFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'expiry_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /**
     * The catalogue standard this row names — group-wide and restorable, so a
     * deleted one still names the suppliers that already held it.
     *
     * @return BelongsTo<Certification, $this>
     */
    public function certification(): BelongsTo
    {
        return $this->belongsTo(Certification::class)->withTrashed();
    }

    /**
     * @return HasMany<SupplierCertificationFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(SupplierCertificationFile::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function insertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inserted_by')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by')->withTrashed();
    }

    /**
     * How the supplier's history names this row: the catalogue certification,
     * its certificate number and when it expires. Read from the loaded
     * certification, so a caller loads it first.
     */
    public function auditLabel(): string
    {
        $certification = $this->certification;

        return sprintf(
            '%s — %s (expires %s)',
            $certification->code,
            $this->certificate_no ?? 'no certificate no.',
            $this->expiry_date?->toFormattedDateString() ?? 'does not expire',
        );
    }
}
