import { Head, Link } from '@inertiajs/react';
import { ArrowRightLeft, Pencil, Plus, RotateCcw, Trash2 } from 'lucide-react';
import Heading from '@/components/heading';
import ProjectFormDialog from '@/components/projects/project-form-dialog';
import ProjectStageDialog from '@/components/projects/project-stage-dialog';
import { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import BulkActionBar from '@/components/shared/bulk-action-bar';
import ColumnFilterRow from '@/components/shared/column-filter-row';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import ListToolbar from '@/components/shared/list-toolbar';
import NoCompanyPanel from '@/components/shared/no-company-panel';
import Pagination from '@/components/shared/pagination';
import SortableHeader, { nextSort } from '@/components/shared/sortable-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { useCan } from '@/hooks/use-can';
import { useListFilters } from '@/hooks/use-list-filters';
import { useRowSelection } from '@/hooks/use-row-selection';
import { PROJECT_BILLING_METHOD_LABELS, RECORD_STATUS } from '@/lib/enums';
import type { ProjectStage } from '@/lib/enums';
import { formatLocalDateTime } from '@/lib/utils';
import { upcoming as upcomingList } from '@/routes/projects/management';
import type {
    CompanySummary,
    CurrencyOption,
    EnumOption,
    Filterable,
    Paginated,
    ProjectFilters,
    ProjectListItem,
    ProjectPickerOption,
    StatusOption,
} from '@/types';

type Props = {
    projects: Paginated<ProjectListItem>;
    /** The selected company the list belongs to — null draws the no-company panel. */
    company: CompanySummary | null;
    /** The stage this list is fixed to — one of six lists over one table. */
    stage: { value: ProjectStage; label: string };
    /** `ProjectStage::options()` — the stages a project can be moved to. */
    stages: EnumOption[];
    /** `RecordStatus::options()` — drives both the form and the filter. */
    statuses: StatusOption[];
    /** `ProjectBillingMethod::options()`. */
    billingMethods: EnumOption[];
    clients: ProjectPickerOption[];
    managers: ProjectPickerOption[];
    tenderTypes: ProjectPickerOption[];
    currencies: CurrencyOption[];
    sortable: string[];
    filterable: Filterable;
    perPageOptions: number[];
    filters: ProjectFilters;
    counts: { active: number; trashed: number };
};

/** What each list is for — shown under its heading. */
const STAGE_BLURBS: Record<ProjectStage, string> = {
    upcoming: 'Leads noted but not yet assessed.',
    evaluation: 'Being assessed or quoted, waiting for the client’s decision.',
    running: 'Contracted and in delivery.',
    'on-hold': 'Paused, by the client or the organization.',
    completed: 'Delivered. Reopen a project to edit it.',
    cancelled: 'Lost before contract, or abandoned. Reopen to edit.',
};

/**
 * Projects → Management → one list per project stage (owner, 2026-12-22):
 * Upcoming, Evaluation, Running, On Hold, Completed and Cancelled. They are
 * **one page over one table**, cut by stage, so this component serves all six
 * and picks the named routes of the stage it was rendered for.
 *
 * Laid out as `projects/settings/clients` (Active/Deleted tabs, every action a
 * dialog, bulk actions behind their permissions), with two differences: a
 * project is **created only on Upcoming**, and each row can be **moved to
 * another stage**, singly or in bulk. A Completed or Cancelled project is
 * read-only until it is reopened.
 */
export default function ProjectsIndex({
    projects,
    company,
    stage,
    stages,
    statuses,
    billingMethods,
    clients,
    managers,
    tenderTypes,
    currencies,
    sortable,
    filterable,
    perPageOptions,
    filters,
    counts,
}: Props) {
    const routes = PROJECT_STAGE_ROUTES[stage.value];

    const canCreate = useCan('projects.management.projects.create');
    const canUpdate = useCan('projects.management.projects.update');
    const canDelete = useCan('projects.management.projects.delete');
    const canRestore = useCan('projects.management.projects.restore');
    const canForceDelete = useCan('projects.management.projects.force-delete');
    const canChangeStage = useCan('projects.management.projects.change-stage');

    const isDeleted = filters.view === 'trashed';
    const isClosed = stage.value === 'completed' || stage.value === 'cancelled';
    const canBulkDelete = isDeleted ? canForceDelete : canDelete;
    const canBulkStage = !isDeleted && canChangeStage;
    const canBulk = canBulkDelete || canBulkStage;

    const selection = useRowSelection(projects.data);

    const {
        draft,
        visit,
        setFilter,
        clear,
        hasActiveFilter,
        refresh,
        refreshing,
    } = useListFilters({
        filters,
        url: routes.list,
        only: ['projects', 'filters'],
        refreshOnly: ['projects', 'filters', 'counts'],
    });

    const sortProps = (column: string) => ({
        column,
        sortable,
        filters,
        onSort: (next: string) => visit(nextSort(filters, next)),
    });

    const plural = (count: number) => (count === 1 ? 'project' : 'projects');

    const clientFilterOptions = clients.map(({ value, label, hint }) => ({
        value: String(value),
        label,
        hint,
    }));
    const managerFilterOptions = managers.map(({ value, label, hint }) => ({
        value: String(value),
        label,
        hint,
    }));

    const pickerProps = {
        statuses,
        billingMethods,
        clients,
        managers,
        tenderTypes,
        currencies,
    };

    // The deadline matters while a tender is open, so only these two lists
    // carry it (owner, 2026-12-23).
    const showsTender =
        stage.value === 'upcoming' || stage.value === 'evaluation';

    const columns = 8 + (canBulk ? 1 : 0) + (showsTender ? 1 : 0);

    return (
        <>
            <Head title={`${stage.label} projects`} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={`${stage.label} projects`}
                        description={
                            company === null
                                ? 'The projects of the company you are working in.'
                                : `${STAGE_BLURBS[stage.value]} The projects of ${company.name} — moving one to another stage moves it to that list.`
                        }
                    />

                    {company !== null &&
                        !isDeleted &&
                        canCreate &&
                        'store' in routes && (
                            <ProjectFormDialog
                                submit={routes.store.form()}
                                {...pickerProps}
                                title="New project"
                                description={`Added to ${company.name} in Upcoming, and numbered automatically.`}
                            >
                                <Button data-test="new-project">
                                    <Plus /> New project
                                </Button>
                            </ProjectFormDialog>
                        )}
                </div>

                {company === null ? (
                    <NoCompanyPanel />
                ) : (
                    <>
                        <ListToolbar
                            perPage={filters.per_page}
                            perPageOptions={perPageOptions}
                            onPerPage={(per_page) => visit({ per_page })}
                            onClear={clear}
                            hasActiveFilter={hasActiveFilter}
                            onRefresh={refresh}
                            refreshing={refreshing}
                        >
                            <div role="tablist" className="tabs tabs-box">
                                <button
                                    type="button"
                                    role="tab"
                                    className={`tab ${isDeleted ? '' : 'tab-active'}`}
                                    onClick={() => visit({ view: 'active' })}
                                >
                                    Active
                                    <span className="ml-2 badge badge-sm">
                                        {counts.active}
                                    </span>
                                </button>

                                <button
                                    type="button"
                                    role="tab"
                                    className={`tab ${isDeleted ? 'tab-active' : ''}`}
                                    onClick={() => visit({ view: 'trashed' })}
                                    data-test="deleted-tab"
                                >
                                    Deleted
                                    <span className="ml-2 badge badge-sm">
                                        {counts.trashed}
                                    </span>
                                </button>
                            </div>
                        </ListToolbar>

                        {canBulk && (
                            <BulkActionBar
                                count={selection.count}
                                onClear={selection.clear}
                            >
                                {canBulkStage && (
                                    <ProjectStageDialog
                                        submit={routes.bulkStage.form()}
                                        stages={stages}
                                        currentStage={stage.value}
                                        ids={selection.selected}
                                        title={`Move ${selection.count} ${plural(selection.count)} to another stage?`}
                                        description={
                                            isClosed
                                                ? 'They leave this list. Moving a project out of Completed or Cancelled is a reopen and needs its own permission.'
                                                : 'They leave this list and appear in the list of the stage you choose.'
                                        }
                                        testId="bulk-stage-projects"
                                        onSuccess={selection.clear}
                                    >
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            data-test="bulk-stage-projects"
                                        >
                                            <ArrowRightLeft /> Change stage
                                        </Button>
                                    </ProjectStageDialog>
                                )}

                                {canBulkDelete && (
                                    <ConfirmActionDialog
                                        submit={
                                            isDeleted
                                                ? routes.bulkForceDelete.form()
                                                : routes.bulkDestroy.form()
                                        }
                                        title={
                                            isDeleted
                                                ? `Permanently delete ${selection.count} ${plural(selection.count)}?`
                                                : `Delete ${selection.count} ${plural(selection.count)}?`
                                        }
                                        description={
                                            isDeleted
                                                ? 'They are destroyed. Their audit history stays. This cannot be undone.'
                                                : 'They move to Deleted. Their project numbers stay reserved until they are permanently deleted.'
                                        }
                                        confirmLabel={
                                            isDeleted
                                                ? 'Delete permanently'
                                                : 'Delete'
                                        }
                                        onSuccess={selection.clear}
                                        testId="bulk-delete-projects"
                                        fields={selection.selected.map((id) => (
                                            <input
                                                key={id}
                                                type="hidden"
                                                name="ids[]"
                                                value={id}
                                            />
                                        ))}
                                    >
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            data-test="bulk-delete-projects"
                                        >
                                            <Trash2 />
                                            {isDeleted
                                                ? 'Delete permanently'
                                                : 'Delete'}
                                        </Button>
                                    </ConfirmActionDialog>
                                )}
                            </BulkActionBar>
                        )}

                        <div className="overflow-x-auto rounded-box border border-base-300/70">
                            <table className="table table-sm">
                                <thead>
                                    <tr>
                                        {canBulk && (
                                            <th className="w-10">
                                                <Checkbox
                                                    aria-label="Select every project on this page"
                                                    checked={
                                                        selection.allOnPage
                                                    }
                                                    indeterminate={
                                                        selection.someOnPage
                                                    }
                                                    onChange={
                                                        selection.toggleAll
                                                    }
                                                    data-test="select-all-projects"
                                                />
                                            </th>
                                        )}
                                        <SortableHeader {...sortProps('code')}>
                                            Number
                                        </SortableHeader>
                                        <SortableHeader {...sortProps('name')}>
                                            Name
                                        </SortableHeader>
                                        <th>Client</th>
                                        <th>Manager</th>
                                        <th>Billing</th>
                                        {showsTender && (
                                            <SortableHeader
                                                {...sortProps(
                                                    'tender_submission_at',
                                                )}
                                            >
                                                Tender submission
                                            </SortableHeader>
                                        )}
                                        <SortableHeader
                                            {...sortProps('start_date')}
                                        >
                                            Dates
                                        </SortableHeader>
                                        <SortableHeader
                                            {...sortProps('budget')}
                                            className="text-right"
                                        >
                                            Budget
                                        </SortableHeader>
                                        <th>
                                            {isDeleted ? 'Deleted' : 'Status'}
                                        </th>
                                        <th className="w-36" />
                                    </tr>

                                    <ColumnFilterRow
                                        filterable={filterable}
                                        draft={draft}
                                        onFilter={setFilter}
                                        cells={[
                                            ...(canBulk
                                                ? [{ type: 'none' as const }]
                                                : []),
                                            {
                                                type: 'text',
                                                column: 'code',
                                                label: 'number',
                                            },
                                            {
                                                type: 'text',
                                                column: 'name',
                                                label: 'name',
                                            },
                                            {
                                                type: 'select',
                                                column: 'client_id',
                                                label: 'client',
                                                testId: 'client-filter',
                                                options: [
                                                    { value: '', label: 'All' },
                                                    ...clientFilterOptions,
                                                ],
                                            },
                                            {
                                                type: 'select',
                                                column: 'manager_employee_id',
                                                label: 'manager',
                                                testId: 'manager-filter',
                                                options: [
                                                    { value: '', label: 'All' },
                                                    ...managerFilterOptions,
                                                ],
                                            },
                                            {
                                                type: 'select',
                                                column: 'billing_method',
                                                label: 'billing method',
                                                testId: 'billing-filter',
                                                options: [
                                                    { value: '', label: 'All' },
                                                    ...billingMethods,
                                                ],
                                            },
                                            ...(showsTender
                                                ? [{ type: 'none' as const }]
                                                : []),
                                            { type: 'none' },
                                            { type: 'none' },
                                            isDeleted
                                                ? { type: 'none' }
                                                : {
                                                      type: 'select',
                                                      column: 'status',
                                                      label: 'status',
                                                      testId: 'status-filter',
                                                      options: [
                                                          {
                                                              value: '',
                                                              label: 'All',
                                                          },
                                                          ...statuses,
                                                      ],
                                                  },
                                            { type: 'none' },
                                        ]}
                                    />
                                </thead>
                                <tbody>
                                    {projects.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={columns + 1}
                                                className="text-center text-base-content/60"
                                            >
                                                {isDeleted
                                                    ? `No deleted ${stage.label.toLowerCase()} projects.`
                                                    : `No ${stage.label.toLowerCase()} projects match these filters.`}
                                            </td>
                                        </tr>
                                    )}

                                    {projects.data.map((project) => (
                                        <tr key={project.id}>
                                            {canBulk && (
                                                <td>
                                                    <Checkbox
                                                        aria-label={`Select ${project.name}`}
                                                        checked={selection.isSelected(
                                                            project.id,
                                                        )}
                                                        onChange={() =>
                                                            selection.toggle(
                                                                project.id,
                                                            )
                                                        }
                                                        data-test="select-project"
                                                    />
                                                </td>
                                            )}
                                            <td className="font-mono text-xs whitespace-nowrap">
                                                <Link
                                                    href={routes.show(
                                                        project.id,
                                                    )}
                                                    className="link link-hover"
                                                >
                                                    {project.code}
                                                </Link>
                                            </td>

                                            <td className="font-medium">
                                                <Link
                                                    href={routes.show(
                                                        project.id,
                                                    )}
                                                    className="link link-hover"
                                                    data-test="open-project"
                                                >
                                                    {project.name}
                                                </Link>
                                            </td>

                                            <td>{project.client_name}</td>

                                            <td>{project.manager_name}</td>

                                            <td className="text-xs">
                                                {PROJECT_BILLING_METHOD_LABELS[
                                                    project.billing_method as keyof typeof PROJECT_BILLING_METHOD_LABELS
                                                ] ?? project.billing_method}
                                            </td>

                                            {showsTender && (
                                                <td className="text-xs whitespace-nowrap">
                                                    {project.tender_submission_at ===
                                                    null
                                                        ? '—'
                                                        : formatLocalDateTime(
                                                              project.tender_submission_at,
                                                          )}
                                                </td>
                                            )}

                                            <td className="text-xs whitespace-nowrap">
                                                {project.start_date ?? '—'}
                                                {' → '}
                                                {project.end_date ?? '—'}
                                            </td>

                                            <td className="text-right text-xs whitespace-nowrap">
                                                {project.budget === null
                                                    ? '—'
                                                    : `${project.currency} ${Number(project.budget).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`}
                                            </td>

                                            <td>
                                                {isDeleted ? (
                                                    <span className="text-xs text-base-content/60">
                                                        {project.deleted_at}
                                                    </span>
                                                ) : (
                                                    <span
                                                        className={`badge badge-sm ${project.status === RECORD_STATUS.Active ? 'badge-success' : 'badge-warning'}`}
                                                    >
                                                        {project.status ===
                                                        RECORD_STATUS.Active
                                                            ? 'Active'
                                                            : 'Inactive'}
                                                    </span>
                                                )}
                                            </td>

                                            <td>
                                                <div className="flex items-center justify-end gap-1">
                                                    {isDeleted ? (
                                                        <>
                                                            {canRestore && (
                                                                <ConfirmActionDialog
                                                                    submit={routes.restore.form(
                                                                        project.id,
                                                                    )}
                                                                    title={`Restore ${project.code}?`}
                                                                    description="It moves back to Active, in the stage it was deleted from."
                                                                    confirmLabel="Restore"
                                                                    testId="restore-project"
                                                                >
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Restore ${project.code}`}
                                                                        data-test="restore-project"
                                                                    >
                                                                        <RotateCcw />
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
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Permanently delete ${project.code}`}
                                                                        data-test="force-delete-project"
                                                                    >
                                                                        <Trash2 className="text-error" />
                                                                    </Button>
                                                                </ConfirmActionDialog>
                                                            )}
                                                        </>
                                                    ) : (
                                                        <>
                                                            {canChangeStage && (
                                                                <ProjectStageDialog
                                                                    submit={routes.stage.form(
                                                                        project.id,
                                                                    )}
                                                                    stages={
                                                                        stages
                                                                    }
                                                                    currentStage={
                                                                        stage.value
                                                                    }
                                                                    title={`Move ${project.code} to another stage?`}
                                                                    description={
                                                                        isClosed
                                                                            ? 'Moving a project out of Completed or Cancelled is a reopen and needs its own permission.'
                                                                            : 'It leaves this list and appears in the list of the stage you choose.'
                                                                    }
                                                                    testId="stage-project"
                                                                >
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Change stage of ${project.code}`}
                                                                        data-test="stage-project"
                                                                    >
                                                                        <ArrowRightLeft />
                                                                    </Button>
                                                                </ProjectStageDialog>
                                                            )}

                                                            {canUpdate &&
                                                                !isClosed && (
                                                                    <ProjectFormDialog
                                                                        submit={routes.update.form(
                                                                            project.id,
                                                                        )}
                                                                        {...pickerProps}
                                                                        project={
                                                                            project
                                                                        }
                                                                        title={`Edit ${project.code}`}
                                                                        description="Making a project inactive keeps it on record. Its stage is changed with Change stage, not here."
                                                                    >
                                                                        <Button
                                                                            variant="ghost"
                                                                            size="icon"
                                                                            aria-label={`Edit ${project.code}`}
                                                                            data-test="edit-project"
                                                                        >
                                                                            <Pencil />
                                                                        </Button>
                                                                    </ProjectFormDialog>
                                                                )}

                                                            {canDelete && (
                                                                <ConfirmActionDialog
                                                                    submit={routes.destroy.form(
                                                                        project.id,
                                                                    )}
                                                                    title={`Delete ${project.code}?`}
                                                                    description="It moves to Deleted. Its project number stays reserved until it is permanently deleted."
                                                                    confirmLabel="Delete"
                                                                    testId="delete-project"
                                                                >
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        aria-label={`Delete ${project.code}`}
                                                                        data-test="delete-project"
                                                                    >
                                                                        <Trash2 className="text-error" />
                                                                    </Button>
                                                                </ConfirmActionDialog>
                                                            )}
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <Pagination page={projects} />
                    </>
                )}
            </div>
        </>
    );
}

ProjectsIndex.layout = {
    breadcrumbs: [{ title: 'Projects', href: upcomingList() }],
};
