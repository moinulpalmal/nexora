<?php

namespace App\Data\ProjectManagement;

use App\Enums\RecordStatus;

/**
 * The validated input of a supplier write (ARCHITECTURE.md §7).
 *
 * The ERP's one supplier list (§5): Accounting's bills will point at these same rows.
 *
 * `status` is nullable because a spreadsheet import may have no Status column
 * (§9.13): `null` means *leave it as it is* on an update, and the column's own
 * default on a create. The form always sends one.
 */
final readonly class SupplierData
{
    public function __construct(
        public int $supplier_category_id,
        public int $country_id,
        public string $code,
        public string $name,
        public ?string $address = null,
        public ?string $description = null,
        public ?string $contact_person = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $tin = null,
        public ?string $bin = null,
        public ?string $trade_license_no = null,
        public ?string $bank_name = null,
        public ?string $bank_branch = null,
        public ?string $bank_account_name = null,
        public ?string $bank_account_number = null,
        public ?string $bank_routing_number = null,
        public ?RecordStatus $status = null,
    ) {}

    /**
     * The columns to write — `status` back as its stored character, and left
     * out entirely when it is not being set.
     *
     * @return array{supplier_category_id: int, country_id: int, code: string, name: string, address?: string, description?: string, contact_person?: string, phone?: string, email?: string, tin?: string, bin?: string, trade_license_no?: string, bank_name?: string, bank_branch?: string, bank_account_name?: string, bank_account_number?: string, bank_routing_number?: string, status?: string}
     */
    public function attributes(): array
    {
        $attributes = [
            'supplier_category_id' => $this->supplier_category_id,
            'country_id' => $this->country_id,
            'code' => $this->code,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'contact_person' => $this->contact_person,
            'phone' => $this->phone,
            'email' => $this->email,
            'tin' => $this->tin,
            'bin' => $this->bin,
            'trade_license_no' => $this->trade_license_no,
            'bank_name' => $this->bank_name,
            'bank_branch' => $this->bank_branch,
            'bank_account_name' => $this->bank_account_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_routing_number' => $this->bank_routing_number,
        ];

        if ($this->status !== null) {
            $attributes['status'] = $this->status->value;
        }

        return $attributes;
    }
}
