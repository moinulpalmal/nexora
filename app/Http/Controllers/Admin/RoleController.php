<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\CreateRoleCommand;
use App\Commands\Admin\DeleteRoleCommand;
use App\Commands\Admin\UpdateRoleCommand;
use App\Concerns\RespondsWithCommandResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleIndexRequest;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Admin\Role;
use App\Queries\Admin\RoleListQuery;
use App\Services\Admin\PermissionService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin → Roles: one index page with a form dialog (name + grouped permission
 * picker) for create and edit.
 *
 * The super-admin and still-assigned rules are the commands' own guards
 * (`Commands\Admin\RoleDeletionGuard`), which also choose the toast's severity:
 * a held role is a `warning` the actor can clear, the super-admin role an
 * `error` no work lifts (ARCHITECTURE.md §8.8).
 */
class RoleController extends Controller
{
    use RespondsWithCommandResult;

    public function __construct(protected PermissionService $permissions) {}

    public function index(RoleIndexRequest $request, RoleListQuery $list): Response
    {
        $filters = $request->filters();
        $permissions = $this->permissions->groupedByModule();

        return Inertia::render('admin/roles/index', [
            'roles' => $list->handle($filters),
            'permissions' => $permissions,
            'moduleHelp' => $this->permissions->moduleHelp(array_keys($permissions)),
            'sortable' => Role::SORTABLE,
            'filterable' => Role::FILTERABLE,
            'perPageOptions' => RoleIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
        ]);
    }

    public function store(RoleRequest $request, CreateRoleCommand $create): RedirectResponse
    {
        return $this->respond($create->handle($request->toData()), __('Role created.'));
    }

    public function update(RoleRequest $request, Role $role, UpdateRoleCommand $update): RedirectResponse
    {
        return $this->respond($update->handle($role, $request->toData()), __('Role updated.'));
    }

    public function destroy(Role $role, DeleteRoleCommand $delete): RedirectResponse
    {
        return $this->respond($delete->handle($role), __('Role deleted.'));
    }
}
