import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import { options as productOptionsRoute } from '@/actions/App/Http/Controllers/ProjectManagement/ProductController';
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
import { cn } from '@/lib/utils';
import type {
    TenderProductCategoryOption,
    TenderProductLine,
    TenderUnitPickerOption,
} from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/** `RecordStatus::Inactive`. */
const INACTIVE = 'I';

/**
 * Add or change one line of a project's tender products (owner, 2026-12-23) — the
 * form-modal standard of ARCHITECTURE.md §8.10. A product from Projects → Settings
 * → Products, how many of it in which unit, an optional estimated unit price in
 * the project's currency, and the description (the specification), delivery
 * timeline and remarks.
 *
 * **The product is picked in two steps** (owner, 2026-12-26): a category first,
 * and only then the product, whose combobox fetches that category's active
 * products over the wire (`searchUrl`, §8.5) instead of the page shipping the
 * whole catalogue. The category is not stored — it is always the product's own.
 *
 * The unit decides how many decimals the quantity may carry, so the chosen unit is
 * tracked here (the rest of the form stays uncontrolled); the server checks the
 * same limit. Pass `line` to edit it; leave it out to add (which also offers *Save
 * & add another*).
 */
export default function TenderProductFormDialog({
    submit,
    currency,
    categoryOptions,
    unitOptions,
    line,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    /** The project's currency code, shown beside the unit price. */
    currency: string;
    categoryOptions: TenderProductCategoryOption[];
    unitOptions: TenderUnitPickerOption[];
    line?: TenderProductLine;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    /*
     * The edited line's own category, added when it is not among the active ones
     * — a product may sit in a category that has since been deactivated, and the
     * form must still open on it rather than blank.
     */
    const categories = categoryOptions.some(
        (option) => option.value === line?.product_category_id,
    )
        ? categoryOptions
        : line === undefined
          ? categoryOptions
          : [
                ...categoryOptions,
                {
                    value: line.product_category_id,
                    label: line.product_category_name,
                    hint: '',
                },
            ];

    const units = unitOptions.map((option) => ({
        value: option.value,
        label: option.label,
        hint: [option.hint, option.status === INACTIVE ? 'inactive' : null]
            .filter(Boolean)
            .join(' · '),
    }));

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-3xl">
                <DialogTitle>
                    {line
                        ? `Edit ${line.product_name}`
                        : 'Add a tender product'}
                </DialogTitle>
                <DialogDescription>
                    A product the tender asks for: how much of it, in which
                    unit, and what you estimate it to cost.
                </DialogDescription>

                <TenderProductForm
                    key={formKey}
                    submit={submit}
                    formProps={formProps}
                    setIntent={setIntent}
                    currency={currency}
                    categories={categories}
                    units={units}
                    unitOptions={unitOptions}
                    line={line}
                />
            </DialogContent>
        </Dialog>
    );
}

/**
 * The form body. It is its own component so the chosen unit — which sets the
 * quantity's step — and the chosen category are reset by the dialog's remount
 * key like every other field.
 */
