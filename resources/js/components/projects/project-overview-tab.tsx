import { useSyncExternalStore } from 'react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { PROJECT_BILLING_METHOD_LABELS } from '@/lib/enums';
import { formatDateTime, formatLocalDateTime } from '@/lib/utils';
import type {
    ProjectDetails,
    ProjectMember,
    ProjectTask,
    TenderDocument,
    TenderProductLine,
} from '@/types';

export type ProjectTabKey =
    'overview' | 'team' | 'documents' | 'products' | 'tasks';

/** An amount in the project's currency, as the lists show the budget. */
export function money(amount: string | null, currency: string) {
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
export function Moment({ value }: { value: string }) {
    return useSyncExternalStore(
        noSubscription,
        () => formatDateTime(value),
        () => null,
    );
}

/**
 * How long until the tender is submitted, worked out in the browser only: it
 * depends on the reader's clock, and the server pass has another one. The
 * submission is a wall-clock value, so only its date is compared, by calendar
 * day.
 */
function useTimeLeft(submissionAt: string): string | null {
    return useSyncExternalStore(
        noSubscription,
        () => {
            const [year, month, day] = submissionAt
                .slice(0, 10)
                .split('-')
                .map(Number);
            const now = new Date();
            const today = Date.UTC(
                now.getFullYear(),
                now.getMonth(),
                now.getDate(),
            );
            const days = Math.round(
                (Date.UTC(year, month - 1, day) - today) / 86_400_000,
            );

            if (days > 1) {
                return `${days} days left`;
            }

            if (days === 1) {
                return '1 day left';
            }

            return days === 0 ? 'Due today' : 'Date passed';
        },
        () => null,
    );
}

export function DetailsCard({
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
export function Fact({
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

function Tile({
    label,
    testId,
    children,
}: {
    label: string;
    testId: string;
    children: ReactNode;
}) {
    return (
        <div
            className="rounded-box border border-base-300/70 bg-base-100 px-4 py-3"
            data-test={testId}
        >
            <div className="text-xs text-base-content/60">{label}</div>
            <div className="text-lg font-semibold tabular-nums">
                {children || '—'}
            </div>
        </div>
    );
}

function SummaryBlock({
    title,
    testId,
    viewLabel,
    onView,
    children,
}: {
    title: string;
    testId: string;
    viewLabel: string;
    onView: () => void;
    children: ReactNode;
}) {
    return (
        <Card
            className="h-full gap-2 border-base-300/70 py-4"
            data-test={testId}
        >
            <CardHeader className="flex-row items-center justify-between gap-3 px-4">
                <CardTitle>{title}</CardTitle>
                <button
                    type="button"
                    className="link text-xs link-primary"
                    onClick={onView}
                    data-test={`${testId}-view`}
                >
                    {viewLabel}
                </button>
            </CardHeader>
            <CardContent className="space-y-1 px-4 text-sm">
                {children}
            </CardContent>
        </Card>
    );
}

/** The team's names, the first few and a count of the rest. */
function namesOf(names: string[]): string {
    const shown = names.slice(0, 4).join(', ');

    return names.length > 4 ? `${shown} and ${names.length - 4} more` : shown;
}

/**
 * The Overview tab of the Project Details page (owner, 2026-12-24): a summary
 * — figures, how the tender papers stand, the team and the goods list — then
 * the facts of the project. Everything is worked out from what the page already
 * has; each summary block links to the tab it summarises. Every fact appears
 * once: budget and security amount are tiles, not repeated in a card.
 */
export default function ProjectOverviewTab({
    project,
    members,
    tenderDocuments,
    tenderProducts,
    tenderProductsTotal,
    tasks,
    isUpcoming,
    onSelectTab,
}: {
    project: ProjectDetails;
    members: ProjectMember[];
    tenderDocuments: TenderDocument[];
    tenderProducts: TenderProductLine[];
    tenderProductsTotal: string | null;
    tasks: ProjectTask[];
    /** The project is Upcoming and not deleted: only then does a tender deadline count down or a paper count as overdue. */
    isUpcoming: boolean;
    onSelectTab: (tab: ProjectTabKey) => void;
}) {
    const hasTender = project.tender_type_id !== null;
    const timeLeft = useTimeLeft(project.tender_submission_at ?? '');

    const uploaded = tenderDocuments.filter(
        (document) => document.state === 'uploaded',
    ).length;
    const overdue = isUpcoming
        ? tenderDocuments.filter((document) => document.state === 'overdue')
              .length
        : 0;
    const nextDeadline =
        tenderDocuments
            .filter((document) => document.state !== 'uploaded')
            .map((document) => document.upload_deadline)
            .sort()[0] ?? null;

    const unpriced = tenderProducts.filter(
        (line) => line.unit_price === null,
    ).length;
    const openTasks = tasks.filter(
        (task) => task.status.value !== 'completed',
    ).length;
    const submittedTasks = tasks.filter(
        (task) => task.status.value === 'submitted',
    ).length;
    const overdueTasks = tasks.filter((task) => task.overdue).length;
    const teamNames = [
        project.manager.name,
        ...members.map((member) => member.name),
    ];

    return (
        <div className="space-y-4" data-test="project-overview">
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Tile label="Budget" testId="tile-budget">
                    {money(project.budget, project.currency)}
                </Tile>

                {hasTender && (
                    <Tile label="Tender security" testId="tile-security">
                        {money(
                            project.tender_security_amount,
                            project.currency,
                        )}
                    </Tile>
                )}

                {hasTender && (
                    <Tile
                        label={
                            isUpcoming
                                ? 'Time left to submit'
                                : 'Submission date'
                        }
                        testId="tile-time-left"
                    >
                        {isUpcoming
                            ? timeLeft
                            : project.tender_submission_at &&
                              formatLocalDateTime(project.tender_submission_at)}
                    </Tile>
                )}

                <Tile label="Estimated tender products" testId="tile-products">
                    {money(tenderProductsTotal, project.currency)}
                </Tile>
            </div>

            <div className="grid items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryBlock
                    title="Tasks"
                    testId="summary-tasks"
                    viewLabel="View tasks"
                    onView={() => onSelectTab('tasks')}
                >
                    {tasks.length === 0 ? (
                        <p className="text-base-content/60">
                            No tasks assigned yet.
                        </p>
                    ) : (
                        <>
                            <p>
                                <span className="font-medium">{openTasks}</span>{' '}
                                open of {tasks.length}
                            </p>
                            {submittedTasks > 0 && (
                                <p className="text-info">
                                    {submittedTasks} awaiting review
                                </p>
                            )}
                            {overdueTasks > 0 && (
                                <p className="text-error">
                                    {overdueTasks} overdue
                                </p>
                            )}
                        </>
                    )}
                </SummaryBlock>

                <SummaryBlock
                    title="Tender documents"
                    testId="summary-documents"
                    viewLabel="View documents"
                    onView={() => onSelectTab('documents')}
                >
                    {tenderDocuments.length === 0 ? (
                        <p className="text-base-content/60">
                            No papers on the checklist.
                        </p>
                    ) : (
                        <>
                            <p>
                                <span className="font-medium">
                                    {uploaded} of {tenderDocuments.length}
                                </span>{' '}
                                uploaded
                            </p>
                            {overdue > 0 && (
                                <p className="text-error">{overdue} overdue</p>
                            )}
                            {nextDeadline && (
                                <p className="text-base-content/60">
                                    Next deadline: {nextDeadline}
                                </p>
                            )}
                        </>
                    )}
                </SummaryBlock>

                <SummaryBlock
                    title="Team"
                    testId="summary-team"
                    viewLabel="View team"
                    onView={() => onSelectTab('team')}
                >
                    <p>
                        <span className="font-medium">{teamNames.length}</span>{' '}
                        {teamNames.length === 1 ? 'person' : 'people'}
                    </p>
                    <p className="text-base-content/60">{namesOf(teamNames)}</p>
                </SummaryBlock>

                <SummaryBlock
                    title="Tender products"
                    testId="summary-products"
                    viewLabel="View products"
                    onView={() => onSelectTab('products')}
                >
                    {tenderProducts.length === 0 ? (
                        <p className="text-base-content/60">
                            No products listed.
                        </p>
                    ) : (
                        <>
                            <p>
                                <span className="font-medium">
                                    {tenderProducts.length}
                                </span>{' '}
                                {tenderProducts.length === 1 ? 'line' : 'lines'}
                            </p>
                            {unpriced > 0 && (
                                <p className="text-base-content/60">
                                    {unpriced} without a price
                                </p>
                            )}
                        </>
                    )}
                </SummaryBlock>
            </div>

            <div className="grid items-start gap-4 lg:grid-cols-2">
                <DetailsCard title="Key facts">
                    <Fact label="Project manager">
                        {project.manager.name} ({project.manager.employee_code})
                    </Fact>
                    <Fact label="Billing method">
                        {PROJECT_BILLING_METHOD_LABELS[
                            project.billing_method as keyof typeof PROJECT_BILLING_METHOD_LABELS
                        ] ?? project.billing_method}
                    </Fact>
                    <Fact label="Currency">{project.currency}</Fact>
                    <Fact label="Start date">{project.start_date}</Fact>
                    <Fact label="End date">{project.end_date}</Fact>
                </DetailsCard>

                <DetailsCard title="Tender">
                    <Fact label="Tender type">{project.tender_type_name}</Fact>
                    <Fact label="Submission date">
                        {project.tender_submission_at &&
                            formatLocalDateTime(project.tender_submission_at)}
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
                    <Fact label="Last updated by">{project.updated_by}</Fact>
                    <Fact label="Last updated on">
                        {project.updated_at && (
                            <Moment value={project.updated_at} />
                        )}
                    </Fact>
                </DetailsCard>
            </div>
        </div>
    );
}
