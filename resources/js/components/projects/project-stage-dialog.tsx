import type { ReactNode } from 'react';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import Combobox from '@/components/ui/combobox';
import { Label } from '@/components/ui/label';
import type { EnumOption } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Move one project — or the ticked ones — to another stage, and so to another
 * of the six Management lists (owner, 2026-12-22). Built on
 * `ConfirmActionDialog`: the stage is a combobox among its `fields`, and a bulk
 * move adds the ticked ids as hidden inputs.
 *
 * Any stage may move to any other, forward or back, so every stage but the
 * current one is offered. **Leaving Completed or Cancelled is a reopen**: the
 * server asks for a separate permission and says so when it is missing, and the
 * dialog says so up front. **Unfinished tasks block a forward move** (owner,
 * 2026-12-26): `blockers` greys out the stages this project cannot move to
 * right now and shows why, as a hint — convenience only, since the server
 * refuses the same move regardless (ARCHITECTURE.md §8.3). A bulk move names
 * no blockers (each ticked row may differ), so the picker stays fully open and
 * a refused row is reported afterwards, per row.
 */
export default function ProjectStageDialog({
    submit,
    stages,
    currentStage,
    blockers,
    ids,
    title,
    description,
    testId,
    onSuccess,
    children,
}: {
    submit: RouteFormDefinition<'post'>;
    /** `ProjectStage::options()`. */
    stages: EnumOption[];
    /** The stage of the list the dialog was opened on. */
    currentStage: string;
    /** Stage value → why a move there is blocked by open tasks; absent for a bulk move. */
    blockers?: Record<string, string>;
    /** The ticked ids of a bulk move; none for a single row. */
    ids?: number[];
    title: string;
    description: string;
    testId: string;
    onSuccess?: () => void;
    /** The trigger. */
    children: ReactNode;
}) {
    return (
        <ConfirmActionDialog
            submit={submit}
            title={title}
            description={description}
            confirmLabel="Move"
            confirmVariant="default"
            testId={testId}
            onSuccess={onSuccess}
            fields={
                <div className="mb-4 grid content-start gap-1.5">
                    {ids?.map((id) => (
                        <input key={id} type="hidden" name="ids[]" value={id} />
                    ))}

                    <Label htmlFor={`${testId}-stage`}>Move to</Label>
                    <Combobox
                        id={`${testId}-stage`}
                        name="stage"
                        options={stages
                            .filter((stage) => stage.value !== currentStage)
                            .map((stage) => {
                                const blocker = blockers?.[stage.value];

                                return blocker
                                    ? {
                                          ...stage,
                                          disabled: true,
                                          hint: blocker,
                                      }
                                    : stage;
                            })}
                        required
                        data-test={`${testId}-stage`}
                    />
                </div>
            }
        >
            {children}
        </ConfirmActionDialog>
    );
}
