<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CompanySettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $branches = $user->isCenterAdmin()
            ? Branch::where('company_id', $user->company_id)->get()
            : $user->branches;

        return response()->json(['branches' => $branches]);
    }

    public function updateBranch(Request $request, int $branchId): JsonResponse
    {
        $user = $request->user();

        $branch = Branch::where('company_id', $user->company_id)->findOrFail($branchId);

        if (!$user->isCenterAdmin()) {
            $hasBranch = $user->branches()->where('branches.id', $branchId)->exists();
            if (!$hasBranch) {
                return response()->json(['message' => 'You do not have access to this branch.'], 403);
            }
        }

        $old = $branch->only([
            'sms_sender_id', 'sms_template_en', 'sms_template_am',
            'auto_reminder_lead_days', 'auto_send_daily_batch',
        ]);

        $request->validate([
            'sms_sender_id' => 'sometimes|nullable|string|max:50',
            'sms_template_en' => 'sometimes|nullable|string|max:500',
            'sms_template_am' => 'sometimes|nullable|string|max:500',
            'auto_reminder_lead_days' => 'sometimes|nullable|integer|min:1|max:90',
            'auto_send_daily_batch' => 'sometimes|boolean',
        ]);

        $branch->update($request->only([
            'sms_sender_id', 'sms_template_en', 'sms_template_am',
            'auto_reminder_lead_days', 'auto_send_daily_batch',
        ]));

        AuditLog::record('settings.updated', $branch, $old, $branch->only([
            'sms_sender_id', 'sms_template_en', 'sms_template_am',
            'auto_reminder_lead_days', 'auto_send_daily_batch',
        ]), $branchId);

        return response()->json($branch);
    }

    public function updateBranchIdentity(Request $request, int $branchId): JsonResponse
    {
        $user = $request->user();
        $branch = Branch::where('company_id', $user->company_id)->findOrFail($branchId);

        $old = $branch->only(['name', 'phone', 'location', 'license', 'tin']);

        $request->validate([
            'name' => 'sometimes|string|max:200',
            'phone' => 'sometimes|nullable|string|max:20',
            'location' => 'sometimes|nullable|string|max:300',
            'license' => 'sometimes|nullable|string|max:100',
            'tin' => 'sometimes|nullable|string|max:50',
        ]);

        $branch->update($request->only(['name', 'phone', 'location', 'license', 'tin']));

        AuditLog::record('identity.updated', $branch, $old, $branch->only(['name', 'phone', 'location', 'license', 'tin']), $branchId);

        return response()->json($branch);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        $response = [
            'user' => $user,
            'role' => $user->role,
            'permissions' => $user->permissions(),
        ];

        if ($user->company_id && !$user->isSuperAdmin()) {
            $response['company'] = $user->company->only(['id', 'name', 'phone']);
            $response['branches'] = $user->isCenterAdmin()
                ? $user->company->branches()->select('id', 'name', 'code', 'is_active')->get()
                : $user->branches()->select('branches.id', 'name', 'code', 'is_active')->get();
        }

        return response()->json($response);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->update($request->only([
            'first_name',
            'last_name',
        ]));

        return response()->json($user->fresh());
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Password changed successfully.',
        ]);
    }
}
