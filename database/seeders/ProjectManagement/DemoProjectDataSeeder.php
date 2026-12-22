<?php

namespace Database\Seeders\ProjectManagement;

use App\Commands\ProjectManagement\AddProductCategoryStarterSetCommand;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Client;
use App\Models\ProjectManagement\Product;
use App\Models\ProjectManagement\ProductCategory;
use App\Models\ProjectManagement\Supplier;
use App\Models\ProjectManagement\SupplierCategory;
use App\Models\ProjectManagement\TenderType;
use App\Models\ProjectManagement\VerificationItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Invented sample rows for every Projects → Settings list that has none of its
 * own (owner, 2026-12-22): supplier categories, tender types, and — for each
 * company — the product-category starter set, clients, products, suppliers and
 * verification items. It exists so a developer can try the lists, filters and
 * dialogs against something; the names, addresses, phone numbers, TIN/BIN and
 * bank details are all made up, and no organization or industry is implied
 * (ARCHITECTURE.md §1).
 *
 * **Demo data, not a seeded master.** `DatabaseSeeder` calls it only outside
 * production, beside `DemoUserSeeder`; §9.14's seeded masters (units,
 * certifications, countries) are standard lists every installation needs, and
 * this is not one.
 *
 * **Idempotent and additive**, as `UnitSeeder`: a row whose code or name is
 * already taken — in the company for the company-scoped tables, anywhere for
 * the group-wide ones, a deleted row included, compared ignoring case — is
 * skipped, so a re-run never overwrites an edit or collides with a rename.
 * Deleted companies are left alone, and with no company at all the
 * company-scoped lists stay empty.
 *
 * Rows are inserted with an explicit `company_id`: `DatabaseSeeder` runs
 * without model events, so neither the actor stamp nor the company stamp would
 * fire (§9.10). Seeder rows are console writes, so they are not audited (§9.3)
 * and carry no `inserted_by`.
 */
class DemoProjectDataSeeder extends Seeder
{
    /**
     * Group-wide. A row without a `status` is active.
     *
     * @var list<array{code: string, name: string, description: ?string, status?: string}>
     */
    public const array SUPPLIER_CATEGORIES = [
        ['code' => 'MATERIAL', 'name' => 'Material Suppliers', 'description' => 'Raw and bulk materials.'],
        ['code' => 'EQUIPMENT', 'name' => 'Equipment Suppliers', 'description' => 'Machinery, tools and fixed equipment.'],
        ['code' => 'SERVICE', 'name' => 'Service Providers', 'description' => 'Consultancy, inspection and other services.'],
        ['code' => 'LOGISTICS', 'name' => 'Logistics & Transport', 'description' => 'Freight, courier and handling.'],
        ['code' => 'CONTRACTOR', 'name' => 'Contractors', 'description' => null],
        ['code' => 'IT', 'name' => 'IT & Software Vendors', 'description' => null],
        ['code' => 'OFFICE', 'name' => 'Office Supplies', 'description' => 'Stationery, furniture and pantry.'],
        ['code' => 'TRADING', 'name' => 'General Trading Houses', 'description' => 'Retired category kept for old records.', 'status' => 'I'],
    ];

    /**
     * Group-wide, with no description column.
     *
     * @var list<array{code: string, name: string, status?: string}>
     */
    public const array TENDER_TYPES = [
        ['code' => 'OPEN', 'name' => 'Open Tender'],
        ['code' => 'LIMITED', 'name' => 'Limited Tender'],
        ['code' => 'RFQ', 'name' => 'Request for Quotation'],
        ['code' => 'DIRECT', 'name' => 'Direct Procurement'],
        ['code' => 'FRAMEWORK', 'name' => 'Framework Agreement'],
        ['code' => 'EOI', 'name' => 'Expression of Interest', 'status' => 'I'],
    ];

