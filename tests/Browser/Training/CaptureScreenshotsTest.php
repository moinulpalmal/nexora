<?php

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Enums\Admin\MailEncryption;
use App\Enums\Admin\MailTransport;
use App\Enums\ProjectManagement\ProjectBillingMethod;
use App\Enums\ProjectManagement\ProjectStage;
use App\Enums\ProjectManagement\ProjectTaskCommentKind;
use App\Enums\ProjectManagement\ProjectTaskStatus;
use App\Listeners\Admin\RecordSentMail;
use App\Mail\Admin\MailSettingTestMail;
use App\Mail\Admin\UserPasswordResetMail;
use App\Mail\Admin\UserWelcomeMail;
use App\Models\Admin\AuditLog;
use App\Models\Admin\Company;
use App\Models\Admin\Country;
use App\Models\Admin\MailSetting;
use App\Models\Admin\QuickLoginSetting;
use App\Models\Admin\Role;
use App\Models\Admin\SentMail;
use App\Models\Hrm\Department;
use App\Models\Hrm\Designation;
use App\Models\Hrm\Employee;
use App\Models\ProjectManagement\Certification;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\ProjectTaskComment;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCategory;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use App\Models\ProjectManagement\TenderProduct;
use App\Models\ProjectManagement\TenderType;
use App\Models\ProjectManagement\Unit;
use App\Models\ProjectManagement\VerificationItem;
use App\Models\User;
use App\Notifications\Admin\AccountChanged;
use App\Services\Training\TrainingRegistry;
use Database\Seeders\Admin\CountrySeeder;
use Database\Seeders\Admin\DemoUserSeeder;
use Database\Seeders\Admin\RolePermissionSeeder;
use Database\Seeders\ProjectManagement\CertificationCategorySeeder;
use Database\Seeders\ProjectManagement\CertificationSeeder;
use Database\Seeders\ProjectManagement\UnitSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Pest\Browser\Support\Screenshot;
use Spatie\Permission\PermissionRegistrar;

/*
|--------------------------------------------------------------------------
| Training — capturing every guide's screenshots
|--------------------------------------------------------------------------
|
| Not a test of behaviour: the recipe for every screenshot a written guide
| declares in config/training.php, run with `composer training:screens`, which
| writes them to public/images/training/{key}/{shot}.png (see
| documentation/training.md §6).
|
| Skipped unless TRAINING_SCREENS=1, so the ordinary browser run never
| rewrites the committed images. Every person, address and record below is
| invented: training is open to every user, and a screenshot of real rows
| would show them people and settings they have no right to see.
|
| Light theme, 1440 × 900, the viewport only — never the full page.
|
*/

pest()->group('training-screens');

beforeEach(function (): void {
    if (! env('TRAINING_SCREENS')) {
        $this->markTestSkipped('Screenshots are captured by `composer training:screens` only.');
    }

    $this->seed(RolePermissionSeeder::class);
});

/**
 * Save the viewport as one of a guide's screenshots.
 */
function captureTrainingShot(mixed $page, string $key, string $shot): void
{
    expect(TrainingRegistry::get($key)['shots'] ?? [])->toHaveKey($shot);

    $temporary = 'training-'.str_replace('.', '-', $key).'-'.$shot;
    $page->screenshot(false, $temporary);

    $target = TrainingRegistry::shotPath($key, $shot);
    File::ensureDirectoryExists(dirname($target));
    File::move(Screenshot::path($temporary), $target);
}

/**
 * Open a screen the way a guide's reader would see it.
 */
function visitForTraining(string $url, int $width = 1440, int $height = 900): mixed
{
    return visit($url)->inLightMode()->resize($width, $height);
}

/**
 * The reader: an invented super admin, so every Admin screen and button is
 * in the picture.
 */
function trainingActor(): User
{
    $actor = superAdmin();
    $actor->update(['name' => 'Farhana Akter', 'username' => 'farhana', 'email' => 'farhana.akter@example.com', 'employee_code' => 'E-1001']);

    test()->actingAs($actor);

    return $actor;
}

/**
 * A few invented colleagues, each holding a seeded role.
 *
 * @return array<string, User>
 */
