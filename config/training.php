<?php

/*
|--------------------------------------------------------------------------
| Training — the registry
|--------------------------------------------------------------------------
|
| Every screen of the application, and the guide that explains it. Read by
| `App\Services\Training\TrainingRegistry`; checked by `php artisan
| training:gaps`, whose test fails the suite on any gap
| (documentation/training.md §5).
|
| A page key is the route name with a trailing `.index` dropped. Every entry:
|
|   route     the GET route the guide describes
|   guide     the guide's file under resources/js/components/training/guides/,
|             without `.tsx`
|   section   a key of `sections`
|   sort      order within the section — the sidebar's order
|   title_en  the guide's title in English
|   title_bn  the guide's title in Bangla
|   status    `written` once the guide exists, `pending` until then. A pending
|             entry is listed in the manual and says "not yet documented"
|   shots     shot id => what the screenshot shows. A written guide has at
|             least `overview`. The PNG lives at
|             public/images/training/{key}/{id}.png and is captured by
|             `composer training:screens`
|
| A new screen must be registered here — `pending` is enough — or the suite
| fails. `ignore_routes` lists the GET routes that are not screens.
|
| The gate sees only routes of `App\Http\Controllers\…`, so a screen declared
| with `Route::inertia()` (the dashboard) must be remembered by hand.
|
*/

