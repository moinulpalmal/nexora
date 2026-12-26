import { Form } from '@inertiajs/react';
import { Check, Undo2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type { ProjectTask } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

type Decision = 'accept' | 'return';

/**
 * Review a submitted task (owner, 2026-12-26): accept it — moving it to
 * Completed — or return it with a reason, which moves it back to Returned and
 * adds a `returned` entry to the thread naming why. The reason is required
 * only when returning, so accepting stays a single click.
 *
 * Only `can_review` opens this, and only while the task is Submitted; the
 * server holds the same rule.
 */
export default function ProjectTaskReviewDialog({
    submit,
    task,
    children,
}: {
    submit: RouteFormDefinition<'post'>;
    task: ProjectTask;
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent data-test="task-review-dialog">
                {open && (
                    <ReviewForm submit={submit} task={task} close={close} />
                )}
            </DialogContent>
        </Dialog>
    );
}

/** Mounted only while open, so the decision and reason start fresh each time. */
function ReviewForm({
    submit,
    task,
    close,
}: {
    submit: RouteFormDefinition<'post'>;
    task: ProjectTask;
    close: () => void;
}) {
    const [decision, setDecision] = useState<Decision>('accept');

    return (
        <>
            <DialogTitle>Review {task.name}</DialogTitle>
            <DialogDescription>
                Accept the report, or return the task with a reason the assignee
                will see on its thread.
            </DialogDescription>

            <Form
                {...submit}
                onSuccess={close}
                options={{ preserveScroll: true }}
                className="mt-4 space-y-4"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="decision" value={decision} />

                        <div
                            className="join w-full"
                            role="radiogroup"
                            aria-label="Decision"
                        >
                            <button
                                type="button"
                                className={cn(
                                    'btn join-item flex-1',
                                    decision === 'accept' && 'btn-success',
                                )}
                                aria-pressed={decision === 'accept'}
                                onClick={() => setDecision('accept')}
                                data-test="task-review-accept"
                            >
                                <Check /> Accept
                            </button>
                            <button
                                type="button"
                                className={cn(
                                    'btn join-item flex-1',
                                    decision === 'return' && 'btn-warning',
                                )}
                                aria-pressed={decision === 'return'}
                                onClick={() => setDecision('return')}
                                data-test="task-review-return"
                            >
                                <Undo2 /> Return
                            </button>
                        </div>

                        {decision === 'return' && (
                            <div className="grid content-start gap-1.5">
                                <label
                                    htmlFor="task-review-reason"
                                    className="text-sm font-medium"
                                >
                                    Reason for returning it
                                </label>
                                <textarea
                                    id="task-review-reason"
                                    name="reason"
                                    rows={3}
                                    maxLength={2000}
                                    required
                                    autoFocus
                                    className="textarea w-full"
                                    aria-invalid={Boolean(errors.reason)}
                                    data-test="task-review-reason"
                                />
                                <InputError message={errors.reason} />
                            </div>
                        )}

                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button
                                    variant="secondary"
                                    type="button"
                                    disabled={processing}
                                >
                                    Cancel
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant={
                                    decision === 'return'
                                        ? 'destructive'
                                        : 'default'
                                }
                                disabled={processing}
                                data-test="save-task-review"
                            >
                                {decision === 'return'
                                    ? 'Return task'
                                    : 'Accept task'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}
