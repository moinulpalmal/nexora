import { Form } from '@inertiajs/react';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import InputError from '@/components/input-error';
import FormDialogFooter from '@/components/shared/form-dialog-footer';
import { Button } from '@/components/ui/button';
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
import type { ProjectMemberOption } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/** One employee chosen so far, with the role the row will save. */
type Row = { option: ProjectMemberOption; role: string };

/**
 * The rows of the dialog. A component of its own, inside the keyed `<Form>`, so
 * the chosen people start afresh whenever the form does.
 *
 * Choosing an employee in the picker appends a row whose role starts as their
 * designation; the picker itself holds nothing (`value={null}`) and carries no
 * `name`, so only the rows are submitted, as `members[i][employee_id|role]`.
 */
function MemberRows({
    options,
    errors,
    onCount,
}: {
    options: ProjectMemberOption[];
    errors: Record<string, string>;
    onCount: (count: number) => void;
}) {
    const [rows, setRows] = useState<Row[]>([]);

    const change = (next: Row[]) => {
        setRows(next);
        onCount(next.length);
    };

    const available = options
        .filter(
            (option) => !rows.some((row) => row.option.value === option.value),
        )
        .map(({ value, label, hint }) => ({ value, label, hint }));

    return (
        <div className="space-y-3">
            <div className="grid content-start gap-1.5">
                <Label htmlFor="member-picker">Employee</Label>
                <Combobox
                    id="member-picker"
                    value={null}
                    options={available}
                    placeholder="Choose an employee to add…"
                    clearable={false}
                    onChange={(value) => {
                        const option = options.find(
                            (candidate) => candidate.value === value,
                        );

                        if (option !== undefined) {
                            change([
                                ...rows,
                                { option, role: option.designation },
                            ]);
                        }
                    }}
                    data-test="project-member-picker"
                />
                <p className="text-xs text-base-content/60">
                    Pick as many people as you need, one after another. Each
                    gets a row below with a role you can change.
                </p>
                <InputError message={errors.members} />
            </div>

            {rows.length > 0 && (
                <ul className="space-y-2" data-test="project-member-rows">
                    {rows.map((row, index) => {
                        const idError = errors[`members.${index}.employee_id`];
                        const roleError = errors[`members.${index}.role`];

                        return (
                            <li
                                key={row.option.value}
                                className="rounded-box border border-base-300/70 p-3"
                            >
                                <input
                                    type="hidden"
                                    name={`members[${index}][employee_id]`}
                                    value={row.option.value}
                                />

                                <div className="flex items-end gap-3">
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {row.option.label}
                                            <span className="ml-2 font-mono text-xs font-normal text-base-content/60">
                                                {row.option.hint}
                                            </span>
                                        </p>
                                        <Label
                                            htmlFor={`member-role-${row.option.value}`}
                                            className="mt-1.5 text-xs text-base-content/60"
                                        >
                                            Role on this project
                                        </Label>
                                        <Input
                                            id={`member-role-${row.option.value}`}
                                            name={`members[${index}][role]`}
                                            defaultValue={row.role}
                                            required
                                            maxLength={100}
                                            autoComplete="off"
                                            aria-invalid={Boolean(roleError)}
                                            data-test="project-member-role"
                                        />
                                    </div>

                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Remove ${row.option.label} from this list`}
                                        onClick={() =>
                                            change(
                                                rows.filter(
                                                    (candidate) =>
                                                        candidate !== row,
                                                ),
                                            )
                                        }
                                    >
                                        <X />
                                    </Button>
                                </div>

                                <InputError message={idError ?? roleError} />
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}

/**
 * Add one or several employees to a project's team (owner, 2026-12-23) — the
 * form-modal standard of ARCHITECTURE.md §8.10, without *Save & add another*
 * because one save already takes as many rows as you like. All or nothing: if a
 * row is refused, none is saved and the dialog stays open.
 *
 * The employees offered are the active ones of the company, without the project's
 * manager and without anyone already on the team; the server holds the same
 * rules.
 */
export default function ProjectMembersDialog({
    submit,
    options,
    title,
    testId,
    children,
}: {
    submit: RouteFormDefinition<'post'>;
    /** `ProjectMemberOptionsQuery`. */
    options: ProjectMemberOption[];
    title: string;
    testId: string;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const [count, setCount] = useState(0);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                setCount(0);
            }}
        >
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-2xl">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>
                    They join the project under its manager. If one row is
                    refused, none is saved.
                </DialogDescription>

                <Form
                    key={formKey}
                    {...submit}
                    {...formProps}
                    options={{ preserveScroll: true }}
                    className="mt-4 space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <MemberRows
                                options={options}
                                errors={errors}
                                onCount={setCount}
                            />

                            <FormDialogFooter
                                processing={processing}
                                onIntent={setIntent}
                                saveTestId={testId}
                                saveLabel={
                                    count === 0
                                        ? 'Add members'
                                        : `Add ${count} ${count === 1 ? 'member' : 'members'}`
                                }
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
