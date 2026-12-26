import { Form } from '@inertiajs/react';
import { Download, Eye, Send, Trash2 } from 'lucide-react';
import { useMemo, useState, useSyncExternalStore } from 'react';
import InputError from '@/components/input-error';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import DocumentViewer from '@/components/ui/document-viewer';
import type { ViewerFile } from '@/components/ui/document-viewer';
import { cn, formatDateTime } from '@/lib/utils';
import type {
    ProjectDetails,
    ProjectTask,
    ProjectTaskComment,
    ProjectTaskRoutes,
} from '@/types';

const noSubscription = () => () => {};

/** The types the server accepts on a comment or a report, so the file picker offers only those. */
const ACCEPT = '.jpg,.jpeg,.png,.webp,.pdf,.docx';

const KIND: Record<
    ProjectTaskComment['kind'],
    { label: string; badge: string }
> = {
    comment: { label: 'Comment', badge: 'badge-ghost' },
    report: { label: 'Report', badge: 'badge-info' },
    returned: { label: 'Returned', badge: 'badge-warning' },
    extension: { label: 'Extension', badge: 'badge-secondary' },
};

/**
 * One task's whole thread (owner, 2026-12-26): its comments, reports, returns
 * and extension notes, oldest first, each with its files, plus a plain
 * comment composer for anyone `can_comment` allows.
 *
 * File URLs are not built here: `fileUrl` is supplied by the caller, which
 * knows the real Wayfinder routes for this task's files — this component only
 * asks for an inline (viewer) or a download address by comment and file id (a
 * file belongs to one comment, so both ids are needed to name the route).
 */
export default function ProjectTaskThread({
    project,
    task,
    routes,
    canComment,
    fileUrl,
}: {
    project: ProjectDetails;
    task: ProjectTask;
    routes: ProjectTaskRoutes;
    /** Whether this reader may add a plain comment now. */
    canComment: boolean;
    fileUrl: (commentId: number, fileId: number, inline: boolean) => string;
}) {
    const [viewing, setViewing] = useState<number | null>(null);

    const viewerFiles: ViewerFile[] = useMemo(
        () =>
            task.comments.flatMap((comment) =>
                comment.files.map((file) => ({
                    id: file.id,
                    name: file.original_name,
                    mime: file.mime,
                    viewUrl: file.viewable
                        ? fileUrl(comment.id, file.id, true)
                        : null,
                    downloadUrl: fileUrl(comment.id, file.id, false),
                })),
            ),
        [task.comments, fileUrl],
    );

    return (
        <div className="space-y-3" data-test="task-thread">
            {task.comments.length === 0 ? (
                <p
                    className="text-sm text-base-content/60"
                    data-test="task-thread-empty"
                >
                    Nothing on this task's thread yet.
                </p>
            ) : (
                <ul className="space-y-3">
                    {task.comments.map((comment) => (
                        <li
                            key={comment.id}
                            className="rounded-box border border-base-300/70 p-3"
                            data-test="task-thread-entry"
                        >
                            <div className="flex items-start justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span
                                        className={cn(
                                            'badge badge-sm',
                                            KIND[comment.kind].badge,
                                        )}
                                    >
                                        {KIND[comment.kind].label}
                                    </span>
                                    <span className="text-sm font-medium">
                                        {comment.author}
                                    </span>
                                    <Moment value={comment.created_at} />
                                </div>

                                {comment.can_delete && (
                                    <ConfirmActionDialog
                                        submit={routes.comments.destroy.form({
                                            project: project.id,
                                            task: task.id,
                                            comment: comment.id,
                                        })}
                                        title="Remove this entry?"
                                        description="It is deleted from the thread. This cannot be undone."
                                        confirmLabel="Remove"
                                        testId="remove-task-comment"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label="Remove this entry"
                                            data-test="remove-task-comment"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </ConfirmActionDialog>
                                )}
                            </div>

                            {comment.body && (
                                <p className="mt-2 text-sm whitespace-pre-line">
                                    {comment.body}
                                </p>
                            )}

                            {comment.files.length > 0 && (
                                <ul className="mt-2 flex flex-wrap gap-2">
                                    {comment.files.map((file) => (
                                        <li key={file.id}>
                                            {file.viewable ? (
                                                <button
                                                    type="button"
                                                    className="badge gap-1 badge-outline"
                                                    onClick={() =>
                                                        setViewing(file.id)
                                                    }
                                                    data-test="task-comment-file"
                                                >
                                                    <Eye className="size-3" />{' '}
                                                    {file.original_name}
                                                </button>
                                            ) : (
                                                <a
                                                    href={fileUrl(
                                                        comment.id,
                                                        file.id,
                                                        false,
                                                    )}
                                                    className="badge gap-1 badge-outline"
                                                    data-test="task-comment-file"
                                                >
                                                    <Download className="size-3" />{' '}
                                                    {file.original_name}
                                                </a>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {canComment && (
                <Composer project={project} task={task} routes={routes} />
            )}

            <DocumentViewer
                files={viewerFiles}
                openId={viewing}
                onClose={() => setViewing(null)}
            />
        </div>
    );
}

/** The plain-comment composer at the bottom of the thread. */
function Composer({
    project,
    task,
    routes,
}: {
    project: ProjectDetails;
    task: ProjectTask;
    routes: ProjectTaskRoutes;
}) {
    return (
        <Form
            {...routes.comments.store.form({
                project: project.id,
                task: task.id,
            })}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="space-y-2 rounded-box border border-dashed border-base-300 p-3"
        >
            {({ processing, errors }) => (
                <>
                    <label
                        htmlFor={`task-comment-body-${task.id}`}
                        className="text-sm font-medium"
                    >
                        Add a comment
                    </label>
                    <textarea
                        id={`task-comment-body-${task.id}`}
                        name="body"
                        rows={2}
                        maxLength={2000}
                        className="textarea w-full"
                        aria-invalid={Boolean(errors.body)}
                        data-test="task-comment-body"
                    />
                    <InputError message={errors.body} />

                    <input
                        name="files[]"
                        type="file"
                        multiple
                        accept={ACCEPT}
                        className="file-input w-full file-input-sm"
                        data-test="task-comment-files"
                    />
                    <InputError message={errors.files} />

                    <Button
                        type="submit"
                        size="sm"
                        disabled={processing}
                        data-test="save-task-comment"
                    >
                        <Send /> Comment
                    </Button>
                </>
            )}
        </Form>
    );
}

/**
 * A moment in the reader's own time zone (ARCHITECTURE.md §8.9) — the browser
 * alone renders it, since the server-side pass has another zone.
 */
function Moment({ value }: { value: string }) {
    return useSyncExternalStore(
        noSubscription,
        () => formatDateTime(value),
        () => null,
    );
}
