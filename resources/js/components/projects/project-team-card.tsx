import { Pencil, Trash2, UserPlus } from 'lucide-react';
import ProjectMemberRoleDialog from '@/components/projects/project-member-role-dialog';
import ProjectMembersDialog from '@/components/projects/project-members-dialog';
import type { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { RECORD_STATUS } from '@/lib/enums';
import type {
    ProjectDetails,
    ProjectMember,
    ProjectMemberOption,
} from '@/types';

type StageRoutes =
    (typeof PROJECT_STAGE_ROUTES)[keyof typeof PROJECT_STAGE_ROUTES];

/**
 * The Team card of the Project Details page (owner, 2026-12-23): the project
 * manager, who leads the team, then its members in the order they joined.
 *
 * Anyone who may view the project reads the team. The buttons need their own
 * permission **and** a project whose team can be changed — neither deleted nor
 * Completed or Cancelled; the server refuses the same writes with a sentence.
 */
export default function ProjectTeamCard({
    project,
    members,
    memberOptions,
    routes,
    editable,
}: {
    project: ProjectDetails;
    members: ProjectMember[];
    /** Empty unless the actor may add and the team can be changed. */
    memberOptions: ProjectMemberOption[];
    routes: StageRoutes;
    /** The project is neither deleted nor closed. */
    editable: boolean;
}) {
    const canAdd = useCan('projects.management.members.create') && editable;
    const canUpdate = useCan('projects.management.members.update') && editable;
    const canDelete = useCan('projects.management.members.delete') && editable;

    return (
        <Card
            className="gap-3 border-base-300/70 py-4"
            data-test="project-team"
        >
            <CardHeader className="flex-row items-center justify-between gap-3 px-4">
                <CardTitle>Team ({members.length + 1})</CardTitle>

                {canAdd && (
                    <ProjectMembersDialog
                        submit={routes.members.store.form(project.id)}
                        options={memberOptions}
                        title={`Add members to ${project.code}`}
                        testId="save-project-members"
                    >
                        <Button size="sm" data-test="add-project-members">
                            <UserPlus /> Add members
                        </Button>
                    </ProjectMembersDialog>
                )}
            </CardHeader>

            <CardContent className="px-4">
                <div className="overflow-x-auto">
                    <table className="table table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role on this project</th>
                                <th>Designation</th>
                                <th>Phone</th>
                                <th>Email</th>
                                {(canUpdate || canDelete) && (
                                    <th className="w-24">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody>
                            <tr data-test="project-team-manager">
                                <td>
                                    <Person
                                        name={project.manager.name}
                                        code={project.manager.employee_code}
                                    />
                                </td>
                                <td>
                                    <span className="badge badge-sm badge-primary">
                                        Project manager
                                    </span>
                                </td>
                                <td>{project.manager.designation}</td>
                                <td>{project.manager.phone ?? '—'}</td>
                                <td>{project.manager.email}</td>
                                {(canUpdate || canDelete) && <td />}
                            </tr>

                            {members.map((member) => (
                                <tr key={member.id} data-test="project-member">
                                    <td>
                                        <Person
                                            name={member.name}
                                            code={member.employee_code}
                                            inactive={
                                                member.status !==
                                                RECORD_STATUS.Active
                                            }
                                        />
                                    </td>
                                    <td>{member.role}</td>
                                    <td>{member.designation}</td>
                                    <td>{member.phone ?? '—'}</td>
                                    <td>{member.email}</td>
                                    {(canUpdate || canDelete) && (
                                        <td>
                                            <div className="flex justify-end gap-1">
                                                {canUpdate && (
                                                    <ProjectMemberRoleDialog
                                                        submit={routes.members.update.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                member: member.id,
                                                            },
                                                        )}
                                                        member={member}
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Change role of ${member.name}`}
                                                            data-test="edit-project-member"
                                                        >
                                                            <Pencil />
                                                        </Button>
                                                    </ProjectMemberRoleDialog>
                                                )}

                                                {canDelete && (
                                                    <ConfirmActionDialog
                                                        submit={routes.members.destroy.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                member: member.id,
                                                            },
                                                        )}
                                                        title={`Remove ${member.name} from the team?`}
                                                        description="They leave this project's team. The removal stays in the project's history, and they can be added again later."
                                                        confirmLabel="Remove"
                                                        testId="remove-project-member"
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Remove ${member.name} from the team`}
                                                            data-test="remove-project-member"
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </ConfirmActionDialog>
                                                )}
                                            </div>
                                        </td>
                                    )}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                {members.length === 0 && (
                    <p
                        className="pt-3 text-sm text-base-content/60"
                        data-test="project-team-empty"
                    >
                        No members yet.
                        {canAdd &&
                            ' Press Add members to put people on the team.'}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

/** A name over its employee ID, with an Inactive mark for a deactivated employee. */
function Person({
    name,
    code,
    inactive = false,
}: {
    name: string;
    code: string;
    inactive?: boolean;
}) {
    return (
        <div>
            <span className="font-medium">{name}</span>
            {inactive && (
                <span className="ml-2 badge badge-xs badge-warning">
                    Inactive
                </span>
            )}
            <div className="font-mono text-xs text-base-content/60">{code}</div>
        </div>
    );
}
