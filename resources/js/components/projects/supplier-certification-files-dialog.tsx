import { Form } from '@inertiajs/react';
import { Download, Eye, Trash2, Upload } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useState, useSyncExternalStore } from 'react';
import InputError from '@/components/input-error';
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
import certifications from '@/routes/projects/settings/suppliers/certifications';
import type { SupplierCertification, SupplierListItem } from '@/types';

/** The types the server accepts, so the file picker offers only those. */
const ACCEPT = '.jpg,.jpeg,.png,.webp,.pdf,.docx';

const noSubscription = () => () => {};

/**
 * The Files dialog of one supplier's held certification (owner, 2026-12-26):
 * what has been scanned in — name, size, who and when — with *View* (the
 * document viewer, for an image or a PDF), *Download* and, for someone who
 * may update the supplier, *Remove* and the multi-file upload — as
 * `tender-document-files-dialog.tsx` serves a project's tender checklist.
 *
 * **There is no separate upload rule here**, unlike a tender document's own
 * `TenderDocumentUploadGuard`: `canUpdate` alone gates both the removal
 * controls and the upload form, matching the Certifications dialog's own
 * write permission. Every open and download is recorded on the supplier's
 * history by the server (`AuditEvent::SupplierCertificateViewed` /
 * `SupplierCertificateDownloaded`).
 */
export default function SupplierCertificationFilesDialog({
    supplier,
    certification,
    canUpdate,
    onChanged,
    children,
}: {
    supplier: SupplierListItem;
    certification: SupplierCertification;
    canUpdate: boolean;
    /** Run after a successful upload or removal, so the parent dialog re-reads its own copy. */
    onChanged?: () => void;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const [viewing, setViewing] = useState<number | null>(null);

    const address = useCallback(
        (file: SupplierCertification['files'][number]) => ({
            supplier: supplier.id,
            supplierCertification: certification.id,
            file: file.id,
        }),
        [supplier.id, certification.id],
    );

    const viewerFiles: ViewerFile[] = certification.files.map((file) => ({
        id: file.id,
        name: file.name,
        mime: file.mime,
        viewUrl: file.viewable
            ? certifications.files.view.url(address(file))
            : null,
        downloadUrl: certifications.files.download.url(address(file)),
    }));

    return (
        <>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogTrigger asChild>{children}</DialogTrigger>

                <DialogContent className="max-w-3xl">
                    <DialogTitle>Files of {certification.name}</DialogTitle>
                    <DialogDescription>
                        Images, PDF and DOCX files, up to 20 MB each.
                    </DialogDescription>

                    {certification.files.length === 0 ? (
                        <p
                            className="text-sm text-base-content/60"
                            data-test="supplier-certification-no-files"
                        >
                            Nothing has been uploaded yet.
                        </p>
                    ) : (
                        <ul
                            className="divide-y divide-base-300/70 rounded-box border border-base-300/70"
                            data-test="supplier-certification-files-list"
                        >
                            {certification.files.map((file) => (
                                <li
                                    key={file.id}
                                    className="flex items-center gap-3 p-3"
                                    data-test="supplier-certification-file"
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
                                        data-test="view-supplier-certification-file"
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
                                            href={certifications.files.download.url(
                                                address(file),
                                            )}
                                            data-test="download-supplier-certification-file"
                                        >
                                            <Download />
                                        </a>
                                    </Button>

                                    {canUpdate && (
                                        <ConfirmActionDialog
                                            submit={certifications.files.destroy.form(
                                                address(file),
                                            )}
                                            title={`Remove ${file.name}?`}
                                            description="The file is deleted from the server. The removal stays in the supplier's history."
                                            confirmLabel="Remove"
                                            onSuccess={onChanged}
                                            testId="remove-supplier-certification-file"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Remove ${file.name}`}
                                                data-test="remove-supplier-certification-file"
                                            >
                                                <Trash2 />
                                            </Button>
                                        </ConfirmActionDialog>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}

                    {canUpdate && (
                        <Form
                            {...certifications.files.store.form({
                                supplier: supplier.id,
                                supplierCertification: certification.id,
                            })}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            onSuccess={onChanged}
                            className="space-y-2 rounded-box border border-dashed border-base-300 p-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <label
                                        htmlFor={`files-${certification.id}`}
                                        className="text-sm font-medium"
                                    >
                                        Upload files
                                    </label>
                                    <input
                                        id={`files-${certification.id}`}
                                        name="files[]"
                                        type="file"
                                        multiple
                                        required
                                        accept={ACCEPT}
                                        className="file-input w-full file-input-sm"
                                        data-test="supplier-certification-file-input"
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
                                        data-test="upload-supplier-certification-files"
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

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function Moment({ value }: { value: string }) {
    return useSyncExternalStore(
        noSubscription,
        () => formatDateTime(value),
        () => null,
    );
}