function TenderProductForm({
    submit,
    formProps,
    setIntent,
    currency,
    categories,
    units,
    unitOptions,
    line,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    formProps: ReturnType<typeof useFormDialog>['formProps'];
    setIntent: ReturnType<typeof useFormDialog>['setIntent'];
    currency: string;
    categories: { value: number; label: string; hint: string }[];
    units: { value: number; label: string; hint: string }[];
    unitOptions: TenderUnitPickerOption[];
    line?: TenderProductLine;
}) {
    const [unitId, setUnitId] = useState<number | null>(line?.unit_id ?? null);
    const [categoryId, setCategoryId] = useState<number | null>(
        line?.product_category_id ?? null,
    );
    const [productId, setProductId] = useState<number | null>(
        line?.product_id ?? null,
    );

    /*
     * The one product the dialog knows without asking the server: the line being
     * edited. `Combobox` shows its `options` until the first remote result lands,
     * so the trigger never sits blank — and this is what keeps an *inactive*
     * product, which the lookup no longer returns, readable on its own line.
     */
    const seeded =
        line !== undefined && line.product_category_id === categoryId
            ? [
                  {
                      value: line.product_id,
                      label: line.product_name,
                      hint: line.product_code,
                  },
              ]
            : [];

    const decimals =
        unitOptions.find((option) => option.value === unitId)?.decimal_places ??
        (line && line.unit_id === unitId ? line.unit_decimal_places : null);

    const pattern =
        decimals === null
            ? undefined
            : decimals === 0
              ? '[0-9]+'
              : `[0-9]+([.][0-9]{1,${decimals}})?`;

    return (
        <Form
            {...submit}
            {...formProps}
            options={{ preserveScroll: true }}
            className="mt-4 space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="field-grid">
                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="product_category_id">
                                Product category
                            </Label>
                            <Combobox
                                id="product_category_id"
                                value={categoryId}
                                onChange={(value) => {
                                    setCategoryId(
                                        value === null ? null : Number(value),
                                    );
                                    // The chosen product is almost never in the new
                                    // category, so it goes rather than being posted
                                    // from a list the picker no longer offers.
                                    setProductId(null);
                                }}
                                options={categories}
                                placeholder="Choose a category"
                                clearable={false}
                                autoFocus
                                data-test="tender-product-category"
                            />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="product_id">Product</Label>
                            <Combobox
                                id="product_id"
                                name="product_id"
                                value={productId}
                                onChange={(value) =>
                                    setProductId(
                                        value === null ? null : Number(value),
                                    )
                                }
                                options={seeded}
                                searchUrl={
                                    categoryId === null
                                        ? undefined
                                        : productOptionsRoute.url({
                                              query: { category: categoryId },
                                          })
                                }
                                disabled={categoryId === null}
                                placeholder="Choose a product"
                                required
                                aria-invalid={Boolean(errors.product_id)}
                                data-test="tender-product-product"
                            />
                            {categoryId === null && (
                                <p className="text-xs text-base-content/60">
                                    Choose a category first; it decides which
                                    products are offered.
                                </p>
                            )}
                            <InputError message={errors.product_id} />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="unit_id">Unit</Label>
                            <Combobox
                                id="unit_id"
                                name="unit_id"
                                defaultValue={line?.unit_id}
                                onChange={(value) =>
                                    setUnitId(
                                        value === null ? null : Number(value),
                                    )
                                }
                                options={units}
                                placeholder="Choose a unit"
                                required
                                aria-invalid={Boolean(errors.unit_id)}
                                data-test="tender-product-unit"
                            />
                            <InputError message={errors.unit_id} />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="quantity">Quantity</Label>
                            <Input
                                id="quantity"
                                name="quantity"
                                type="text"
                                inputMode="decimal"
                                pattern={pattern}
                                defaultValue={line?.quantity ?? ''}
                                required
                                autoComplete="off"
                                aria-invalid={Boolean(errors.quantity)}
                                data-test="tender-product-quantity"
                            />
                            <p className="text-xs text-base-content/60">
                                {decimals === null
                                    ? 'Choose the unit first; it sets how many decimals a quantity may have.'
                                    : decimals === 0
                                      ? 'A whole number — this unit takes no decimals.'
                                      : `Up to ${decimals} decimal${decimals === 1 ? '' : 's'}.`}
                            </p>
                            <InputError message={errors.quantity} />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="unit_price">
                                Unit price ({currency})
                            </Label>
                            <Input
                                id="unit_price"
                                name="unit_price"
                                type="text"
                                inputMode="decimal"
                                pattern="[0-9]+([.][0-9]{1,2})?"
                                defaultValue={line?.unit_price ?? ''}
                                autoComplete="off"
                                aria-invalid={Boolean(errors.unit_price)}
                                data-test="tender-product-unit-price"
                            />
                            <p className="text-xs text-base-content/60">
                                Optional estimate, up to 2 decimals.
                            </p>
                            <InputError message={errors.unit_price} />
                        </div>

                        <div className="grid content-start gap-1.5">
                            <Label htmlFor="delivery_timeline">
                                Delivery timeline
                            </Label>
                            <Input
                                id="delivery_timeline"
                                name="delivery_timeline"
                                defaultValue={line?.delivery_timeline ?? ''}
                                maxLength={2000}
                                autoComplete="off"
                                aria-invalid={Boolean(errors.delivery_timeline)}
                                data-test="tender-product-delivery-timeline"
                            />
                            <InputError message={errors.delivery_timeline} />
                        </div>

                        <div className="field-wide grid content-start gap-1.5">
                            <Label htmlFor="description">Description</Label>
                            <textarea
                                id="description"
                                name="description"
                                defaultValue={line?.description ?? ''}
                                rows={3}
                                maxLength={2000}
                                className={cn(
                                    'textarea w-full',
                                    errors.description && 'textarea-error',
                                )}
                                aria-invalid={Boolean(errors.description)}
                            />
                            <p className="text-xs text-base-content/60">
                                The specification the tender asks for.
                            </p>
                            <InputError message={errors.description} />
                        </div>

                        <div className="field-wide grid content-start gap-1.5">
                            <Label htmlFor="remarks">Remarks</Label>
                            <textarea
                                id="remarks"
                                name="remarks"
                                defaultValue={line?.remarks ?? ''}
                                rows={2}
                                maxLength={2000}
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
                        saveTestId="save-tender-product"
                    />
                </>
            )}
        </Form>
    );
}
