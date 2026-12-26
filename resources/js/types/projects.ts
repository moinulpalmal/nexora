import type { ListFilters } from '@/types/ui';
import type { RouteFormDefinition } from '@/wayfinder';

/** One row of the clients list, as `ClientController::index()` projects it. */
export type ClientListItem = {
    id: number;
    code: string;
    name: string;
    address: string | null;
    description: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type ClientFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of the product categories list, as `ProductCategoryController::index()` projects it. */
export type ProductCategoryListItem = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type ProductCategoryFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of the verification items list, as `VerificationItemController::index()` projects it. */
export type VerificationItemListItem = {
    id: number;
    name: string;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type VerificationItemFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** A product category in the products form and filter, as `ProductController::categoryOptions()` builds it. */
export type ProductCategoryOption = {
    value: number;
    label: string;
    /** The code, shown after the name. */
    hint: string;
    /** `App\Enums\RecordStatus`. */
    status: string;
};

/** One row of the products list, as `ProductController::index()` projects it. */
export type ProductListItem = {
    id: number;
    product_category_id: number;
    category_name: string;
    code: string;
    name: string;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type ProductFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of a Projects → Management stage list, as `ProjectController::index()` projects it. */
export type ProjectListItem = {
    id: number;
    /** Generated: `{COMPANY}-PRJ-{YYYY}-{0001}`. Never edited. */
    code: string;
    name: string;
    client_id: number;
    client_name: string;
    tender_type_id: number | null;
    /** A decimal string in the project's currency; `'0.00'` = none asked. */
    tender_security_amount: string | null;
    /** `YYYY-MM-DDTHH:mm`, a wall-clock value with no time zone. */
    tender_submission_at: string | null;
    tender_description: string | null;
    manager_employee_id: number;
    manager_name: string;
    /** `App\Enums\ProjectManagement\ProjectBillingMethod`. */
    billing_method: string;
    /** ISO 4217 code. */
    currency: string;
    start_date: string | null;
    end_date: string | null;
    /** A decimal string, two places — `null` when none is set. */
    budget: string | null;
    description: string | null;
    /** `App\Enums\ProjectManagement\ProjectStage` — which list the row is in. */
    stage: string;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

/**
 * One project as `ProjectController::show()` gives it to its details page: the
 * list row plus what it points at. `created_at` and `updated_at` are moments
 * here, not the list's plain dates.
 */
export type ProjectDetails = ProjectListItem & {
    tender_type_name: string | null;
    client: {
        code: string;
        name: string;
        contact_person: string | null;
        phone: string | null;
        email: string | null;
    };
    manager: {
        employee_code: string;
        name: string;
        designation: string;
        phone: string | null;
        email: string;
    };
    updated_at: string | null;
    /** `null` for a row no signed-in user wrote, such as seeded data. */
    created_by: string | null;
    updated_by: string | null;
};

/**
 * One member of a project's team, as `ProjectMemberResource` gives it to the
 * details page. Only the official contact details travel — never the salary or
 * the personal number.
 */
export type ProjectMember = {
    id: number;
    employee_id: number;
    name: string;
    employee_code: string;
    designation: string;
    /** The role on this project, free text. */
    role: string;
    phone: string | null;
    email: string;
    /** `App\Enums\RecordStatus` of the employee — `'I'` marks an inactive one. */
    status: string;
    /**
     * `App\Enums\RecordStatus` of the **membership itself** (owner,
     * 2026-12-26) — `'I'` means this person was deactivated on this
     * project's team, independent of whether their employee record is
     * active.
     */
    member_status: string;
    /** The employee has since been deleted. */
    deleted: boolean;
};

/** Where a tender document stands: derived by the server, never stored. */
export type TenderDocumentState = 'pending' | 'overdue' | 'uploaded';

/**
 * One uploaded file of a tender document (owner, 2026-12-23). The stored path
 * never travels: a file is opened through the gated view and download routes by
 * its id.
 */
export type TenderDocumentFile = {
    id: number;
    name: string;
    mime: string;
    /** Bytes. */
    size: number;
    /** An image or a PDF — what the viewer can show; a DOCX is download-only. */
    viewable: boolean;
    uploaded_by: string | null;
    /** An ISO 8601 moment, shown in the reader's time zone. */
    uploaded_at: string | null;
};

/** One paper a project's tender needs, as the Project Details page reads it. */
export type TenderDocument = {
    id: number;
    name: string;
    description: string | null;
    remarks: string | null;
    /** A `Y-m-d` date. */
    upload_deadline: string;
    /** The `ProjectMember` responsible for collecting and uploading it, if one is named. */
    project_member_id: number | null;
    responsible: { name: string; employee_code: string } | null;
    state: TenderDocumentState;
    files: TenderDocumentFile[];
    /** Whether this reader may add and remove files now — permission, stage and who is responsible all count. */
    can_upload: boolean;
};

/**
 * One line of the goods a project's tender asks for (owner, 2026-12-23), as the
 * Project Details page reads it. Quantities and money are decimal strings — the
 * server's own, never floats — so nothing is rounded on the way.
 */
export type TenderProductLine = {
    id: number;
    product_id: number;
    product_code: string;
    product_name: string;
    /** The product's category — what the edit dialog's first combobox opens on. */
    product_category_id: number;
    product_category_name: string;
    unit_id: number;
    /** The unit's printed symbol, or its code when it has none. */
    unit_symbol: string;
    /** How many decimals a quantity in this unit takes. */
    unit_decimal_places: number;
    /** A decimal string, e.g. `"12.5"`, trailing zeros trimmed. */
    quantity: string;
    /** A two-decimal string in the project's currency, or `null` while no estimate is given. */
    unit_price: string | null;
    /** Quantity × unit price, two decimals; `null` while the line has no price. */
    line_total: string | null;
    description: string | null;
    delivery_timeline: string | null;
    remarks: string | null;
};

/**
 * A product category the tender product dialog's first combobox offers (owner,
 * 2026-12-26). Choosing one loads that category's products over the wire; the
 * products themselves are no longer shipped with the page.
 */
export type TenderProductCategoryOption = {
    value: number;
    label: string;
    /** The category code, shown after the name. */
    hint: string;
};

/** A unit of measure the tender product dialog's combobox offers. */
export type TenderUnitPickerOption = {
    value: number;
    label: string;
    /** The printed symbol, or the code when there is none. */
    hint: string;
    decimal_places: number;
    /** `App\Enums\RecordStatus` — an inactive unit is offered only because a line already names it. */
    status: string;
};

/** An employee the Add members dialog offers, with the role a new row starts with. */
export type ProjectMemberOption = {
    value: number;
    label: string;
    /** The employee ID, shown after the name. */
    hint: string;
    /** The employee's designation — the role a new row starts with. */
    designation: string;
};

export type ProjectFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** A client, tender type or manager a project's combobox offers. */
export type ProjectPickerOption = {
    value: number;
    label: string;
    /** The code (the employee ID, for a manager), shown after the name. */
    hint: string;
    /** `App\Enums\RecordStatus`. */
    status: string;
};

/** A currency code the project's currency combobox offers. */
export type CurrencyOption = {
    value: string;
    label: string;
};

/** A choice from a labelled enum — a stage or a billing method. */
export type EnumOption = {
    value: string;
    label: string;
};

/** One row of the tender types list, as `TenderTypeController::index()` projects it. */
export type TenderTypeListItem = {
    id: number;
    code: string;
    name: string;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type TenderTypeFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of the supplier categories list, as `SupplierCategoryController::index()` projects it. */
export type SupplierCategoryListItem = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type SupplierCategoryFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of the units of measure list, as `UnitController::index()` projects it. */
export type UnitListItem = {
    id: number;
    code: string;
    name: string;
    /** The printed form, case kept — `kg`, `m²`. */
    symbol: string | null;
    /** How many decimals a quantity in this unit takes, 0–6. */
    decimal_places: number;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type UnitFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** A supplier category in the suppliers form and filter, as `SupplierController::categoryOptions()` builds it. */
export type SupplierCategoryOption = {
    value: number;
    label: string;
    /** The code, shown after the name. */
    hint: string;
    /** `App\Enums\RecordStatus`. */
    status: string;
};

/** One row of the suppliers list, as `SupplierController::index()` projects it. */
export type SupplierListItem = {
    id: number;
    supplier_category_id: number;
    category_name: string;
    country_id: number | null;
    country_name: string | null;
    code: string;
    name: string;
    address: string | null;
    description: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    tin: string | null;
    bin: string | null;
    trade_license_no: string | null;
    bank_name: string | null;
    bank_branch: string | null;
    bank_account_name: string | null;
    bank_account_number: string | null;
    bank_routing_number: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    /** The catalogue certifications this supplier holds — always sent on this list. */
    certifications: Array<{
        id: number;
        code: string;
        expiry_date: string | null;
        expired: boolean;
    }>;
    created_at: string | null;
    deleted_at: string | null;
};

/** A country option a combobox offers — `App\Queries\Admin\CountryOptionsQuery`. */
export type CountryOption = {
    value: number;
    label: string;
    /** ISO 3166-1 alpha-2 code, shown after the name. */
    hint: string;
    status: string;
};

/**
 * A certification option a supplier's Certifications dialog offers —
 * `App\Queries\ProjectManagement\CertificationOptionsQuery`. One-off shape
 * (ARCHITECTURE.md §8.5): carries its own category id so the dialog can
 * cascade category → certification entirely on the client (no searchUrl).
 */
export type CertificationOption = {
    value: number;
    label: string;
    hint: string;
    certification_category_id: number;
    status: string;
};

/** One certification a supplier holds, as the Certifications dialog reads it — `SupplierCertificationResource`. */
export type SupplierCertification = {
    id: number;
    certification_id: number;
    code: string;
    name: string;
    category_name: string;
    certificate_no: string | null;
    issued_on: string | null;
    expiry_date: string | null;
    expired: boolean;
    remarks: string | null;
    files: SupplierCertificationFile[];
    created_at: string | null;
    updated_at: string | null;
    created_by: string | null;
    updated_by: string | null;
};

/** One scanned file on a supplier's held certification — `SupplierCertificationFileResource`. */
export type SupplierCertificationFile = {
    id: number;
    name: string;
    mime: string;
    size: number;
    viewable: boolean;
    uploaded_by: string | null;
    uploaded_at: string | null;
};

export type SupplierFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One row of the certification categories list, as `CertificationCategoryController::index()` projects it. */
export type CertificationCategoryListItem = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type CertificationCategoryFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** A certification category in the certifications form and filter, as `CertificationController::categoryOptions()` builds it. */
export type CertificationCategoryOption = {
    value: number;
    label: string;
    /** The code, shown after the name. */
    hint: string;
    /** `App\Enums\RecordStatus`. */
    status: string;
};

/** One row of the certifications list, as `CertificationController::index()` projects it. */
export type CertificationListItem = {
    id: number;
    certification_category_id: number;
    category_name: string;
    code: string;
    name: string;
    issuing_body: string | null;
    version: string | null;
    description: string | null;
    /** `App\Enums\RecordStatus` — `'A'` or `'I'`. Not a deletion. */
    status: string;
    created_at: string | null;
    deleted_at: string | null;
};

export type CertificationFilters = ListFilters & {
    /** Which record set is listed — a tab, not a column filter. */
    view: 'active' | 'trashed';
};

/** One file attached to a task comment, report or return (owner, 2026-12-26). */
export type ProjectTaskCommentFile = {
    id: number;
    original_name: string;
    mime: string;
    size: number;
    /** An image or a PDF — what the viewer can show; a DOCX is download-only. */
    viewable: boolean;
};

/**
 * One entry of a task's thread (owner, 2026-12-26): a plain comment, a report
 * of work done, a manager's return with its reason, or an extension request.
 */
export type ProjectTaskComment = {
    id: number;
    kind: 'comment' | 'report' | 'returned' | 'extension';
    body: string | null;
    author: string;
    inserted_by: number;
    /** An ISO 8601 moment, shown in the reader's time zone. */
    created_at: string;
    can_delete: boolean;
    files: ProjectTaskCommentFile[];
};

/**
 * One task of a project (owner, 2026-12-26), as the Project Details page's
 * Tasks tab reads it: who it is assigned to, its deadline, where it stands and
 * its whole thread of comments, reports and reviews.
 */
export type ProjectTask = {
    id: number;
    name: string;
    description: string | null;
    remarks: string | null;
    /** A `Y-m-d` date. */
    deadline: string;
    stage: { value: string; label: string };
    status: {
        value: 'pending' | 'submitted' | 'returned' | 'completed';
        label: string;
    };
    overdue: boolean;
    assignee: { id: number; name: string; employee_code: string };
    project_member_id: number | null;
    /** Whether the assignee's membership is still active on the team. */
    member_active: boolean;
    can_report: boolean;
    can_review: boolean;
    can_delete: boolean;
    can_comment: boolean;
    comments: ProjectTaskComment[];
};

/**
 * The routes the Tasks tab writes through, shaped like
 * `PROJECT_STAGE_ROUTES[stage].tenderDocuments` — Wayfinder route-definition
 * objects whose `.form()` builds the submission, called the same way
 * `routes.members.update.form({project, member})` is.
 */
export type ProjectTaskRoutes = {
    store: { form: (project: number) => RouteFormDefinition<'post'> };
    update: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    destroy: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    restore: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    forceDelete: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    report: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    review: {
        form: (params: {
            project: number;
            task: number;
        }) => RouteFormDefinition<'post'>;
    };
    comments: {
        store: {
            form: (params: {
                project: number;
                task: number;
            }) => RouteFormDefinition<'post'>;
        };
        destroy: {
            form: (params: {
                project: number;
                task: number;
                comment: number;
            }) => RouteFormDefinition<'post'>;
        };
    };
};