function trainingColleagues(): array
{
    $people = [
        'ayesha' => ['Ayesha Rahman', 'E-1002', '01712-345678', 'admin'],
        'tanvir' => ['Tanvir Hossain', 'E-1003', '01812-223344', 'viewer'],
        'nadia' => ['Nadia Karim', 'E-1004', null, 'viewer'],
    ];

    $users = [];

    foreach ($people as $username => [$name, $code, $phone, $role]) {
        $users[$username] = User::factory()->create([
            'name' => $name,
            'username' => $username,
            'email' => "{$username}@example.com",
            'employee_code' => $code,
            'phone' => $phone,
        ]);
        $users[$username]->assignRole($role);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return $users;
}

/**
 * Invented companies, keyed by short code in lower case.
 *
 * @return array<string, Company>
 */
function trainingCompanies(): array
{
    $companies = [];

    foreach ([['Acme Trading Ltd.', 'ATL'], ['Acme Services Ltd.', 'ASL'], ['Acme Logistics Ltd.', 'ALL', 'I']] as $row) {
        $companies[strtolower($row[1])] = Company::factory()->create([
            'name' => $row[0],
            'short_code' => $row[1],
            'status' => $row[2] ?? 'A',
        ]);
    }

    return $companies;
}

test('dashboard', function () {
    $actor = trainingActor();
    $actor->notify(new AccountChanged('Your roles were changed', 'You now hold: super-admin.'));

    $page = visitForTraining(route('dashboard', absolute: false))->assertSee('Welcome back, Farhana Akter');
    captureTrainingShot($page, 'dashboard', 'overview');

    $page->click('[data-test="notification-bell"]')->assertVisible('[data-test="notification-item"]');
    captureTrainingShot($page, 'dashboard', 'bell');
});

test('admin.users', function () {
    $key = 'admin.users';
    trainingActor();
    $colleagues = trainingColleagues();
    $colleagues['nadia']->update(['status' => 'I']);

    $leaver = User::factory()->create(['name' => 'Rafiq Islam', 'username' => 'rafiq', 'email' => 'rafiq@example.com', 'employee_code' => 'E-0990']);
    $leaver->delete();

    // Wider than the usual 1440, so the row actions are not cut off.
    $page = visitForTraining(route('admin.users.index', absolute: false), 1600)->assertSee('Ayesha Rahman');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-user"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('admin.users.index', absolute: false), 1600)
        ->click('[aria-label="Roles for Tanvir Hossain"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'roles');

    trainingCompanies();
    $page = visitForTraining(route('admin.users.index', absolute: false), 1600)
        ->click('[aria-label="Companies for Tanvir Hossain"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'companies');

    $page = visitForTraining(route('admin.users.index', absolute: false), 1600)
        ->click('[aria-label="Set password for Tanvir Hossain"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'password');

    $page = visitForTraining(route('admin.users.index', ['view' => 'trashed'], absolute: false), 1600)->assertSee('Rafiq Islam');
    captureTrainingShot($page, $key, 'deleted');
});

test('admin.companies', function () {
    $key = 'admin.companies';
    trainingActor();
    trainingCompanies();
    Company::factory()->create(['name' => 'Acme Retail Ltd.', 'short_code' => 'ARL'])->delete();

    $page = visitForTraining(route('admin.companies.index', absolute: false))->assertSee('Acme Trading Ltd.');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-company"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('admin.companies.index', ['view' => 'trashed'], absolute: false))->assertSee('Acme Retail Ltd.');
    captureTrainingShot($page, $key, 'deleted');
});

test('admin.countries', function () {
    $key = 'admin.countries';
    trainingActor();
    (new CountrySeeder)->run();
    Country::where('iso2', 'AQ')->sole()->delete();

    $page = visitForTraining(route('admin.countries.index', absolute: false))->assertSee('Afghanistan');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-country"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('admin.countries.index', ['view' => 'trashed'], absolute: false))->assertSee('Antarctica');
    captureTrainingShot($page, $key, 'deleted');
});

test('admin.roles', function () {
    $key = 'admin.roles';
    trainingActor();
    trainingColleagues();
    Role::findOrCreate('data-entry', 'web')->givePermissionTo('admin.users.view', 'admin.users.create', 'admin.users.update');

    $page = visitForTraining(route('admin.roles.index', absolute: false))->assertSee('data-entry');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-role"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('hrm.departments', function () {
    $key = 'hrm.departments';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    foreach ([['HR', 'Human Resources'], ['PROD', 'Production'], ['FIN', 'Finance & Accounts'], ['QA', 'Quality Assurance'], ['SALES', 'Sales & Marketing']] as [$code, $name]) {
        Department::factory()->for($companies['atl'])->create(['code' => $code, 'name' => $name]);
    }

    $page = visitForTraining(route('hrm.departments.index', absolute: false))->assertSee('Human Resources');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-department"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('hrm.departments.index', absolute: false))
        ->click('[data-test="import-departments"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'import');
});

test('projects.settings.clients', function () {
    $key = 'projects.settings.clients';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    $clients = [
        ['NRT', 'Northwind Retail Ltd.', 'Sadia Islam', '+880 1711 223344', 'projects@northwind.example.com'],
        ['BLU-01', 'Blue Harbour Shipping', 'Imran Chowdhury', '+880 1819 556677', 'imran@blueharbour.example.com'],
        ['GRN', 'Greenfield Foods Ltd.', 'Rumana Ahmed', '+880 1912 334455', 'contact@greenfield.example.com'],
        ['ORB', 'Orbit Software GmbH', 'Lena Vogel', '+49 30 1234567', 'lena.vogel@orbit.example.com'],
    ];

    foreach ($clients as [$code, $name, $contact, $phone, $email]) {
        Client::factory()->for($companies['atl'])->create([
            'code' => $code, 'name' => $name, 'contact_person' => $contact, 'phone' => $phone, 'email' => $email,
        ]);
    }

    $page = visitForTraining(route('projects.settings.clients.index', absolute: false))->assertSee('Northwind Retail Ltd.');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-client"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.product-categories', function () {
    $key = 'projects.settings.product-categories';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    app(AddProductCategoryStarterSetCommand::class)->handle($companies['atl']);

    $page = visitForTraining(route('projects.settings.product-categories.index', absolute: false))->assertSee('Raw Materials');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-product-category"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.verification-items', function () {
    $key = 'projects.settings.verification-items';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    foreach (['Trade licence checked', 'Tax certificate checked', 'Bank guarantee received', 'Site visited'] as $name) {
        VerificationItem::factory()->for($companies['atl'])->create(['name' => $name]);
    }

    $page = visitForTraining(route('projects.settings.verification-items.index', absolute: false))->assertSee('Trade licence checked');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-verification-item"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.management', function (ProjectStage $stage) {
    $key = 'projects.management.'.$stage->value;
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    $clients = [];
    foreach ([
        ['NRT', 'Northwind Retail Ltd.', 'Tanvir Hossain', '01712-345678', 'projects@northwind.example.com'],
        ['BLU', 'Blue Harbour Shipping', 'Nadia Karim', '01812-223344', 'works@blueharbour.example.com'],
        ['GRN', 'Greenfield Foods Ltd.', 'Imran Chowdhury', '01912-556677', 'facilities@greenfield.example.com'],
    ] as [$code, $name, $contact, $phone, $email]) {
        $clients[$code] = Client::factory()->for($companies['atl'])->create([
            'code' => $code, 'name' => $name, 'contact_person' => $contact, 'phone' => $phone, 'email' => $email,
        ]);
    }

    $designation = Designation::factory()->create(['code' => 'PM', 'name' => 'Project Manager']);
    $managers = [];
    foreach ([['E1001', 'Rafiq Islam', '01711-000101'], ['E1002', 'Ayesha Rahman', '01711-000102']] as [$code, $name, $mobile]) {
        $managers[$code] = Employee::factory()->for($companies['atl'])->create([
            'employee_code' => $code,
            'name' => $name,
            'email' => Str::slug($name, '.').'@example.com',
            'official_mobile_no' => $mobile,
            'designation_id' => $designation->id,
        ]);
    }

    // Colleagues for the Team card: the first two sit on the first project's
    // team, the other two are still free for the Add members dialog.
    $engineer = Designation::factory()->create(['code' => 'SE', 'name' => 'Site Engineer']);
    $colleagues = [];
    foreach ([['E1003', 'Tanvir Hossain', '01711-000103'], ['E1004', 'Nadia Karim', '01711-000104'], ['E1005', 'Imran Chowdhury', '01711-000105'], ['E1006', 'Sabrina Haque', '01711-000106']] as [$code, $name, $mobile]) {
        $colleagues[] = Employee::factory()->for($companies['atl'])->create([
            'employee_code' => $code,
            'name' => $name,
            'email' => Str::slug($name, '.').'@example.com',
            'official_mobile_no' => $mobile,
            'designation_id' => $engineer->id,
        ]);
    }

    $openTender = TenderType::factory()->create(['code' => 'OPEN', 'name' => 'Open Tender']);

    $rows = [
        [ProjectStage::Upcoming, 'Riverside Warehouse Fit-out', 'NRT', 'E1001', ProjectBillingMethod::Milestone, '12500000.00'],
        [ProjectStage::Upcoming, 'Harbour Office Refurbishment', 'BLU', 'E1002', ProjectBillingMethod::TimeAndMaterials, null],
        [ProjectStage::Evaluation, 'Cold Storage Extension', 'GRN', 'E1001', ProjectBillingMethod::Milestone, '34000000.00'],
        [ProjectStage::Evaluation, 'Retail Branch Roll-out', 'NRT', 'E1002', ProjectBillingMethod::TimeAndMaterials, '8200000.00'],
        [ProjectStage::Running, 'Packaging Line Installation', 'GRN', 'E1001', ProjectBillingMethod::Milestone, '21000000.00'],
        [ProjectStage::Running, 'Dock Systems Upgrade', 'BLU', 'E1002', ProjectBillingMethod::TimeAndMaterials, '9600000.00'],
        [ProjectStage::OnHold, 'Staff Canteen Build', 'NRT', 'E1002', ProjectBillingMethod::Milestone, '4500000.00'],
        [ProjectStage::OnHold, 'Solar Roof Study', 'GRN', 'E1001', ProjectBillingMethod::TimeAndMaterials, null],
        [ProjectStage::Completed, 'Head Office Network Refresh', 'BLU', 'E1001', ProjectBillingMethod::TimeAndMaterials, '3100000.00'],
        [ProjectStage::Completed, 'Showroom Lighting', 'NRT', 'E1002', ProjectBillingMethod::Milestone, '1750000.00'],
        [ProjectStage::Cancelled, 'Airport Kiosk Tender', 'BLU', 'E1002', ProjectBillingMethod::Milestone, '6400000.00'],
        [ProjectStage::Cancelled, 'Depot Relocation', 'GRN', 'E1001', ProjectBillingMethod::TimeAndMaterials, null],
    ];

    foreach ($rows as $number => [$rowStage, $name, $client, $manager, $billing, $budget]) {
        Project::factory()->for($companies['atl'])->inStage($rowStage)->create([
            'code' => sprintf('ATL-PRJ-2027-%04d', $number + 1),
            'name' => $name,
            'client_id' => $clients[$client]->id,
            'manager_employee_id' => $managers[$manager]->id,
            'billing_method' => $billing,
            'budget' => $budget,
            'start_date' => '2027-02-01',
            'end_date' => '2027-08-31',
            'description' => "{$name} for ".rtrim($clients[$client]->name, '.').'.',
            // The first project of each stage came from a tender.
            ...($number % 2 === 0 ? [
                'tender_type_id' => $openTender->id,
                'tender_security_amount' => '250000.00',
                'tender_submission_at' => '2027-01-14 14:00:00',
                'tender_description' => 'Open tender for design, supply and installation.',
            ] : []),
        ]);
    }

    $first = collect($rows)->first(fn (array $row): bool => $row[0] === $stage)[1];

    $page = visitForTraining(route("projects.management.{$stage->value}", absolute: false))->assertSee($first);
    captureTrainingShot($page, $key, 'overview');

    $page->click('tbody tr:first-child [data-test="stage-project"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'stage');

    // Taller, so every card of the details page is in the picture.
    $project = Project::query()->where('name', $first)->sole();
    $siteEngineer = ProjectMember::factory()->for($project)->create(['employee_id' => $colleagues[0]->id, 'role' => 'Site Engineer']);
    ProjectMember::factory()->for($project)->create(['employee_id' => $colleagues[1]->id, 'role' => 'Quality Inspector']);

    // The details page is tabbed (owner, 2026-12-24): each picture visits its own
    // tab, and the Overview is taken last, once there is a checklist and a goods
    // list for its summary to count.
    $details = visitForTraining(route("projects.management.{$stage->value}.show", ['project' => $project, 'tab' => 'team'], absolute: false), height: 900)
        ->assertSee('Quality Inspector');

    if ($stage->isClosed()) {
        // A closed project's team is read-only, so there is no dialog to show:
        // the Team card itself, without buttons, is the picture.
        captureTrainingShot($details, "{$key}.show", 'members');
    } else {
        $details->click('[data-test="add-project-members"]')->assertVisible('dialog[open]');

        foreach ([0, 1] as $ignored) {
            $details->click('[data-test="project-member-picker"]')->click('[role="listbox"] li[role="option"]:first-child');
        }

        $details->assertSee('Role on this project');
        captureTrainingShot($details, "{$key}.show", 'members');
    }

    // The tender checklist (owner, 2026-12-23): three papers, one already uploaded
    // (a drawn image, so the viewer has something to show), one overdue. The
    // reader is the project's manager as well as a super admin, so the Files dialog
    // offers the upload — the upload rule binds a super admin too.
    Storage::fake('local');
    $managers['E1001']->forceFill(['user_id' => $actor->id])->saveQuietly();

    $licence = TenderDocument::factory()->for($project)->create([
        'name' => 'Trade licence', 'description' => 'A current copy of the company trade licence.',
        'upload_deadline' => now()->addDays(6)->toDateString(), 'project_member_id' => $siteEngineer->id,
    ]);
    TenderDocument::factory()->for($project)->create([
        'name' => 'Bank solvency certificate', 'description' => 'Issued by the company bank within the last 30 days.',
        'upload_deadline' => now()->subDays(2)->toDateString(),
    ]);
    TenderDocument::factory()->for($project)->create([
        'name' => 'Experience certificates', 'description' => 'Completion certificates of similar past work.',
        'upload_deadline' => now()->addDays(14)->toDateString(),
    ]);

    $canvas = imagecreatetruecolor(900, 600);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 246, 244, 236));
    imagerectangle($canvas, 30, 30, 869, 569, imagecolorallocate($canvas, 60, 90, 140));
    imagestring($canvas, 5, 60, 70, 'TRADE LICENCE (SAMPLE)', imagecolorallocate($canvas, 40, 40, 40));
    imagestring($canvas, 4, 60, 120, 'Northwind Retail Ltd. - invented for the user guide', imagecolorallocate($canvas, 90, 90, 90));
    ob_start();
    imagepng($canvas);
    $png = (string) ob_get_clean();

    TenderDocumentFile::factory()->for($licence, 'document')->create(['original_name' => 'trade-licence.png', 'path' => 'tender-documents/sample-licence.png', 'mime' => 'image/png', 'size' => strlen($png)]);
    Storage::disk('local')->put('tender-documents/sample-licence.png', $png);

    $documents = visitForTraining(route("projects.management.{$stage->value}.show", ['project' => $project, 'tab' => 'documents'], absolute: false), height: 1100)
        ->assertSee('Bank solvency certificate');
    captureTrainingShot($documents, "{$key}.show", 'documents');

    // The Files dialog and the viewer work on every stage — reading is never
    // refused — so every stage's picture is the same two steps; only the upload box
    // is absent where the project is no longer Upcoming.
    $documents->click('[data-test="tender-document"]:nth-child(2) [data-test="tender-document-files-button"]')
        ->assertSee('trade-licence.png');
    captureTrainingShot($documents, "{$key}.show", 'files');

    $documents->click('[data-test="view-tender-document-file"]')->assertVisible('[data-test="viewer-image"]');
    captureTrainingShot($documents, "{$key}.show", 'viewer');

    // The tender product list (owner, 2026-12-23): the goods the tender asks for, one
    // line unpriced, so the Total counts only the priced ones. Every stage shows the
    // card; only an Upcoming project offers its buttons.
    $category = ProductCategory::factory()->for($companies['atl'])->create(['code' => 'TND', 'name' => 'Tender Supplies']);
    $pieces = Unit::factory()->create(['code' => 'PCS-T', 'name' => 'Pieces', 'symbol' => 'pcs', 'decimal_places' => 0]);
    $metres = Unit::factory()->create(['code' => 'MTR-T', 'name' => 'Metres', 'symbol' => 'm', 'decimal_places' => 2]);

    foreach ([
        ['CBL-4.0', 'Copper Cable 4 sq mm', $metres, '1200', '3.85', 'Flame-retardant, 100 m drums.', 'Within 30 days of order'],
        ['MCB-32A', 'Circuit Breaker 32 A', $pieces, '48', '14.20', 'Double pole, DIN-rail mounted.', 'Within 45 days of order'],
        ['GLV-01', 'Safety Gloves', $pieces, '200', null, 'Cut-resistant, size L.', 'To be agreed'],
    ] as [$code, $name, $unit, $quantity, $price, $description, $timeline]) {
        TenderProduct::factory()->for($project)->create([
            'product_id' => Product::factory()->for($companies['atl'])->for($category, 'category')->create(['code' => $code, 'name' => $name])->id,
            'unit_id' => $unit->id,
            'quantity' => $quantity,
            'unit_price' => $price,
            'description' => $description,
            'delivery_timeline' => $timeline,
        ]);
    }

    $products = visitForTraining(route("projects.management.{$stage->value}.show", ['project' => $project, 'tab' => 'products'], absolute: false), height: 1100)
        ->assertSee('Copper Cable 4 sq mm');
    captureTrainingShot($products, "{$key}.show", 'products');

    /*
     * The Add a tender product dialog and its two-step picker — a category, then the
     * products it holds (owner, 2026-12-26). It can only be opened while the project
     * is Upcoming, so it is photographed there and the same picture is written to
     * every stage's folder: one guide serves all six entries, and each must declare
     * every shot the guide renders. The caption and the steps both say the dialog is
     * writable on Upcoming alone.
     */
    if ($stage === ProjectStage::Upcoming) {
        $products->click('[data-test="add-tender-product"]')
            ->assertVisible('dialog[open]')
            ->click('[data-test="tender-product-category"]')
            ->click('li[role="option"]:has-text("Tender Supplies")')
            ->click('[data-test="tender-product-product"]')
            ->waitForText('Copper Cable 4 sq mm');
        captureTrainingShot($products, "{$key}.show", 'product-form');

        foreach (ProjectStage::cases() as $other) {
            if ($other === ProjectStage::Upcoming) {
                continue;
            }

            $target = TrainingRegistry::shotPath("projects.management.{$other->value}.show", 'product-form');
            File::ensureDirectoryExists(dirname($target));
            File::delete($target);
            File::copy(TrainingRegistry::shotPath("{$key}.show", 'product-form'), $target);
        }
    }

    // The Deactivate member dialog (owner, 2026-12-26) — a member is deactivated,
    // never deleted. The site engineer carries an open task, so the dialog's
    // successor picker has something to ask for; captured only where the Team
    // tab is writable, and copied to the closed stages the same way as the tender
    // product dialog, since the dialog itself does not depend on the stage.
    $overdueTask = ProjectTask::factory()->for($project)->create([
        'project_member_id' => $siteEngineer->id,
        'assignee_employee_id' => $siteEngineer->employee_id,
        'name' => 'Site survey',
        'description' => 'Walk the site and note every access point.',
        'deadline' => now()->subDays(2)->toDateString(),
        'stage' => $stage,
        'status' => ProjectTaskStatus::Pending,
    ]);
    $submittedTask = ProjectTask::factory()->for($project)->create([
        'project_member_id' => $siteEngineer->id,
        'assignee_employee_id' => $siteEngineer->employee_id,
        'name' => 'Draft BOQ',
        'description' => 'Price every line against the tender product list.',
        'deadline' => now()->addDays(5)->toDateString(),
        'stage' => $stage,
        'status' => ProjectTaskStatus::Submitted,
    ]);
    ProjectTaskComment::factory()->for($submittedTask, 'task')->create([
        'kind' => ProjectTaskCommentKind::Report,
        'body' => 'Measured every room and priced the cabling against the supplier quote.',
    ]);
    ProjectTask::factory()->for($project)->create([
        'project_member_id' => $siteEngineer->id,
        'assignee_employee_id' => $siteEngineer->employee_id,
        'name' => 'Client sign-off',
        'deadline' => now()->addDays(20)->toDateString(),
        'stage' => $stage,
        'status' => ProjectTaskStatus::Completed,
    ]);

    if (! $stage->isClosed()) {
        $team = visitForTraining(route("projects.management.{$stage->value}.show", ['project' => $project, 'tab' => 'team'], absolute: false), height: 900)
            ->assertSee('Quality Inspector');
        $team->click('tbody tr:nth-child(2) [data-test="deactivate-project-member"]')
            ->assertVisible('dialog[open]');
        captureTrainingShot($team, "{$key}.show", 'deactivate');

        foreach (ProjectStage::cases() as $other) {
            if (! $other->isClosed()) {
                continue;
            }

            $target = TrainingRegistry::shotPath("projects.management.{$other->value}.show", 'deactivate');
            File::ensureDirectoryExists(dirname($target));
            File::delete($target);
            File::copy(TrainingRegistry::shotPath("{$key}.show", 'deactivate'), $target);
        }
    }

    // The Tasks tab (owner, 2026-12-26): every phase, with an overdue task, one
    // awaiting review and one completed, and its thread opened.
    $tasks = visitForTraining(route("projects.management.{$stage->value}.show", ['project' => $project, 'tab' => 'tasks'], absolute: false), height: 1300)
        ->assertSee('Draft BOQ');
    $tasks->click('[data-test="project-task"]:has-text("Draft BOQ") [data-test="toggle-task-thread"]')
        ->assertSee('Measured every room');
    captureTrainingShot($tasks, "{$key}.show", 'tasks');

    $overview = visitForTraining(route("projects.management.{$stage->value}.show", $project, absolute: false), height: 1500)
        ->assertSee('Open Tender')
        ->assertSee('Key facts');
    captureTrainingShot($overview, "{$key}.show", 'overview');
})->with(ProjectStage::cases());

test('projects.settings.products', function () {
    $key = 'projects.settings.products';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    $categories = [
        'RAW' => ProductCategory::factory()->for($companies['atl'])->create(['code' => 'RAW', 'name' => 'Raw Materials']),
        'ELEC' => ProductCategory::factory()->for($companies['atl'])->create(['code' => 'ELEC', 'name' => 'Electrical']),
        'CONS' => ProductCategory::factory()->for($companies['atl'])->create(['code' => 'CONS', 'name' => 'Consumables']),
    ];

    $products = [
        ['CEM-50KG', 'Portland Cement 50 kg', 'RAW'],
        ['ROD-12MM', 'Deformed Steel Bar 12 mm', 'RAW'],
        ['CBL-2.5', 'Copper Cable 2.5 sq mm', 'ELEC'],
        ['MCB-32A', 'Circuit Breaker 32 A', 'ELEC'],
        ['GLV-01', 'Safety Gloves', 'CONS'],
    ];

    foreach ($products as [$code, $name, $category]) {
        Product::factory()->for($companies['atl'])->for($categories[$category], 'category')->create(['code' => $code, 'name' => $name]);
    }

    $page = visitForTraining(route('projects.settings.products.index', absolute: false))->assertSee('Portland Cement 50 kg');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-product"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.supplier-categories', function () {
    $key = 'projects.settings.supplier-categories';
    trainingActor();

    foreach ([['MAT', 'Materials'], ['SRV', 'Services'], ['SUB', 'Subcontractors'], ['EQP', 'Equipment Hire'], ['CON', 'Consultants']] as [$code, $name]) {
        SupplierCategory::factory()->create(['code' => $code, 'name' => $name]);
    }

    $page = visitForTraining(route('projects.settings.supplier-categories.index', absolute: false))->assertSee('Subcontractors');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-supplier-category"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.suppliers', function () {
    $key = 'projects.settings.suppliers';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    $categories = [
        'MAT' => SupplierCategory::factory()->create(['code' => 'MAT', 'name' => 'Materials']),
        'SRV' => SupplierCategory::factory()->create(['code' => 'SRV', 'name' => 'Services']),
        'SUB' => SupplierCategory::factory()->create(['code' => 'SUB', 'name' => 'Subcontractors']),
    ];

    $bangladesh = Country::factory()->create(['name' => 'Bangladesh', 'iso2' => 'BD', 'iso3' => 'BGD']);

    (new CertificationCategorySeeder)->run();
    (new CertificationSeeder)->run();
    $iso9001 = Certification::where('code', 'ISO9001-2015')->sole();
    $bsci = Certification::where('code', 'BSCI')->sole();

    $suppliers = [
        ['BM-01', 'Buildmart Supplies Ltd.', 'MAT', 'Rafiq Ahmed', '+880 1811 223344', 'sales@buildmart.example.com', '123456789012', '000123456-0101'],
        ['STEEL', 'Riverside Steel Works', 'MAT', 'Nusrat Jahan', '+880 1712 998877', 'orders@riverside.example.com', '234567890123', '000234567-0101'],
        ['CLN', 'Brightway Cleaning Services', 'SRV', 'Tanvir Hasan', '+880 1913 445566', 'hello@brightway.example.com', '345678901234', null],
        ['ELEC-02', 'Delta Electrical Contractors', 'SUB', 'Farhana Akter', '+880 1611 778899', 'info@delta.example.com', null, '000345678-0101'],
    ];

    $created = [];
    foreach ($suppliers as [$code, $name, $category, $contact, $phone, $email, $tin, $bin]) {
        $created[$code] = Supplier::factory()->for($companies['atl'])->for($categories[$category], 'category')->create([
            'code' => $code, 'name' => $name, 'contact_person' => $contact, 'phone' => $phone, 'email' => $email, 'tin' => $tin, 'bin' => $bin,
            'country_id' => $bangladesh->id,
        ]);
    }

    $buildmart = $created['BM-01'];
    $buildmart->certifications()->create([
        'company_id' => $buildmart->company_id, 'certification_id' => $iso9001->id,
        'certificate_no' => 'QM-4411', 'issued_on' => '2024-05-01', 'expiry_date' => now()->addYear()->toDateString(),
    ]);
    $buildmart->certifications()->create([
        'company_id' => $buildmart->company_id, 'certification_id' => $bsci->id,
        'certificate_no' => 'SOC-2201', 'issued_on' => '2022-01-01', 'expiry_date' => now()->subMonths(2)->toDateString(),
    ]);

    $page = visitForTraining(route('projects.settings.suppliers.index', absolute: false))->assertSee('Buildmart Supplies Ltd.');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-supplier"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('projects.settings.suppliers.index', absolute: false))
        ->click('[data-test="view-supplier-certifications"]')
        ->assertSee('ISO9001-2015');
    captureTrainingShot($page, $key, 'certifications');

    $page->click('[data-test="add-supplier-certification"]')->assertVisible('[data-test="supplier-certification-category"]');
    captureTrainingShot($page, $key, 'certification-form');
});

test('projects.settings.tender-types', function () {
    $key = 'projects.settings.tender-types';
    trainingActor();

    foreach ([['OTM', 'Open Tendering Method'], ['LTM', 'Limited Tendering Method'], ['RFQ', 'Request for Quotation'], ['DPM', 'Direct Procurement Method'], ['TSTM', 'Two-Stage Tendering Method']] as [$code, $name]) {
        TenderType::factory()->create(['code' => $code, 'name' => $name]);
    }

    $page = visitForTraining(route('projects.settings.tender-types.index', absolute: false))->assertSee('Request for Quotation');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-tender-type"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.units', function () {
    $key = 'projects.settings.units';
    trainingActor();
    (new UnitSeeder)->run();

    $page = visitForTraining(route('projects.settings.units.index', absolute: false))->assertSee('Kilogram');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-unit"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.certification-categories', function () {
    $key = 'projects.settings.certification-categories';
    trainingActor();
    (new CertificationCategorySeeder)->run();

    $page = visitForTraining(route('projects.settings.certification-categories.index', absolute: false))->assertSee('Environmental Management');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-certification-category"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('projects.settings.certifications', function () {
    $key = 'projects.settings.certifications';
    trainingActor();
    (new CertificationCategorySeeder)->run();
    (new CertificationSeeder)->run();

    $page = visitForTraining(route('projects.settings.certifications.index', absolute: false))->assertSee('BDS ISO 9001 Quality Management Systems');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-certification"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');
});

test('hrm.designations', function () {
    $key = 'hrm.designations';
    trainingActor();

    foreach ([['OP', 'Operator'], ['SR-OP', 'Senior Operator'], ['SUP', 'Supervisor'], ['QI', 'Quality Inspector'], ['MGR', 'Production Manager']] as [$code, $name]) {
        Designation::factory()->create(['code' => $code, 'name' => $name]);
    }

    $page = visitForTraining(route('hrm.designations.index', absolute: false))->assertSee('Senior Operator');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-designation"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page = visitForTraining(route('hrm.designations.index', absolute: false))
        ->click('[data-test="import-designations"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'import');
});

test('hrm.employees', function () {
    $key = 'hrm.employees';
    $actor = trainingActor();
    $companies = trainingCompanies();
    $actor->forceFill(['selected_company_id' => $companies['atl']->id])->saveQuietly();

    $departments = [];
    foreach ([['HR', 'Human Resources'], ['PROD', 'Production'], ['FIN', 'Finance & Accounts']] as [$code, $name]) {
        $departments[$code] = Department::factory()->for($companies['atl'])->create(['code' => $code, 'name' => $name]);
    }

    $designations = [];
    foreach ([['OP', 'Operator'], ['SUP', 'Supervisor'], ['MGR', 'Production Manager'], ['EXEC', 'Executive']] as [$code, $name]) {
        $designations[$code] = Designation::factory()->create(['code' => $code, 'name' => $name]);
    }

    $people = [
        ['E1001', 'Rafiq Islam', 'PROD', 'MGR', '01712345678', '85000.00', true],
        ['E1002', 'Ayesha Rahman', 'HR', 'EXEC', '01812223344', '42000.00', false],
        ['E1003', 'Tanvir Hossain', 'PROD', 'SUP', '01912334455', '38000.00', false],
        ['E1004', 'Nusrat Jahan', 'FIN', 'EXEC', null, '45000.00', false],
        ['E1005', 'Kamal Uddin', 'PROD', 'OP', '01612998877', '18500.00', false],
    ];

    foreach ($people as [$code, $name, $department, $designation, $mobile, $salary, $hasAccount]) {
        $factory = Employee::factory()->for($companies['atl'])->state([
            'employee_code' => $code,
            'name' => $name,
            'email' => str_replace(' ', '.', strtolower($name)).'@example.com',
            'department_id' => $departments[$department]->id,
            'designation_id' => $designations[$designation]->id,
            'official_mobile_no' => $mobile,
            'monthly_salary' => $salary,
        ]);

        ($hasAccount ? $factory->withAccount() : $factory)->create();
    }

    $page = visitForTraining(route('hrm.employees.index', absolute: false))->assertSee('Rafiq Islam');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[data-test="new-employee"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'form');

    $page->click('[data-test="employee-application-user"]')->assertVisible('#password');
    captureTrainingShot($page, $key, 'account');

    $page = visitForTraining(route('hrm.employees.index', absolute: false))
        ->click('[data-test="import-employees"]')
        ->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'import');

    $page = visitForTraining(route('hrm.employees.index', absolute: false))
        ->click('[data-test="new-employee"]')
        ->click('[data-test="employee-department"]')
        ->type(':focus', 'Quality Control')
        ->click('[data-test="combobox-create"]')
        ->assertVisible('#inline-department-name');
    captureTrainingShot($page, $key, 'inline-create');
});

test('admin.permissions', function () {
    trainingActor();

    $page = visitForTraining(route('admin.permissions.index', absolute: false))->assertSee('admin.permissions.view');
    captureTrainingShot($page, 'admin.permissions', 'overview');
});

test('admin.enums', function () {
    trainingActor();

    $page = visitForTraining(route('admin.enums.index', absolute: false))->assertSee('ProjectStage');
    captureTrainingShot($page, 'admin.enums', 'overview');
});

test('admin.audit-logs', function () {
    $key = 'admin.audit-logs';
    trainingActor();
    $colleagues = trainingColleagues();

    // Console writes are not audited (ARCHITECTURE.md §9.3); this recipe needs rows.
    config(['audit.console' => true]);
    $colleagues['nadia']->update(['status' => 'I']);
    $colleagues['tanvir']->update(['phone' => '01812-998877', 'employee_code' => 'E-1013']);
    config(['audit.console' => false]);

    // A console write records the command line; show what a screen edit records.
    foreach (AuditLog::query()->get() as $audit) {
        $audit->forceFill([
            'url' => "https://nexora.example.com/admin/users/{$audit->auditable_id}",
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36',
        ])->saveQuietly();
    }

    $page = visitForTraining(route('admin.audit-logs.index', absolute: false))->assertSee('Farhana Akter');
    captureTrainingShot($page, $key, 'overview');

    $page->click('tbody tr:first-child [data-test="view-audit"]')->assertVisible('dialog[open]');
    captureTrainingShot($page, $key, 'detail');

    $page = visitForTraining(route('admin.audit-logs.index', absolute: false))
        ->click('tbody tr:first-child [data-test="view-audit-history"]')
        ->assertVisible('dialog[open]')
        ->assertDontSee('Loading');
    captureTrainingShot($page, $key, 'history');
});

test('admin.sent-mails', function () {
    $key = 'admin.sent-mails';
    $actor = trainingActor();
    $colleagues = trainingColleagues();

    $mails = [
        [$colleagues['nadia'], new UserWelcomeMail($colleagues['nadia'], RecordSentMail::MASK), 3],
        [$colleagues['tanvir'], new UserPasswordResetMail($colleagues['tanvir'], RecordSentMail::MASK, $actor->name), 2],
        [$actor, new MailSettingTestMail($actor), 1],
        [$colleagues['ayesha'], new UserWelcomeMail($colleagues['ayesha'], RecordSentMail::MASK), 0],
    ];

    // The stored copies link to an invented address, not the test server's port.
    URL::forceRootUrl('https://nexora.example.com');

    foreach ($mails as [$recipient, $mail, $hoursAgo]) {
        SentMail::query()->create([
            'mailable' => class_basename($mail),
            'to_address' => $recipient->email,
            'subject' => $mail->envelope()->subject,
            'html' => $mail->render(),
            'user_id' => $recipient->id,
            'mailer' => 'smtp',
            'sent_at' => now()->subHours($hoursAgo),
        ]);
    }

    URL::forceRootUrl(null);

    $page = visitForTraining(route('admin.sent-mails.index', absolute: false))->assertSee('ayesha@example.com');
    captureTrainingShot($page, $key, 'overview');

    $page->click('[aria-label="Preview the mail to ayesha@example.com"]')->assertVisible('[data-test="sent-mail-frame"]');
    captureTrainingShot($page, $key, 'mail');
});

test('admin.application-settings', function () {
    $key = 'admin.application-settings';
    trainingActor();

    $settings = MailSetting::current();
    $settings->id = MailSetting::SINGLETON_ID;
    $settings->fill([
        'transport' => MailTransport::Smtp,
        'host' => 'mail.example.com',
        'port' => 465,
        'encryption' => MailEncryption::Ssl,
        'username' => 'nexora@example.com',
        'password' => 'invented',
        'from_address' => 'nexora@example.com',
        'from_name' => 'Nexora',
    ])->save();

    // Taller than the usual 900, so Send test mail is in the picture.
    $page = visitForTraining(route('admin.application-settings.edit', ['tab' => 'mail'], absolute: false), height: 1080)
        ->assertVisible('[data-test="send-test-mail"]');
    captureTrainingShot($page, $key, 'overview');

    // The demo accounts the buttons sign in as, so the table reads "Active".
    User::factory()->create(['name' => 'Super Admin', 'username' => mb_strtolower((string) config('auth.super_admin.username'))]);

    foreach (DemoUserSeeder::ACCOUNTS as $username => $account) {
        User::factory()->create(['name' => $account['name'], 'username' => $username]);
    }

    $quickLogin = QuickLoginSetting::current();
    $quickLogin->id = QuickLoginSetting::SINGLETON_ID;
    $quickLogin->fill(['enabled' => true])->save();

    $page = visitForTraining(route('admin.application-settings.edit', ['tab' => 'quick-login'], absolute: false))
        ->assertVisible('[data-test="quick-login-enabled"]');
    captureTrainingShot($page, $key, 'quick-login');
});

test('profile.edit', function () {
    $key = 'profile.edit';
    $this->actingAs(User::factory()->create([
        'name' => 'Ayesha Rahman',
        'username' => 'ayesha',
        'email' => 'ayesha@example.com',
        'phone' => '01712-345678',
        'employee_code' => 'E-1002',
    ]));

    $page = visitForTraining(route('profile.edit', absolute: false))->assertSee('Your employee code and roles are managed by');
    captureTrainingShot($page, $key, 'overview');

    $page->clear('#username')
        ->type('#username', 'ayesha.rahman')
        ->assertVisible('[data-test="profile-current-password"]');
    captureTrainingShot($page, $key, 'sign-in-change');
});

test('security.edit', function () {
    $this->actingAs(User::factory()->create(['name' => 'Ayesha Rahman']));

    // The page asks for the password again first; the factory's is "password".
    $page = visitForTraining(route('security.edit', absolute: false))
        ->type('password', 'password')
        ->click('[data-test="confirm-password-button"]')
        ->assertSee('Update password');
    captureTrainingShot($page, 'security.edit', 'overview');
});

test('appearance.edit', function () {
    $this->actingAs(User::factory()->create(['name' => 'Ayesha Rahman']));

    $page = visitForTraining(route('appearance.edit', absolute: false))->assertSee('Theme');
    captureTrainingShot($page, 'appearance.edit', 'overview');
});
