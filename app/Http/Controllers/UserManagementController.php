<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = User::where('company_id', $user->company_id)
            ->with('branches:id,name,code')
            ->select('id', 'first_name', 'last_name', 'phone_number', 'role', 'is_active', 'created_by', 'created_at');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        return response()->json(
            $query->orderBy('created_at', 'desc')->paginate(20)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone_number' => 'required|string|max:20|unique:users,phone_number',
            'password' => 'required|string|min:6',
            'role' => 'required|in:center_admin,manager,operator,viewer',
            'branch_ids' => 'required|array|min:1',
            'branch_ids.*' => 'integer|exists:branches,id',
        ]);

        $actor = $request->user();
        $this->validateRoleHierarchy($actor, $request->role);
        $this->validateBranchAccess($actor, $request->branch_ids);

        $phone = '+251' . substr($request->phone_number, 1);

        $newUser = DB::transaction(function () use ($request, $actor, $phone) {
            $newUser = User::create([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'phone_number' => $phone,
                'password' => Hash::make($request->password),
                'company_id' => $actor->company_id,
                'company_name' => $actor->company_name,
                'role' => $request->role,
                'is_active' => true,
                'created_by' => $actor->id,
            ]);

            $newUser->branches()->attach($request->branch_ids);

            AuditLog::record('user.created', $newUser, null, [
                'name' => $newUser->first_name . ' ' . $newUser->last_name,
                'role' => $newUser->role,
            ]);

            return $newUser;
        });

        return response()->json([
            'message' => 'User created successfully',
            'user' => $newUser->load('branches:id,name,code'),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = User::where('company_id', $request->user()->company_id)
            ->with('branches:id,name,code')
            ->findOrFail($id);

        return response()->json($user);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $target = User::where('company_id', $actor->company_id)->findOrFail($id);
        $old = $target->only(['first_name', 'last_name', 'role', 'is_active']);

        $request->validate([
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'role' => 'sometimes|in:center_admin,manager,operator,viewer',
            'is_active' => 'sometimes|boolean',
            'branch_ids' => 'sometimes|array|min:1',
            'branch_ids.*' => 'integer|exists:branches,id',
        ]);

        if ($request->has('role') && $request->role !== $target->role) {
            $this->validateRoleHierarchy($actor, $request->role);

            if ($target->role === 'center_admin') {
                $this->guardLastAdmin($target);
            }
        }

        if ($request->has('is_active') && !$request->is_active && $target->is_active) {
            if ($target->role === 'center_admin') {
                $this->guardLastAdmin($target);
            }
        }

        if ($request->has('branch_ids')) {
            $this->validateBranchAccess($actor, $request->branch_ids);
        }

        DB::transaction(function () use ($request, $target) {
            $target->update($request->only(['first_name', 'last_name', 'role', 'is_active']));

            if ($request->has('branch_ids')) {
                $target->branches()->sync($request->branch_ids);
            }

            if ($request->has('is_active') && !$request->is_active) {
                $target->tokens()->delete();
            }
        });

        AuditLog::record('user.updated', $target, $old, $target->only(['first_name', 'last_name', 'role', 'is_active']));

        return response()->json($target->load('branches:id,name,code'));
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $target = User::where('company_id', $actor->company_id)->findOrFail($id);

        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $target->update(['password' => Hash::make($request->password)]);
        $target->tokens()->delete();

        AuditLog::record('user.password_reset', $target);

        return response()->json(['message' => 'Password reset successfully']);
    }

    private function validateRoleHierarchy(User $actor, string $targetRole): void
    {
        $hierarchy = ['center_admin' => 0, 'manager' => 1, 'operator' => 2, 'viewer' => 3];
        $actorLevel = $hierarchy[$actor->role] ?? 99;
        $targetLevel = $hierarchy[$targetRole] ?? 99;

        if ($targetLevel <= $actorLevel) {
            abort(403, 'You cannot assign a role equal to or above your own.');
        }
    }

    private function guardLastAdmin(User $target): void
    {
        $otherActiveAdmins = User::where('company_id', $target->company_id)
            ->where('role', 'center_admin')
            ->where('is_active', true)
            ->where('id', '!=', $target->id)
            ->exists();

        if (!$otherActiveAdmins) {
            abort(422, 'Cannot demote or deactivate the last active center admin.');
        }
    }

    private function validateBranchAccess(User $actor, array $branchIds): void
    {
        if ($actor->isCenterAdmin()) {
            $validIds = $actor->company->branches()->pluck('id')->toArray();
        } else {
            $validIds = $actor->branches()->pluck('branches.id')->toArray();
        }

        $invalid = array_diff($branchIds, $validIds);
        if (!empty($invalid)) {
            abort(403, 'You do not have access to one or more specified branches.');
        }
    }
}
