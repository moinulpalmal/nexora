<?php

namespace App\Providers;

use App\Repositories\Admin\BrandingSettingRepository;
use App\Repositories\Admin\CompanyRepository;
use App\Repositories\Admin\CountryRepository;
use App\Repositories\Admin\EloquentBrandingSettingRepository;
use App\Repositories\Admin\EloquentCompanyRepository;
use App\Repositories\Admin\EloquentCountryRepository;
use App\Repositories\Admin\EloquentImportLimitRepository;
use App\Repositories\Admin\EloquentMailSettingRepository;
use App\Repositories\Admin\EloquentQuickLoginSettingRepository;
use App\Repositories\Admin\EloquentRoleRepository;
use App\Repositories\Admin\EloquentUserRepository;
use App\Repositories\Admin\ImportLimitRepository;
use App\Repositories\Admin\MailSettingRepository;
use App\Repositories\Admin\QuickLoginSettingRepository;
use App\Repositories\Admin\RoleRepository;
use App\Repositories\Admin\UserRepository;
use App\Repositories\Hrm\DepartmentRepository;
use App\Repositories\Hrm\DesignationRepository;
use App\Repositories\Hrm\EloquentDepartmentRepository;
use App\Repositories\Hrm\EloquentDesignationRepository;
use App\Repositories\Hrm\EloquentEmployeeRepository;
use App\Repositories\Hrm\EmployeeRepository;
use App\Repositories\ProjectManagement\CertificationCategoryRepository;
use App\Repositories\ProjectManagement\CertificationRepository;
use App\Repositories\ProjectManagement\ClientRepository;
use App\Repositories\ProjectManagement\EloquentCertificationCategoryRepository;
use App\Repositories\ProjectManagement\EloquentCertificationRepository;
use App\Repositories\ProjectManagement\EloquentClientRepository;
use App\Repositories\ProjectManagement\EloquentProductCategoryRepository;
use App\Repositories\ProjectManagement\EloquentProductRepository;
use App\Repositories\ProjectManagement\EloquentProjectMemberRepository;
use App\Repositories\ProjectManagement\EloquentProjectRepository;
use App\Repositories\ProjectManagement\EloquentProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\EloquentProjectTaskRepository;
use App\Repositories\ProjectManagement\EloquentSupplierCategoryRepository;
use App\Repositories\ProjectManagement\EloquentSupplierCertificationFileRepository;
use App\Repositories\ProjectManagement\EloquentSupplierCertificationRepository;
use App\Repositories\ProjectManagement\EloquentSupplierRepository;
use App\Repositories\ProjectManagement\EloquentTenderDocumentFileRepository;
use App\Repositories\ProjectManagement\EloquentTenderDocumentRepository;
use App\Repositories\ProjectManagement\EloquentTenderProductRepository;
use App\Repositories\ProjectManagement\EloquentTenderTypeRepository;
use App\Repositories\ProjectManagement\EloquentUnitRepository;
use App\Repositories\ProjectManagement\EloquentVerificationItemRepository;
use App\Repositories\ProjectManagement\ProductCategoryRepository;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\ProjectMemberRepository;
use App\Repositories\ProjectManagement\ProjectRepository;
use App\Repositories\ProjectManagement\ProjectTaskCommentRepository;
use App\Repositories\ProjectManagement\ProjectTaskRepository;
use App\Repositories\ProjectManagement\SupplierCategoryRepository;
use App\Repositories\ProjectManagement\SupplierCertificationFileRepository;
use App\Repositories\ProjectManagement\SupplierCertificationRepository;
use App\Repositories\ProjectManagement\SupplierRepository;
use App\Repositories\ProjectManagement\TenderDocumentFileRepository;
use App\Repositories\ProjectManagement\TenderDocumentRepository;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Repositories\ProjectManagement\TenderTypeRepository;
use App\Repositories\ProjectManagement\UnitRepository;
use App\Repositories\ProjectManagement\VerificationItemRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every repository interface to its Eloquent implementation
 * (ARCHITECTURE.md §7). One place, so a command names only the interface and a
 * unit test may hand it a double.
 *
 * Kept apart from {@see AppServiceProvider} because it is a long list of one
 * kind of thing, and it grows with every table. A missing entry is not a type
 * error: the container simply cannot build the command, and the route 500s.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        // Admin
        CompanyRepository::class => EloquentCompanyRepository::class,
        CountryRepository::class => EloquentCountryRepository::class,
        RoleRepository::class => EloquentRoleRepository::class,
        UserRepository::class => EloquentUserRepository::class,

        // Admin — the single-row application settings
        BrandingSettingRepository::class => EloquentBrandingSettingRepository::class,
        ImportLimitRepository::class => EloquentImportLimitRepository::class,
        MailSettingRepository::class => EloquentMailSettingRepository::class,
        QuickLoginSettingRepository::class => EloquentQuickLoginSettingRepository::class,

        // HRM
        DepartmentRepository::class => EloquentDepartmentRepository::class,
        DesignationRepository::class => EloquentDesignationRepository::class,
        EmployeeRepository::class => EloquentEmployeeRepository::class,

        // Projects
        CertificationRepository::class => EloquentCertificationRepository::class,
        CertificationCategoryRepository::class => EloquentCertificationCategoryRepository::class,
        ClientRepository::class => EloquentClientRepository::class,
        ProjectRepository::class => EloquentProjectRepository::class,
        ProjectMemberRepository::class => EloquentProjectMemberRepository::class,
        ProjectTaskRepository::class => EloquentProjectTaskRepository::class,
        ProjectTaskCommentRepository::class => EloquentProjectTaskCommentRepository::class,
        TenderDocumentRepository::class => EloquentTenderDocumentRepository::class,
        TenderDocumentFileRepository::class => EloquentTenderDocumentFileRepository::class,
        TenderProductRepository::class => EloquentTenderProductRepository::class,
        ProductRepository::class => EloquentProductRepository::class,
        ProductCategoryRepository::class => EloquentProductCategoryRepository::class,
        SupplierRepository::class => EloquentSupplierRepository::class,
        SupplierCategoryRepository::class => EloquentSupplierCategoryRepository::class,
        SupplierCertificationRepository::class => EloquentSupplierCertificationRepository::class,
        SupplierCertificationFileRepository::class => EloquentSupplierCertificationFileRepository::class,
        TenderTypeRepository::class => EloquentTenderTypeRepository::class,
        UnitRepository::class => EloquentUnitRepository::class,
        VerificationItemRepository::class => EloquentVerificationItemRepository::class,
    ];
}
