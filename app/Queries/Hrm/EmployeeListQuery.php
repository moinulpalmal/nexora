<?php

namespace App\Queries\Hrm;

use App\Http\Resources\Hrm\EmployeeResource;
use App\Models\Hrm\Employee;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * One page of HRM → Employees, the selected company's (ARCHITECTURE.md §9.10).
 *
 * Mapped **through** the resource, so the flat paginator shape the shared
 * pagination component expects survives (§7).
 */
class EmployeeListQuery
{
    public function __construct(
        private readonly EmployeeRepository $employees,
        private readonly Request $request,
    ) {}

    /**
     * @param  array{sort: string, direction: string, per_page: int, filter: array<string, string|list<string>>}  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function handle(array $filters, bool $trashed): LengthAwarePaginator
    {
        return $this->employees->paginateForList($filters, $trashed)
            ->through(fn (Employee $employee): array => EmployeeResource::make($employee)->toArray($this->request));
    }
}
