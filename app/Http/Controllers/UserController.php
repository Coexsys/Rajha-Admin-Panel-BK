<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CxsUser as User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class UserController extends Controller
{
    /**
     * Get paginated list of users with filters
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = User::query();

            // Apply filters
            $this->applyFilters($query, $request);

            // Get pagination parameters
            $perPage = $request->get('per_page', 10);
            $perPage = min($perPage, 100); // Limit max per page to 100

            // Apply sorting
            $sortBy = $request->get('sort_by', 'creation_date');
            $sortOrder = $request->get('sort_order', 'desc');
            
            // Validate sort fields to prevent SQL injection
            $allowedSortFields = ['email', 'company_name', 'user_role', 'user_type', 'creation_date'];
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortOrder);
            } else {
                $query->orderBy('creation_date', 'desc');
            }

            // Get paginated results
            $users = $query->select([
                'id',
                'email',
                'company_name',
                'user_role',
                'user_type',
                'creation_date'
            ])->where('user_status', 'Active')->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $users->items(),
                'total' => $users->total(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch users',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Export all users data for CSV/Excel download
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function export(Request $request): JsonResponse
    {
        try {
            $query = User::query();

            // Apply the same filters as index method
            $this->applyFilters($query, $request);

            // Get all matching records (no pagination for export)
            $users = $query->select([
                'id',
                'email',
                'company_name',
                'user_role',
                'user_type',
                'creation_date'
            ])->orderBy('creation_date', 'desc')
              ->limit(10000) // Safety limit for exports
              ->get();

            return response()->json($users);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to export users',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get user statistics
     *
     * @return JsonResponse
     */
    public function stats(): JsonResponse
    {
        try {
            $totalUsers = User::count();
            $usersByuser_role = User::select('user_role')
                ->selectRaw('count(*) as count')
                ->groupBy('user_role')
                ->get();
            
            $usersByuser_type = User::select('user_type')
                ->selectRaw('count(*) as count')
                ->groupBy('user_type')
                ->get();

            $recentUsers = User::where('creation_date', '>=', Carbon::now()->subDays(30))->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'total_users' => $totalUsers,
                    'users_by_user_role' => $usersByuser_role,
                    'users_by_user_type' => $usersByuser_type,
                    'recent_users_30_days' => $recentUsers
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user statistics',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Apply filters to the user query
     *
     * @param Builder $query
     * @param Request $request
     * @return void
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        // Filter by email
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->get('email') . '%');
        }

        // Filter by company name
        if ($request->filled('company_name')) {
            $query->where('company_name', 'like', '%' . $request->get('company_name') . '%');
        }

        // Filter by user_role
        if ($request->filled('user_role')) {
            $query->where('user_role', $request->get('user_role'));
        }

        // Filter by user_type
        if ($request->filled('user_type')) {
            $query->where('user_type', $request->get('user_type'));
        }

        // Filter by date range
        if ($request->filled('date_from') && $request->filled('date_to')) {
            try {
                $dateFrom = Carbon::parse($request->get('date_from'))->startOfDay();
                $dateTo = Carbon::parse($request->get('date_to'))->endOfDay();
                $query->whereBetween('creation_date', [$dateFrom, $dateTo]);
            } catch (\Exception $e) {
                // Invalid date format, skip date filtering
            }
        }

        // Filter by single date
        if ($request->filled('date') && !$request->filled('date_from')) {
            try {
                $date = Carbon::parse($request->get('date'));
                $query->whereDate('creation_date', $date);
            } catch (\Exception $e) {
                // Invalid date format, skip date filtering
            }
        }

        // Filter by status if you have a status field
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Search across multiple fields
        if ($request->filled('search')) {
            $searchTerm = $request->get('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('email', 'like', '%' . $searchTerm . '%')
                  ->orWhere('company_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('user_role', 'like', '%' . $searchTerm . '%')
                  ->orWhere('user_type', 'like', '%' . $searchTerm . '%');
            });
        }
    }

    /**
     * Get user details by ID
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $user = User::select([
                'id',
                'email',
                'company_name',
                'user_role',
                'user_type',
                'creation_date',
                'updated_at'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $user
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user details',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Update user details
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            $validatedData = $request->validate([
                'email' => 'sometimes|email|unique:users,email,' . $id,
                'company_name' => 'sometimes|string|max:255',
                'user_role' => 'sometimes|string|in:admin,user,manager,moderator',
                'user_type' => 'sometimes|string|in:premium,basic,trial',
            ]);

            $user->update($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'data' => $user->fresh()
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Delete user
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}