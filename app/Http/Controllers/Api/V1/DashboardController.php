<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'users_count' => User::count(),
                'active_users_count' => User::where('is_active', true)->count(),
                'inactive_users_count' => User::where('is_active', false)->count(),
                'roles_count' => Role::count(),
                'permissions_count' => Permission::count(),
                'recent_users' => User::query()
                    ->select(['id', 'name', 'email', 'created_at', 'is_active'])
                    ->latest()
                    ->limit(6)
                    ->get(),
            ],
        ]);
    }
}
