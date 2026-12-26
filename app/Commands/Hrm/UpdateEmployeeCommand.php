<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\EmployeeData;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Support\Facades\DB;

/**
 * Edit an employee and bring their sign-in account along: details copied,
 * opened, re-opened or deactivated as the form asks ({@see EmployeeAccount}).
 *
 * Refused when the save would close an account Admin will not let go of
 * ({@see EmployeeAccountGuard}).
 */
class UpdateEmployeeCommand
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly EmployeeAccount $account,
        private readonly EmployeeAccountGuard $guard,
    ) {}

    public function handle(Employee $employee, EmployeeData $data, ?bool $applicationUser = null, ?string $password = null): CommandResult
    {
        $applicationUser ??= $employee->isApplicationUser();
        $keepsAccountOpen = $applicationUser && $data->status === RecordStatus::Active;

        $blocker = $this->guard->blocker($employee, $keepsAccountOpen, $data->attributes());

        if ($blocker !== null) {
            return CommandResult::refused($blocker);
        }

        $pending = [];

        DB::transaction(function () use ($employee, $data, $applicationUser, $password, &$pending): void {
            $this->employees->update($employee, $data->attributes());

            $credentials = $this->account->reconcile($employee, $applicationUser && $employee->isActive(), $password);

            if ($credentials !== null) {
                $pending[] = $credentials;
            }
        });

        $mailedTo = $this->account->mailCredentials($pending);

        return CommandResult::ok($employee, $mailedTo === null
            ? null
            : (string) __('Employee updated. Their sign-in details are being emailed to :address.', ['address' => $mailedTo]));
    }

    /**
     * One row of a spreadsheet import (§9.13): a partial set of columns, with
     * the account kept as the employee already has it. Its guard is the
     * importer's to run, because a refused row is reported beside the others
     * rather than refusing the file.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handleRow(Employee $employee, array $attributes): void
    {
        DB::transaction(function () use ($employee, $attributes): void {
            $this->employees->update($employee, $attributes);

            $this->account->reconcile($employee, $employee->isApplicationUser() && $employee->isActive(), null);
        });
    }
}
