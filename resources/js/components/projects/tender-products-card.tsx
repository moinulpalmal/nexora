import { Pencil, Plus, Trash2 } from 'lucide-react';
import TenderProductFormDialog from '@/components/projects/tender-product-form-dialog';
import ConfirmActionDialog from '@/components/shared/confirm-action-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useCan } from '@/hooks/use-can';
import * as tenderProductRoutes from '@/routes/projects/management/upcoming/tender-products';
import type {
    ProjectDetails,
    TenderProductLine,
    TenderProductCategoryOption,
    TenderUnitPickerOption,
} from '@/types';

/**
 * The Tender products card of the Project Details page (owner, 2026-12-23): the
 * goods the tender asks for — a product, how much of it in which unit, an
 * optional estimated unit price in the project's currency, its description, a
 * delivery timeline and remarks. The same product may sit on several lines.
 *
 * Anyone who may view the project reads the list and its prices. The add / edit
 * / remove buttons need their own permission, `editable` (the project is
 * Upcoming and not deleted) **and** `mayWrite` (the reader is the project's
 * manager or on its team); the server refuses the same writes with a sentence.
 * Writes exist only on Upcoming, so the Upcoming routes are the only ones used.
 */
export default function TenderProductsCard({
    project,
    lines,
    total,
    editable,
    mayWrite,
    categoryOptions,
    unitOptions,
}: {
    project: ProjectDetails;
    lines: TenderProductLine[];
    /** The sum of the priced lines, two decimals; `null` while no line has a price. */
    total: string | null;
    /** The project is Upcoming and not deleted. */
    editable: boolean;
    /** The reader is the project's manager or a member of its team. */
    mayWrite: boolean;
    /** The categories the dialog offers; the products behind one are fetched per category. */
    categoryOptions: TenderProductCategoryOption[];
    unitOptions: TenderUnitPickerOption[];
}) {
    const hasCreate = useCan('projects.management.tender-products.create');
    const hasUpdate = useCan('projects.management.tender-products.update');
    const hasDelete = useCan('projects.management.tender-products.delete');

    const writable = editable && mayWrite;
    const canAdd = hasCreate && writable;
    const canUpdate = hasUpdate && writable;
    const canDelete = hasDelete && writable;
    const mayHaveWritten = hasCreate || hasUpdate || hasDelete;

    return (
        <Card
            className="gap-3 border-base-300/70 py-4"
            data-test="tender-products"
        >
            <CardHeader className="flex-row items-center justify-between gap-3 px-4">
                <CardTitle>Tender products ({lines.length})</CardTitle>

                {canAdd && (
                    <TenderProductFormDialog
                        submit={tenderProductRoutes.store.form(project.id)}
                        currency={project.currency}
                        categoryOptions={categoryOptions}
                        unitOptions={unitOptions}
                    >
                        <Button size="sm" data-test="add-tender-product">
                            <Plus /> Add product
                        </Button>
                    </TenderProductFormDialog>
                )}
            </CardHeader>

            <CardContent className="px-4">
                {lines.length > 0 && (
                    <div className="overflow-x-auto">
                        <table className="table table-sm">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Description</th>
                                    <th className="text-right">Quantity</th>
                                    <th className="text-right">
                                        Unit price ({project.currency})
                                    </th>
                                    <th className="text-right">
                                        Line total ({project.currency})
                                    </th>
                                    <th>Delivery timeline</th>
                                    <th>Remarks</th>
                                    <th className="w-24">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {lines.map((line) => (
                                    <tr
                                        key={line.id}
                                        data-test="tender-product"
                                    >
                                        <td>
                                            <div className="font-medium">
                                                {line.product_name}
                                            </div>
                                            <div className="font-mono text-xs text-base-content/60">
                                                {line.product_code}
                                            </div>
                                        </td>
                                        <td>
                                            {line.description && (
                                                <div className="max-w-xs text-xs whitespace-pre-line text-base-content/70">
                                                    {line.description}
                                                </div>
                                            )}
                                        </td>
                                        <td className="text-right whitespace-nowrap tabular-nums">
                                            {line.quantity} {line.unit_symbol}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {money(line.unit_price) ?? (
                                                <span className="text-base-content/50">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                        <td className="text-right tabular-nums">
                                            {money(line.line_total) ?? (
                                                <span className="text-base-content/50">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                        <td>
                                            {line.delivery_timeline && (
                                                <div className="max-w-xs text-xs whitespace-pre-line">
                                                    {line.delivery_timeline}
                                                </div>
                                            )}
                                        </td>
                                        <td>
                                            {line.remarks && (
                                                <div className="max-w-xs text-xs whitespace-pre-line text-base-content/60 italic">
                                                    {line.remarks}
                                                </div>
                                            )}
                                        </td>
                                        <td>
                                            <div className="flex justify-end gap-1">
                                                {canUpdate && (
                                                    <TenderProductFormDialog
                                                        submit={tenderProductRoutes.update.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                tenderProduct:
                                                                    line.id,
                                                            },
                                                        )}
                                                        currency={
                                                            project.currency
                                                        }
                                                        categoryOptions={
                                                            categoryOptions
                                                        }
                                                        unitOptions={
                                                            unitOptions
                                                        }
                                                        line={line}
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Edit ${line.product_name}`}
                                                            data-test="edit-tender-product"
                                                        >
                                                            <Pencil />
                                                        </Button>
                                                    </TenderProductFormDialog>
                                                )}

                                                {canDelete && (
                                                    <ConfirmActionDialog
                                                        submit={tenderProductRoutes.destroy.form(
                                                            {
                                                                project:
                                                                    project.id,
                                                                tenderProduct:
                                                                    line.id,
                                                            },
                                                        )}
                                                        title={`Remove ${line.product_name}?`}
                                                        description="The line is removed from the tender products. What it was stays in the project's history."
                                                        confirmLabel="Remove"
                                                        testId="remove-tender-product"
                                                    >
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Remove ${line.product_name}`}
                                                            data-test="remove-tender-product"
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
                            {total !== null && (
                                <tfoot>
                                    <tr data-test="tender-products-total">
                                        <th colSpan={4} className="text-right">
                                            Total ({project.currency})
                                        </th>
                                        <th className="text-right tabular-nums">
                                            {money(total)}
                                        </th>
                                        <th colSpan={3} />
                                    </tr>
                                </tfoot>
                            )}
                        </table>
                    </div>
                )}

                {lines.length === 0 && (
                    <p
                        className="text-sm text-base-content/60"
                        data-test="tender-products-empty"
                    >
                        No tender products yet.
                        {canAdd &&
                            ' Press Add product to list a good the tender asks for.'}
                    </p>
                )}

                {!editable && lines.length > 0 && (
                    <p className="pt-3 text-xs text-base-content/60">
                        Tender products can be changed only while the project is
                        Upcoming.
                    </p>
                )}

                {editable && !mayWrite && mayHaveWritten && (
                    <p
                        className="pt-3 text-xs text-base-content/60"
                        data-test="tender-products-team-note"
                    >
                        Only the project manager and the members of its team can
                        change the tender products.
                    </p>
                )}
            </CardContent>
        </Card>
    );
}

/** A two-decimal amount, grouped by thousands; `null` when there is none. */
function money(amount: string | null): string | null {
    if (amount === null) {
        return null;
    }

    return Number(amount).toLocaleString('en-GB', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}
