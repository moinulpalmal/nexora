import { Link } from '@inertiajs/react';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
} from '@/components/ui/breadcrumb';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function Breadcrumbs({
    breadcrumbs,
}: {
    breadcrumbs: BreadcrumbItemType[];
}) {
    return (
        <>
            {breadcrumbs.length > 0 && (
                // On a phone the one crumb left is cut short with an ellipsis
                // rather than scrolled.
                <Breadcrumb className="min-w-0 max-sm:overflow-hidden">
                    <BreadcrumbList className="max-sm:w-full">
                        {breadcrumbs.map((item, index) => {
                            const isLast = index === breadcrumbs.length - 1;

                            return (
                                // A phone has room for the current page only.
                                <BreadcrumbItem
                                    key={index}
                                    className={
                                        isLast
                                            ? 'min-w-0 max-sm:before:hidden!'
                                            : 'max-sm:hidden'
                                    }
                                >
                                    {isLast ? (
                                        <BreadcrumbPage className="block truncate">
                                            {item.title}
                                        </BreadcrumbPage>
                                    ) : (
                                        <BreadcrumbLink asChild>
                                            <Link href={item.href}>
                                                {item.title}
                                            </Link>
                                        </BreadcrumbLink>
                                    )}
                                </BreadcrumbItem>
                            );
                        })}
                    </BreadcrumbList>
                </Breadcrumb>
            )}
        </>
    );
}
