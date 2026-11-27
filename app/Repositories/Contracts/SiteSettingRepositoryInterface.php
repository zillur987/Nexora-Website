<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface SiteSettingRepositoryInterface
{
    /** @return Collection<string, array<string, mixed>> group => [key => value] */
    public function allGrouped(): Collection;

    public function upsertGroup(string $group, array $values): void;
}