return [

    'sections' => [
        'general' => ['en' => 'Getting started', 'bn' => 'শুরু করুন', 'sort' => 10],
        'admin' => ['en' => 'Admin', 'bn' => 'অ্যাডমিন', 'sort' => 20],
        'settings' => ['en' => 'Settings (your account)', 'bn' => 'সেটিংস (আপনার অ্যাকাউন্ট)', 'sort' => 30],
        'projects' => ['en' => 'Projects', 'bn' => 'প্রকল্প', 'sort' => 40],
        'accounting' => ['en' => 'Accounts', 'bn' => 'হিসাব', 'sort' => 50],
        'hrm' => ['en' => 'HRM', 'bn' => 'মানবসম্পদ', 'sort' => 60],
    ],

    'pages' => [

        /* ---------------------------------------------------------------- General */

        'dashboard' => [
            'route' => 'dashboard', 'guide' => 'general/dashboard', 'section' => 'general', 'sort' => 10,
            'title_en' => 'Dashboard and getting around', 'title_bn' => 'ড্যাশবোর্ড ও চলাফেরা', 'status' => 'written',
            'shots' => ['overview' => 'The dashboard with the sidebar and the header', 'bell' => 'The notification bell open with an unread notification'],
        ],

        /* ------------------------------------------------------------------ Admin */

        'admin.users' => [
            'route' => 'admin.users.index', 'guide' => 'admin/users', 'section' => 'admin', 'sort' => 10,
            'title_en' => 'Users', 'title_bn' => 'ব্যবহারকারী', 'status' => 'written',
            'shots' => ['overview' => 'The users list with invented users', 'form' => 'The New user dialog', 'roles' => 'The Roles dialog for a user', 'companies' => 'The Companies dialog for a user', 'password' => 'The Set a password dialog', 'deleted' => 'The Deleted tab with a deleted user'],
        ],
        'admin.companies' => [
            'route' => 'admin.companies.index', 'guide' => 'admin/companies', 'section' => 'admin', 'sort' => 25,
            'title_en' => 'Companies', 'title_bn' => 'কোম্পানি', 'status' => 'written',
            'shots' => ['overview' => 'The companies list with invented companies', 'form' => 'The New company dialog', 'deleted' => 'The Deleted tab with a deleted company'],
        ],
        'admin.countries' => [
            'route' => 'admin.countries.index', 'guide' => 'admin/countries', 'section' => 'admin', 'sort' => 27,
            'title_en' => 'Countries', 'title_bn' => 'দেশ', 'status' => 'written',
            'shots' => ['overview' => 'The countries list with the seeded ISO countries', 'form' => 'The New country dialog', 'deleted' => 'The Deleted tab with a deleted country'],
        ],
        'admin.roles' => [
            'route' => 'admin.roles.index', 'guide' => 'admin/roles', 'section' => 'admin', 'sort' => 20,
            'title_en' => 'Roles', 'title_bn' => 'রোল', 'status' => 'written',
            'shots' => ['overview' => 'The roles list with permission and user counts', 'form' => 'The New role dialog with a permission explained'],
        ],
        'admin.permissions' => [
            'route' => 'admin.permissions.index', 'guide' => 'admin/permissions', 'section' => 'admin', 'sort' => 30,
            'title_en' => 'Permissions', 'title_bn' => 'পারমিশন', 'status' => 'written',
            'shots' => ['overview' => 'The permission catalogue'],
        ],
        'admin.enums' => [
            'route' => 'admin.enums.index', 'guide' => 'admin/enums', 'section' => 'admin', 'sort' => 35,
            'title_en' => 'Enums', 'title_bn' => 'এনাম', 'status' => 'written',
            'shots' => ['overview' => 'The enum catalogue, grouped by module'],
        ],
        'admin.audit-logs' => [
            'route' => 'admin.audit-logs.index', 'guide' => 'admin/audit-logs', 'section' => 'admin', 'sort' => 40,
            'title_en' => 'Audit Log', 'title_bn' => 'অডিট লগ', 'status' => 'written',
            'shots' => ['overview' => 'The audit trail with invented changes', 'detail' => 'One change open, field by field', 'history' => 'The full history of one record'],
        ],
        'admin.sent-mails' => [
            'route' => 'admin.sent-mails.index', 'guide' => 'admin/sent-mails', 'section' => 'admin', 'sort' => 50,
            'title_en' => 'Sent Mails', 'title_bn' => 'পাঠানো মেইল', 'status' => 'written',
            'shots' => ['overview' => 'The list of invented sent mails', 'mail' => 'A stored welcome mail open, password masked'],
        ],
        'admin.application-settings' => [
            'route' => 'admin.application-settings.edit', 'guide' => 'admin/application-settings', 'section' => 'admin', 'sort' => 60,
            'title_en' => 'Application Settings', 'title_bn' => 'অ্যাপ্লিকেশন সেটিংস', 'status' => 'written',
            'shots' => ['overview' => 'The Mail Server tab with an invented SMTP server', 'quick-login' => 'The Quick Login tab'],
        ],

        /* --------------------------------------------------------------- Settings */

        'profile.edit' => [
            'route' => 'profile.edit', 'guide' => 'settings/profile', 'section' => 'settings', 'sort' => 10,
            'title_en' => 'Profile', 'title_bn' => 'প্রোফাইল', 'status' => 'written',
            'shots' => ['overview' => 'The profile form', 'sign-in-change' => 'A changed username asking for the current password'],
        ],
        'security.edit' => [
            'route' => 'security.edit', 'guide' => 'settings/security', 'section' => 'settings', 'sort' => 20,
            'title_en' => 'Password and security', 'title_bn' => 'পাসওয়ার্ড ও নিরাপত্তা', 'status' => 'written',
            'shots' => ['overview' => 'The update password form'],
        ],
        'appearance.edit' => [
            'route' => 'appearance.edit', 'guide' => 'settings/appearance', 'section' => 'settings', 'sort' => 30,
            'title_en' => 'Appearance', 'title_bn' => 'চেহারা', 'status' => 'written',
            'shots' => ['overview' => 'The theme picker'],
        ],

        /* ------------------------------------------------- ERP modules (🧪 POC) */

        'projects.dashboard' => [
            'route' => 'projects.dashboard', 'guide' => 'projects/dashboard', 'section' => 'projects', 'sort' => 10,
            'title_en' => 'Projects overview', 'title_bn' => 'প্রকল্পের সারসংক্ষেপ', 'status' => 'pending',
            'shots' => [],
        ],
        // The six Management lists are one screen cut by stage (owner, 2026-12-22):
        // one shared guide, an entry — and its screenshots — per list.
        'projects.management.upcoming' => [
            'route' => 'projects.management.upcoming', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 12,
            'title_en' => 'Projects — Upcoming', 'title_bn' => 'প্রকল্প — আসন্ন', 'status' => 'written',
            'shots' => ['overview' => 'The Upcoming projects of an invented company', 'stage' => 'The Change stage dialog'],
        ],
        'projects.management.evaluation' => [
            'route' => 'projects.management.evaluation', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 13,
            'title_en' => 'Projects — Evaluation', 'title_bn' => 'প্রকল্প — মূল্যায়ন', 'status' => 'written',
            'shots' => ['overview' => 'The projects under evaluation of an invented company', 'stage' => 'The Change stage dialog'],
        ],
        'projects.management.running' => [
            'route' => 'projects.management.running', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 14,
            'title_en' => 'Projects — Running', 'title_bn' => 'প্রকল্প — চলমান', 'status' => 'written',
            'shots' => ['overview' => 'The running projects of an invented company', 'stage' => 'The Change stage dialog'],
        ],
        'projects.management.on-hold' => [
            'route' => 'projects.management.on-hold', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 15,
            'title_en' => 'Projects — On Hold', 'title_bn' => 'প্রকল্প — স্থগিত', 'status' => 'written',
            'shots' => ['overview' => 'The projects on hold of an invented company', 'stage' => 'The Change stage dialog'],
        ],
        'projects.management.completed' => [
            'route' => 'projects.management.completed', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 16,
            'title_en' => 'Projects — Completed', 'title_bn' => 'প্রকল্প — সম্পন্ন', 'status' => 'written',
            'shots' => ['overview' => 'The completed projects of an invented company', 'stage' => 'The Change stage dialog, which reopens a project'],
        ],
        'projects.management.cancelled' => [
            'route' => 'projects.management.cancelled', 'guide' => 'projects/projects', 'section' => 'projects', 'sort' => 17,
            'title_en' => 'Projects — Cancelled', 'title_bn' => 'প্রকল্প — বাতিল', 'status' => 'written',
            'shots' => ['overview' => 'The cancelled projects of an invented company', 'stage' => 'The Change stage dialog, which reopens a project'],
        ],
        // The Project Details page (owner, 2026-12-23): one guide, an entry per
        // stage because each stage has its own route.
        'projects.management.upcoming.show' => [
            'route' => 'projects.management.upcoming.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — Upcoming', 'title_bn' => 'প্রকল্পের বিবরণ — আসন্ন', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented upcoming project', 'members' => 'The Add members dialog on an invented upcoming project', 'deactivate' => 'The Deactivate member dialog, asking who takes over an open task', 'documents' => 'The Tender documents tab of an invented upcoming project', 'products' => 'The Tender products tab of an invented upcoming project', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented upcoming project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented upcoming project, with a thread open'],
        ],
        'projects.management.evaluation.show' => [
            'route' => 'projects.management.evaluation.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — Evaluation', 'title_bn' => 'প্রকল্পের বিবরণ — মূল্যায়ন', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented evaluation project', 'members' => 'The Add members dialog on an invented evaluation project', 'deactivate' => 'The Deactivate member dialog on an invented evaluation project', 'documents' => 'The Tender documents tab of an invented evaluation project', 'products' => 'The Tender products tab of an invented evaluation project', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented evaluation project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented evaluation project'],
        ],
        'projects.management.running.show' => [
            'route' => 'projects.management.running.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — Running', 'title_bn' => 'প্রকল্পের বিবরণ — চলমান', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented running project', 'members' => 'The Add members dialog on an invented running project', 'deactivate' => 'The Deactivate member dialog on an invented running project', 'documents' => 'The Tender documents tab of an invented running project', 'products' => 'The Tender products tab of an invented running project', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented running project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented running project, one task reported and awaiting review'],
        ],
        'projects.management.on-hold.show' => [
            'route' => 'projects.management.on-hold.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — On Hold', 'title_bn' => 'প্রকল্পের বিবরণ — স্থগিত', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented on hold project', 'members' => 'The Add members dialog on an invented on hold project', 'deactivate' => 'The Deactivate member dialog on an invented on hold project', 'documents' => 'The Tender documents tab of an invented on hold project', 'products' => 'The Tender products tab of an invented on hold project', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented on hold project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented on hold project'],
        ],
        'projects.management.completed.show' => [
            'route' => 'projects.management.completed.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — Completed', 'title_bn' => 'প্রকল্পের বিবরণ — সম্পন্ন', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented completed project', 'members' => 'The Team tab of an invented completed project, which is read-only', 'deactivate' => 'The Deactivate member dialog on an invented completed project, which is read-only', 'documents' => 'The Tender documents tab of an invented completed project, which is read-only', 'products' => 'The Tender products tab of an invented completed project, which is read-only', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented completed project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented completed project, every task completed, which is read-only'],
        ],
        'projects.management.cancelled.show' => [
            'route' => 'projects.management.cancelled.show', 'guide' => 'projects/project-details', 'section' => 'projects', 'sort' => 18,
            'title_en' => 'Project details — Cancelled', 'title_bn' => 'প্রকল্পের বিবরণ — বাতিল', 'status' => 'written',
            'shots' => ['overview' => 'The Overview tab of an invented cancelled project', 'members' => 'The Team tab of an invented cancelled project, which is read-only', 'deactivate' => 'The Deactivate member dialog on an invented cancelled project, which is read-only', 'documents' => 'The Tender documents tab of an invented cancelled project, which is read-only', 'products' => 'The Tender products tab of an invented cancelled project, which is read-only', 'product-form' => 'The Add a tender product dialog, picking a category before a product', 'files' => 'The Files dialog of a tender document on an invented cancelled project', 'viewer' => 'The document viewer showing an uploaded image', 'tasks' => 'The Tasks tab of an invented cancelled project, which is read-only'],
        ],
        'projects.settings.clients' => [
            'route' => 'projects.settings.clients.index', 'guide' => 'projects/clients', 'section' => 'projects', 'sort' => 20,
            'title_en' => 'Clients', 'title_bn' => 'ক্লায়েন্ট', 'status' => 'written',
            'shots' => ['overview' => 'The clients of an invented company', 'form' => 'The New client dialog'],
        ],
        'projects.settings.product-categories' => [
            'route' => 'projects.settings.product-categories.index', 'guide' => 'projects/product-categories', 'section' => 'projects', 'sort' => 22,
            'title_en' => 'Product categories', 'title_bn' => 'পণ্যের শ্রেণি', 'status' => 'written',
            'shots' => ['overview' => 'The product categories of an invented company', 'form' => 'The New product category dialog'],
        ],
        'projects.settings.products' => [
            'route' => 'projects.settings.products.index', 'guide' => 'projects/products', 'section' => 'projects', 'sort' => 23,
            'title_en' => 'Products', 'title_bn' => 'পণ্য', 'status' => 'written',
            'shots' => ['overview' => 'The products of an invented company', 'form' => 'The New product dialog'],
        ],
        'projects.settings.supplier-categories' => [
            'route' => 'projects.settings.supplier-categories.index', 'guide' => 'projects/supplier-categories', 'section' => 'projects', 'sort' => 24,
            'title_en' => 'Supplier categories', 'title_bn' => 'সরবরাহকারীর শ্রেণি', 'status' => 'written',
            'shots' => ['overview' => 'The supplier categories every company shares', 'form' => 'The New supplier category dialog'],
        ],
        'projects.settings.suppliers' => [
            'route' => 'projects.settings.suppliers.index', 'guide' => 'projects/suppliers', 'section' => 'projects', 'sort' => 26,
            'title_en' => 'Suppliers', 'title_bn' => 'সরবরাহকারী', 'status' => 'written',
            'shots' => [
                'overview' => 'The suppliers of an invented company',
                'form' => 'The New supplier dialog',
                'certifications' => 'The Certifications dialog of a supplier',
                'certification-form' => 'Adding a held certification',
            ],
        ],
        'projects.settings.tender-types' => [
            'route' => 'projects.settings.tender-types.index', 'guide' => 'projects/tender-types', 'section' => 'projects', 'sort' => 30,
            'title_en' => 'Tender types', 'title_bn' => 'দরপত্রের ধরন', 'status' => 'written',
            'shots' => ['overview' => 'The tender types every company shares', 'form' => 'The New tender type dialog'],
        ],
        'projects.settings.units' => [
            'route' => 'projects.settings.units.index', 'guide' => 'projects/units', 'section' => 'projects', 'sort' => 40,
            'title_en' => 'Units of measure', 'title_bn' => 'পরিমাপের একক', 'status' => 'written',
            'shots' => ['overview' => 'The standard units every company shares', 'form' => 'The New unit dialog'],
        ],
        'projects.settings.certification-categories' => [
            'route' => 'projects.settings.certification-categories.index', 'guide' => 'projects/certification-categories', 'section' => 'projects', 'sort' => 50,
            'title_en' => 'Certification categories', 'title_bn' => 'সার্টিফিকেশনের শ্রেণি', 'status' => 'written',
            'shots' => ['overview' => 'The certification categories every company shares', 'form' => 'The New certification category dialog'],
        ],
        'projects.settings.certifications' => [
            'route' => 'projects.settings.certifications.index', 'guide' => 'projects/certifications', 'section' => 'projects', 'sort' => 52,
            'title_en' => 'Certifications', 'title_bn' => 'সার্টিফিকেশন', 'status' => 'written',
            'shots' => ['overview' => 'The standard certifications every company shares', 'form' => 'The New certification dialog'],
        ],
        'projects.settings.verification-items' => [
            'route' => 'projects.settings.verification-items.index', 'guide' => 'projects/verification-items', 'section' => 'projects', 'sort' => 60,
            'title_en' => 'Verification items', 'title_bn' => 'যাচাইয়ের বিষয়', 'status' => 'written',
            'shots' => ['overview' => 'The verification items of an invented company', 'form' => 'The New verification item dialog'],
        ],
        'accounting.dashboard' => [
            'route' => 'accounting.dashboard', 'guide' => 'accounting/dashboard', 'section' => 'accounting', 'sort' => 10,
            'title_en' => 'Accounts overview', 'title_bn' => 'হিসাবের সারসংক্ষেপ', 'status' => 'pending',
            'shots' => [],
        ],
        'hrm.dashboard' => [
            'route' => 'hrm.dashboard', 'guide' => 'hrm/dashboard', 'section' => 'hrm', 'sort' => 10,
            'title_en' => 'HRM overview', 'title_bn' => 'মানবসম্পদের সারসংক্ষেপ', 'status' => 'pending',
            'shots' => [],
        ],
        'hrm.departments' => [
            'route' => 'hrm.departments.index', 'guide' => 'hrm/departments', 'section' => 'hrm', 'sort' => 20,
            'title_en' => 'Departments', 'title_bn' => 'বিভাগ', 'status' => 'written',
            'shots' => ['overview' => 'The departments of an invented company', 'form' => 'The New department dialog', 'import' => 'The department import dialog'],
        ],
        'hrm.designations' => [
            'route' => 'hrm.designations.index', 'guide' => 'hrm/designations', 'section' => 'hrm', 'sort' => 30,
            'title_en' => 'Designations', 'title_bn' => 'পদবি', 'status' => 'written',
            'shots' => ['overview' => 'The designations every company shares', 'form' => 'The New designation dialog', 'import' => 'The designation import dialog'],
        ],
        'hrm.employees' => [
            'route' => 'hrm.employees.index', 'guide' => 'hrm/employees', 'section' => 'hrm', 'sort' => 40,
            'title_en' => 'Employees', 'title_bn' => 'কর্মচারী', 'status' => 'written',
            'shots' => ['overview' => 'The employees of an invented company, one an application user', 'form' => 'The New employee dialog', 'account' => 'Application user ticked, asking for a temporary password', 'import' => 'The employee import dialog', 'inline-create' => 'Add department stacked over the New employee dialog, the typed name filled in'],
        ],

    ],

    /*
     * Named GET routes of App\Http\Controllers that are not screens: JSON,
     * a file, a redirect, or the manual itself.
     */
    'ignore_routes' => [
        'home',
        'notifications.index',
        'admin.users.availability',
        // The tender product dialog's product lookup — JSON for a combobox, not a screen (owner, 2026-12-26).
        'projects.settings.products.options',
        // A supplier's held certifications — JSON for the Certifications dialog, not a screen (owner, 2026-12-26).
        'projects.settings.suppliers.certifications.index',
        // A supplier's certificate file, shown inline or downloaded — a file, not a screen (owner, 2026-12-26).
        'projects.settings.suppliers.certifications.files.view',
        'projects.settings.suppliers.certifications.files.download',
        // A workbook download and a rejected-rows download — files, not screens (ARCHITECTURE.md §9.13).
        'hrm.departments.import.template',
        'hrm.departments.import.rejects',
        'hrm.designations.import.template',
        'hrm.designations.import.rejects',
        'hrm.employees.import.template',
        'hrm.employees.import.rejects',
        'admin.audit-logs.history',
        'admin.sent-mails.show',
        'training.index',
        'training.show',
        'training.panel',
        // A tender document's file, shown inline or downloaded — a file, not a screen (owner, 2026-12-23).
        ...[
            'projects.management.upcoming.tender-documents.files.view', 'projects.management.upcoming.tender-documents.files.download',
            'projects.management.evaluation.tender-documents.files.view', 'projects.management.evaluation.tender-documents.files.download',
            'projects.management.running.tender-documents.files.view', 'projects.management.running.tender-documents.files.download',
            'projects.management.on-hold.tender-documents.files.view', 'projects.management.on-hold.tender-documents.files.download',
            'projects.management.completed.tender-documents.files.view', 'projects.management.completed.tender-documents.files.download',
            'projects.management.cancelled.tender-documents.files.view', 'projects.management.cancelled.tender-documents.files.download',
        ],
        // A task thread's attachment, shown inline or downloaded — a file, not a screen (owner, 2026-12-26).
        ...[
            'projects.management.upcoming.tasks.comments.files.view', 'projects.management.upcoming.tasks.comments.files.download',
            'projects.management.evaluation.tasks.comments.files.view', 'projects.management.evaluation.tasks.comments.files.download',
            'projects.management.running.tasks.comments.files.view', 'projects.management.running.tasks.comments.files.download',
            'projects.management.on-hold.tasks.comments.files.view', 'projects.management.on-hold.tasks.comments.files.download',
            'projects.management.completed.tasks.comments.files.view', 'projects.management.completed.tasks.comments.files.download',
            'projects.management.cancelled.tasks.comments.files.view', 'projects.management.cancelled.tasks.comments.files.download',
        ],
    ],

    'guides_path' => 'resources/js/components/training/guides',

    /*
     * Never under public/training/: Apache serves a real folder before Laravel
     * sees the request, so a folder named like the `/training` route hides it.
     */
    'screens_path' => 'public/images/training',

];
