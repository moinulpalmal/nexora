import { Form } from '@inertiajs/react';
import { Download, Eye, Trash2, Upload } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useState, useSyncExternalStore } from 'react';
import InputError from '@/components/input-error';
import type { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import DocumentViewer from '@/components/ui/document-viewer';
import type { ViewerFile } from '@/components/ui/document-viewer';
import { formatDateTime } from '@/lib/utils';
import type { ProjectDetails, TenderDocument } from '@/types';

type StageRoutes =
    (typeof PROJECT_STAGE_ROUTES)[keyof typeof PROJECT_STAGE_ROUTES];

/** The types the server accepts, so the file picker offers only those. */
const ACCEPT = '.jpg,.jpeg,.png,.webp,.pdf,.docx';

const noSubscription = () => () => {};

/**
 * The Files dialog of one tender document (owner, 2026-12-23): what has been
 * uploaded — name, size, who and when — with *View* (the document viewer, for an
 * image or a PDF), *Download* and, for the people the upload rule allows, *Remove*
 * and the multi-file upload.
 *
 * Reading needs only the right to see the project; `canUpload` is the server's
 * answer for this reader and this document (`can_upload`), so the controls never
 * offer what the upload rule would refuse. Every open and download is recorded on
 * the project's history by the server.
 */
export default function TenderDocumentFilesDialog({
    project,
    document,
    routes,
    canUpload,
    children,
}: {
    project: ProjectDetails;
    document: TenderDocument;
    routes: StageRoutes;
    canUpload: boolean;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const [viewing, setViewing] = useState<number | null>(null);

    const address = useCallback(
        (file: TenderDocument['files'][number]) => ({
            project: project.id,
            tenderDocument: document.id,
            file: file.id,
        }),
        [project.id, document.id],
    );

    const viewerFiles: ViewerFile[] = document.files.map((file) => ({
        id: file.id,
        name: file.name,
        mime: file.mime,
        viewUrl: file.viewable
            ? routes.tenderDocuments.files.view.url(address(file))
            : null,
        downloadUrl: routes.tenderDocuments.files.download.url(address(file)),
    }));

    return (
        <>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogTrigger asChild>{children}</DialogTrigger>

                <DialogContent className="max-w-3xl">
                    <DialogTitle>Files of {document.name}</DialogTitle>
                    <DialogDescription>
                        Images, PDF and DOCX files, up to 20 MB each.
                        {document.responsible &&
                            ` Responsible: ${document.responsible.name}.`}
                    </DialogDescription>

                    {document.files.length === 0 ? (
                        <p
                            className="text-sm text-base-content/60"
                            data-test="tender-document-no-files"
                        >
                            Nothing has been uploaded yet.
                        </p>
                    ) : (
                        <ul
                            className="divide-y divide-base-300/70 rounded-box border border-base-300/70"
                            data-test="tender-document-files"
                        >
                            {document.files.map((file) => (
                                <li
                                    key={file.id}
                                    className="flex items-center gap-3 p-3"
                                    data-test="tender-document-file"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p
                                            className="truncate text-sm font-medium"
                                            title={file.name}
                                        >
                                            {file.name}
                                        </p>
                                        <p className="text-xs text-base-content/60">
                                            {formatSize(file.size)}
                                            {file.uploaded_by &&
                                                ` · ${file.uploaded_by}`}
                                            {file.uploaded_at && (
                                                <>
                                                    {' · '}
                                                    <Moment
                                                        value={file.uploaded_at}
                                                    />
                                                </>
                                            )}
                                        </p>
                                    </div>

                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Open ${file.name}`}
                                        onClick={() => setViewing(file.id)}
                                        data-test="view-tender-document-file"
                                    >
                                        <Eye />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        asChild
                                        aria-label={`Download ${file.name}`}
                                    >
                                        <a
                                            href={routes.tenderDocuments.files.download.url(
                                                address(file),
                                            )}
                                            data-test="download-tender-document-file"
                                        >
                                            <Download />
                                        </a>
                                    </Button>

                                    {canUpload && (
                                        <ConfirmActionDialog
                                            submit={routes.tenderDocuments.files.destroy.form(
                                                address(file),
                                            )}
                                            title={`Remove ${file.name}?`}
                                            description="The file is deleted from the server. The removal stays in the project's history."
                                            confirmLabel="Remove"
                                            testId="remove-tender-document-file"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Remove ${file.name}`}
                                                data-test="remove-tender-document-file"
                                            >
                                                <Trash2 />
                                            </Button>
                                        </ConfirmActionDialog>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}

                    {canUpload && (
                        <Form
                            {...routes.tenderDocuments.files.store.form({
                                project: project.id,
                                tenderDocument: document.id,
                            })}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="space-y-2 rounded-box border border-dashed border-base-300 p-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <label
                                        htmlFor={`files-${document.id}`}
                                        className="text-sm font-medium"
                                    >
                                        Upload files
                                    </label>
                                    <input
                                        id={`files-${document.id}`}
                                        name="files[]"
                                        type="file"
                                        multiple
                                        required
                                        accept={ACCEPT}
                                        className="file-input w-full file-input-sm"
                                        data-test="tender-document-file-input"
                                    />
                                    <InputError message={errors.files} />
                                    {Object.entries(errors)
                                        .filter(([key]) =>
                                            key.startsWith('files.'),
                                        )
                                        .map(([key, message]) => (
                                            <InputError
                                                key={key}
                                                message={message}
                                            />
                                        ))}
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={processing}
                                        data-test="upload-tender-document-files"
                                    >
                                        <Upload /> Upload
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>

            <DocumentViewer
                files={viewerFiles}
                openId={viewing}
                onClose={() => setViewing(null)}
            />
        </>
    );
}

/** 1.4 MB, 312 KB — how big a file is, in the unit a person reads. */
function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/**
 * A moment in the reader's own time zone. The browser alone renders it: the
 * server-side pass has another zone, so it draws nothing and the client fills it
 * in (ARCHITECTURE.md §8.9).
 */
function Moment({ value }: { value: string }) {
    return useSyncExternalStore(
        noSubscription,
        () => formatDateTime(value),
        () => null,
    );
}
