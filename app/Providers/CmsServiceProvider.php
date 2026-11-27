<?php

namespace App\Providers;

use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\SiteSettingRepositoryInterface;
use App\Repositories\Eloquent\ServiceRepository;
use App\Repositories\Eloquent\SiteSettingRepository;
use Illuminate\Support\ServiceProvider;

class CmsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        ServiceRepositoryInterface::class     => ServiceRepository::class,
        SiteSettingRepositoryInterface::class => SiteSettingRepository::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(base_path('config/cms.php'), 'cms');
    }
}
