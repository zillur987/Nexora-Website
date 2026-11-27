<?php

namespace App\Services\Cms;

use App\Repositories\Contracts\SiteSettingRepositoryInterface;
use Illuminate\Support\Facades\Cache;

class SiteSettingService
{
    private const CACHE_KEY = 'cms.settings.all';

    public function __construct(private readonly SiteSettingRepositoryInterface $settings) {}

    /** @return list<string> */
    public function groups(): array
    {
        return array_keys(config('cms.settings'));
    }

    public function rulesFor(string $group): array
    {
        return config("cms.settings.{$group}", []);
    }

    /** Every configured key is present (null when unset) so the frontend never branches on missing keys. */
    public function all(): array
    {
        $loader = function (): array {
            $stored = $this->settings->allGrouped();

            return collect(config('cms.settings'))->map(
                fn (array $rules, string $group) => collect($rules)
                    ->map(fn ($r, $key) => $stored[$group][$key] ?? null)
                    ->all()
            )->all();
        };

        return config('cms.cache.enabled')
            ? Cache::remember(self::CACHE_KEY, config('cms.cache.ttl'), $loader)
            : $loader();
    }

    public function update(string $group, array $values): array
    {
        $allowed = array_flip(array_keys($this->rulesFor($group)));
        $this->settings->upsertGroup($group, array_intersect_key($values, $allowed));
        Cache::forget(self::CACHE_KEY);

        return $this->all()[$group];
    }
}
