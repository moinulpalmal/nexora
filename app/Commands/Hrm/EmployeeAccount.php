<?php

namespace App\Commands\Hrm;

use App\Commands\Admin\ResetUserPasswordCommand;
use App\Commands\Admin\SyncUserCompanies;
use App\Data\Admin\UserData;
use App\Enums\RecordStatus;
use App\Models\Hrm\Employee;
use App\Models\User;
use App\Repositories\Admin\UserRepository;
use App\Repositories\Hrm\EmployeeRepository;
use App\Services\Admin\UserCredentialMailer;
use Illuminate\Support\Facades\Auth;

/**
 * The sign-in account an employee may have (owner, 2026-10-29).
 *
 * The account follows the employee:
 *
 * - **opened** when the box is ticked for an active employee — username the
 *   lowercased code, no role, the employee's company granted, a temporary
 *   password that must be changed at first sign-in (§9.2), emailed with the
 *   welcome mail;
 * - **kept in step** on every save: name, email, official mobile → phone, code
 *   → employee code and username;
 * - **deactivated, never deleted**, when the box is unticked or the employee
 *   goes inactive or is deleted; re-ticking re-activates the same account with
 *   a new temporary password. Restoring an employee does not re-open it.
 *
 * Every account write goes through Admin's own repository and commands, so it
 * is audited and notified exactly as an administrator's change would be. The
 * one Admin rule it does *not* re-run is "not yourself" on the company grant:
 * the account is being given its own employee's company, which is nobody's
 * escalation.
 *
 * Opening an account produces credentials to mail. They are returned rather
 * than sent, because the mail must go **after** the transaction commits: a
 * rolled-back save must never email a password that does not work.
 */
class EmployeeAccount
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EmployeeRepository $employees,
        private readonly SyncUserCompanies $companies,
        private readonly ResetUserPasswordCommand $passwords,
        private readonly UserCredentialMailer $credentials,
    ) {}

    /**
     * Bring the linked account in line with the employee: copy their details,
     * then open or close it as asked.
     *
     * @return array{user: User, password: string, reactivated: bool}|null the credentials to mail, if any
     */
    public function reconcile(Employee $employee, bool $open, ?string $password): ?array
    {
        $user = $employee->user;

        if ($user === null) {
            return $open && $password !== null ? $this->open($employee, $password) : null;
        }

        $this->users->updateDetails($user, self::accountAttributes($employee));

        $canSignIn = $user->isActive() && ! $user->trashed();

        if ($open && ! $canSignIn && $password !== null) {
            return $this->reopen($employee, $user, $password);
        }

        if (! $open && $canSignIn) {
            $this->users->setStatus($user, RecordStatus::Inactive);
        }

        return null;
    }

    /**
     * @return array{user: User, password: string, reactivated: bool}
     */
    public function open(Employee $employee, string $password): array
    {
        $user = $this->users->create($this->accountData($employee), $password);

        $this->companies->handle($user, [$employee->company_id]);

        $this->employees->linkUser($employee, $user);

        return ['user' => $user, 'password' => $password, 'reactivated' => false];
    }

    /**
     * Close the account of an employee who is leaving the Active list. It is
     * deactivated and kept: the account is Admin's record, and deleting it
     * would free its username for somebody else.
     */
    public function close(Employee $employee): void
    {
        $user = $employee->user;

        if ($user !== null && $user->isActive() && ! $user->trashed()) {
            $this->users->setStatus($user, RecordStatus::Inactive);
        }
    }

    /**
     * Mail the credentials of every account this write opened.
     *
     * @param  list<array{user: User, password: string, reactivated: bool}>  $pending
     * @return string|null the address the details went to, if any
     */
    public function mailCredentials(array $pending): ?string
    {
        $mailedTo = null;
        $actor = Auth::user();

        foreach ($pending as ['user' => $user, 'password' => $password, 'reactivated' => $reactivated]) {
            $mailed = $reactivated && $actor instanceof User
                ? $this->credentials->passwordReset($user, $password, $actor)
                : $this->credentials->welcome($user, $password);

            if ($mailed) {
                $mailedTo = $user->email;
            }
        }

        return $mailedTo;
    }

    /**
     * The same account, signing in again under a new temporary password, and
     * granted the employee's company once more if it lost it.
     *
     * @return array{user: User, password: string, reactivated: bool}
     */
    private function reopen(Employee $employee, User $user, string $password): array
    {
        if ($user->trashed()) {
            $this->users->restore($user);
        }

        $this->users->setStatus($user, RecordStatus::Active);
        $this->passwords->handle($user, $password);

        $companyIds = $this->users->companyIds($user);

        if (! in_array($employee->company_id, $companyIds, true)) {
            $companyIds[] = $employee->company_id;
            sort($companyIds);

            $this->companies->handle($user, $companyIds);
        }

        return ['user' => $user, 'password' => $password, 'reactivated' => true];
    }

    private function accountData(Employee $employee): UserData
    {
        return new UserData(
            name: $employee->name,
            username: mb_strtolower($employee->employee_code),
            email: $employee->email,
            status: RecordStatus::Active,
            phone: $employee->official_mobile_no,
            employee_code: $employee->employee_code,
        );
    }

    /**
     * What the account copies from the employee on every save. Public for
     * {@see EmployeeAccountGuard}, which asks whether a write would change any
     * of it.
     *
     * @return array{name: string, username: string, email: string, phone: string|null, employee_code: string}
     */
    public static function accountAttributes(Employee $employee): array
    {
        return [
            'name' => $employee->name,
            'username' => mb_strtolower($employee->employee_code),
            'email' => $employee->email,
            'phone' => $employee->official_mobile_no,
            'employee_code' => $employee->employee_code,
        ];
    }
}
