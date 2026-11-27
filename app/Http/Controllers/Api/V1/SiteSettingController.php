<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Services\Cms\SiteSettingService;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly SiteSettingService $settings) {}

    public function index(): JsonResponse
    {
        return $this->success($this->settings->all());
    }

    public function update(UpdateSiteSettingsRequest $request, string $group): JsonResponse
    {
        return $this->success($this->settings->update($group, $request->validated()), 'Settings saved successfully.');
    }
}
