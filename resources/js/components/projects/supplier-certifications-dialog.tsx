import { router } from '@inertiajs/react';
import { FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useEffect, useState } from 'react';
import SupplierCertificationFilesDialog from '@/components/projects/supplier-certification-files-dialog';
import SupplierCertificationFormDialog from '@/components/projects/supplier-certification-form-dialog';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import certifications from '@/routes/projects/settings/suppliers/certifications';
import type {
    CertificationCategoryOption,
    CertificationOption,
    SupplierCertification,
    SupplierListItem,
} from '@/types';

type State =
    | { status: 'loading' }
    | { status: 'ready'; certifications: SupplierCertification[] }
    | { status: 'failed' };

/**
 * The Certifications dialog of one supplier (owner, 2026-12-26): every
 * catalogue certification it holds — certificate number, issued and expiry
 * dates, remarks and scanned files — opened by clicking the comma-separated
 * codes cell on Projects → Settings → Suppliers.
 *
 * **This one does fetch**, as `AuditHistoryDialog`'s `HistoryBody` does: the
 * row's own `supplier.certifications` carries only `{id, code, expiry_date,
 * expired}` for the list cell, not the full detail (category, certificate
 * number, dates, remarks, files) this dialog needs. A plain `fetch` with an
 * `AbortController`, made by `CertificationsBody`, which `DialogContent`
 * mounts only while the panel is open (ARCHITECTURE.md §8.4, §8.7).
 */
export default function SupplierCertificationsDialog({
    supplier,
    canUpdate,
    certifications: certificationOptions,
    certificationCategories,
    children,
}: {
    supplier: SupplierListItem;
    canUpdate: boolean;
    /** The catalogue this supplier may add from — `App\Queries\ProjectManagement\CertificationOptionsQuery`. */
    certifications: CertificationOption[];
    certificationCategories: CertificationCategoryOption[];
    /** The trigger. */
    children: ReactNode;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-3xl">
                <DialogTitle>Certifications of {supplier.name}</DialogTitle>
                <DialogDescription>
                    Every catalogue certification this supplier holds, with its
                    certificate number, dates, remarks and scanned files.
                </DialogDescription>

                <CertificationsBody
                    supplier={supplier}
                    canUpdate={canUpdate}
                    certificationOptions={certificationOptions}
                    certificationCategories={certificationCategories}
                />
            </DialogContent>
        </Dialog>
    );
}

