import { FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import type { PROJECT_STAGE_ROUTES } from '@/components/projects/project-stage-routes';
import TenderDocumentFilesDialog from '@/components/projects/tender-document-files-dialog';
import TenderDocumentFormDialog from '@/components/projects/tender-document-form-dialog';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
import type {
    ProjectDetails,
    ProjectMember,
    TenderDocument,
    TenderDocumentState,
} from '@/types';

type StageRoutes =
    (typeof PROJECT_STAGE_ROUTES)[keyof typeof PROJECT_STAGE_ROUTES];

const STATE: Record<TenderDocumentState, { label: string; badge: string }> = {
    pending: { label: 'Pending', badge: 'badge-ghost' },
    overdue: { label: 'Overdue', badge: 'badge-error' },
    uploaded: { label: 'Uploaded', badge: 'badge-success' },
};

/**
 * The Tender documents card of the Project Details page (owner, 2026-12-23): the
 * papers the tender needs, each with the member responsible, its upload deadline
 * and where it stands — Pending, Overdue (no file and the date has passed) or
 * Uploaded (at least one file).
 *
 * Anyone who may view the project reads the list and opens the files. The
 * add / edit / remove buttons need their own permission **and** `editable` — the
 * project is Upcoming and not deleted; the server refuses the same writes with a
 * sentence. Whether *this* reader may upload to a document is the server's
 * answer, `can_upload`.
 */
export default function TenderDocumentsCard({
    project,
    documents,
    members,
    routes,
    editable,
}: {
    project: ProjectDetails;
    documents: TenderDocument[];
    /** The project's team — who a document can be made the responsibility of. */
    members: ProjectMember[];
    routes: StageRoutes;
    /** The project is Upcoming and not deleted. */
    editable: boolean;
}) {
    const canAdd =
        useCan('projects.management.tender-documents.create') && editable;
    const canUpdate =
        useCan('projects.management.tender-documents.update') && editable;
    const canDelete =
        useCan('projects.management.tender-documents.delete') && editable;

    const submissionDate = project.tender_submission_at
        ? project.tender_submission_at.slice(0, 10)
        : null;

    return (
        <Card
            className="gap-3 border-base-300/70 py-4"
            data-test="tender-documents"
        >
            <CardHeader className="flex-row items-center justify-between gap-3 px-4">
                <CardTitle>Tender documents ({documents.length})</CardTitle>

                {canAdd && (
                    <TenderDocumentFormDialog
                        submit={routes.tenderDocuments.store.form(project.id)}
                        members={members}
                        submissionDate={submissionDate}
                    >
                        <Button size="sm" data-test="add-tender-document">
                            <Plus /> Add document
                        </Button>
                    </TenderDocumentFormDialog>
                )}
            </CardHeader>

            <CardContent className="px-4">
                {documents.length > 0 && (
                    <div className="overflow-x-auto">
                        <table className="table table-sm">
                            <thead>
                                <tr>
                                    <th>Document</th>
                                    <th>Responsible</th>
                                    <th>Upload deadline</th>
                                    <th>State</th>
                                    <th className="text-right">Files</th>
                                    <th className="w-32">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {documents.map((document) => (
                                    <tr
                                        key={document.id}
                                        data-test="tender-document"
                                    >
                                        <td>
                                            <div className="font-medium">
                                                {document.name}
                                            </div>
                                            {document.description && (
                                                <div className="max-w-md text-xs whitespace-pre-line text-base-content/60">
                                                    {document.description}
                                                </div>
                                            )}
                                            {document.remarks && (
                                                <div className="max-w-md text-xs whitespace-pre-line text-base-content/60 italic">
                                                    {document.remarks}
                                                </div>
                                            )}
                                        </td>
                                        <td>
                                            {document.responsible ? (
                                                <>
                                                    {document.responsible.name}
                                                    <div className="font-mono text-xs text-base-content/60">
                                                        {
                                                            document.responsible
                                                                .employee_code
                                                        }
                                                    </div>
                                                </>
                                            ) : (
                                                <span className="text-base-content/50">
                                                    Nobody yet
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap">
                                            {document.upload_deadline}
                                        </td>
                                        <td>
                                            <span
                                                className={cn(
                                                    'badge badge-sm',
                                                    STATE[document.state].badge,
                                                )}
                                                data-test="tender-document-state"
                                            >
                                                {STATE[document.state].label}
                                            </span>
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {document.files.length}
                                        </td>
                                        <td>
                                            <div className="flex justify-end gap-1">
                                                <TenderDocumentFilesDialog
                                                    project={project}
                                                    document={document}
                                                    routes={routes}
                                                    canUpload={
                                                        document.can_upload
                                                    }
                                                >
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Files of ${document.name}`}
                                                        data-test="tender-document-files-button"
                                                    >
                                                        <FileText />
                                                    </Button>
                                                </TenderDocumentFilesDialog>

                                                {canUpdate && (
                                                    <TenderDocumentFormDialog
                                                        submit={routes.tenderDocuments.update.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                tenderDocument:
                                                                    document.id,
                                                            },
                                                        )}
                                                        members={members}
                                                        document={document}
                                                        submissionDate={
                                                            submissionDate
                                                        }
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Edit ${document.name}`}
                                                            data-test="edit-tender-document"
                                                        >
                                                            <Pencil />
                                                        </Button>
                                                    </TenderDocumentFormDialog>
                                                )}

                                                {canDelete && (
                                                    <ConfirmActionDialog
                                                        submit={routes.tenderDocuments.destroy.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                tenderDocument:
                                                                    document.id,
                                                            },
                                                        )}
                                                        title={`Remove ${document.name}?`}
                                                        description="The document and every file uploaded to it are deleted from the server. What it was stays in the project's history."
                                                        confirmLabel="Remove"
                                                        testId="remove-tender-document"
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Remove ${document.name}`}
                                                            data-test="remove-tender-document"
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </ConfirmActionDialog>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {documents.length === 0 && (
                    <p
                        className="text-sm text-base-content/60"
                        data-test="tender-documents-empty"
                    >
                        No tender documents yet.
                        {canAdd &&
                            ' Press Add document to list a paper the tender needs.'}
                    </p>
                )}

                {!editable && documents.length > 0 && (
                    <p className="pt-3 text-xs text-base-content/60">
                        Tender documents can be changed only while the project
                        is Upcoming.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
