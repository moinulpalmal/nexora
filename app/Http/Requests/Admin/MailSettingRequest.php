<?php

namespace App\Http\Requests\Admin;

use App\Data\Admin\MailSettingData;
use App\Enums\Admin\MailEncryption;
use App\Enums\Admin\MailTransport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the Mail Server tab's save.
 *
 * The server fields are required only for SMTP; under *Log only* they may stay as
 * they were, so switching back needs no retyping. A blank password keeps the
 * stored one.
 */
class MailSettingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $smtp = Rule::requiredIf(fn (): bool => $this->input('transport') === MailTransport::Smtp->value);

        return [
            'transport' => ['required', Rule::enum(MailTransport::class)],
            'host' => [$smtp, 'nullable', 'string', 'max:255'],
            'port' => [$smtp, 'nullable', 'integer', 'between:1,65535'],
            'encryption' => [$smtp, 'nullable', Rule::enum(MailEncryption::class)],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The tab's own labels, so a message reads "The SMTP server field is
     * required", not "The host field…".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'transport' => __('send mail by'),
            'host' => __('SMTP server'),
            'from_address' => __('sender address'),
            'from_name' => __('sender name'),
        ];
    }

    /**
     * The validated input of the write (ARCHITECTURE.md §7). A blank password
     * is `null` — "keep the stored one".
     */
    public function toData(): MailSettingData
    {
        return new MailSettingData(
            transport: $this->string('transport')->value(),
            from_address: $this->string('from_address')->value(),
            from_name: $this->string('from_name')->value(),
            host: $this->filled('host') ? $this->string('host')->value() : null,
            port: $this->filled('port') ? $this->integer('port') : null,
            encryption: $this->filled('encryption') ? $this->string('encryption')->value() : null,
            username: $this->filled('username') ? $this->string('username')->value() : null,
            password: $this->filled('password') ? $this->string('password')->value() : null,
        );
    }
}
