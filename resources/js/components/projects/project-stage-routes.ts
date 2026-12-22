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
import * as completed from '@/routes/projects/management/completed';
import * as evaluation from '@/routes/projects/management/evaluation';
import * as onHold from '@/routes/projects/management/on-hold';
import * as running from '@/routes/projects/management/running';
import * as upcoming from '@/routes/projects/management/upcoming';

/**
 * The routes of one Projects → Management stage list. The six lists are one
 * table cut six ways, so each stage has its own set of named routes
 * (`projects.management.{stage}.*`) and the page picks the set of the stage it
 * was rendered for. Only Upcoming has `store`: a project is created there and
 * reaches the other lists through the change-stage action.
 */
const upcomingRoutes = { list: upcomingList, ...upcoming };
const evaluationRoutes = { list: evaluationList, ...evaluation };
const runningRoutes = { list: runningList, ...running };
const onHoldRoutes = { list: onHoldList, ...onHold };
const completedRoutes = { list: completedList, ...completed };
const cancelledRoutes = { list: cancelledList, ...cancelled };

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
