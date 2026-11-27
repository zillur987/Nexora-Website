<?php

namespace App\Http\Controllers\Api\V1\Site;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicServiceResource;
use App\Services\Cms\ServiceCatalog;
use Illuminate\Http\JsonResponse;

/** Public, read-only website API. */
class ServiceController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ServiceCatalog $catalog) {}

    public function index(): JsonResponse
    {
        return $this->success(PublicServiceResource::collection($this->catalog->publicList())->resolve());
    }

    public function show(string $slug): JsonResponse
    {
        $service = $this->catalog->publicFind($slug);

        abort_if($service === null, 404, 'Service not found.');

        return $this->success(PublicServiceResource::make($service)->resolve());
    }
}
