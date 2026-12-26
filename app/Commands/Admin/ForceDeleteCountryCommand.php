<?php

namespace App\Commands\Admin;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\Admin\Country;
use App\Repositories\Admin\CountryRepository;
use App\Services\Admin\AuditRecorder;

/**
 * Delete a country for good, recording what it was first — Eloquent cannot see
 * a force delete, so {@see AuditRecorder} writes the row (ARCHITECTURE.md
 * §9.3).
 *
 * Refused while any supplier still belongs to it ({@see CountryDeletionGuard}).
 */
class ForceDeleteCountryCommand
{
    public function __construct(
        private readonly CountryRepository $countries,
        private readonly CountryDeletionGuard $guard,
        private readonly AuditRecorder $audits,
    ) {}

    public function handle(Country $country): CommandResult
    {
        $blocker = $this->guard->blocker($country);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $this->audits->record($country, AuditEvent::ForceDeleted, [
            'name' => $country->name,
            'iso2' => $country->iso2,
            'iso3' => $country->iso3,
            'numeric_code' => $country->numeric_code,
            'dial_code' => $country->dial_code,
            'currency_code' => $country->currency_code,
            'nationality' => $country->nationality,
        ]);

        $this->countries->forceDelete($country);

        return CommandResult::ok();
    }
}
