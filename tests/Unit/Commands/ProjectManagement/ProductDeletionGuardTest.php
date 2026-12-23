<?php

use App\Commands\ProjectManagement\BulkDeleteProductsCommand;
use App\Commands\ProjectManagement\DeleteProductCommand;
use App\Commands\ProjectManagement\ForceDeleteProductCommand;
use App\Commands\ProjectManagement\ProductDeletionGuard;
use App\Models\ProjectManagement\Product;
use App\Repositories\ProjectManagement\ProductRepository;
use App\Repositories\ProjectManagement\TenderProductRepository;
use App\Services\Admin\AuditRecorder;
use Illuminate\Support\Collection;

/*
|--------------------------------------------------------------------------
| Deleting a product — the guard, without a database
|--------------------------------------------------------------------------
|
| A product on a project's tender list cannot be deleted, softly or for good
| (ARCHITECTURE.md §9.14). That the rule is reached over HTTP is
| `ProductTest`'s job, and that the count is right is the repository test's.
|
*/

/**
 * An unsaved product standing in for a row; nothing here touches the database.
 */
function tenderProductDouble(int $id = 1, string $code = 'CEM'): Product
{
    return (new Product)->forceFill(['id' => $id, 'code' => $code]);
}

test('a product on no tender list is deleted', function () {
    $product = tenderProductDouble();

    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingProduct')->once()->with(1)->andReturn(0);

    $products = Mockery::mock(ProductRepository::class);
    $products->shouldReceive('delete')->once()->with($product);

    $result = (new DeleteProductCommand($products, new ProductDeletionGuard($lines)))->handle($product);

    expect($result->ok)->toBeTrue();
});

test('a product on a tender list is refused, and nothing is written', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingProduct')->once()->andReturn(3);

    $products = Mockery::mock(ProductRepository::class);
    $products->shouldNotReceive('delete');

    $result = (new DeleteProductCommand($products, new ProductDeletionGuard($lines)))->handle(tenderProductDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toBe('Used on 3 tender products. Remove them first.');
});

test('the refusal names one tender product in the singular', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingProduct')->once()->andReturn(1);

    expect((new ProductDeletionGuard($lines))->blocker(tenderProductDouble()))
        ->toBe('Used on one tender product. Remove it first.');
});

test('a permanent delete is refused too, and deletes nothing', function () {
    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingProduct')->once()->andReturn(2);

    $products = Mockery::mock(ProductRepository::class);
    $products->shouldNotReceive('forceDelete');

    $result = (new ForceDeleteProductCommand($products, new ProductDeletionGuard($lines), new AuditRecorder))
        ->handle(tenderProductDouble());

    expect($result->ok)->toBeFalse()
        ->and($result->type)->toBe('warning')
        ->and($result->message)->toContain('Used on 2 tender products');
});

test('a bulk delete writes the rows it may and names the rest by code', function () {
    $free = tenderProductDouble(1, 'CEM');
    $busy = tenderProductDouble(2, 'STL');

    $lines = Mockery::mock(TenderProductRepository::class);
    $lines->shouldReceive('countUsingProduct')->with(1)->andReturn(0);
    $lines->shouldReceive('countUsingProduct')->with(2)->andReturn(2);

    $products = Mockery::mock(ProductRepository::class);
    $products->shouldReceive('activeByIds')->once()->with([1, 2])->andReturn(new Collection([$free, $busy]));
    $products->shouldReceive('delete')->once()->with($free);

    $guard = new ProductDeletionGuard($lines);
    $result = (new BulkDeleteProductsCommand($products, new DeleteProductCommand($products, $guard)))->handle([1, 2]);

    expect($result->done)->toBe(1)
        ->and($result->type)->toBe('warning')
        ->and($result->refused)->toHaveCount(1)
        ->and($result->refused[0])->toStartWith('STL: ');
});
