<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteSetting;
use App\Repositories\Contracts\SiteSettingRepositoryInterface;
use Illuminate\Support\Collection;

class SiteSettingRepository implements SiteSettingRepositoryInterface
{
    public function allGrouped(): Collection
    {
        return SiteSetting::query()->get()
            ->groupBy('group')
            ->map(fn (Collection $rows) => $rows->pluck('value', 'key')->all());
    }

    public function upsertGroup(string $group, array $values): void
    {
        if ($values === []) {
            return;
        }

        $rows = collect($values)->map(fn ($value, $key) => [
            'group'      => $group,
            'key'        => $key,
            'value'      => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ])->values()->all();

        SiteSetting::upsert($rows, ['group', 'key'], ['value', 'updated_at']);
    }
}
