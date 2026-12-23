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
import { cn } from '@/lib/utils';
import type { ProjectMember, TenderDocument } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Add or change one paper of a project's tender checklist (owner, 2026-12-23) —
 * the form-modal standard of ARCHITECTURE.md §8.10. A name, what it is, an upload
 * deadline, remarks and — optionally — the team member responsible for collecting
 * and uploading it. The files are not part of this form: they are added from the
 * document's own Files dialog, by the people the upload rule allows.
 *
 * Pass `document` to edit it; leave it out to add (which also offers *Save & add
 * another*). `submissionDate` is the tender's submission date, when the project
 * has one: the deadline may not fall after it, and the field says so.
 */
export default function TenderDocumentFormDialog({
    submit,
    members,
    document,
    submissionDate,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    members: ProjectMember[];
    document?: TenderDocument;
    /** A `Y-m-d` date, or `null` when the project has no tender submission date. */
    submissionDate: string | null;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    const options = members.map((member) => ({
        value: member.id,
        label: member.name,
        hint: `${member.employee_code} · ${member.role}`,
    }));

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent className="max-w-2xl">
                <DialogTitle>
                    {document
                        ? `Edit ${document.name}`
                        : 'Add a tender document'}
                </DialogTitle>
                <DialogDescription>
                    A paper the tender needs. Name the team member who is
                    responsible for collecting and uploading it, and by when.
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
                            <div className="field-grid">
                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={document?.name ?? ''}
                                        required
                                        autoFocus
                                        maxLength={150}
                                        autoComplete="off"
                                        aria-invalid={Boolean(errors.name)}
                                        data-test="tender-document-name"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="upload_deadline">
                                        Upload deadline
                                    </Label>
                                    <Input
                                        id="upload_deadline"
                                        name="upload_deadline"
                                        type="date"
                                        defaultValue={
                                            document?.upload_deadline ?? ''
                                        }
                                        max={submissionDate ?? undefined}
                                        required
                                        aria-invalid={Boolean(
                                            errors.upload_deadline,
                                        )}
                                        data-test="tender-document-deadline"
                                    />
                                    {submissionDate !== null && (
                                        <p className="text-xs text-base-content/60">
                                            No later than the tender submission
                                            date, {submissionDate}.
                                        </p>
                                    )}
                                    <InputError
                                        message={errors.upload_deadline}
                                    />
                                </div>

                                <div className="grid content-start gap-1.5">
                                    <Label htmlFor="project_member_id">
                                        Responsible member
                                    </Label>
                                    <Combobox
                                        id="project_member_id"
                                        name="project_member_id"
                                        defaultValue={
                                            document?.project_member_id ??
                                            undefined
                                        }
                                        options={options}
                                        placeholder="Nobody yet"
                                        aria-invalid={Boolean(
                                            errors.project_member_id,
                                        )}
                                        data-test="tender-document-member"
                                    />
                                    <p className="text-xs text-base-content/60">
                                        Optional. They are told through the bell
                                        and reminded as the deadline nears.
                                    </p>
                                    <InputError
                                        message={errors.project_member_id}
                                    />
                                </div>

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        defaultValue={
                                            document?.description ?? ''
                                        }
                                        rows={3}
                                        maxLength={2000}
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

                                <div className="field-wide grid content-start gap-1.5">
                                    <Label htmlFor="remarks">Remarks</Label>
                                    <textarea
                                        id="remarks"
                                        name="remarks"
                                        defaultValue={document?.remarks ?? ''}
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
                                addAnother={document === undefined}
                                onIntent={setIntent}
                                saveTestId="save-tender-document"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
