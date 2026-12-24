<?php

namespace Database\Factories\ProjectManagement;

use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A stored file of a tender document. Only the row: tests that read the bytes
 * put them on a fake disk themselves.
 *
 * @extends Factory<TenderDocumentFile>
 */
class TenderDocumentFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tender_document_id' => TenderDocument::factory(),
            'company_id' => fn (array $attributes) => TenderDocument::withoutGlobalScopes()->whereKey($attributes['tender_document_id'])->value('company_id'),
            'original_name' => fake()->word().'.pdf',
            'path' => 'tender-documents/'.Str::uuid().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 900_000),
        ];
    }
}
