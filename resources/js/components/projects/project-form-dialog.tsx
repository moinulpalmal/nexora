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
    CurrencyOption,
    EnumOption,
    ProjectListItem,
    ProjectPickerOption,
    StatusOption,
} from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/** The currency a new project starts with — the application's home currency. */
const DEFAULT_CURRENCY = 'BDT';

/**
 * Only the active rows, plus the one the project already holds — as
 * `projects/product-form-dialog.tsx`'s `choosable()`.
 */
function choosable(options: ProjectPickerOption[], current?: number | null) {
    return options
        .filter(
            (option) =>
                option.status === RECORD_STATUS.Active ||
                option.value === current,
        )
        .map(({ value, label, hint }) => ({ value, label, hint }));
}

/**
 * The tender type and the three fields it makes required (owner, 2026-12-23).
 * A component of its own, inside the keyed `<Form>`, so the chosen type starts
 * afresh whenever the form does ("Save & add another").
 */
function TenderFields({
    project,
    tenderTypes,
    errors,
}: {
    project?: ProjectListItem;
    tenderTypes: ProjectPickerOption[];
    errors: Record<string, string>;
}) {
    const [tenderTypeId, setTenderTypeId] = useState<string | number | null>(
        project?.tender_type_id ?? null,
    );
    const required = tenderTypeId !== null && tenderTypeId !== '';
    const hint = required ? 'Required with a tender type.' : 'Optional.';

    return (
        <>
            <div className="field-wide grid content-start gap-1.5">
                <Label htmlFor="tender_type_id">Tender type</Label>
                <Combobox
                    id="tender_type_id"
                    name="tender_type_id"
                    defaultValue={project?.tender_type_id ?? undefined}
                    options={choosable(tenderTypes, project?.tender_type_id)}
                    onChange={setTenderTypeId}
                    aria-invalid={Boolean(errors.tender_type_id)}
                    data-test="project-tender-type"
                />
                <p className="text-xs text-base-content/60">
                    How the project was procured. Optional; choosing one makes
                    the three tender fields required.
                </p>
                <InputError message={errors.tender_type_id} />
            </div>

            <div className="grid content-start gap-1.5">
                <Label htmlFor="tender_security_amount">
                    Tender security amount
                </Label>
                <Input
                    id="tender_security_amount"
                    name="tender_security_amount"
                    type="number"
                    inputMode="decimal"
                    min={0}
                    step="0.01"
                    required={required}
                    defaultValue={project?.tender_security_amount ?? ''}
                    placeholder="0.00"
                    aria-invalid={Boolean(errors.tender_security_amount)}
                />
                <p className="text-xs text-base-content/60">
                    In the project's currency; 0 if none was asked for. {hint}
                </p>
                <InputError message={errors.tender_security_amount} />
            </div>

            <div className="grid content-start gap-1.5">
                <Label htmlFor="tender_submission_at">
                    Tender submission date
                </Label>
                <Input
                    id="tender_submission_at"
                    name="tender_submission_at"
                    type="datetime-local"
                    required={required}
                    defaultValue={project?.tender_submission_at ?? ''}
                    aria-invalid={Boolean(errors.tender_submission_at)}
                />
                <p className="text-xs text-base-content/60">
                    Date and time, kept exactly as typed. {hint}
                </p>
                <InputError message={errors.tender_submission_at} />
            </div>

            <div className="field-wide grid content-start gap-1.5">
                <Label htmlFor="tender_description">Tender description</Label>
                <textarea
                    id="tender_description"
                    name="tender_description"
                    required={required}
                    defaultValue={project?.tender_description ?? ''}
                    rows={3}
                    maxLength={5000}
                    className={cn(
                        'textarea w-full',
                        errors.tender_description && 'textarea-error',
                    )}
                    aria-invalid={Boolean(errors.tender_description)}
                />
                <p className="text-xs text-base-content/60">{hint}</p>
                <InputError message={errors.tender_description} />
            </div>
        </>
    );
}

/**
 * Create or edit a project — the form-modal standard in ARCHITECTURE.md §8.10.
 * Shared by the six Management stage lists, but only Upcoming offers *create*.
 *
 * **No company, code or stage field** (§9.10): the project belongs to the
 * company selected in the header, its code is generated when it is saved (shown
 * read-only when editing), and it starts in Upcoming and moves between lists
 * through the change-stage action, not this form. The client and the manager
 * offered are that company's.
 */
