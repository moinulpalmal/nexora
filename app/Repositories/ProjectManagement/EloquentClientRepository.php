<?php

namespace App\Repositories\ProjectManagement;

use App\Data\ProjectManagement\ClientData;
use App\Models\ProjectManagement\Client;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The clients table over Eloquent.
 *
 * Writes go through the model's own methods, so `Audited` still records them
 * and `ActorObserver` still stamps `inserted_by` / `last_updated_by` (§9.3); a
 * repository that reached for the query builder would silently skip both.
 */
class EloquentClientRepository implements ClientRepository
{
    public function paginateForList(array $filters, bool $trashed): LengthAwarePaginator
    {
        return Client::query()
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->filterColumns($filters['filter'])
            ->sortBy($filters['sort'], $filters['direction'])
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function tabCounts(): array
    {
        return [
            'active' => Client::query()->count(),
            'trashed' => Client::onlyTrashed()->count(),
        ];
    }

    public function activeByIds(array $ids): Collection
    {
        return Client::query()->whereKey($ids)->get();
    }

    public function trashedByIds(array $ids): Collection
    {
        return Client::onlyTrashed()->whereKey($ids)->get();
    }

    public function countInCompany(int $id): int
    {
        return Client::withoutGlobalScopes()->where('company_id', $id)->count();
    }

    public function allForOptions(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'code', 'name', 'status']);
    }

    public function create(int $companyId, ClientData $data): Client
    {
        $client = new Client($data->attributes());
        $client->company_id = $companyId;
        $client->save();

        return $client;
    }

    public function update(Client $client, ClientData $data): void
    {
        $client->update($data->attributes());
    }

    public function delete(Client $client): void
    {
        $client->delete();
    }

    public function restore(Client $client): void
    {
        $client->restore();
    }

    public function forceDelete(Client $client): void
    {
        $client->forceDelete();
    }
}