function CertificationsBody({
    supplier,
    canUpdate,
    certificationOptions,
    certificationCategories,
}: {
    supplier: SupplierListItem;
    canUpdate: boolean;
    certificationOptions: CertificationOption[];
    certificationCategories: CertificationCategoryOption[];
}) {
    const [state, setState] = useState<State>({ status: 'loading' });
    const [refreshToken, setRefreshToken] = useState(0);

    useEffect(() => {
        const controller = new AbortController();

        fetch(certifications.index.url({ supplier: supplier.id }), {
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                /*
                 * Without this, Laravel's StartSession records this URL as
                 * the session's "previous URL", and every later `back()`
                 * would redirect onto this JSON endpoint. Same reason
                 * `audit-history-dialog.tsx`'s `HistoryBody` sends it.
                 */
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then((response) =>
                response.ok ? response.json() : Promise.reject(response),
            )
            .then((body: { certifications?: SupplierCertification[] }) =>
                setState({
                    status: 'ready',
                    certifications: body.certifications ?? [],
                }),
            )
            .catch((error: unknown) => {
                // An aborted request is the dialog closing, not a failure.
                if (!controller.signal.aborted) {
                    setState({ status: 'failed' });
                }

                void error;
            });

        return () => controller.abort();
    }, [supplier.id, refreshToken]);

    /*
     * A write anywhere in this dialog changes what the list's own codes cell
     * shows (an added, re-dated or removed code), and that cell reads from
     * the page's own `suppliers` prop, not from this dialog's fetch — so a
     * write re-reads both: this dialog's own copy, and the page prop, in the
     * background, so the cell is right once the dialog closes.
     */
    const onChanged = useCallback(() => {
        setRefreshToken((current) => current + 1);
        router.reload({ only: ['suppliers'] });
    }, []);

    if (state.status === 'loading') {
        return (
            <div className="space-y-2 py-4">
                <div className="h-4 w-1/3 animate-pulse rounded bg-base-300" />
                <div className="h-4 w-2/3 animate-pulse rounded bg-base-300" />
                <div className="h-4 w-1/2 animate-pulse rounded bg-base-300" />
            </div>
        );
    }

    if (state.status === 'failed') {
        return (
            <p className="py-4 text-center text-sm text-error">
                These certifications could not be loaded. Try again.
            </p>
        );
    }

    // Reads work on a deleted supplier too (the controller's route comments),
    // so the dialog opens read-only from the Deleted tab.
    const canWrite = canUpdate && supplier.deleted_at === null;

    return (
        <div className="max-h-[60vh] space-y-4 overflow-y-auto">
            {canWrite && (
                <SupplierCertificationFormDialog
                    submit={certifications.store.form({
                        supplier: supplier.id,
                    })}
                    certifications={certificationOptions}
                    certificationCategories={certificationCategories}
                    onChanged={onChanged}
                >
                    <Button size="sm" data-test="add-supplier-certification">
                        <Plus /> Add certification
                    </Button>
                </SupplierCertificationFormDialog>
            )}

            {state.certifications.length === 0 ? (
                <p
                    className="text-sm text-base-content/60"
                    data-test="supplier-no-certifications"
                >
                    This supplier holds no certifications yet.
                </p>
            ) : (
                <ul
                    className="divide-y divide-base-300/70 rounded-box border border-base-300/70"
                    data-test="supplier-certifications"
                >
                    {state.certifications.map((row) => (
                        <li
                            key={row.id}
                            className="flex flex-wrap items-start justify-between gap-3 p-3"
                            data-test="supplier-certification-row"
                        >
                            <div className="min-w-0 flex-1 space-y-1">
                                <p className="text-sm font-medium">
                                    {row.name}{' '}
                                    <span className="font-mono text-xs text-base-content/60">
                                        ({row.code})
                                    </span>
                                    {row.expired && (
                                        <span className="ml-2 badge badge-sm badge-warning">
                                            Expired
                                        </span>
                                    )}
                                </p>
                                <p className="text-xs text-base-content/60">
                                    {row.category_name}
                                    {row.certificate_no &&
                                        ` · Certificate ${row.certificate_no}`}
                                </p>
                                {(row.issued_on || row.expiry_date) && (
                                    <p className="text-xs text-base-content/60">
                                        {row.issued_on &&
                                            `Issued ${row.issued_on}`}
                                        {row.issued_on &&
                                            row.expiry_date &&
                                            ' · '}
                                        {row.expiry_date
                                            ? `Expires ${row.expiry_date}`
                                            : row.issued_on
                                              ? 'Does not expire'
                                              : null}
                                    </p>
                                )}
                                {row.remarks && (
                                    <p className="text-xs text-base-content/60">
                                        {row.remarks}
                                    </p>
                                )}
                            </div>

                            <div className="flex items-center gap-1">
                                <SupplierCertificationFilesDialog
                                    supplier={supplier}
                                    certification={row}
                                    canUpdate={canWrite}
                                    onChanged={onChanged}
                                >
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Files of ${row.name}`}
                                        data-test="supplier-certification-files"
                                    >
                                        <FileText />
                                        Files ({row.files.length})
                                    </Button>
                                </SupplierCertificationFilesDialog>

                                {canWrite && (
                                    <>
                                        <SupplierCertificationFormDialog
                                            submit={certifications.update.form({
                                                supplier: supplier.id,
                                                supplierCertification: row.id,
                                            })}
                                            certifications={
                                                certificationOptions
                                            }
                                            certificationCategories={
                                                certificationCategories
                                            }
                                            line={row}
                                            onChanged={onChanged}
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Edit ${row.name}`}
                                                data-test="edit-supplier-certification"
                                            >
                                                <Pencil />
                                            </Button>
                                        </SupplierCertificationFormDialog>

                                        <ConfirmActionDialog
                                            submit={certifications.destroy.form(
                                                {
                                                    supplier: supplier.id,
                                                    supplierCertification:
                                                        row.id,
                                                },
                                            )}
                                            title={`Remove ${row.name}?`}
                                            description="Its files are removed too. This cannot be undone."
                                            confirmLabel="Remove"
                                            onSuccess={onChanged}
                                            testId="remove-supplier-certification"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Remove ${row.name}`}
                                                data-test="remove-supplier-certification"
                                            >
                                                <Trash2 className="text-error" />
                                            </Button>
                                        </ConfirmActionDialog>
                                    </>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
