import { Form } from '@inertiajs/react';
import { Upload } from 'lucide-react';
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
import type { ProjectTask } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/** The types the server accepts, so the file picker offers only those. */
const ACCEPT = '.jpg,.jpeg,.png,.webp,.pdf,.docx';
const MAX_FILES = 5;

/**
 * Report work done on a task (owner, 2026-12-26): a note, files, or both — at
 * least one is required, checked here so the button never offers an empty
 * report; the server holds the same rule. Sending one moves the task from
 * Pending to Submitted and adds a `report` entry to its thread.
 *
 * Only `can_report` opens this dialog (computed server-side from permission,
 * stage and who the task is assigned to); nothing here re-checks that.
 */
export default function ProjectTaskReportDialog({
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

            <DialogContent data-test="task-report-dialog">
                {open && (
                    <ReportForm submit={submit} task={task} close={close} />
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * Mounted only while the dialog is open, so `body` and the file count start
 * fresh every time — the same remount-for-a-clean-slate the form dialogs use
 * (ARCHITECTURE.md §8.10), here driven by the panel's own open state rather
 * than a `key`.
 */
function ReportForm({
    submit,
    task,
    close,
}: {
    submit: RouteFormDefinition<'post'>;
    task: ProjectTask;
    close: () => void;
}) {
    const [body, setBody] = useState('');
    const [fileCount, setFileCount] = useState(0);
    const hasContent = body.trim() !== '' || fileCount > 0;

    return (
        <>
            <DialogTitle>Report on {task.name}</DialogTitle>
            <DialogDescription>
                Describe what was done, attach proof, or both — at least one is
                needed before this is sent for review.
            </DialogDescription>

            <Form
                {...submit}
                onSuccess={close}
                options={{ preserveScroll: true }}
                className="mt-4 space-y-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid content-start gap-1.5">
                            <label
                                htmlFor="task-report-body"
                                className="text-sm font-medium"
                            >
                                Note
                            </label>
                            <textarea
                                id="task-report-body"
                                name="body"
                                rows={4}
                                maxLength={5000}
                                value={body}
                                onChange={(event) =>
                                    setBody(event.target.value)
                                }
                                className="textarea w-full"
                                aria-invalid={Boolean(errors.body)}
                                data-test="task-report-body"
                            />
                            <InputError message={errors.body} />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <label
                                htmlFor="task-report-files"
                                className="text-sm font-medium"
                            >
                                Files (up to {MAX_FILES})
                            </label>
                            <input
                                id="task-report-files"
                                name="files[]"
                                type="file"
                                multiple
                                accept={ACCEPT}
                                onChange={(event) =>
                                    setFileCount(
                                        event.target.files?.length ?? 0,
                                    )
                                }
                                className="file-input w-full file-input-sm"
                                data-test="task-report-files"
                            />
                            <InputError message={errors.files} />
                            {Object.entries(errors)
                                .filter(([key]) => key.startsWith('files.'))
                                .map(([key, message]) => (
                                    <InputError key={key} message={message} />
                                ))}
                            <p className="text-xs text-base-content/60">
                                Images, PDF and DOCX files.
                            </p>
                        </div>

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
                                disabled={processing || !hasContent}
                                data-test="save-task-report"
                            >
                                <Upload /> Send report
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}
