import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRightLeft,
    History,
    Pencil,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import ProjectFormDialog from '@/components/projects/project-form-dialog';
import ProjectOverviewTab from '@/components/projects/project-overview-tab';
import type { ProjectTabKey } from '@/components/projects/project-overview-tab';
import ProjectStageDialog from '@/components/projects/project-stage-dialog';
import { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import ProjectTasksCard from '@/components/projects/project-tasks-card';
import ProjectTeamCard from '@/components/projects/project-team-card';
import TenderDocumentsCard from '@/components/projects/tender-documents-card';
import TenderProductsCard from '@/components/projects/tender-products-card';
import AuditHistoryDialog from '@/components/shared/audit-history-dialog';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import { RECORD_STATUS } from '@/lib/enums';
import type { ProjectStage } from '@/lib/enums';
import { upcoming as upcomingList } from '@/routes/projects/management';
import type {
    CurrencyOption,
    EnumOption,
    ProjectDetails,
    ProjectMember,
    ProjectMemberOption,
    ProjectPickerOption,
    ProjectTask,
    StatusOption,
    TenderDocument,
    TenderProductLine,
    TenderProductCategoryOption,
    TenderUnitPickerOption,
} from '@/types';

type Props = {
    project: ProjectDetails;
    /** The team under the manager, in the order they joined. */
    members: ProjectMember[];
    /** The employees the Add members dialog offers; empty unless the actor may add. */
    memberOptions: ProjectMemberOption[];
    /** The work assigned on the project, across every phase. */
    tasks: ProjectTask[];
    /** The soft-deleted tasks, read only when the Deleted toggle is used. */
    tasksDeleted: ProjectTask[];
    /** The papers the tender needs, with their files; each says whether this reader may upload. */
    tenderDocuments: TenderDocument[];
    /** The project is Upcoming and not deleted: the checklist can be changed. */
    tenderDocumentsEditable: boolean;
    /** The project's tender goods, in the order they were added. */
    tenderProducts: TenderProductLine[];
    /** The sum of the priced lines, two decimals; `null` while no line has a price. */
    tenderProductsTotal: string | null;
    /** The project is Upcoming and not deleted: the list can be changed. */
    tenderProductsEditable: boolean;
    /** The reader is the project's manager or on its team. */
    tenderProductsMayWrite: boolean;
    /** Product categories the tender product dialog offers; its products are fetched per category. */
    productCategoryOptions: TenderProductCategoryOption[];
    /** Units the tender product dialog offers; empty unless this reader may write. */
    unitOptions: TenderUnitPickerOption[];
    /** The stage the project is in now — the address and the actions follow it. */
    stage: { value: ProjectStage; label: string };
    /** `ProjectStage::options()` — the stages it can be moved to. */
    stages: EnumOption[];
    /** Stage value → the sentence naming why a move there is blocked by open tasks; absent means free. */
    stageBlockers: Record<string, string>;
    statuses: StatusOption[];
    billingMethods: EnumOption[];
    clients: ProjectPickerOption[];
    managers: ProjectPickerOption[];
    tenderTypes: ProjectPickerOption[];
    currencies: CurrencyOption[];
};

/**
 * The Project Details page (owner, 2026-12-23) — one project, and every
 * operation on it. It is the application's first details page and sets the
 * pattern (ARCHITECTURE.md §8.9): a link back to the list, the identity and the
 * actions on top, then the record in cards. Later slices (milestones, tasks,
 * members) are added here.
 *
 * The actions are the list row's, through the same dialogs and the same routes,
 * picked by the project's **current** stage. A Completed or Cancelled project
 * offers no *Edit*; a deleted one offers only *Restore* and *Delete
 * permanently*.
 */
export default function ProjectShow({
    project,
    members,
    memberOptions,
    tasks,
    tasksDeleted,
    tenderDocuments,
    tenderDocumentsEditable,
    tenderProducts,
    tenderProductsTotal,
    tenderProductsEditable,
    tenderProductsMayWrite,
    productCategoryOptions,
    unitOptions,
    stage,
    stages,
    stageBlockers,
    statuses,
    billingMethods,
    clients,
    managers,
    tenderTypes,
    currencies,
}: Props) {
    const routes = PROJECT_STAGE_ROUTES[stage.value];

    setLayoutProps({
        breadcrumbs: [
            { title: 'Projects', href: upcomingList() },
            { title: `${stage.label} projects`, href: routes.list() },
            { title: project.code, href: routes.show(project.id) },
        ],
    });

    const canUpdate = useCan('projects.management.projects.update');
    const canDelete = useCan('projects.management.projects.delete');
    const canRestore = useCan('projects.management.projects.restore');
    const canForceDelete = useCan('projects.management.projects.force-delete');
    const canChangeStage = useCan('projects.management.projects.change-stage');
    const canReadHistory = useCan('admin.audit-logs.view');

    const isDeleted = project.deleted_at !== null;
    const isClosed = stage.value === 'completed' || stage.value === 'cancelled';
    const isUpcoming = !isDeleted && stage.value === 'upcoming';

    // The open tab lives in the address (`?tab=`), as on Application Settings,
    // so a refresh, a saved dialog and a shared link stay on it; no tab, or an
    // unknown one, is Overview (owner, 2026-12-24).
    const { url } = usePage();
    const overdueDocuments = isUpcoming
        ? tenderDocuments.filter((document) => document.state === 'overdue')
              .length
        : 0;
    const tabs: { key: ProjectTabKey; label: string; overdue: number }[] = [
        { key: 'overview', label: 'Overview', overdue: 0 },
        { key: 'team', label: `Team (${members.length + 1})`, overdue: 0 },
        {
            key: 'documents',
            label: `Tender documents (${tenderDocuments.length})`,
            overdue: overdueDocuments,
        },
        {
            key: 'products',
            label: `Tender products (${tenderProducts.length})`,
            overdue: 0,
        },
        {
            key: 'tasks',
            label: `Tasks (${tasks.length})`,
            overdue: tasks.filter((task) => task.overdue).length,
        },
    ];
    const requestedTab = new URLSearchParams(url.split('?')[1] ?? '').get(
        'tab',
    );
    const activeTab =
        tabs.find((tab) => tab.key === requestedTab)?.key ?? 'overview';

    const selectTab = (tab: ProjectTabKey) => {
        const [path, query = ''] = url.split('?');
        const params = new URLSearchParams(query);

        if (tab === 'overview') {
            params.delete('tab');
        } else {
            params.set('tab', tab);
        }

        const search = params.toString();

        router.replace({
            url: search === '' ? path : `${path}?${search}`,
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`${project.code} — ${project.name}`} />

            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Link
                    href={routes.list()}
                    className="inline-flex w-fit link items-center gap-1 text-sm text-base-content/60 link-hover"
                >
                    <ArrowLeft className="size-4" /> {stage.label} projects
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="font-mono text-sm text-base-content/70">
                                {project.code}
                            </span>
                            <span
                                className="badge badge-sm badge-info"
                                data-test="project-stage"
                            >
                                {stage.label}
                            </span>
                            {isDeleted ? (
                                <span className="badge badge-sm badge-error">
                                    Deleted
                                </span>
                            ) : (
                                <span
                                    className={`badge badge-sm ${project.status === RECORD_STATUS.Active ? 'badge-success' : 'badge-warning'}`}
                                >
                                    {project.status === RECORD_STATUS.Active
                                        ? 'Active'
                                        : 'Inactive'}
                                </span>
                            )}
                        </div>
                        <h1 className="text-xl font-semibold tracking-tight">
                            {project.name}
                        </h1>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        {canReadHistory && (
                            <AuditHistoryDialog
                                type="project"
                                id={project.id}
                                label={`History of ${project.code}`}
                            >
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    data-test="project-history"
                                >
                                    <History /> History
                                </Button>
                            </AuditHistoryDialog>
                        )}

                        {isDeleted ? (
                            <>
                                {canRestore && (
                                    <ConfirmActionDialog
                                        submit={routes.restore.form(project.id)}
                                        title={`Restore ${project.code}?`}
                                        description="It moves back to Active, in the stage it was deleted from."
                                        confirmLabel="Restore"
                                        confirmVariant="default"
                                        testId="restore-project"
                                    >
                                        <Button
                                            size="sm"
                                            data-test="restore-project"
                                        >
                                            <RotateCcw /> Restore
                                        </Button>
                                    </ConfirmActionDialog>
                                )}

                                {canForceDelete && (
                                    <ConfirmActionDialog
                                        submit={routes.forceDelete.form(
                                            project.id,
                                        )}
                                        title={`Permanently delete ${project.code}?`}
                                        description="The project is destroyed. Its audit history stays. This cannot be undone."
                                        confirmLabel="Delete permanently"
                                        testId="force-delete-project"
                                    >
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            data-test="force-delete-project"
                                        >
                                            <Trash2 /> Delete permanently
                                        </Button>
                                    </ConfirmActionDialog>
                                )}
                            </>
                        ) : (
                            <>
                                {canChangeStage && (
                                    <ProjectStageDialog
                                        submit={routes.stage.form(project.id)}
                                        stages={stages}
                                        currentStage={stage.value}
                                        blockers={stageBlockers}
                                        title={`Move ${project.code} to another stage?`}
                                        description={
                                            isClosed
                                                ? 'Moving a project out of Completed or Cancelled is a reopen and needs its own permission.'
                                                : 'It moves to the list of the stage you choose.'
                                        }
                                        testId="stage-project"
                                    >
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            data-test="stage-project"
                                        >
                                            <ArrowRightLeft /> Change stage
                                        </Button>
                                    </ProjectStageDialog>
                                )}

                                {canUpdate && !isClosed && (
                                    <ProjectFormDialog
                                        submit={routes.update.form(project.id)}
                                        statuses={statuses}
                                        billingMethods={billingMethods}
                                        clients={clients}
                                        managers={managers}
                                        tenderTypes={tenderTypes}
                                        currencies={currencies}
                                        project={project}
                                        title={`Edit ${project.code}`}
                                        description="Making a project inactive keeps it on record. Its stage is changed with Change stage, not here."
                                    >
                                        <Button
                                            size="sm"
                                            data-test="edit-project"
                                        >
                                            <Pencil /> Edit
                                        </Button>
                                    </ProjectFormDialog>
                                )}

                                {canDelete && (
                                    <ConfirmActionDialog
                                        submit={routes.destroy.form(project.id)}
                                        title={`Delete ${project.code}?`}
                                        description="It moves to Deleted. Its project number stays reserved until it is permanently deleted."
                                        confirmLabel="Delete"
                                        testId="delete-project"
                                    >
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            data-test="delete-project"
                                        >
                                            <Trash2 /> Delete
                                        </Button>
                                    </ConfirmActionDialog>
                                )}
                            </>
                        )}
                    </div>
                </div>

                {isDeleted && (
                    <div
                        role="alert"
                        className="alert alert-soft alert-warning text-base-content"
                    >
                        This project was deleted on {project.deleted_at}.
                        Restore it to work with it again.
                    </div>
                )}

                {!isDeleted && isClosed && (
                    <div
                        role="alert"
                        className="alert alert-soft alert-info text-base-content"
                    >
                        A {stage.label} project cannot be edited. Reopen it
                        first by moving it to another stage.
                    </div>
                )}

                <div
                    role="tablist"
                    className="tabs tabs-box w-full overflow-x-auto"
                    data-test="project-tabs"
                >
                    {tabs.map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            role="tab"
                            aria-selected={activeTab === tab.key}
                            className={`tab shrink-0 gap-2 font-bold ${activeTab === tab.key ? 'tab-active' : ''}`}
                            onClick={() => selectTab(tab.key)}
                            data-test={`project-tab-${tab.key}`}
                        >
                            {tab.label}
                            {tab.overdue > 0 && (
                                <span
                                    className="badge badge-xs badge-error"
                                    data-test="project-tab-overdue"
                                    title={`${tab.overdue} overdue`}
                                >
                                    {tab.overdue}
                                </span>
                            )}
                        </button>
                    ))}
                </div>

                {activeTab === 'overview' && (
                    <ProjectOverviewTab
                        project={project}
                        members={members}
                        tenderDocuments={tenderDocuments}
                        tenderProducts={tenderProducts}
                        tenderProductsTotal={tenderProductsTotal}
                        tasks={tasks}
                        isUpcoming={isUpcoming}
                        onSelectTab={selectTab}
                    />
                )}

                {activeTab === 'team' && (
                    <ProjectTeamCard
                        project={project}
                        members={members}
                        memberOptions={memberOptions}
                        routes={routes}
                        editable={!isDeleted && !isClosed}
                    />
                )}

                {activeTab === 'documents' && (
                    <TenderDocumentsCard
                        project={project}
                        documents={tenderDocuments}
                        members={members}
                        routes={routes}
                        editable={tenderDocumentsEditable}
                    />
                )}

                {activeTab === 'products' && (
                    <TenderProductsCard
                        project={project}
                        lines={tenderProducts}
                        total={tenderProductsTotal}
                        editable={tenderProductsEditable}
                        mayWrite={tenderProductsMayWrite}
                        categoryOptions={productCategoryOptions}
                        unitOptions={unitOptions}
                    />
                )}

                {activeTab === 'tasks' && (
                    <ProjectTasksCard
                        project={project}
                        tasks={tasks}
                        tasksDeleted={tasksDeleted}
                        members={members}
                        routes={routes.tasks}
                        editable={!isDeleted && !isClosed}
                        fileUrl={(taskId, commentId, fileId, inline) =>
                            (inline
                                ? routes.tasks.comments.files.view
                                : routes.tasks.comments.files.download
                            ).url({
                                project: project.id,
                                task: taskId,
                                comment: commentId,
                                file: fileId,
                            })
                        }
                    />
                )}
            </div>
        </>
    );
}
