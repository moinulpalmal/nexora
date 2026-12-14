import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useCallback } from 'react';
import SidebarWidthController from '@/actions/App/Http/Controllers/Settings/SidebarWidthController';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppVariant } from '@/types';

type Props = {
    children: ReactNode;
    variant?: AppVariant;
};

export function AppShell({ children, variant = 'sidebar' }: Props) {
    const { sidebarOpen, sidebarWidth, auth } = usePage().props;
    const isSignedIn = auth.user !== null;

    /**
     * The width the user dragged to is remembered on their own row, so a
     * committed resize is one small PATCH. A guest has no row to write to.
     */
    const persistWidth = useCallback(
        (width: number) => {
            if (!isSignedIn) {
                return;
            }

            router.patch(
                SidebarWidthController.update.url(),
                { sidebar_width: width },
                { preserveState: true, preserveScroll: true, only: [] },
            );
        },
        [isSignedIn],
    );

    if (variant === 'header') {
        return (
            <div className="flex min-h-screen w-full flex-col">{children}</div>
        );
    }

    return (
        <SidebarProvider
            defaultOpen={sidebarOpen}
            defaultWidth={sidebarWidth}
            onWidthChange={persistWidth}
        >
            {children}
        </SidebarProvider>
    );
}
