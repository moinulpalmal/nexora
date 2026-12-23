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
import * as completed from '@/routes/projects/management/completed';
import * as completedMembers from '@/routes/projects/management/completed/members';
import * as evaluation from '@/routes/projects/management/evaluation';
import * as evaluationMembers from '@/routes/projects/management/evaluation/members';
import * as onHold from '@/routes/projects/management/on-hold';
import * as onHoldMembers from '@/routes/projects/management/on-hold/members';
import * as running from '@/routes/projects/management/running';
import * as runningMembers from '@/routes/projects/management/running/members';
import * as upcoming from '@/routes/projects/management/upcoming';
import * as upcomingMembers from '@/routes/projects/management/upcoming/members';

/**
 * The routes of one Projects → Management stage list. The six lists are one
 * table cut six ways, so each stage has its own set of named routes
 * (`projects.management.{stage}.*`) and the page picks the set of the stage it
 * was rendered for. Only Upcoming has `store`: a project is created there and
 * reaches the other lists through the change-stage action.
 *
 * `members` is a project's team (owner, 2026-12-23). Wayfinder keeps it in a
 * file of its own and out of the stage's named exports, so it is joined here.
 */
const upcomingRoutes = {
    list: upcomingList,
    ...upcoming,
    members: upcomingMembers,
};
const evaluationRoutes = {
    list: evaluationList,
    ...evaluation,
    members: evaluationMembers,
};
const runningRoutes = {
    list: runningList,
    ...running,
    members: runningMembers,
};
const onHoldRoutes = {
    list: onHoldList,
    ...onHold,
    members: onHoldMembers,
};
const completedRoutes = {
    list: completedList,
    ...completed,
    members: completedMembers,
};
const cancelledRoutes = {
    list: cancelledList,
    ...cancelled,
    members: cancelledMembers,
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
