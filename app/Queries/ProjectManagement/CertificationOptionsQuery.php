<?php

namespace App\Queries\ProjectManagement;

use App\Models\ProjectManagement\Certification;
use App\Repositories\ProjectManagement\CertificationRepository;

/**
 * Every certification a supplier's Certifications dialog may hold, shipped as
 * a page prop rather than a `searchUrl` combobox (owner, 2026-12-26): the
 * catalogue is short enough to cascade category → certification entirely on
 * the client, as {@see CertificationCategoryOptionsQuery} ships the categories
 * beside it.
 *
 * **One-off shape** (ARCHITECTURE.md §8.5 ordinarily stops at
 * `{value, label, hint}`): each row also carries its own
 * `certification_category_id`, which the page's client-side cascade filters
 * on. Do not "fix" this to match the strict triple — the extra field is
 * deliberate, and this is the one query that needs it.
 */
class CertificationOptionsQuery
{
    public function __construct(private readonly CertificationRepository $certifications) {}

    /**
     * @return list<array{value: int, label: string, hint: string, certification_category_id: int, status: string}>
     */
    public function handle(): array
    {
        return array_values($this->certifications->allForOptions()
            ->map(fn (Certification $certification): array => [
                'value' => $certification->id,
                'label' => $certification->name,
                'hint' => $certification->code,
                'certification_category_id' => $certification->certification_category_id,
                'status' => $certification->status->value,
            ])
            ->all());
    }
}
