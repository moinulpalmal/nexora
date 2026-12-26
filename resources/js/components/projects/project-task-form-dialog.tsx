import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import InputError from '@/components/input-error';
import FormDialogFooter from '@/components/shared/form-dialog-footer';
import type { ComboboxOption } from '@/components/ui/combobox';
import Combobox from '@/components/ui/combobox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormDialog } from '@/hooks/use-form-dialog';
import { cn } from '@/lib/utils';
import type { ProjectTask } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Create or edit a task on a project (owner, 2026-12-26) — the form-modal
 * standard of ARCHITECTURE.md §8.10. The assignee is one of the project's
 * active team members, posted as `project_member_id` — the name the task
 * requests validate and answer errors under.
 *
 * **Editing to a later deadline asks why** (owner, 2026-12-26): pushing the
 * date out, rather than pulling it in or leaving it, is an extension the
 * assignee did not ask the server for, so the dialog asks for a reason right
 * there and posts it as `extension_reason`. A new task has no "later" to
 * compare against, so the field never appears on create.
 */
export default function ProjectTaskFormDialog({
    submit,
    members,
    task,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    /** The project's active team members, as the assignee picker's options. */
    members: ComboboxOption[];
    task?: ProjectTask;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-3xl">
                <DialogTitle>
                    {task ? `Edit ${task.name}` : 'Add task'}
                </DialogTitle>
                <DialogDescription>
                    A piece of work on this project, assigned to one member of
                    its team.
                </DialogDescription>

                <Form
                    key={formKey}
                    {...submit}
                    {...formProps}
                    options={{ preserveScroll: true }}
                    className="mt-4 space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="field-grid">
                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="project_member_id">
                                        Assignee
                                    </Label>
                                    <Combobox
                                        id="project_member_id"
                                        name="project_member_id"
                                        defaultValue={
                                            task?.project_member_id ?? null
                                        }
                                        options={members}
                                        required
                                        autoFocus
                                        aria-invalid={Boolean(
                                            errors.project_member_id,
                                        )}
                                        data-test="task-member"
                                    />
                                    <InputError
                                        message={errors.project_member_id}
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={task?.name}
                                        required
                                        autoComplete="off"
                                        maxLength={150}
                                        placeholder="Prepare the site survey"
                                        aria-invalid={Boolean(errors.name)}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <DeadlineField task={task} errors={errors} />

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        defaultValue={task?.description ?? ''}
                                        rows={3}
                                        maxLength={5000}
                                        className={cn(
                                            'textarea w-full',
                                            errors.description &&
                                                'textarea-error',
                                        )}
                                        aria-invalid={Boolean(
                                            errors.description,
                                        )}
                                    />
                                    <InputError message={errors.description} />
                                </div>

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="remarks">Remarks</Label>
                                    <textarea
                                        id="remarks"
                                        name="remarks"
                                        defaultValue={task?.remarks ?? ''}
                                        rows={2}
                                        maxLength={2000}
                                        className={cn(
                                            'textarea w-full',
                                            errors.remarks && 'textarea-error',
                                        )}
                                        aria-invalid={Boolean(errors.remarks)}
                                    />
                                    <InputError message={errors.remarks} />
                                </div>
                            </div>

                            <FormDialogFooter
                                processing={processing}
                                addAnother={task === undefined}
                                onIntent={setIntent}
                                saveTestId="save-task"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * The deadline input, plus the extension-reason field it reveals when the
 * typed date is later than the task's current one. Local state only tracks
 * the field well enough to compare — the date itself still posts as an
 * ordinary uncontrolled `name="deadline"` input.
 */
function DeadlineField({
    task,
    errors,
}: {
    task?: ProjectTask;
    errors: Record<string, string>;
}) {
    const [value, setValue] = useState(task?.deadline ?? '');
    const isLater = task !== undefined && value !== '' && value > task.deadline;

    return (
        <>
            <div className="grid content-start gap-1.5">
                <Label htmlFor="deadline">Deadline</Label>
                <Input
                    id="deadline"
                    name="deadline"
                    type="date"
                    required
                    defaultValue={task?.deadline}
                    onChange={(event) => setValue(event.target.value)}
                    aria-invalid={Boolean(errors.deadline)}
                    data-test="task-deadline"
                />
                <InputError message={errors.deadline} />
            </div>

            {isLater && (
                <div className="field-wide grid content-start gap-1.5">
                    <Label htmlFor="extension_reason">
                        Reason for the later deadline
                    </Label>
                    <textarea
                        id="extension_reason"
                        name="extension_reason"
                        required
                        rows={2}
                        maxLength={2000}
                        className={cn(
                            'textarea w-full',
                            errors.extension_reason && 'textarea-error',
                        )}
                        aria-invalid={Boolean(errors.extension_reason)}
                        data-test="task-extension-reason"
                    />
                    <p className="text-xs text-base-content/60">
                        Pushing the deadline out adds an `extension` entry to
                        the task's thread, so the assignee sees why.
                    </p>
                    <InputError message={errors.extension_reason} />
                </div>
            )}
        </>
    );
}
