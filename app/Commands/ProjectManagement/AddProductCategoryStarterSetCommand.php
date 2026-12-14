<?php

namespace App\Commands\ProjectManagement;

use App\Commands\Admin\CreateCompanyCommand;
use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProductCategoryData;
use App\Enums\RecordStatus;
use App\Models\Admin\Company;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Every company starts with a product-category starter set (owner, 2026-11-03,
 * ARCHITECTURE.md §9.14).
 *
 * A seeder cannot know a company that does not exist yet, so the set is written
 * **when the company is created** — by {@see CreateCompanyCommand},
 * inside its transaction, audited as the creator's — and `ProductCategorySeeder`
 * only back-fills companies that already exist. Both go through here.
 *
 * It **only adds**: a category whose code or name is already taken in the
 * company — compared ignoring case, deleted rows included — is skipped, so an
 * admin's edits are never overwritten and running it twice changes nothing. A
 * category deleted *permanently* comes back on the next run.
 */
class AddProductCategoryStarterSetCommand
{
    /**
     * The starter set: a code and a name each.
     *
     * @var list<array{0: string, 1: string}>
     */
    public const array STARTER = [
        ['RAW', 'Raw Materials'],
        ['CONS', 'Consumables'],
        ['SPARE', 'Spare Parts'],
        ['EQUIP', 'Equipment & Machinery'],
        ['TOOL', 'Tools'],
        ['ELEC', 'Electrical'],
        ['IT', 'IT & Electronics'],
        ['FURN', 'Furniture & Fixtures'],
        ['STAT', 'Stationery & Office Supplies'],
        ['PACK', 'Packaging'],
        ['FIN', 'Finished Goods'],
        ['SERV', 'Services'],
        ['OTHER', 'Other'],
    ];

    public function __construct(private readonly ProductCategoryRepository $categories) {}

    /**
     * The result's `done` is how many categories were added.
     */
    public function handle(Company $company): CommandResult
    {
        $taken = $this->categories->takenNamesIn($company->id);

        $added = 0;

        foreach (self::STARTER as [$code, $name]) {
            if (isset($taken['codes'][mb_strtoupper($code)]) || isset($taken['names'][mb_strtolower($name)])) {
                continue;
            }

            $this->categories->create($company->id, new ProductCategoryData(
                code: $code,
                name: $name,
                description: null,
                status: RecordStatus::Active,
            ));

            $added++;
        }

        return CommandResult::bulk($added, []);
    }
}
