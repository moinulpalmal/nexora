<?php

namespace App\Commands\Hrm;

use App\Commands\CommandResult;
use App\Data\Hrm\EmployeeData;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Support\Facades\DB;

/**
 * Create an employee in the given company — the selected company from the
 * form, the staged import's company from a sheet (ARCHITECTURE.md §9.10) — and
 * open their sign-in account if the form asked for one.
 *
 * The welcome mail is sent after the transaction commits, so a rolled-back
 * save never emails a password that does not work; the address it went to is
 * named in the result, because the sentence is the command's to write.
 */
class CreateEmployeeCommand
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly EmployeeAccount $account,
    ) {}

    public function handle(int $companyId, EmployeeData $data, bool $applicationUser = false, ?string $password = null): CommandResult
    {
        $pending = [];

        $employee = DB::transaction(function () use ($companyId, $data, $applicationUser, $password, &$pending): Employee {
            $employee = $this->employees->create($companyId, $data->attributes());

            if ($applicationUser && $employee->isActive() && $password !== null) {
                $pending[] = $this->account->open($employee, $password);
            }

            return $employee;
        });

        $mailedTo = $this->account->mailCredentials($pending);

        return CommandResult::ok($employee, $mailedTo === null
            ? null
            : (string) __('Employee created. Their sign-in details are being emailed to :address.', ['address' => $mailedTo]));
    }

    /**
     * One row of a spreadsheet import (§9.13): a partial set of columns, and
     * never an account — an imported employee gets no sign-in details.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handleRow(int $companyId, array $attributes): void
    {
        $this->employees->create($companyId, $attributes);
    }
}
