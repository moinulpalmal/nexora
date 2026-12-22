<?php

namespace App\Commands\Admin;

use App\Models\Admin\Company;
use App\Queries\Admin\CompanyListQuery;
use App\Repositories\Hrm\DepartmentRepository;
use App\Repositories\Hrm\EmployeeRepository;
use App\Repositories\ProjectManagement\ClientRepository;
use App\Repositories\ProjectManagement\ProductCategoryRepository;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Repositories\ProjectManagement\VerificationItemRepository;

/**
 * Whether a company may be deleted (ARCHITECTURE.md §9.14).
 *
 * Deactivating needs no guard: an inactive company simply stops being
 * selectable, and `SelectedCompany` moves anyone working in it on. Deleting is
 * different — a company's records would point at a row nobody can see — so it
 * is refused while anything still belongs to it.
 *
 * Each count comes from that table's own repository, which counts with every
 * global scope removed and deleted rows included: whether a row is in use is a
 * question about the database, not about what the actor can see, and a deleted
 * row still points here — the foreign key would refuse the permanent delete
 * either way.
 *
 * The companies list shows this sentence per row as well as refusing with it,
 * so a person sees what to clear before clicking
 * ({@see CompanyListQuery}).
 */
class CompanyDeletionGuard
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly DepartmentRepository $departments,
        private readonly EmployeeRepository $employees,
        private readonly ClientRepository $clients,
        private readonly SupplierRepository $suppliers,
        private readonly ProductRepository $products,
        private readonly ProductCategoryRepository $productCategories,
        private readonly VerificationItemRepository $verificationItems,
    ) {}

    /**
     * The first sentence naming something that still belongs to the company,
     * or `null` when nothing does.
     *
     * The order is the order a person must clear them in: products before
     * product categories, because a product holds its category.
     */
    public function blocker(Company $company): ?string
    {
        $checks = [
            // Before the clients and employees: a project holds both.
            [$this->projects->countInCompany($company->id),
                '{1} One project belongs to this company. Deactivate the company instead, or delete that project for good first.'
                .'|[2,*] :count projects belong to this company. Deactivate the company instead, or delete them for good first.'],
            [$this->departments->countInCompany($company->id),
                '{1} One department belongs to this company. Deactivate the company instead, or delete that department for good first.'
                .'|[2,*] :count departments belong to this company. Deactivate the company instead, or delete them for good first.'],
            [$this->employees->countInCompany($company->id),
                '{1} One employee belongs to this company. Deactivate the company instead, or delete that employee for good first.'
                .'|[2,*] :count employees belong to this company. Deactivate the company instead, or delete them for good first.'],
            [$this->clients->countInCompany($company->id),
                '{1} One client belongs to this company. Deactivate the company instead, or delete that client for good first.'
                .'|[2,*] :count clients belong to this company. Deactivate the company instead, or delete them for good first.'],
            [$this->suppliers->countInCompany($company->id),
                '{1} One supplier belongs to this company. Deactivate the company instead, or delete that supplier for good first.'
                .'|[2,*] :count suppliers belong to this company. Deactivate the company instead, or delete them for good first.'],
            // Before the categories: a product holds its category, so the
            // products are what must go first.
            [$this->products->countInCompany($company->id),
                '{1} One product belongs to this company. Deactivate the company instead, or delete that product for good first.'
                .'|[2,*] :count products belong to this company. Deactivate the company instead, or delete them for good first.'],
            // The starter set counts too (owner, 2026-11-03): every company made
            // on screen has it, so its categories must be deleted for good first.
            [$this->productCategories->countInCompany($company->id),
                '{1} One product category belongs to this company. Deactivate the company instead, or delete that product category for good first.'
                .'|[2,*] :count product categories belong to this company. Deactivate the company instead, or delete them for good first.'],
            [$this->verificationItems->countInCompany($company->id),
                '{1} One verification item belongs to this company. Deactivate the company instead, or delete that verification item for good first.'
                .'|[2,*] :count verification items belong to this company. Deactivate the company instead, or delete them for good first.'],
        ];

        foreach ($checks as [$count, $message]) {
            if ($count > 0) {
                return trans_choice($message, $count, ['count' => $count]);
            }
        }

        return null;
    }
}
