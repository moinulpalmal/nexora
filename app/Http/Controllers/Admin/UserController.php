<?php

namespace App\Http\Controllers\Admin;

use App\Commands\Admin\AssignUserCompaniesCommand;
use App\Commands\Admin\AssignUserRolesCommand;
use App\Commands\Admin\CreateUserCommand;
use App\Commands\Admin\DeleteUserCommand;
use App\Commands\Admin\ForceDeleteUserCommand;
use App\Commands\Admin\ResetUserPasswordCommand;
use App\Commands\Admin\RestoreUserCommand;
use App\Commands\Admin\UpdateUserCommand;
use App\Commands\Admin\UserGuards;
use App\Concerns\RespondsWithCommandResult;
use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserCompanyUpdateRequest;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Http\Requests\Admin\UserPasswordUpdateRequest;
use App\Http\Requests\Admin\UserRoleUpdateRequest;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Queries\Admin\AssignableRolesQuery;
use App\Queries\Admin\GrantableCompaniesQuery;
use App\Queries\Admin\UserAvailabilityQuery;
use App\Queries\Admin\UserListQuery;
use App\Repositories\Admin\UserRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin → Users: one index page; every write arrives from a dialog on it and
 * answers `back()` with a toast (ARCHITECTURE.md §8.6).
 *
 * Each action is gated by its own permission on the route; the self- and
 * last-super-admin rules are the commands' own guards
 * ({@see UserGuards}), whose refusal this controller only
 * forwards (§7).
 */
class UserController extends Controller
{
    use RespondsWithCommandResult;

    public function index(UserIndexRequest $request, UserListQuery $users, AssignableRolesQuery $roles, GrantableCompaniesQuery $companies, UserRepository $repository): Response
    {
        $filters = $request->filters();

        return Inertia::render('admin/users/index', [
            'users' => $users->handle($filters, $request->view() === 'trashed'),
            'roles' => $roles->handle(),
            /*
             * The grantable companies are no business of someone who cannot
             * grant them, so the list is only sent to someone who can.
             */
            'companies' => $request->user()?->can('admin.users.assign-companies')
                ? $companies->handle()
                : [],
            'statuses' => RecordStatus::options(),
            'sortable' => User::SORTABLE,
            'filterable' => User::FILTERABLE,
            'perPageOptions' => UserIndexRequest::PER_PAGE_OPTIONS,
            'filters' => $filters,
            'counts' => $repository->tabCounts(),
        ]);
    }

    public function store(UserStoreRequest $request, CreateUserCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($request->toData()), __('User created.'));
    }

    public function update(UserUpdateRequest $request, User $user, UpdateUserCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user, $request->toData()), __('User updated.'));
    }

    public function destroy(User $user, DeleteUserCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user), __('User moved to Deleted. They can no longer sign in.'));
    }

    public function restore(User $user, RestoreUserCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user), __('User restored.'));
    }

    public function forceDelete(User $user, ForceDeleteUserCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user), __('User permanently deleted.'));
    }

    public function updatePassword(UserPasswordUpdateRequest $request, User $user, ResetUserPasswordCommand $command): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $result = $command->handle(
            $user,
            $request->string('password')->value(),
            $request->boolean('notify'),
            $actor,
        );

        return $this->respond($result, __('Password updated.'));
    }

    public function updateRoles(UserRoleUpdateRequest $request, User $user, AssignUserRolesCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user, $request->submittedRoles()), __('Roles updated.'));
    }

    public function updateCompanies(UserCompanyUpdateRequest $request, User $user, AssignUserCompaniesCommand $command): RedirectResponse
    {
        return $this->respond($command->handle($user, $request->submittedCompanies()), __('Companies updated.'));
    }

    /**
     * Whether a username or email is still free, for the form's live check.
     */
    public function availability(Request $request, UserAvailabilityQuery $query): JsonResponse
    {
        $validated = $request->validate([
            'field' => ['required', 'string', 'in:username,email'],
            'value' => ['required', 'string', 'max:255'],
            'ignore' => ['nullable', 'integer'],
        ]);

        return response()->json([
            'available' => $query->handle($validated['field'], $validated['value'], $validated['ignore'] ?? null),
        ]);
    }
}
