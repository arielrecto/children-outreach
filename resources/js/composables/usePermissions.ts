import { usePage } from '@inertiajs/vue3';
import type { Permission } from '@/types';

/** For showing and hiding links. The server enforces every permission. */
export function usePermissions() {
    const page = usePage();
    const can = (permission: Permission) =>
        page.props.auth.permissions.includes(permission);
    const canAny = (...permissions: Permission[]) => permissions.some(can);

    return { can, canAny };
}
