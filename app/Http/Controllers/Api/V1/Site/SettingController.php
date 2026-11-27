<?php

namespace App\Http\Controllers\Api\V1\Site;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\Cms\SiteSettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    use ApiResponse;

    public function __invoke(SiteSettingService $settings): JsonResponse
    {
        return $this->success($settings->all());
    }
}
