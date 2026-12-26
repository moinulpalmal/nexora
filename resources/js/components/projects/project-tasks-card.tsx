import {
    ChevronDown,
    ChevronUp,
    ClipboardCheck,
    MessageSquare,
    Pencil,
    Plus,
    RotateCcw,
    Trash2,
    Upload,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import ProjectTaskFormDialog from '@/components/projects/project-task-form-dialog';
import ProjectTaskReportDialog from '@/components/projects/project-task-report-dialog';
import ProjectTaskReviewDialog from '@/components/projects/project-task-review-dialog';
import ProjectTaskThread from '@/components/projects/project-task-thread';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { RECORD_STATUS } from '@/lib/enums';
import { cn } from '@/lib/utils';
import type {
    ProjectDetails,
    ProjectMember,
    ProjectTask,
    ProjectTaskRoutes,
} from '@/types';

const STATUS_BADGE: Record<ProjectTask['status']['value'], string> = {
    pending: 'badge-ghost',
    submitted: 'badge-info',
    returned: 'badge-warning',
    completed: 'badge-success',
};

/**
 * The Tasks tab of the Project Details page (owner, 2026-12-26): the pieces
 * of work on this project, each assigned to one team member, grouped by its
 * own stage, with a thread of comments, reports and reviews.
 *
 * Reading needs only the project's `view`. The add / edit / remove buttons
 * need their own permission **and** `editable` — the project is neither
 * deleted nor closed; restoring and permanently deleting a removed task need
 * only their own permission, the same shape every restorable list uses. What
 * a given task itself allows right now (reporting, reviewing, deleting,
 * commenting) is the server's own answer on each row — `can_report`,
 * `can_review`, `can_delete`, `can_comment` — so the buttons here never offer
 * what the rule behind them would refuse.
 */
export default function ProjectTasksCard({
    project,
    tasks,
    tasksDeleted,
    members,
    routes,
    editable,
    fileUrl,
}: {
    project: ProjectDetails;
    tasks: ProjectTask[];
    tasksDeleted: ProjectTask[];
    /** The project's team — who a task can be assigned to. */
    members: ProjectMember[];
    routes: ProjectTaskRoutes;
    /** The project is neither deleted nor closed. */
    editable: boolean;
    /** Builds the inline (viewer) or download address of one comment file. */
    fileUrl: (
        taskId: number,
        commentId: number,
        fileId: number,
        inline: boolean,
    ) => string;
}) {
    const canCreate = useCan('projects.management.tasks.create') && editable;
    const canUpdate = useCan('projects.management.tasks.update') && editable;
    const canDelete = useCan('projects.management.tasks.delete') && editable;
    const canRestore = useCan('projects.management.tasks.restore');
    const canForceDelete = useCan('projects.management.tasks.force-delete');

    const [view, setView] = useState<'active' | 'deleted'>('active');
    const [expandedId, setExpandedId] = useState<number | null>(null);

    const memberOptions = useMemo(
        () =>
            members
                .filter(
                    (member) => member.member_status === RECORD_STATUS.Active,
                )
                .map((member) => ({
                    value: member.id,
                    label: member.name,
                    hint: member.employee_code,
                })),
        [members],
    );

    const visible = view === 'active' ? tasks : tasksDeleted;
    const groups = groupByStage(visible);

    return (
        <Card
            className="gap-3 border-base-300/70 py-4"
            data-test="project-tasks"
        >
            <CardHeader className="flex-row items-center justify-between gap-3 px-4">
                <CardTitle>Tasks ({tasks.length})</CardTitle>

                <div className="flex items-center gap-2">
                    <div className="join">
                        <button
                            type="button"
                            className={cn(
                                'btn join-item btn-sm',
                                view === 'active' && 'btn-active',
                            )}
                            onClick={() => setView('active')}
                            data-test="task-view-active"
                        >
                            Active
                        </button>
                        <button
                            type="button"
                            className={cn(
                                'btn join-item btn-sm',
                                view === 'deleted' && 'btn-active',
                            )}
                            onClick={() => setView('deleted')}
                            data-test="task-view-deleted"
                        >
                            Deleted ({tasksDeleted.length})
                        </button>
                    </div>

                    {canCreate && (
                        <ProjectTaskFormDialog
                            submit={routes.store.form(project.id)}
                            members={memberOptions}
                        >
                            <Button size="sm" data-test="add-task">
                                <Plus /> Add task
                            </Button>
                        </ProjectTaskFormDialog>
                    )}
                </div>
            </CardHeader>

            <CardContent className="px-4">
                {groups.length === 0 && (
                    <p
                        className="text-sm text-base-content/60"
                        data-test="project-tasks-empty"
                    >
                        {view === 'active'
                            ? 'No tasks yet.'
                            : 'Nothing has been deleted.'}
                        {view === 'active' &&
                            canCreate &&
                            ' Press Add task to give someone a piece of work.'}
                    </p>
                )}

                <div className="space-y-4">
                    {groups.map(([stageLabel, rows]) => (
                        <div key={stageLabel}>
                            <h4 className="mb-2 text-xs font-semibold tracking-wide text-base-content/60 uppercase">
                                {stageLabel}
                            </h4>

                            <ul className="space-y-2">
                                {rows.map((task) => (
                                    <li
                                        key={task.id}
                                        className="rounded-box border border-base-300/70 p-3"
                                        data-test="project-task"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="font-medium">
                                                        {task.name}
                                                    </span>
                                                    <span
                                                        className={cn(
                                                            'badge badge-sm',
                                                            STATUS_BADGE[
                                                                task.status
                                                                    .value
                                                            ],
                                                        )}
                                                        data-test="task-status"
                                                    >
                                                        {task.status.label}
                                                    </span>
                                                    {task.overdue && (
                                                        <span className="badge badge-sm badge-error">
                                                            Overdue
                                                        </span>
                                                    )}
                                                </div>

                                                <div className="mt-1 text-xs text-base-content/70">
                                                    {task.assignee.name}{' '}
                                                    <span className="font-mono text-base-content/50">
                                                        {
                                                            task.assignee
                                                                .employee_code
                                                        }
                                                    </span>
                                                    {!task.member_active && (
                                                        <span className="ml-2 badge badge-xs badge-warning">
                                                            Inactive member
                                                        </span>
                                                    )}
                                                    {' · Due '}
                                                    <span
                                                        className={cn(
                                                            task.overdue &&
                                                                'font-medium text-error',
                                                        )}
                                                    >
                                                        {task.deadline}
                                                    </span>
                                                </div>

                                                {task.description && (
                                                    <p className="mt-1 max-w-xl text-xs whitespace-pre-line text-base-content/60">
                                                        {task.description}
                                                    </p>
                                                )}
                                                {task.remarks && (
                                                    <p className="mt-1 max-w-xl text-xs whitespace-pre-line text-base-content/60 italic">
                                                        {task.remarks}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="flex shrink-0 flex-wrap items-center gap-1">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setExpandedId(
                                                            expandedId ===
                                                                task.id
                                                                ? null
                                                                : task.id,
                                                        )
                                                    }
                                                    data-test="toggle-task-thread"
                                                >
                                                    <MessageSquare />
                                                    {task.comments.length}
                                                    {expandedId === task.id ? (
                                                        <ChevronUp />
                                                    ) : (
                                                        <ChevronDown />
                                                    )}
                                                </Button>

                                                {view === 'active' && (
                                                    <>
                                                        {task.can_report && (
                                                            <ProjectTaskReportDialog
                                                                submit={routes.report.form(
                                                                    {
                                                                        project:
                                                                            project.id,
                                                                        task: task.id,
                                                                    },
                                                                )}
                                                                task={task}
                                                            >
                                                                <Button
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={`Report on ${task.name}`}
                                                                    data-test="report-task"
                                                                >
                                                                    <Upload />
                                                                </Button>
                                                            </ProjectTaskReportDialog>
                                                        )}

                                                        {task.can_review &&
                                                            task.status
                                                                .value ===
                                                                'submitted' && (
                                                                <ProjectTaskReviewDialog
                                                                    submit={routes.review.form(
                                                                        {
                                                                            project:
                                                                                project.id,
                                                                            task: task.id,
                                                                        },
                                                                    )}
                                                                    task={task}
                                                                >
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Review ${task.name}`}
                                                                        data-test="review-task"
                                                                    >
                                                                        <ClipboardCheck />
                                                                    </Button>
                                                                </ProjectTaskReviewDialog>
                                                            )}

                                                        {canUpdate && (
                                                            <ProjectTaskFormDialog
                                                                submit={routes.update.form(
                                                                    {
                                                                        project:
                                                                            project.id,
                                                                        task: task.id,
                                                                    },
                                                                )}
                                                                members={
                                                                    memberOptions
                                                                }
                                                                task={task}
                                                            >
                                                                <Button
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={`Edit ${task.name}`}
                                                                    data-test="edit-task"
                                                                >
                                                                    <Pencil />
                                                                </Button>
                                                            </ProjectTaskFormDialog>
                                                        )}

                                                        {canDelete &&
                                                            task.can_delete && (
                                                                <ConfirmActionDialog
                                                                    submit={routes.destroy.form(
                                                                        {
                                                                            project:
                                                                                project.id,
                                                                            task: task.id,
                                                                        },
                                                                    )}
                                                                    title={`Remove ${task.name}?`}
                                                                    description="The task and its thread are kept, but it leaves the active list. It can be restored later."
                                                                    confirmLabel="Remove"
                                                                    testId="remove-task"
                                                                >
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Remove ${task.name}`}
                                                                        data-test="remove-task"
                                                                    >
                                                                        <Trash2 />
                                                                    </Button>
                                                                </ConfirmActionDialog>
                                                            )}
                                                    </>
                                                )}

                                                {view === 'deleted' && (
                                                    <>
                                                        {canRestore && (
                                                            <ConfirmActionDialog
                                                                submit={routes.restore.form(
                                                                    {
                                                                        project:
                                                                            project.id,
                                                                        task: task.id,
                                                                    },
                                                                )}
                                                                title={`Restore ${task.name}?`}
                                                                description="It returns to the active list, where it was."
                                                                confirmLabel="Restore"
                                                                confirmVariant="default"
                                                                testId="restore-task"
                                                            >
                                                                <Button
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={`Restore ${task.name}`}
                                                                    data-test="restore-task"
                                                                >
                                                                    <RotateCcw />
                                                                </Button>
                                                            </ConfirmActionDialog>
                                                        )}

                                                        {canForceDelete && (
                                                            <ConfirmActionDialog
                                                                submit={routes.forceDelete.form(
                                                                    {
                                                                        project:
                                                                            project.id,
                                                                        task: task.id,
                                                                    },
                                                                )}
                                                                title={`Permanently delete ${task.name}?`}
                                                                description="This cannot be undone. The task and its whole thread are gone for good."
                                                                confirmLabel="Delete permanently"
                                                                testId="force-delete-task"
                                                            >
                                                                <Button
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={`Permanently delete ${task.name}`}
                                                                    data-test="force-delete-task"
                                                                >
                                                                    <Trash2 />
                                                                </Button>
                                                            </ConfirmActionDialog>
                                                        )}
                                                    </>
                                                )}
                                            </div>
                                        </div>

                                        {expandedId === task.id && (
                                            <div className="mt-3 border-t border-base-300/70 pt-3">
                                                <ProjectTaskThread
                                                    project={project}
                                                    task={task}
                                                    routes={routes}
                                                    canComment={
                                                        view === 'active' &&
                                                        task.can_comment
                                                    }
                                                    fileUrl={(
                                                        commentId,
                                                        fileId,
                                                        inline,
                                                    ) =>
                                                        fileUrl(
                                                            task.id,
                                                            commentId,
                                                            fileId,
                                                            inline,
                                                        )
                                                    }
                                                />
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>

                {!editable && tasks.length > 0 && view === 'active' && (
                    <p className="pt-3 text-xs text-base-content/60">
                        Tasks can be added, edited or removed only while the
                        project is neither deleted nor closed.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

/** Tasks grouped by their own stage, in the order each stage was first seen. */
function groupByStage(tasks: ProjectTask[]): [string, ProjectTask[]][] {
    const order: string[] = [];
    const byLabel = new Map<string, ProjectTask[]>();

    for (const task of tasks) {
        const label = task.stage.label;

        if (!byLabel.has(label)) {
            byLabel.set(label, []);
            order.push(label);
        }

        byLabel.get(label)?.push(task);
    }

    return order.map((label) => [label, byLabel.get(label) ?? []]);
}
