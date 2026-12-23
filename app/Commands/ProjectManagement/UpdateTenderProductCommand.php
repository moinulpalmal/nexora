<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\TenderProductData;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderProductNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Change a tender product line (owner, 2026-12-23) under the rules of
 * {@see CreateTenderProductCommand}. A product or unit that has since gone
 * inactive may stay on the line it is already on. Saving nothing new writes
 * nothing, records nothing and tells nobody; the project's history keeps before
 * and after.
 */
class UpdateTenderProductCommand
{
    public function __construct(
        private readonly TenderProductRepository $lines,
        private readonly TenderProductGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly TenderProductNotifier $notifier,
    ) {}

    public function handle(TenderProduct $line, TenderProductData $data, ?User $actor): CommandResult
    {
        $project = $line->project;
        $blocker = $this->guard->stageBlocker($project)
            ?? $this->guard->teamBlocker($project, $actor)
            ?? $this->guard->dataBlocker($project, $data, $line);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $changed = DB::transaction(function () use ($project, $line, $data): bool {
            $line->loadMissing('product.category', 'unit');
            $before = TenderProductAudit::snapshot($line);

            $this->lines->update($line, $data);

            $line->load('product.category', 'unit');
            $after = TenderProductAudit::snapshot($line);

            $this->audits->recordChange($project, AuditEvent::TenderProductsChanged, $before, $after);

            return $before !== $after;
        });

        if ($changed) {
            $this->notifier->handle($project, 'updated', $line->auditLabel(), $actor);
        }

        return CommandResult::ok($line);
    }
}
