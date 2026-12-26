import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback, useRef, useState } from 'react';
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
import type { DepartmentListItem, StatusOption } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Create or edit a department — the form-modal standard in ARCHITECTURE.md
 * §8.10, mirroring `admin/company-form-dialog.tsx`.
 *
 * **No company field** (§9.10): the department belongs to the company selected
 * in the header, which the server stamps. The code and name must each be
 * unique within that company, deleted departments included.
 */
export default function DepartmentFormDialog({
    submit,
    statuses,
    department,
    title,
    description,
    children,
    open: openProp,
    onOpenChange,
    initialValues,
    onCreated,
    idPrefix = '',
}: {
    submit: RouteFormDefinition<'post'>;
    /** `RecordStatus::options()` — active/inactive. */
    statuses: StatusOption[];
    department?: DepartmentListItem;
    title: string;
    description: string;
    /** The trigger; omitted when the caller controls `open`. */
    children?: ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    /** Prefills a new department — the inline create from another form. */
    initialValues?: { code: string; name: string };
    /**
     * Called with the saved code (in capitals) after a create, so the calling
     * form can select the new department once the reloaded options carry it.
     * Turns off "Save & add another" and keeps the page's state.
     */
    onCreated?: (code: string) => void;
    /** Keeps the field ids unique when stacked over another form. */
    idPrefix?: string;
}) {
    const [ownOpen, setOwnOpen] = useState(false);
    const isControlled = openProp !== undefined;
    const open = isControlled ? openProp : ownOpen;
    const setOpen = useCallback(
        (next: boolean) => {
            if (!isControlled) {
                setOwnOpen(next);
            }

            onOpenChange?.(next);
        },
        [isControlled, onOpenChange],
    );
    const close = useCallback(() => setOpen(false), [setOpen]);
    const { formKey, formProps, setIntent } = useFormDialog(close);
    const code = useRef(initialValues?.code ?? department?.code ?? '');

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            {children !== undefined && (
                <DialogTrigger asChild>{children}</DialogTrigger>
            )}

            <DialogContent className="max-w-4xl">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

                <Form
                    key={formKey}
                    {...submit}
                    {...formProps}
                    onSuccess={() => {
                        onCreated?.(code.current.trim().toUpperCase());
                        formProps.onSuccess();
                    }}
                    // Page state is kept (the default): discarding it remounts
                    // the page under this dialog, which loses "Save & add
                    // another" and reports the panel as a vanished row.
                    options={{ preserveScroll: true }}
                    className="mt-4 space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="field-grid">
                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor={`${idPrefix}code`}>
                                        Code
                                    </Label>
                                    <Input
                                        id={`${idPrefix}code`}
                                        name="code"
                                        defaultValue={
                                            department?.code ??
                                            initialValues?.code
                                        }
                                        onChange={(event) => {
                                            code.current = event.target.value;
                                        }}
                                        required
                                        autoFocus
                                        autoComplete="off"
                                        maxLength={20}
                                        placeholder="HR"
                                        className="font-mono uppercase"
                                        aria-invalid={Boolean(errors.code)}
                                    />
                                    <p className="text-xs text-base-content/60">
                                        Letters and digits, with single hyphens
                                        or underscores. Saved in capitals.
                                    </p>
                                    <InputError message={errors.code} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor={`${idPrefix}name`}>
                                        Name
                                    </Label>
                                    <Input
                                        id={`${idPrefix}name`}
                                        name="name"
                                        defaultValue={
                                            department?.name ??
                                            initialValues?.name
                                        }
                                        required
                                        autoComplete="off"
                                        maxLength={100}
                                        placeholder="Human Resources"
                                        aria-invalid={Boolean(errors.name)}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor={`${idPrefix}status`}>
                                        Status
                                    </Label>
                                    <Combobox
                                        id={`${idPrefix}status`}
                                        name="status"
                                        defaultValue={
                                            department?.status ??
                                            RECORD_STATUS.Active
                                        }
                                        options={statuses}
                                        required
                                        aria-invalid={Boolean(errors.status)}
                                        data-test="department-status"
                                    />
                                    <p className="text-xs text-base-content/60">
                                        An inactive department stays on record
                                        but is not offered for new entries.
                                    </p>
                                    <InputError message={errors.status} />
                                </div>
                            </div>

                            <FormDialogFooter
                                processing={processing}
                                addAnother={
                                    department === undefined &&
                                    onCreated === undefined
                                }
                                onIntent={setIntent}
                                saveTestId="save-department"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
