<?php

namespace App\Repositories\Eloquent;

use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ServiceRepository implements ServiceRepositoryInterface
{
    /** Columns the admin table may sort by (whitelist — never trust request input in orderBy). */
    private const SORTABLE = ['sort_order', 'title', 'is_active', 'is_featured', 'updated_at'];

    public function paginate(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, self::SORTABLE, true) ? $filters['sort'] : 'sort_order';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return Service::query()
            ->search($filters['search'] ?? null)
            ->when(($filters['status'] ?? '') === 'active', fn ($q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? '') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when(($filters['featured'] ?? '') === 'yes', fn ($q) => $q->where('is_featured', true))
            ->when(($filters['featured'] ?? '') === 'no', fn ($q) => $q->where('is_featured', false))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function counts(): array
    {
        return [
            'total'    => Service::count(),
            'active'   => Service::where('is_active', true)->count(),
            'inactive' => Service::where('is_active', false)->count(),
            'featured' => Service::where('is_featured', true)->count(),
        ];
    }

    public function allActive(): Collection
    {
        return Service::query()->active()->ordered()->get();
    }

    public function findActiveBySlug(string $slug): ?Service
    {
        return Service::query()->active()->where('slug', $slug)->first();
    }

    public function create(array $data): Service
    {
        return Service::create($data);
    }

    public function update(Service $service, array $data): Service
    {
        $service->update($data);

        return $service->refresh();
    }

    public function delete(Service $service): void
    {
        $service->delete();
    }

    public function nextSortOrder(): int
    {
        return ((int) Service::withTrashed()->max('sort_order')) + 1;
    }

    public function move(Service $service, string $direction): void
    {
        DB::transaction(function () use ($service, $direction) {
            $up = $direction === 'up';

            $neighbour = Service::query()
                ->where('sort_order', $up ? '<=' : '>=', $service->sort_order)
                ->whereKeyNot($service->id)
                ->orderBy('sort_order', $up ? 'desc' : 'asc')
                ->orderBy('id', $up ? 'desc' : 'asc')
                ->lockForUpdate()
                ->first();

            if (! $neighbour) {
                return;
            }

            [$a, $b] = [$service->sort_order, $neighbour->sort_order];

            // Equal values (legacy data) are separated instead of swapped into a no-op.
            if ($a === $b) {
                $b = $up ? $a - 1 : $a + 1;
            }

            $service->update(['sort_order' => $b]);
            $neighbour->update(['sort_order' => $a]);
        });
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Service::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }
}
