<?php

namespace App\Providers;

use App\Repositories\Hrm\DepartmentRepository;
use App\Repositories\Hrm\EloquentDepartmentRepository;
use App\Repositories\Hrm\EloquentEmployeeRepository;
use App\Repositories\Hrm\EmployeeRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its Eloquent implementation
 * (ARCHITECTURE.md §7). One place, so a command names only the interface and a
 * unit test may hand it a double.
 *
 * Kept apart from {@see AppServiceProvider} because it is a long list of one
 * kind of thing, and it grows with every table.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        DepartmentRepository::class => EloquentDepartmentRepository::class,
        EmployeeRepository::class => EloquentEmployeeRepository::class,
    ];
}
