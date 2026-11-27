<?php

namespace App\Repositories\Contracts;

use App\Models\Service;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ServiceRepositoryInterface
{
    /** @param array{search?:string,status?:string,featured?:string,sort?:string,direction?:string} $filters */
    public function paginate(array $filters, int $perPage = 10): LengthAwarePaginator;

    /** @return array{total:int,active:int,inactive:int,featured:int} */
    public function counts(): array;

    public function allActive(): Collection;

    public function findActiveBySlug(string $slug): ?Service;

    public function create(array $data): Service;

    public function update(Service $service, array $data): Service;

    public function delete(Service $service): void;

    public function nextSortOrder(): int;

    /** Swap position with the adjacent service ('up' | 'down'). */
    public function move(Service $service, string $direction): void;

    public function slugExists(string $slug, ?int $ignoreId = null): bool;
}
