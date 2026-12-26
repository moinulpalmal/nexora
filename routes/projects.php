<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Http\Controllers\ProjectManagement\CertificationCategoryController;
use App\Http\Controllers\ProjectManagement\CertificationController;
use App\Http\Controllers\ProjectManagement\ClientController;
use App\Http\Controllers\ProjectManagement\DashboardController;
use App\Http\Controllers\ProjectManagement\ProductCategoryController;
use App\Http\Controllers\ProjectManagement\ProductController;
use App\Http\Controllers\ProjectManagement\ProjectController;
use App\Http\Controllers\ProjectManagement\ProjectMemberController;
use App\Http\Controllers\ProjectManagement\ProjectTaskCommentController;
use App\Http\Controllers\ProjectManagement\ProjectTaskController;
use App\Http\Controllers\ProjectManagement\SupplierCategoryController;
use App\Http\Controllers\ProjectManagement\SupplierCertificationController;
use App\Http\Controllers\ProjectManagement\SupplierController;
use App\Http\Controllers\ProjectManagement\TenderDocumentController;
use App\Http\Controllers\ProjectManagement\TenderProductController;
use App\Http\Controllers\ProjectManagement\TenderTypeController;
use App\Http\Controllers\ProjectManagement\UnitController;
use App\Http\Controllers\ProjectManagement\VerificationItemController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Projects module (Project Management)
|--------------------------------------------------------------------------
|
| Client projects from contract to billing request. Namespace
| `ProjectManagement`, name prefix `projects.`, URL prefix `projects/`. Every
| route is gated by a permission — see ARCHITECTURE.md §9.1. Every record is
| the selected company's (§9.10): the models' scope, not the routes, sees to
| that.
|
| 🧪 POC: the overview still shows sample data; Clients is the first real
| screen. See documentation/projects.md for the agreed scope.
|
*/

