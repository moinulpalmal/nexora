<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderProductData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderProductNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Add a line to a project's tender product list (owner, 2026-12-23).
 *
 * Refused unless the project is Upcoming, unless the actor is the manager or on
 * the team, and for a product, unit, quantity or price the data rules reject
 * ({@see TenderProductGuard}). The line is recorded on the *project's* history
 * as a `tender-products-changed` entry (ARCHITECTURE.md §9.3), and the manager
 * is told through the bell when someone else made it, best effort.
 */
class CreateTenderProductCommand
{
    public function __construct(
        private readonly TenderProductRepository $lines,
        private readonly TenderProductGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly TenderProductNotifier $notifier,
    ) {}

    public function handle(Project $project, TenderProductData $data, ?User $actor): CommandResult
    {
        $blocker = $this->guard->stageBlocker($project)
            ?? $this->guard->teamBlocker($project, $actor)
            ?? $this->guard->dataBlocker($project, $data);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $line = DB::transaction(function () use ($project, $data): TenderProduct {
            $line = $this->lines->create($project, $data)->load('product.category', 'unit');

            $this->audits->record($project, AuditEvent::TenderProductsChanged, [], TenderProductAudit::snapshot($line));

            return $line;
        });

        $this->notifier->handle($project, 'added', $line->auditLabel(), $actor);

        return CommandResult::ok($line);
    }
}