    /**
     * Per company. A key left out is stored empty.
     *
     * @var list<array{code: string, name: string, address?: string, description?: string, contact_person?: string, phone?: string, email?: string, status?: string}>
     */
    public const array CLIENTS = [
        ['code' => 'CLI-001', 'name' => 'Harbor Light Trading Ltd', 'address' => 'House 12, Road 5, Dhanmondi, Dhaka 1205', 'contact_person' => 'Rahim Uddin', 'phone' => '+880 1711 000101', 'email' => 'procurement@harborlight.example'],
        ['code' => 'CLI-002', 'name' => 'Greenfield Holdings', 'address' => '45 Agrabad Commercial Area, Chattogram 4100', 'contact_person' => 'Nasrin Akter', 'phone' => '+880 1812 000102', 'email' => 'accounts@greenfield.example', 'description' => 'Long-standing client; quarterly framework orders.'],
        ['code' => 'CLI-003', 'name' => 'Riverside Development Authority', 'address' => 'Plot 8, Sector 3, Uttara, Dhaka 1230', 'contact_person' => 'Kamal Hossain', 'phone' => '+880 1913 000103', 'email' => 'projects@riverside.example'],
        ['code' => 'CLI-004', 'name' => 'Summit Construction Ltd', 'address' => '17 Zindabazar, Sylhet 3100', 'contact_person' => 'Farzana Rahman', 'phone' => '+880 1614 000104', 'email' => 'info@summitconstruction.example'],
        ['code' => 'CLI-005', 'name' => 'Lakeview Hospitality Group', 'address' => '22 Lake Road, Khulna 9100', 'contact_person' => 'Tanvir Ahmed', 'phone' => '+880 1715 000105', 'email' => 'admin@lakeview.example'],
        ['code' => 'CLI-006', 'name' => 'Metro Education Trust', 'address' => '3 College Road, Rajshahi 6100', 'contact_person' => 'Shirin Sultana', 'phone' => '+880 1816 000106', 'email' => 'office@metroeducation.example', 'description' => 'Public-sector client; payments follow a bill cycle.'],
        ['code' => 'CLI-007', 'name' => 'Pioneer Logistics Co', 'address' => 'Port Link Road, Mongla, Bagerhat', 'contact_person' => 'Jahid Hasan', 'phone' => '+880 1917 000107', 'email' => 'ops@pioneerlogistics.example'],
        ['code' => 'CLI-008', 'name' => 'Sunrise Health Services'],
        ['code' => 'CLI-009', 'name' => 'Orchard Foods Ltd', 'contact_person' => 'Mizanur Rahman', 'phone' => '+880 1518 000109'],
        ['code' => 'CLI-010', 'name' => 'Old Town Traders', 'address' => '9 Nawabpur Road, Dhaka 1100', 'contact_person' => 'Abul Kashem', 'phone' => '+880 1719 000110', 'email' => 'oldtown@traders.example', 'description' => 'No orders since 2023.', 'status' => 'I'],
    ];

    /**
     * Per company; `category` is the code of one of the starter product categories.
     *
     * @var list<array{code: string, name: string, category: string, description?: string, status?: string}>
     */
    public const array PRODUCTS = [
        ['code' => 'PRD-001', 'name' => 'A4 Copy Paper (80 gsm)', 'category' => 'STAT', 'description' => 'Ream of 500 sheets.'],
        ['code' => 'PRD-002', 'name' => 'Nitrile Gloves, Medium', 'category' => 'CONS', 'description' => 'Box of 100.'],
        ['code' => 'PRD-003', 'name' => 'Deformed Steel Bar 12 mm', 'category' => 'RAW', 'description' => 'Per metric ton, 12 m lengths.'],
        ['code' => 'PRD-004', 'name' => 'Ball Bearing 6205', 'category' => 'SPARE'],
        ['code' => 'PRD-005', 'name' => 'Laptop, 14-inch, 16 GB', 'category' => 'IT', 'description' => 'Business grade, three-year warranty.'],
        ['code' => 'PRD-006', 'name' => 'Ergonomic Office Chair', 'category' => 'FURN'],
        ['code' => 'PRD-007', 'name' => 'Corrugated Carton, 5-ply', 'category' => 'PACK', 'description' => 'Flat-packed, 60 x 40 x 40 cm.'],
        ['code' => 'PRD-008', 'name' => 'LED Panel Light 36 W', 'category' => 'ELEC'],
        ['code' => 'PRD-009', 'name' => 'Cordless Drill 18 V', 'category' => 'TOOL', 'description' => 'With two batteries and a charger.'],
        ['code' => 'PRD-010', 'name' => 'Annual Equipment Servicing', 'category' => 'SERV', 'description' => 'Replaced by per-visit servicing.', 'status' => 'I'],
    ];