Route::middleware(['auth', 'auth.session'])
    ->prefix('projects')
    ->name('projects.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)
            ->middleware('permission:projects.dashboard.view')
            ->name('dashboard');

        // The module's setup lists (owner, 2026-11-04): the menu reads Projects →
        // Settings → Clients, and the URL, route name and permission follow it.
        // There is no page at projects/settings itself.
        Route::prefix('settings')->name('settings.')->group(function (): void {
            // Before the resource, so `bulk` is not read as a {client} id.
            Route::delete('clients/bulk', [ClientController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.clients.delete')
                ->name('clients.bulk-destroy');

            Route::delete('clients/bulk/force', [ClientController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.clients.force-delete')
                ->name('clients.bulk-force-delete');

            Route::resource('clients', ClientController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.clients.view')
                ->middlewareFor(['store'], 'permission:projects.settings.clients.create')
                ->middlewareFor(['update'], 'permission:projects.settings.clients.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.clients.delete');

            Route::put('clients/{client}/restore', [ClientController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.clients.restore')
                ->name('clients.restore');

            Route::delete('clients/{client}/force', [ClientController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.clients.force-delete')
                ->name('clients.force-delete');

            // Kept per company (owner, 2026-11-03); every company starts with a
            // starter set.
            Route::delete('product-categories/bulk', [ProductCategoryController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.product-categories.delete')
                ->name('product-categories.bulk-destroy');

            Route::delete('product-categories/bulk/force', [ProductCategoryController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.product-categories.force-delete')
                ->name('product-categories.bulk-force-delete');

            Route::resource('product-categories', ProductCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.product-categories.view')
                ->middlewareFor(['store'], 'permission:projects.settings.product-categories.create')
                ->middlewareFor(['update'], 'permission:projects.settings.product-categories.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.product-categories.delete');

            Route::put('product-categories/{product_category}/restore', [ProductCategoryController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.product-categories.restore')
                ->name('product-categories.restore');

            Route::delete('product-categories/{product_category}/force', [ProductCategoryController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.product-categories.force-delete')
                ->name('product-categories.force-delete');

            // Kept per company, each in one of the company's product categories
            // (owner, 2026-11-03).
            /*
             * The tender product dialog's product lookup (owner, 2026-12-26) —
             * JSON, not a screen, so it sits in `config/training.php →
             * ignore_routes`. Declared before the resource, or `options` is
             * captured as `{product}`. Gated by the project's view permission:
             * whoever may open a project may pick products for its tender.
             */
            Route::get('products/options', [ProductController::class, 'options'])
                ->middleware('permission:projects.management.projects.view')
                ->name('products.options');

            Route::delete('products/bulk', [ProductController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.products.delete')
                ->name('products.bulk-destroy');

            Route::delete('products/bulk/force', [ProductController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.products.force-delete')
                ->name('products.bulk-force-delete');

            Route::resource('products', ProductController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.products.view')
                ->middlewareFor(['store'], 'permission:projects.settings.products.create')
                ->middlewareFor(['update'], 'permission:projects.settings.products.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.products.delete');

            Route::put('products/{product}/restore', [ProductController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.products.restore')
                ->name('products.restore');

            Route::delete('products/{product}/force', [ProductController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.products.force-delete')
                ->name('products.force-delete');

            // Group-wide (owner, 2026-11-02): every company's suppliers are
            // classified by one list (§9.10).
            Route::delete('supplier-categories/bulk', [SupplierCategoryController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.supplier-categories.delete')
                ->name('supplier-categories.bulk-destroy');

            Route::delete('supplier-categories/bulk/force', [SupplierCategoryController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.supplier-categories.force-delete')
                ->name('supplier-categories.bulk-force-delete');

            Route::resource('supplier-categories', SupplierCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.supplier-categories.view')
                ->middlewareFor(['store'], 'permission:projects.settings.supplier-categories.create')
                ->middlewareFor(['update'], 'permission:projects.settings.supplier-categories.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.supplier-categories.delete');

            Route::put('supplier-categories/{supplier_category}/restore', [SupplierCategoryController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.supplier-categories.restore')
                ->name('supplier-categories.restore');

            Route::delete('supplier-categories/{supplier_category}/force', [SupplierCategoryController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.supplier-categories.force-delete')
                ->name('supplier-categories.force-delete');

            // The ERP's one supplier list, kept per company (owner, 2026-11-02).
            Route::delete('suppliers/bulk', [SupplierController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.suppliers.delete')
                ->name('suppliers.bulk-destroy');

            Route::delete('suppliers/bulk/force', [SupplierController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.suppliers.force-delete')
                ->name('suppliers.bulk-force-delete');

            Route::resource('suppliers', SupplierController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.suppliers.view')
                ->middlewareFor(['store'], 'permission:projects.settings.suppliers.create')
                ->middlewareFor(['update'], 'permission:projects.settings.suppliers.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.suppliers.delete');

            Route::put('suppliers/{supplier}/restore', [SupplierController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.suppliers.restore')
                ->name('suppliers.restore');

            Route::delete('suppliers/{supplier}/force', [SupplierController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.suppliers.force-delete')
                ->name('suppliers.force-delete');

            // A supplier's held certifications and their files (owner, 2026-12-26):
            // managed from the Certifications dialog, not the supplier form. Reads
            // work on a deleted supplier too, so the dialog opens read-only from the
            // Deleted tab; writes need the supplier's own update permission — this is
            // not a separate resource (§9.14 lists the new rule, not a new permission).
            Route::prefix('suppliers/{supplier}/certifications')
                ->name('suppliers.certifications.')->scopeBindings()->group(function (): void {
                    Route::post('/', [SupplierCertificationController::class, 'store'])
                        ->middleware('permission:projects.settings.suppliers.update')
                        ->name('store');

                    Route::put('{supplierCertification}', [SupplierCertificationController::class, 'update'])
                        ->middleware('permission:projects.settings.suppliers.update')
                        ->name('update');

                    Route::delete('{supplierCertification}', [SupplierCertificationController::class, 'destroy'])
                        ->middleware('permission:projects.settings.suppliers.update')
                        ->name('destroy');

                    Route::post('{supplierCertification}/files', [SupplierCertificationController::class, 'storeFiles'])
                        ->middleware('permission:projects.settings.suppliers.update')
                        ->name('files.store');

                    Route::delete('{supplierCertification}/files/{file}', [SupplierCertificationController::class, 'destroyFile'])
                        ->middleware('permission:projects.settings.suppliers.update')
                        ->name('files.destroy');
                });

            Route::prefix('suppliers/{supplier}/certifications')
                ->name('suppliers.certifications.')->scopeBindings()->group(function (): void {
                    Route::get('/', [SupplierCertificationController::class, 'index'])
                        ->withTrashed()
                        ->middleware('permission:projects.settings.suppliers.view')
                        ->name('index');

                    Route::get('{supplierCertification}/files/{file}/view', [SupplierCertificationController::class, 'showFile'])
                        ->withTrashed()
                        ->middleware('permission:projects.settings.suppliers.view')
                        ->name('files.view');

                    Route::get('{supplierCertification}/files/{file}/download', [SupplierCertificationController::class, 'downloadFile'])
                        ->withTrashed()
                        ->middleware('permission:projects.settings.suppliers.view')
                        ->name('files.download');
                });

            // Group-wide, not the selected company's (owner, 2026-11-02): a
            // procurement method is the same for every company (§9.10).
            Route::delete('tender-types/bulk', [TenderTypeController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.tender-types.delete')
                ->name('tender-types.bulk-destroy');

            Route::delete('tender-types/bulk/force', [TenderTypeController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.tender-types.force-delete')
                ->name('tender-types.bulk-force-delete');

            Route::resource('tender-types', TenderTypeController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.tender-types.view')
                ->middlewareFor(['store'], 'permission:projects.settings.tender-types.create')
                ->middlewareFor(['update'], 'permission:projects.settings.tender-types.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.tender-types.delete');

            Route::put('tender-types/{tender_type}/restore', [TenderTypeController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.tender-types.restore')
                ->name('tender-types.restore');

            Route::delete('tender-types/{tender_type}/force', [TenderTypeController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.tender-types.force-delete')
                ->name('tender-types.force-delete');

            // Group-wide, not the selected company's (owner, 2026-11-02): a
            // kilogram is the same for every company (§9.10).
            Route::delete('units/bulk', [UnitController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.units.delete')
                ->name('units.bulk-destroy');

            Route::delete('units/bulk/force', [UnitController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.units.force-delete')
                ->name('units.bulk-force-delete');

            Route::resource('units', UnitController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.units.view')
                ->middlewareFor(['store'], 'permission:projects.settings.units.create')
                ->middlewareFor(['update'], 'permission:projects.settings.units.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.units.delete');

            Route::put('units/{unit}/restore', [UnitController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.units.restore')
                ->name('units.restore');

            Route::delete('units/{unit}/force', [UnitController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.units.force-delete')
                ->name('units.force-delete');

            // Group-wide (owner, 2026-11-02): one list of certification
            // categories every company shares, seeded (§9.10).
            Route::delete('certification-categories/bulk', [CertificationCategoryController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.certification-categories.delete')
                ->name('certification-categories.bulk-destroy');

            Route::delete('certification-categories/bulk/force', [CertificationCategoryController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.certification-categories.force-delete')
                ->name('certification-categories.bulk-force-delete');

            Route::resource('certification-categories', CertificationCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.certification-categories.view')
                ->middlewareFor(['store'], 'permission:projects.settings.certification-categories.create')
                ->middlewareFor(['update'], 'permission:projects.settings.certification-categories.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.certification-categories.delete');

            Route::put('certification-categories/{certification_category}/restore', [CertificationCategoryController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.certification-categories.restore')
                ->name('certification-categories.restore');

            Route::delete('certification-categories/{certification_category}/force', [CertificationCategoryController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.certification-categories.force-delete')
                ->name('certification-categories.force-delete');

            // Group-wide (owner, 2026-11-02): ISO 9001 is the same standard for
            // every company (§9.10). A catalogue of standards, seeded.
            Route::delete('certifications/bulk', [CertificationController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.certifications.delete')
                ->name('certifications.bulk-destroy');

            Route::delete('certifications/bulk/force', [CertificationController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.certifications.force-delete')
                ->name('certifications.bulk-force-delete');

            Route::resource('certifications', CertificationController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.certifications.view')
                ->middlewareFor(['store'], 'permission:projects.settings.certifications.create')
                ->middlewareFor(['update'], 'permission:projects.settings.certifications.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.certifications.delete');

            Route::put('certifications/{certification}/restore', [CertificationController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.certifications.restore')
                ->name('certifications.restore');

            Route::delete('certifications/{certification}/force', [CertificationController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.certifications.force-delete')
                ->name('certifications.force-delete');

            // Kept per company (owner, 2026-11-03); what will use an item is still
            // to be named.
            Route::delete('verification-items/bulk', [VerificationItemController::class, 'bulkDestroy'])
                ->middleware('permission:projects.settings.verification-items.delete')
                ->name('verification-items.bulk-destroy');

            Route::delete('verification-items/bulk/force', [VerificationItemController::class, 'bulkForceDelete'])
                ->middleware('permission:projects.settings.verification-items.force-delete')
                ->name('verification-items.bulk-force-delete');

            Route::resource('verification-items', VerificationItemController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->middlewareFor(['index'], 'permission:projects.settings.verification-items.view')
                ->middlewareFor(['store'], 'permission:projects.settings.verification-items.create')
                ->middlewareFor(['update'], 'permission:projects.settings.verification-items.update')
                ->middlewareFor(['destroy'], 'permission:projects.settings.verification-items.delete');

            Route::put('verification-items/{verification_item}/restore', [VerificationItemController::class, 'restore'])
                ->withTrashed()
                ->middleware('permission:projects.settings.verification-items.restore')
                ->name('verification-items.restore');

            Route::delete('verification-items/{verification_item}/force', [VerificationItemController::class, 'forceDelete'])
                ->withTrashed()
                ->middleware('permission:projects.settings.verification-items.force-delete')
                ->name('verification-items.force-delete');
        });

        // The module's working screens (owner, 2026-12-22): Projects → Management →
        // one list per project stage. Six lists over one table, so one controller
        // and one permission set (`projects.management.projects.*`); every route
        // carries its `stage` as a default, and `{project}` resolves only inside
        // that stage (AppServiceProvider::configureRouteBindings()), so a project
        // moved elsewhere meanwhile is a 404. The URL is `management/{stage}`, the
        // list's route name `projects.management.{stage}`, its writes
        // `projects.management.{stage}.{verb}`. A project is created on Upcoming only.
        // There is no page at projects/management itself.
        Route::prefix('management')->name('management.')->group(function (): void {
            foreach (ProjectStage::cases() as $stage) {
                $slug = $stage->value;

                Route::get($slug, [ProjectController::class, 'index'])
                    ->defaults('stage', $slug)
                    ->middleware('permission:projects.management.projects.view')
                    ->name($slug);

                Route::name($slug.'.')->prefix($slug)->group(function () use ($slug, $stage): void {
                    if ($stage === ProjectStage::initial()) {
                        Route::post('/', [ProjectController::class, 'store'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.projects.create')
                            ->name('store');
                    }

                    // Before `{project}`, so `bulk` is not read as a project id.
                    Route::delete('bulk', [ProjectController::class, 'bulkDestroy'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.delete')
                        ->name('bulk-destroy');

                    Route::delete('bulk/force', [ProjectController::class, 'bulkForceDelete'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.force-delete')
                        ->name('bulk-force-delete');

                    Route::patch('bulk/stage', [ProjectController::class, 'bulkStage'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.change-stage')
                        ->name('bulk-stage');

                    // The Project Details page. It finds a project in any stage
                    // and forwards to its current one; a project that cannot be
                    // shown at all sends the visitor to this stage's list.
                    Route::get('{project}', [ProjectController::class, 'show'])
                        ->defaults('stage', $slug)
                        ->whereNumber('project')
                        ->middleware('permission:projects.management.projects.view')
                        ->missing(function (Request $request) use ($slug): RedirectResponse {
                            // This runs before the Inertia middleware, so a toast
                            // already on its way ("Now working in …", "Project
                            // permanently deleted.") has to be flashed again here.
                            $flashed = Inertia::getFlashed($request);

                            Inertia::flash($flashed !== [] ? $flashed : ['toast' => [
                                'type' => 'warning',
                                'message' => __('That project was not found in the company you are working in.'),
                            ]]);

                            return to_route("projects.management.{$slug}");
                        })
                        ->name('show');

                    // The team of one project (owner, 2026-12-23), written from the
                    // details page. `{member}` is scoped to `{project}`, so another
                    // project's member is a 404.
                    Route::prefix('{project}/members')->name('members.')->scopeBindings()->group(function () use ($slug): void {
                        Route::post('/', [ProjectMemberController::class, 'store'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.members.create')
                            ->name('store');

                        Route::put('{member}', [ProjectMemberController::class, 'update'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.members.update')
                            ->name('update');

                        // A member is deactivated, never deleted (owner, 2026-12-26): their
                        // open tasks and any tender-document responsibility transfer to the
                        // posted successor in the same write.
                        Route::patch('{member}/deactivate', [ProjectMemberController::class, 'deactivate'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.members.deactivate')
                            ->name('deactivate');

                        Route::patch('{member}/activate', [ProjectMemberController::class, 'activate'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.members.activate')
                            ->name('activate');
                    });

                    // The tender documents of one project (owner, 2026-12-23), written
                    // from the details page. `{tenderDocument}` is scoped to `{project}`
                    // and `{file}` to the document, so another one's is a 404. The two
                    // GET routes serve a file (inline or as a download) and are not screens;
                    // `{project}` resolves in any stage for them, so a file stays readable
                    // after the project moves on.
                    Route::prefix('{project}/tender-documents')->name('tender-documents.')->scopeBindings()->group(function () use ($slug): void {
                        Route::post('/', [TenderDocumentController::class, 'store'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-documents.create')
                            ->name('store');

                        Route::put('{tenderDocument}', [TenderDocumentController::class, 'update'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-documents.update')
                            ->name('update');

                        Route::delete('{tenderDocument}', [TenderDocumentController::class, 'destroy'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-documents.delete')
                            ->name('destroy');

                        Route::post('{tenderDocument}/files', [TenderDocumentController::class, 'storeFiles'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-documents.upload')
                            ->name('files.store');

                        Route::delete('{tenderDocument}/files/{file}', [TenderDocumentController::class, 'destroyFile'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-documents.upload')
                            ->name('files.destroy');

                        Route::get('{tenderDocument}/files/{file}/view', [TenderDocumentController::class, 'showFile'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.projects.view')
                            ->name('files.view');

                        Route::get('{tenderDocument}/files/{file}/download', [TenderDocumentController::class, 'downloadFile'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.projects.view')
                            ->name('files.download');
                    });

                    // The tender product list of one project (owner, 2026-12-23), written
                    // from the details page. `{tenderProduct}` is scoped to `{project}`, so
                    // another project's line is a 404. The team lock and the Upcoming-only
                    // rule are the commands'.
                    Route::prefix('{project}/tender-products')->name('tender-products.')->scopeBindings()->group(function () use ($slug): void {
                        Route::post('/', [TenderProductController::class, 'store'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-products.create')
                            ->name('store');

                        Route::put('{tenderProduct}', [TenderProductController::class, 'update'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-products.update')
                            ->name('update');

                        Route::delete('{tenderProduct}', [TenderProductController::class, 'destroy'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tender-products.delete')
                            ->name('destroy');
                    });

                    // A project's tasks (owner, 2026-12-26), written from the details
                    // page. `{task}` is scoped to `{project}` and `{comment}` to
                    // `{task}`, so another one's is a 404. The Upcoming-only rule does
                    // not apply here — unlike the tender checklist and product list, a
                    // task is worked on at every open stage; the team lock and the
                    // report/review rules are the commands'.
                    Route::prefix('{project}/tasks')->name('tasks.')->scopeBindings()->group(function () use ($slug): void {
                        Route::post('/', [ProjectTaskController::class, 'store'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tasks.create')
                            ->name('store');

                        Route::put('{task}', [ProjectTaskController::class, 'update'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tasks.update')
                            ->name('update');

                        Route::delete('{task}', [ProjectTaskController::class, 'destroy'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tasks.delete')
                            ->name('destroy');

                        Route::put('{task}/restore', [ProjectTaskController::class, 'restore'])
                            ->defaults('stage', $slug)
                            ->withTrashed()
                            ->middleware('permission:projects.management.tasks.restore')
                            ->name('restore');

                        Route::delete('{task}/force', [ProjectTaskController::class, 'forceDelete'])
                            ->defaults('stage', $slug)
                            ->withTrashed()
                            ->middleware('permission:projects.management.tasks.force-delete')
                            ->name('force-delete');

                        Route::post('{task}/report', [ProjectTaskController::class, 'report'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tasks.report')
                            ->name('report');

                        Route::post('{task}/review', [ProjectTaskController::class, 'review'])
                            ->defaults('stage', $slug)
                            ->middleware('permission:projects.management.tasks.review')
                            ->name('review');

                        // Commenting needs no permission of its own, only the team lock
                        // the command itself applies — both routes are gated by the
                        // project's own `view` permission, as the tender-document file
                        // reads are.
                        Route::prefix('{task}/comments')->name('comments.')->scopeBindings()->group(function () use ($slug): void {
                            Route::post('/', [ProjectTaskCommentController::class, 'store'])
                                ->defaults('stage', $slug)
                                ->middleware('permission:projects.management.projects.view')
                                ->name('store');

                            Route::delete('{comment}', [ProjectTaskCommentController::class, 'destroy'])
                                ->defaults('stage', $slug)
                                ->middleware('permission:projects.management.projects.view')
                                ->name('destroy');

                            // A thread attachment's two reads (owner, 2026-12-26) — not a screen,
                            // listed in config/training.php -> ignore_routes. Not audited: a task
                            // attachment is a working file, not a confidential tender paper.
                            Route::prefix('{comment}/files')->name('files.')->scopeBindings()->group(function () use ($slug): void {
                                Route::get('{file}/view', [ProjectTaskCommentController::class, 'showFile'])
                                    ->defaults('stage', $slug)
                                    ->middleware('permission:projects.management.projects.view')
                                    ->name('view');

                                Route::get('{file}/download', [ProjectTaskCommentController::class, 'downloadFile'])
                                    ->defaults('stage', $slug)
                                    ->middleware('permission:projects.management.projects.view')
                                    ->name('download');
                            });
                        });
                    });

                    Route::put('{project}', [ProjectController::class, 'update'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.update')
                        ->name('update');

                    Route::delete('{project}', [ProjectController::class, 'destroy'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.delete')
                        ->name('destroy');

                    Route::patch('{project}/stage', [ProjectController::class, 'stage'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.change-stage')
                        ->name('stage');

                    Route::put('{project}/restore', [ProjectController::class, 'restore'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.restore')
                        ->name('restore');

                    Route::delete('{project}/force', [ProjectController::class, 'forceDelete'])
                        ->defaults('stage', $slug)
                        ->middleware('permission:projects.management.projects.force-delete')
                        ->name('force-delete');
                });
            }
        });
    });
