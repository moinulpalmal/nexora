<?php

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\Project;
use App\Models\User;
use App\Notifications\ProjectManagement\TenderProductChanged;
use Throwable;

/**
 * Who hears about a change to a project's tender products (owner, 2026-12-23):
 * the project's manager, when someone else made it, and only through an
 * employee who has an active sign-in account (ARCHITECTURE.md §9.7). Best
 * effort: a failed push is reported and never undoes the write that caused it.
 */
class TenderProductNotifier
{
    /**
     * @param  'added'|'updated'|'removed'  $action
     * @param  string  $label  how the line reads, e.g. "Cement × 10 bag"
     */
    public function handle(Project $project, string $action, string $label, ?User $actor): void
    {
        try {
            $manager = $project->manager->user;

            if (! $manager instanceof User || ! $manager->isActive() || $manager->trashed()) {
                return;
            }

            if ($actor !== null && $manager->is($actor)) {
                return;
            }

            $by = $actor !== null ? $actor->name : __('Someone');

            $body = match ($action) {
                'added' => __(':who added :line to the tender products of :project.', ['who' => $by, 'line' => $label, 'project' => $project->code]),
                'removed' => __(':who removed :line from the tender products of :project.', ['who' => $by, 'line' => $label, 'project' => $project->code]),
                default => __(':who changed :line in the tender products of :project.', ['who' => $by, 'line' => $label, 'project' => $project->code]),
            };

            $manager->notify(new TenderProductChanged(
                __('Tender products changed'),
                $body,
                route("projects.management.{$project->stage->value}.show", ['project' => $project, 'tab' => 'products'], absolute: false),
            ));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
