import type { ProjectStage } from '@/lib/enums';
import {
    cancelled as cancelledList,
    completed as completedList,
    evaluation as evaluationList,
    onHold as onHoldList,
    running as runningList,
    upcoming as upcomingList,
} from '@/routes/projects/management';
import * as cancelled from '@/routes/projects/management/cancelled';
import * as cancelledMembers from '@/routes/projects/management/cancelled/members';
import * as cancelledTasks from '@/routes/projects/management/cancelled/tasks';
import * as cancelledTaskComments from '@/routes/projects/management/cancelled/tasks/comments';
import * as cancelledTaskCommentFiles from '@/routes/projects/management/cancelled/tasks/comments/files';
import * as cancelledTenderDocuments from '@/routes/projects/management/cancelled/tender-documents';
import * as cancelledTenderDocumentFiles from '@/routes/projects/management/cancelled/tender-documents/files';
import * as completed from '@/routes/projects/management/completed';
import * as completedMembers from '@/routes/projects/management/completed/members';
import * as completedTasks from '@/routes/projects/management/completed/tasks';
import * as completedTaskComments from '@/routes/projects/management/completed/tasks/comments';
import * as completedTaskCommentFiles from '@/routes/projects/management/completed/tasks/comments/files';
import * as completedTenderDocuments from '@/routes/projects/management/completed/tender-documents';
import * as completedTenderDocumentFiles from '@/routes/projects/management/completed/tender-documents/files';
import * as evaluation from '@/routes/projects/management/evaluation';
import * as evaluationMembers from '@/routes/projects/management/evaluation/members';
import * as evaluationTasks from '@/routes/projects/management/evaluation/tasks';
import * as evaluationTaskComments from '@/routes/projects/management/evaluation/tasks/comments';
import * as evaluationTaskCommentFiles from '@/routes/projects/management/evaluation/tasks/comments/files';
import * as evaluationTenderDocuments from '@/routes/projects/management/evaluation/tender-documents';
import * as evaluationTenderDocumentFiles from '@/routes/projects/management/evaluation/tender-documents/files';
import * as onHold from '@/routes/projects/management/on-hold';
import * as onHoldMembers from '@/routes/projects/management/on-hold/members';
import * as onHoldTasks from '@/routes/projects/management/on-hold/tasks';
import * as onHoldTaskComments from '@/routes/projects/management/on-hold/tasks/comments';
import * as onHoldTaskCommentFiles from '@/routes/projects/management/on-hold/tasks/comments/files';
import * as onHoldTenderDocuments from '@/routes/projects/management/on-hold/tender-documents';
import * as onHoldTenderDocumentFiles from '@/routes/projects/management/on-hold/tender-documents/files';
import * as running from '@/routes/projects/management/running';
import * as runningMembers from '@/routes/projects/management/running/members';
import * as runningTasks from '@/routes/projects/management/running/tasks';
import * as runningTaskComments from '@/routes/projects/management/running/tasks/comments';
import * as runningTaskCommentFiles from '@/routes/projects/management/running/tasks/comments/files';
import * as runningTenderDocuments from '@/routes/projects/management/running/tender-documents';
import * as runningTenderDocumentFiles from '@/routes/projects/management/running/tender-documents/files';
import * as upcoming from '@/routes/projects/management/upcoming';
import * as upcomingMembers from '@/routes/projects/management/upcoming/members';
import * as upcomingTasks from '@/routes/projects/management/upcoming/tasks';
import * as upcomingTaskComments from '@/routes/projects/management/upcoming/tasks/comments';
import * as upcomingTaskCommentFiles from '@/routes/projects/management/upcoming/tasks/comments/files';
import * as upcomingTenderDocuments from '@/routes/projects/management/upcoming/tender-documents';
import * as upcomingTenderDocumentFiles from '@/routes/projects/management/upcoming/tender-documents/files';

/**
 * The routes of one Projects → Management stage list. The six lists are one
 * table cut six ways, so each stage has its own set of named routes
 * (`projects.management.{stage}.*`) and the page picks the set of the stage it
 * was rendered for. Only Upcoming has `store`: a project is created there and
 * reaches the other lists through the change-stage action.
 *
 * `members` is a project's team (owner, 2026-12-23). Wayfinder keeps it in a
 * file of its own and out of the stage's named exports, so it is joined here.
 *
 * `tenderDocuments` is a project's tender checklist (owner, 2026-12-23), with its
 * `files` — upload, remove, and the two reads (`view` inline, `download`) — joined
 * the same way.
 *
 * `tasks` is the work assigned on the project, across every phase (owner,
 * 2026-12-26), with its `comments` — the thread, store/destroy — and that
 * thread's own `files` (view inline, download), joined the same way.
 */
const upcomingRoutes = {
    list: upcomingList,
    ...upcoming,
    members: upcomingMembers,
    tasks: {
        ...upcomingTasks,
        comments: {
            ...upcomingTaskComments,
            files: upcomingTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...upcomingTenderDocuments,
        files: upcomingTenderDocumentFiles,
    },
};
const evaluationRoutes = {
    list: evaluationList,
    ...evaluation,
    members: evaluationMembers,
    tasks: {
        ...evaluationTasks,
        comments: {
            ...evaluationTaskComments,
            files: evaluationTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...evaluationTenderDocuments,
        files: evaluationTenderDocumentFiles,
    },
};
const runningRoutes = {
    list: runningList,
    ...running,
    members: runningMembers,
    tasks: {
        ...runningTasks,
        comments: {
            ...runningTaskComments,
            files: runningTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...runningTenderDocuments,
        files: runningTenderDocumentFiles,
    },
};
const onHoldRoutes = {
    list: onHoldList,
    ...onHold,
    members: onHoldMembers,
    tasks: {
        ...onHoldTasks,
        comments: {
            ...onHoldTaskComments,
            files: onHoldTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...onHoldTenderDocuments,
        files: onHoldTenderDocumentFiles,
    },
};
const completedRoutes = {
    list: completedList,
    ...completed,
    members: completedMembers,
    tasks: {
        ...completedTasks,
        comments: {
            ...completedTaskComments,
            files: completedTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...completedTenderDocuments,
        files: completedTenderDocumentFiles,
    },
};
const cancelledRoutes = {
    list: cancelledList,
    ...cancelled,
    members: cancelledMembers,
    tasks: {
        ...cancelledTasks,
        comments: {
            ...cancelledTaskComments,
            files: cancelledTaskCommentFiles,
        },
    },
    tenderDocuments: {
        ...cancelledTenderDocuments,
        files: cancelledTenderDocumentFiles,
    },
};

export const PROJECT_STAGE_ROUTES = {
    upcoming: upcomingRoutes,
    evaluation: evaluationRoutes,
    running: runningRoutes,
    'on-hold': onHoldRoutes,
    completed: completedRoutes,
    cancelled: cancelledRoutes,
} as const satisfies Record<ProjectStage, unknown>;

/** The Management menu, in the order the sidebar and the stage dialog list it. */
export const PROJECT_STAGE_ORDER: ProjectStage[] = [
    'upcoming',
    'evaluation',
    'running',
    'on-hold',
    'completed',
    'cancelled',
];
