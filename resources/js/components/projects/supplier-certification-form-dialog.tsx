import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import InputError from '@/components/input-error';
import FormDialogFooter from '@/components/shared/form-dialog-footer';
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
import { RECORD_STATUS } from '@/lib/enums';
import { cn } from '@/lib/utils';
import type {
    CertificationCategoryOption,
    CertificationOption,
    SupplierCertification,
} from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Add or change one certification a supplier holds (owner, 2026-12-26) — the
 * form-modal standard of ARCHITECTURE.md §8.10, nested inside
 * `SupplierCertificationsDialog` (ARCHITECTURE.md §8.11's nested dialogs,
 * the first nested *form*; `components/ui/dialog.tsx` renders a native
 * `<dialog>` per panel, so two `showModal()` calls stack correctly without
 * anything special here).
 *
 * **The certification is picked in two steps**, mirroring the tender
 * product dialog's product picker (`tender-product-form-dialog.tsx`): a
 * category first, then the certification — but entirely client-side, since
 * the whole catalogue is already a page prop
 * (`App\Queries\ProjectManagement\CertificationOptionsQuery`, ARCHITECTURE.md
 * §8.5's one-off shape) rather than fetched with `searchUrl`. The category
 * is a picker only; nothing is submitted for it. Both catalogues carry every
 * row, active or not (inactive ones marked in their hint), so nothing needs
 * widening back in for an edited row the way `choosable()` does elsewhere.
 */
export default function SupplierCertificationFormDialog({
    submit,
    certifications,
    certificationCategories,
    line,
    onChanged,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    /** The whole catalogue — filtered client-side by the chosen category. */
    certifications: CertificationOption[];
    certificationCategories: CertificationCategoryOption[];
    line?: SupplierCertification;
    /** Run after a successful save, so the parent dialog re-reads its own copy. */
    onChanged?: () => void;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    const [categoryId, setCategoryId] = useState<number | null>(
        line === undefined
            ? null
            : (certifications.find(
                  (certification) =>
                      certification.value === line.certification_id,
              )?.certification_category_id ?? null),
    );
    const [certificationId, setCertificationId] = useState<number | null>(
        line?.certification_id ?? null,
    );

    const categories = certificationCategories.map(
        ({ value, label, hint, status }) => ({
            value,
            label,
            hint: [hint, status === RECORD_STATUS.Inactive ? 'inactive' : null]
                .filter(Boolean)
                .join(' · '),
        }),
    );

    const certificationsInCategory = certifications
        .filter(
            (certification) =>
                certification.certification_category_id === categoryId,
        )
        .map(({ value, label, hint, status }) => ({
            value,
            label,
            hint: [hint, status === RECORD_STATUS.Inactive ? 'inactive' : null]
                .filter(Boolean)
                .join(' · '),
        }));

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-2xl">
                <DialogTitle>
                    {line ? `Edit ${line.name}` : 'Add a certification'}
                </DialogTitle>
                <DialogDescription>
                    A certification from the catalogue this supplier holds, with
                    its certificate number, dates and remarks.
                </DialogDescription>

                <Form
                    key={formKey}
                    {...submit}
                    {...formProps}
                    onSuccess={() => {
                        formProps.onSuccess();
                        onChanged?.();
                    }}
                    options={{ preserveScroll: true }}
                    className="mt-4 space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="field-grid">
                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="certification_category_id">
                                        Category
                                    </Label>
                                    <Combobox
                                        id="certification_category_id"
                                        value={categoryId}
                                        onChange={(value) => {
                                            setCategoryId(
                                                value === null
                                                    ? null
                                                    : Number(value),
                                            );
                                            // The chosen certification is almost
                                            // never in the new category, so it
                                            // goes rather than being posted from
                                            // a list the picker no longer offers.
                                            setCertificationId(null);
                                        }}
                                        options={categories}
                                        placeholder="Choose a category"
                                        clearable={false}
                                        autoFocus
                                        data-test="supplier-certification-category"
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="certification_id">
                                        Certification
                                    </Label>
                                    <Combobox
                                        id="certification_id"
                                        name="certification_id"
                                        value={certificationId}
                                        onChange={(value) =>
                                            setCertificationId(
                                                value === null
                                                    ? null
                                                    : Number(value),
                                            )
                                        }
                                        options={certificationsInCategory}
                                        disabled={categoryId === null}
                                        placeholder="Choose a certification"
                                        required
                                        aria-invalid={Boolean(
                                            errors.certification_id,
                                        )}
                                        data-test="supplier-certification-certification"
                                    />
                                    {categoryId === null && (
                                        <p className="text-xs text-base-content/60">
                                            Choose a category first; it decides
                                            which certifications are offered.
                                        </p>
                                    )}
                                    <InputError
                                        message={errors.certification_id}
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="certificate_no">
                                        Certificate no.
                                    </Label>
                                    <Input
                                        id="certificate_no"
                                        name="certificate_no"
                                        defaultValue={
                                            line?.certificate_no ?? ''
                                        }
                                        maxLength={100}
                                        autoComplete="off"
                                        aria-invalid={Boolean(
                                            errors.certificate_no,
                                        )}
                                    />
                                    <InputError
                                        message={errors.certificate_no}
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="issued_on">Issued on</Label>
                                    <Input
                                        id="issued_on"
                                        name="issued_on"
                                        type="date"
                                        defaultValue={line?.issued_on ?? ''}
                                        aria-invalid={Boolean(errors.issued_on)}
                                    />
                                    <InputError message={errors.issued_on} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="expiry_date">
                                        Expiry date
                                    </Label>
                                    <Input
                                        id="expiry_date"
                                        name="expiry_date"
                                        type="date"
                                        defaultValue={line?.expiry_date ?? ''}
                                        aria-invalid={Boolean(
                                            errors.expiry_date,
                                        )}
                                    />
                                    <p className="text-xs text-base-content/60">
                                        Leave blank if it does not expire.
                                    </p>
                                    <InputError message={errors.expiry_date} />
                                </div>

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="remarks">Remarks</Label>
                                    <textarea
                                        id="remarks"
                                        name="remarks"
                                        defaultValue={line?.remarks ?? ''}
                                        rows={2}
                                        maxLength={500}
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
                                addAnother={line === undefined}
                                onIntent={setIntent}
                                saveTestId="save-supplier-certification"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
