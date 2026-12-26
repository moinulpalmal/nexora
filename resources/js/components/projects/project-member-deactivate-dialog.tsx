import type { ReactNode } from 'react';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import Combobox from '@/components/ui/combobox';
import { Label } from '@/components/ui/label';
import { RECORD_STATUS } from '@/lib/enums';
import type { ProjectMember } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Deactivate a team member (owner, 2026-12-26) — never deleted. Built on
 * `ConfirmActionDialog`, as `ProjectStageDialog` is: a combobox among its
 * `fields` when the member carries open tasks or a tender-document
 * responsibility, since those have to transfer to another active member of
 * the same team before the write goes through. The server is still the one
 * that decides whether a successor is actually required — this dialog always
 * offers the picker so the write is never refused for a reason the dialog
 * could have asked for up front.
 */
export default function ProjectMemberDeactivateDialog({
    submit,
    member,
    members,
    children,
}: {
    submit: RouteFormDefinition<'post'>;
    member: ProjectMember;
    /** Every other member of the same team, so a successor can be chosen among the active ones. */
    members: ProjectMember[];
    /** The trigger. */
    children: ReactNode;
}) {
    const successors = members
        .filter(
            (candidate) =>
                candidate.id !== member.id &&
                candidate.member_status === RECORD_STATUS.Active,
        )
        .map((candidate) => ({
            value: String(candidate.id),
            label: `${candidate.name} (${candidate.employee_code})`,
        }));

    return (
        <ConfirmActionDialog
            submit={submit}
            title={`Deactivate ${member.name}?`}
            description={
                successors.length > 0
                    ? "They leave the team's active roster. If they carry open tasks or are responsible for a tender document, choose who takes over — required only when there is work to transfer."
                    : "They leave the team's active roster. They can be activated again later."
            }
            confirmLabel="Deactivate"
            testId="deactivate-project-member"
            fields={
                successors.length > 0 && (
                    <div className="mb-4 grid content-start gap-1.5">
                        <Label htmlFor="deactivate-member-successor">
                            If they have open work, who takes it over?
                        </Label>
                        <Combobox
                            id="deactivate-member-successor"
                            name="successor_member_id"
                            options={successors}
                            data-test="deactivate-member-successor"
                        />
                    </div>
                )
            }
        >
            {children}
        </ConfirmActionDialog>
    );
}
