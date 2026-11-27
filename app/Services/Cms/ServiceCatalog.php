<?php

namespace App\Services\Cms;

use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServiceCatalog
{
    private const CACHE_LIST = 'cms.public.services';

    private const CACHE_TTL = 1800;

    public function __construct(
        private readonly ServiceRepositoryInterface $services
    ) {}

    public function paginate(
        array $filters,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->services->paginate($filters, $perPage);
    }

    /** @return array{total:int,active:int,inactive:int,featured:int} */
    public function summary(): array
    {
        return $this->services->counts();
    }

    /**
     * Get published services.
     *
     * Cache plain arrays instead of serialized Eloquent collections.
     */
    public function publicList(): Collection
    {
        return $this->remember(
            self::CACHE_LIST,
            fn () => Service::query()
                ->active()
                ->ordered()
                ->get()
        );
    }

    /**
     * Find a published service by slug.
     */
   public function publicFind(string $slug): ?Service
    {
        return $this->remember(
            "cms.services.slug.{$slug}",
            fn () => $this->services->findActiveBySlug($slug)
        );
    }


    private function remember(
        string $key,
        Closure $callback
    ): mixed {
        if (!config('cms.cache.enabled')) {
            return $callback();
        }

        return Cache::remember(
            $key,
            config('cms.cache.ttl') ?: 1800,
            $callback
        );
    }


    public function create(
        array $data,
        ?UploadedFile $image = null
    ): Service {
        $data['slug'] = $this->uniqueSlug(
            $data['slug'] ?? $data['title']
        );

        $data['sort_order'] = $this->services->nextSortOrder();

        if ($image) {
            $data['image_path'] = $image->store(
                'services',
                'public'
            );
        }

        return tap(
            $this->services->create($data),
            fn () => $this->flush()
        );
    }

    public function update(
        Service $service,
        array $data,
        ?UploadedFile $image = null
    ): Service {
        if (!empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(
                $data['slug'],
                $service->id
            );
        } else {
            unset($data['slug']);
        }

        if ($image) {
            $this->deleteImage($service->image_path);

            $data['image_path'] = $image->store(
                'services',
                'public'
            );
        }

        return tap(
            $this->services->update($service, $data),
            fn () => $this->flush()
        );
    }

    public function toggle(Service $service): Service
    {
        return $this->update(
            $service,
            ['is_active' => !$service->is_active]
        );
    }

    public function delete(Service $service): void
    {
        $this->services->delete($service);

        $this->flush();
    }

    public function move(
        Service $service,
        string $direction
    ): void {
        $this->services->move($service, $direction);

        $this->flush();
    }

    /**
     * Cache only arrays, never Eloquent model objects.
     *
     * Invalid legacy cache entries are automatically rebuilt.
     */
    private function rememberArray(
        string $key,
        Closure $callback
    ): ?array {
        if (!config('cms.cache.enabled')) {
            return $callback();
        }

        $ttl = config('cms.cache.ttl') ?: self::CACHE_TTL;

        $value = Cache::remember(
            $key,
            $ttl,
            $callback
        );

        // Recover from old serialized objects or invalid cache values.
        if ($value !== null && !is_array($value)) {
            Cache::forget($key);

            $value = $callback();

            Cache::put($key, $value, $ttl);
        }

        return $value;
    }

    private function uniqueSlug(
        string $source,
        ?int $ignoreId = null
    ): string {
        $base = Str::slug($source) ?: 'service';

        $slug = $base;

        for (
            $i = 2;
            $this->services->slugExists($slug, $ignoreId);
            $i++
        ) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Clear all service-related caches.
     */
   private function flush(): void
{
    Cache::forget(self::CACHE_LIST);

    Cache::forget('cms.services.active');

    Service::withTrashed()
        ->pluck('slug')
        ->each(
            fn ($slug) => Cache::forget(
                "cms.services.slug.{$slug}"
            )
        );
}
}