export default function ProjectFormDialog({
    submit,
    statuses,
    billingMethods,
    clients,
    managers,
    tenderTypes,
    currencies,
    project,
    title,
    description,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    /** `RecordStatus::options()` — active/inactive. */
    statuses: StatusOption[];
    /** `ProjectBillingMethod::options()`. */
    billingMethods: EnumOption[];
    /** Every client of the company, inactive ones marked. */
    clients: ProjectPickerOption[];
    /** Every employee of the company, inactive ones marked. */
    managers: ProjectPickerOption[];
    /** Every tender type — shared by every company, inactive ones marked. */
    tenderTypes: ProjectPickerOption[];
    /** The currency codes of the active countries. */
    currencies: CurrencyOption[];
    project?: ProjectListItem;
    title: string;
    description: string;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    // A project keeps its currency even if no active country uses it any more.
    const currencyOptions =
        project !== undefined &&
        !currencies.some((currency) => currency.value === project.currency)
            ? [
                  ...currencies,
                  { value: project.currency, label: project.currency },
              ]
            : currencies;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-4xl">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>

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
                                {project !== undefined && (
                                    <div className="grid content-start gap-1.5">
                                        <Label htmlFor="project-code">
                                            Project number
                                        </Label>
                                        <Input
                                            id="project-code"
                                            value={project.code}
                                            readOnly
                                            tabIndex={-1}
                                            className="font-mono"
                                            data-test="project-code"
                                        />
                                        <p className="text-xs text-base-content/60">
                                            Numbered automatically and never
                                            changed.
                                        </p>
                                    </div>
                                )}

                                <div
                                    className={cn(
                                        'grid content-start gap-1.5',
                                        project === undefined && 'field-wide',
                                    )}
                                >
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={project?.name}
                                        required
                                        autoFocus
                                        autoComplete="off"
                                        maxLength={150}
                                        placeholder="Warehouse fit-out, phase 1"
                                        aria-invalid={Boolean(errors.name)}
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="client_id">Client</Label>
                                    <Combobox
                                        id="client_id"
                                        name="client_id"
                                        defaultValue={project?.client_id}
                                        options={choosable(
                                            clients,
                                            project?.client_id,
                                        )}
                                        required
                                        aria-invalid={Boolean(errors.client_id)}
                                        data-test="project-client"
                                    />
                                    <InputError message={errors.client_id} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="manager_employee_id">
                                        Project manager
                                    </Label>
                                    <Combobox
                                        id="manager_employee_id"
                                        name="manager_employee_id"
                                        defaultValue={
                                            project?.manager_employee_id
                                        }
                                        options={choosable(
                                            managers,
                                            project?.manager_employee_id,
                                        )}
                                        required
                                        aria-invalid={Boolean(
                                            errors.manager_employee_id,
                                        )}
                                        data-test="project-manager"
                                    />
                                    <InputError
                                        message={errors.manager_employee_id}
                                    />
                                </div>

                                <TenderFields
                                    project={project}
                                    tenderTypes={tenderTypes}
                                    errors={errors}
                                />

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="billing_method">
                                        Billing method
                                    </Label>
                                    <Combobox
                                        id="billing_method"
                                        name="billing_method"
                                        defaultValue={project?.billing_method}
                                        options={billingMethods}
                                        required
                                        aria-invalid={Boolean(
                                            errors.billing_method,
                                        )}
                                        data-test="project-billing-method"
                                    />
                                    <InputError
                                        message={errors.billing_method}
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="currency">Currency</Label>
                                    <Combobox
                                        id="currency"
                                        name="currency"
                                        defaultValue={
                                            project?.currency ??
                                            DEFAULT_CURRENCY
                                        }
                                        options={currencyOptions}
                                        required
                                        aria-invalid={Boolean(errors.currency)}
                                        data-test="project-currency"
                                    />
                                    <InputError message={errors.currency} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="start_date">
                                        Start date
                                    </Label>
                                    <Input
                                        id="start_date"
                                        name="start_date"
                                        type="date"
                                        defaultValue={project?.start_date ?? ''}
                                        aria-invalid={Boolean(
                                            errors.start_date,
                                        )}
                                    />
                                    <InputError message={errors.start_date} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="end_date">End date</Label>
                                    <Input
                                        id="end_date"
                                        name="end_date"
                                        type="date"
                                        defaultValue={project?.end_date ?? ''}
                                        aria-invalid={Boolean(errors.end_date)}
                                    />
                                    <InputError message={errors.end_date} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="budget">Budget</Label>
                                    <Input
                                        id="budget"
                                        name="budget"
                                        type="number"
                                        inputMode="decimal"
                                        min={0}
                                        step="0.01"
                                        defaultValue={project?.budget ?? ''}
                                        placeholder="0.00"
                                        aria-invalid={Boolean(errors.budget)}
                                    />
                                    <p className="text-xs text-base-content/60">
                                        In the project's currency. Optional.
                                    </p>
                                    <InputError message={errors.budget} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="status">Status</Label>
                                    <Combobox
                                        id="status"
                                        name="status"
                                        defaultValue={
                                            project?.status ??
                                            RECORD_STATUS.Active
                                        }
                                        options={statuses}
                                        required
                                        aria-invalid={Boolean(errors.status)}
                                        data-test="project-status"
                                    />
                                    <p className="text-xs text-base-content/60">
                                        An inactive project stays on record but
                                        is not offered for new entries. It is
                                        not the same as its stage.
                                    </p>
                                    <InputError message={errors.status} />
                                </div>

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        defaultValue={
                                            project?.description ?? ''
                                        }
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
                            </div>

                            <FormDialogFooter
                                processing={processing}
                                addAnother={project === undefined}
                                onIntent={setIntent}
                                saveTestId="save-project"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
