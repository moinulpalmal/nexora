<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Enums\Admin\AuditEvent;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\User;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Services\Admin\AuditRecorder;
use App\Services\ProjectManagement\TenderProductNotifier;
use Illuminate\Support\Facades\DB;

/**
 * Remove a line from a project's tender product list (owner, 2026-12-23). A hard
 * delete, refused unless the project is Upcoming and the actor is the manager or
 * on the team. What the line was stays in the project's history, and the manager
 * is told when someone else removed it. Nothing references a line, so there is
 * no deletion guard (§9.14).
 */
class DeleteTenderProductCommand
{
    public function __construct(
        private readonly TenderProductRepository $lines,
        private readonly TenderProductGuard $guard,
        private readonly AuditRecorder $audits,
        private readonly TenderProductNotifier $notifier,
    ) {}

    public function handle(TenderProduct $line, ?User $actor): CommandResult
    {
        $project = $line->project;
        $blocker = $this->guard->stageBlocker($project) ?? $this->guard->teamBlocker($project, $actor);

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $label = '';

        DB::transaction(function () use ($project, $line, &$label): void {
            $line->load('product.category', 'unit');
            $label = $line->auditLabel();
            $snapshot = TenderProductAudit::snapshot($line);

            $this->lines->delete($line);

            $this->audits->record($project, AuditEvent::TenderProductsChanged, $snapshot, []);
        });

        $this->notifier->handle($project, 'removed', $label, $actor);

        return CommandResult::ok();
    }
}
