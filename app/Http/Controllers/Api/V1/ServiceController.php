<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Services\Cms\ServiceCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ServiceCatalog $catalog) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);

        $page = $this->catalog->paginate($request->only(['search', 'status', 'featured', 'sort', 'direction']), $perPage)
            ->through(fn (Service $service) => ServiceResource::make($service)->resolve());

        return $this->success($page);
    }

    public function summary(): JsonResponse
    {
        return $this->success($this->catalog->summary());
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $service = $this->catalog->create($request->payload(), $request->file('image'));

        return $this->success(ServiceResource::make($service)->resolve(), 'Service created successfully.', 201);
    }

    public function show(Service $service): JsonResponse
    {
        return $this->success(ServiceResource::make($service)->resolve());
    }

    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        $service = $this->catalog->update($service, $request->payload(), $request->file('image'));

        return $this->success(ServiceResource::make($service)->resolve(), 'Service updated successfully.');
    }

    public function toggle(Service $service): JsonResponse
    {
        $service = $this->catalog->toggle($service);

        return $this->success(
            ServiceResource::make($service)->resolve(),
            $service->is_active ? 'Service is now visible on the website.' : 'Service is now hidden.'
        );
    }

    public function move(Service $service, string $direction): JsonResponse
    {
        $this->catalog->move($service, $direction);

        return $this->success(null, 'Order updated.');
    }

    public function destroy(Service $service): JsonResponse
    {
        $this->catalog->delete($service);

        return $this->success(null, 'Service deleted successfully.');
    }
}