    /**
     * Per company; `category` is the code of one of {@see self::SUPPLIER_CATEGORIES}.
     *
     * @var list<array<string, string>>
     */
    public const array SUPPLIERS = [
        ['code' => 'SUP-001', 'name' => 'Crescent Steel & Hardware', 'category' => 'MATERIAL', 'address' => '120 Tongi Industrial Area, Gazipur 1710', 'contact_person' => 'Delwar Hossain', 'phone' => '+880 1711 200201', 'email' => 'sales@crescentsteel.example', 'tin' => '100200300401', 'bin' => '000200301-0101', 'trade_license_no' => 'TRAD/GZP/2019/04521', 'bank_name' => 'Example Bank PLC', 'bank_branch' => 'Tongi Branch', 'bank_account_name' => 'Crescent Steel & Hardware', 'bank_account_number' => '1021000345678', 'bank_routing_number' => '120260412'],
        ['code' => 'SUP-002', 'name' => 'Evergreen Packaging Ltd', 'category' => 'MATERIAL', 'address' => 'Plot 14, BSCIC Estate, Narayanganj 1400', 'contact_person' => 'Rokeya Begum', 'phone' => '+880 1812 200202', 'email' => 'orders@evergreenpack.example', 'tin' => '100200300402', 'bin' => '000200302-0101', 'trade_license_no' => 'TRAD/NGJ/2018/01877', 'bank_name' => 'Sample Commercial Bank', 'bank_branch' => 'Narayanganj Branch', 'bank_account_name' => 'Evergreen Packaging Ltd', 'bank_account_number' => '2055000112233', 'bank_routing_number' => '215260301'],
        ['code' => 'SUP-003', 'name' => 'Apex Machinery Importers', 'category' => 'EQUIPMENT', 'address' => '56 Motijheel C/A, Dhaka 1000', 'contact_person' => 'Saiful Islam', 'phone' => '+880 1913 200203', 'email' => 'info@apexmachinery.example', 'tin' => '100200300403', 'bin' => '000200303-0101', 'trade_license_no' => 'TRAD/DCC/2017/09310', 'bank_name' => 'Example Bank PLC', 'bank_branch' => 'Motijheel Branch', 'bank_account_name' => 'Apex Machinery Importers', 'bank_account_number' => '1021000998877', 'bank_routing_number' => '120270154'],
        ['code' => 'SUP-004', 'name' => 'BrightPath Consulting', 'category' => 'SERVICE', 'address' => 'Level 5, 31 Gulshan Avenue, Dhaka 1212', 'contact_person' => 'Anika Tabassum', 'phone' => '+880 1614 200204', 'email' => 'hello@brightpath.example', 'tin' => '100200300404', 'bin' => '000200304-0101', 'trade_license_no' => 'TRAD/DCC/2020/15602'],
        ['code' => 'SUP-005', 'name' => 'Swift Freight Services', 'category' => 'LOGISTICS', 'address' => 'CDA Avenue, Chattogram 4000', 'contact_person' => 'Mahbub Alam', 'phone' => '+880 1715 200205', 'email' => 'dispatch@swiftfreight.example', 'tin' => '100200300405', 'bin' => '000200305-0101', 'bank_name' => 'Sample Commercial Bank', 'bank_branch' => 'Agrabad Branch', 'bank_account_name' => 'Swift Freight Services', 'bank_account_number' => '2055000445566', 'bank_routing_number' => '215150213'],
        ['code' => 'SUP-006', 'name' => 'Delta Civil Works', 'category' => 'CONTRACTOR', 'address' => '8 Station Road, Bogura 5800', 'contact_person' => 'Habibur Rahman', 'phone' => '+880 1816 200206', 'tin' => '100200300406', 'trade_license_no' => 'TRAD/BOG/2016/00743'],
        ['code' => 'SUP-007', 'name' => 'Nimbus Software Solutions', 'category' => 'IT', 'address' => 'House 2, Road 11, Banani, Dhaka 1213', 'contact_person' => 'Tasnim Jahan', 'phone' => '+880 1917 200207', 'email' => 'sales@nimbussoft.example', 'tin' => '100200300407', 'bin' => '000200307-0101', 'bank_name' => 'Example Bank PLC', 'bank_branch' => 'Banani Branch', 'bank_account_name' => 'Nimbus Software Solutions', 'bank_account_number' => '1021000776655', 'bank_routing_number' => '120260598'],
        ['code' => 'SUP-008', 'name' => 'Paper & Pen Stationers', 'category' => 'OFFICE'],
        ['code' => 'SUP-009', 'name' => 'Metro Office Furniture', 'category' => 'OFFICE', 'address' => '77 Mirpur Road, Dhaka 1209', 'contact_person' => 'Shafiqul Islam', 'phone' => '+880 1518 200209', 'email' => 'showroom@metrofurniture.example', 'tin' => '100200300409'],
        ['code' => 'SUP-010', 'name' => 'Legacy Trading Corner', 'category' => 'OFFICE', 'address' => '4 Bangshal Road, Dhaka 1100', 'contact_person' => 'Moin Uddin', 'phone' => '+880 1719 200210', 'description' => 'Not used since the last audit.', 'status' => 'I'],
    ];

