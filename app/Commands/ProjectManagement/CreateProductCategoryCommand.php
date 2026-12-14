<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProductCategoryData;
use App\Repositories\ProjectManagement\ProductCategoryRepository;

/**
 * Create a category in the given company — the actor's selected company, never a
 * value the browser sent (ARCHITECTURE.md §9.10).
 */
class CreateProductCategoryCommand
{
    public function __construct(private readonly ProductCategoryRepository $productCategories) {}

    public function handle(int $companyId, ProductCategoryData $data): CommandResult
    {
        return CommandResult::ok($this->productCategories->create($companyId, $data));
    }
}
