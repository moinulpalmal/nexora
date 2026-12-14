<?php

namespace App\Commands\ProjectManagement;

use App\Commands\CommandResult;
use App\Data\ProjectManagement\ProductData;
use App\Repositories\ProjectManagement\ProductRepository;

/**
 * Create a product in the given company — the actor's selected company, never a
 * value the browser sent (ARCHITECTURE.md §9.10).
 */
class CreateProductCommand
{
    public function __construct(private readonly ProductRepository $products) {}

    public function handle(int $companyId, ProductData $data): CommandResult
    {
        return CommandResult::ok($this->products->create($companyId, $data));
    }
}