    /**
     * Per company, with no code.
     *
     * @var list<array{name: string, description?: string, status?: string}>
     */
    public const array VERIFICATION_ITEMS = [
        ['name' => 'Trade licence checked', 'description' => 'A current trade licence was seen and its number recorded.'],
        ['name' => 'TIN certificate checked', 'description' => 'The 12-digit TIN matches the tax authority record.'],
        ['name' => 'BIN registration checked'],
        ['name' => 'Bank account confirmed', 'description' => 'Account name matches the legal name of the party.'],
        ['name' => 'Site visit completed', 'description' => 'Office or premises visited by a staff member.'],
        ['name' => 'Two references obtained'],
        ['name' => 'Sample approved', 'description' => 'A product sample was tested and signed off.'],
        ['name' => 'Insurance cover verified', 'description' => 'Policy number and expiry date recorded.'],
        ['name' => 'Paper registration form', 'description' => 'Replaced by online onboarding.', 'status' => 'I'],
    ];

    /**
     * Fill the group-wide lists, then each company's own.
     */
    public function run(AddProductCategoryStarterSetCommand $starterSet): void
    {
        $this->insertFree(SupplierCategory::class, self::SUPPLIER_CATEGORIES, ['description' => null]);
        $this->insertFree(TenderType::class, self::TENDER_TYPES);

        $supplierCategories = SupplierCategory::query()->active()->pluck('id', 'code')->all();

        Company::query()->each(function (Company $company) use ($starterSet, $supplierCategories): void {
            $starterSet->handle($company);

            $this->seedCompany($company, $supplierCategories);
        });
    }

    /**
     * @param  array<string, int>  $supplierCategories  Active supplier category ids by code.
     */
    private function seedCompany(Company $company, array $supplierCategories): void
    {
        $scope = ['company_id' => $company->id];

        $this->insertFree(Client::class, self::CLIENTS, [
            'address' => null, 'description' => null, 'contact_person' => null, 'phone' => null, 'email' => null,
        ], $scope);

        $productCategories = ProductCategory::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereNull('deleted_at')
            ->where('status', RecordStatus::Active->value)
            ->pluck('id', 'code')
            ->all();

        $products = [];
        foreach (self::PRODUCTS as $product) {
            if (isset($productCategories[$product['category']])) {
                $products[] = ['product_category_id' => $productCategories[$product['category']]] + $product;
            }
        }
        $this->insertFree(Product::class, $products, ['description' => null], $scope);

        $suppliers = [];
        foreach (self::SUPPLIERS as $supplier) {
            if (isset($supplierCategories[$supplier['category']])) {
                $suppliers[] = ['supplier_category_id' => $supplierCategories[$supplier['category']]] + $supplier;
            }
        }
        $this->insertFree(Supplier::class, $suppliers, [
            'address' => null, 'description' => null, 'contact_person' => null, 'phone' => null, 'email' => null,
            'tin' => null, 'bin' => null, 'trade_license_no' => null, 'bank_name' => null, 'bank_branch' => null,
            'bank_account_name' => null, 'bank_account_number' => null, 'bank_routing_number' => null,
        ], $scope);

        $this->insertFree(VerificationItem::class, self::VERIFICATION_ITEMS, ['description' => null], $scope, hasCode: false);
    }

    /**
     * Insert the rows whose code and name are still free in `$scope`.
     *
     * Rows may leave out any optional column; `$blanks` names each one with
     * the value it takes then, so every row of the batch has the same keys. The
     * `category` helper key is dropped before the insert.
     *
     * @param  class-string<Model>  $model
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $blanks
     * @param  array<string, int>  $scope  Column values every row and every lookup is confined to.
     */
    private function insertFree(string $model, array $rows, array $blanks = [], array $scope = [], bool $hasCode = true): void
    {
        $taken = $model::query()->withoutGlobalScopes()->where($scope);

        $codes = $hasCode
            ? $taken->pluck('code')->mapWithKeys(fn ($code): array => [mb_strtoupper($code) => true])->all()
            : [];
        $names = $taken->pluck('name')->mapWithKeys(fn ($name): array => [mb_strtolower($name) => true])->all();

        $now = now();
        $insert = [];

        foreach ($rows as $row) {
            if (($hasCode && isset($codes[mb_strtoupper($row['code'])])) || isset($names[mb_strtolower($row['name'])])) {
                continue;
            }

            unset($row['category']);

            $insert[] = array_merge(
                $blanks,
                ['status' => RecordStatus::Active->value],
                $row,
                $scope,
                ['created_at' => $now, 'updated_at' => $now],
            );
        }

        $model::query()->insert($insert);
    }
}
