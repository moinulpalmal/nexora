import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRightLeft,
    History,
    Pencil,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import { useSyncExternalStore } from 'react';
import type { ReactNode } from 'react';
import ProjectFormDialog from '@/components/projects/project-form-dialog';
import ProjectStageDialog from '@/components/projects/project-stage-dialog';
import { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import ProjectTeamCard from '@/components/projects/project-team-card';
import TenderDocumentsCard from '@/components/projects/tender-documents-card';
import TenderProductsCard from '@/components/projects/tender-products-card';
import AuditHistoryDialog from '@/components/shared/audit-history-dialog';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { PROJECT_BILLING_METHOD_LABELS, RECORD_STATUS } from '@/lib/enums';
import type { ProjectStage } from '@/lib/enums';
import { formatDateTime, formatLocalDateTime } from '@/lib/utils';
import { upcoming as upcomingList } from '@/routes/projects/management';
import type {
    CurrencyOption,
    EnumOption,
    ProjectDetails,
    ProjectMember,
    ProjectMemberOption,
    ProjectPickerOption,
    StatusOption,
    TenderDocument,
    TenderProductLine,
    TenderProductPickerOption,
    TenderUnitPickerOption,
} from '@/types';

type Props = {
    project: ProjectDetails;
    /** The team under the manager, in the order they joined. */
    members: ProjectMember[];
    /** The employees the Add members dialog offers; empty unless the actor may add. */
    memberOptions: ProjectMemberOption[];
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
    /** Products the tender product dialog offers; empty unless this reader may write. */
    productOptions: TenderProductPickerOption[];
    /** Units the tender product dialog offers; empty unless this reader may write. */
    unitOptions: TenderUnitPickerOption[];
    /** The stage the project is in now — the address and the actions follow it. */
    stage: { value: ProjectStage; label: string };
    /** `ProjectStage::options()` — the stages it can be moved to. */
    stages: EnumOption[];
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
    tenderDocuments,
    tenderDocumentsEditable,
    tenderProducts,
    tenderProductsTotal,
    tenderProductsEditable,
    tenderProductsMayWrite,
    productOptions,
    unitOptions,
    stage,
    stages,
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

                <div className="grid items-start gap-4 lg:grid-cols-2">
                    <DetailsCard title="Overview">
                        <Fact label="Billing method">
                            {PROJECT_BILLING_METHOD_LABELS[
                                project.billing_method as keyof typeof PROJECT_BILLING_METHOD_LABELS
                            ] ?? project.billing_method}
                        </Fact>
                        <Fact label="Currency">{project.currency}</Fact>
                        <Fact label="Budget">
                            {money(project.budget, project.currency)}
                        </Fact>
                        <Fact label="Start date">{project.start_date}</Fact>
                        <Fact label="End date">{project.end_date}</Fact>
                    </DetailsCard>

                    <DetailsCard title="Tender">
                        <Fact label="Tender type">
                            {project.tender_type_name}
                        </Fact>
                        <Fact label="Submission date">
                            {project.tender_submission_at &&
                                formatLocalDateTime(
                                    project.tender_submission_at,
                                )}
                        </Fact>
                        <Fact label="Security amount">
                            {money(
                                project.tender_security_amount,
                                project.currency,
                            )}
                        </Fact>
                        <Fact label="Tender description" wide>
                            {project.tender_description}
                        </Fact>
                    </DetailsCard>

                    <DetailsCard title="Client">
                        <Fact label="Name">{project.client.name}</Fact>
                        <Fact label="Code">{project.client.code}</Fact>
                        <Fact label="Contact person">
                            {project.client.contact_person}
                        </Fact>
                        <Fact label="Phone">{project.client.phone}</Fact>
                        <Fact label="Email">{project.client.email}</Fact>
                    </DetailsCard>

                    <DetailsCard title="Project manager">
                        <Fact label="Name">{project.manager.name}</Fact>
                        <Fact label="Employee ID">
                            {project.manager.employee_code}
                        </Fact>
                        <Fact label="Designation">
                            {project.manager.designation}
                        </Fact>
                        <Fact label="Phone">{project.manager.phone}</Fact>
                        <Fact label="Email">{project.manager.email}</Fact>
                    </DetailsCard>

                    <DetailsCard title="Description">
                        <Fact label="Project description" wide>
                            {project.description}
                        </Fact>
                    </DetailsCard>

                    <DetailsCard title="Record">
                        <Fact label="Created by">{project.created_by}</Fact>
                        <Fact label="Created on">
                            {project.created_at && (
                                <Moment value={project.created_at} />
                            )}
                        </Fact>
                        <Fact label="Last updated by">
                            {project.updated_by}
                        </Fact>
                        <Fact label="Last updated on">
                            {project.updated_at && (
                                <Moment value={project.updated_at} />
                            )}
                        </Fact>
                    </DetailsCard>
                </div>

                <ProjectTeamCard
                    project={project}
                    members={members}
                    memberOptions={memberOptions}
                    routes={routes}
                    editable={!isDeleted && !isClosed}
                />

                <TenderDocumentsCard
                    project={project}
                    documents={tenderDocuments}
                    members={members}
                    routes={routes}
                    editable={tenderDocumentsEditable}
                />

                <TenderProductsCard
                    project={project}
                    lines={tenderProducts}
                    total={tenderProductsTotal}
                    editable={tenderProductsEditable}
                    mayWrite={tenderProductsMayWrite}
                    productOptions={productOptions}
                    unitOptions={unitOptions}
                />
            </div>
        </>
    );
}

/** An amount in the project's currency, as the lists show the budget. */
function money(amount: string | null, currency: string) {
    return (
        amount &&
        `${currency} ${Number(amount).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
    );
}

const noSubscription = () => () => {};

/**
 * A moment in the reader's own time zone. The server that renders the page
 * first does not know that zone, so it leaves the text out and the browser
 * fills it in — otherwise the two differ and React reports a hydration error.
 */
function Moment({ value }: { value: string }) {
    return useSyncExternalStore(
        noSubscription,
        () => formatDateTime(value),
        () => null,
    );
}

function DetailsCard({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <Card className="h-full gap-3 border-base-300/70 py-4">
            <CardHeader className="px-4">
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent className="px-4">
                <dl className="grid gap-x-4 gap-y-3 sm:grid-cols-2">
                    {children}
                </dl>
            </CardContent>
        </Card>
    );
}

/** One labelled value; an empty one reads "—". */
function Fact({
    label,
    wide = false,
    children,
}: {
    label: string;
    wide?: boolean;
    children: ReactNode;
}) {
    return (
        <div className={wide ? 'sm:col-span-2' : undefined}>
            <dt className="text-xs text-base-content/60">{label}</dt>
            <dd className="text-sm break-words whitespace-pre-wrap">
                {children || '—'}
            </dd>
        </div>
    );
}
