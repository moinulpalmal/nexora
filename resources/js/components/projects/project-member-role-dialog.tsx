import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import InputError from '@/components/input-error';
import FormDialogFooter from '@/components/shared/form-dialog-footer';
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
import type { ProjectMember } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Change a team member's role on one project (owner, 2026-12-23) — the form-modal
 * standard of ARCHITECTURE.md §8.10, a dialog that acts on one named record, so
 * it has no *Save & add another*. The employee is not editable: to put someone
 * else on the team, remove the member and add another.
 */
export default function ProjectMemberRoleDialog({
    submit,
    member,
    children,
}: {
    submit: RouteFormDefinition<'post' | 'put'>;
    member: ProjectMember;
    /** The trigger. */
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const close = useCallback(() => setOpen(false), []);
    const { formKey, formProps, setIntent } = useFormDialog(close);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent>
                <DialogTitle>Change role of {member.name}</DialogTitle>
                <DialogDescription>
                    The role this person has on this project. Their designation
                    ({member.designation}) is kept in HRM and not changed here.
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
                            <div className="grid content-start gap-1.5">
                                <Label htmlFor="role">
                                    Role on this project
                                </Label>
                                <Input
                                    id="role"
                                    name="role"
                                    defaultValue={member.role}
                                    required
                                    autoFocus
                                    maxLength={100}
                                    autoComplete="off"
                                    aria-invalid={Boolean(errors.role)}
                                />
                                <InputError message={errors.role} />
                            </div>

                            <FormDialogFooter
                                processing={processing}
                                onIntent={setIntent}
                                saveTestId="save-project-member-role"
                            />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
