<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    public function index(): JsonResponse
    {
        $companies = Company::with([
                'branches:id,company_id,name,code,is_active',
                'users:id,company_id,first_name,last_name,phone_number,role,is_active',
            ])
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return response()->json($companies);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:200',
            'phone' => 'nullable|string|max:20',
            'admin_first_name' => 'required|string|max:100',
            'admin_last_name' => 'required|string|max:100',
            'admin_phone' => 'required|string|max:20|unique:users,phone_number',
            'admin_password' => 'nullable|string|min:6',
        ]);

        $password = $request->admin_password ?? Str::random(8);
        $adminPhone = '+251' . substr($request->admin_phone, 1);

        $result = DB::transaction(function () use ($request, $password, $adminPhone) {
            $company = Company::create([
                'name' => $request->name,
                'phone' => $request->phone,
            ]);

            $branch = Branch::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'name' => $request->name,
                'code' => Str::upper(Str::substr(Str::slug($request->name, ''), 0, 10)),
                'phone' => $request->phone,
                'sms_template_en' => 'Dear {customer_name}, your vehicle ({plate}) inspection is due in {days_left} days. Please visit {center_name} to renew. Thank you!',
                'sms_template_am' => 'ውድ {customer_name}፣ የተሽከርካሪዎ ({plate}) ምርመራ በ{days_left} ቀናት ውስጥ ያበቃል። እባክዎ ለማደስ ወደ {center_name} ይምጡ። እናመሰግናለን!',
            ]);

            $admin = User::create([
                'first_name' => $request->admin_first_name,
                'last_name' => $request->admin_last_name,
                'phone_number' => $adminPhone,
                'password' => Hash::make($password),
                'company_id' => $company->id,
                'company_name' => $request->name,
                'role' => 'center_admin',
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            $admin->branches()->attach($branch->id);

            AuditLog::record('created', $company, null, ['name' => $company->name]);

            return ['company' => $company, 'branch' => $branch, 'admin' => $admin];
        });

        return response()->json([
            'message' => 'Company created successfully',
            'company' => $result['company'],
            'branch' => $result['branch'],
            'admin' => [
                'id' => $result['admin']->id,
                'name' => $result['admin']->first_name . ' ' . $result['admin']->last_name,
                'phone' => $result['admin']->phone_number,
                'password' => $request->admin_password ?? $password,
            ],
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $company = Company::with(['branches', 'users:id,company_id,first_name,last_name,phone_number,role,is_active'])
            ->findOrFail($id);

        return response()->json($company);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $company = Company::findOrFail($id);
        $old = $company->only(['name', 'phone', 'is_active']);

        $request->validate([
            'name' => 'sometimes|string|max:200',
            'phone' => 'sometimes|nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
        ]);

        $company->update($request->only(['name', 'phone', 'is_active']));

        if ($request->has('is_active') && !$request->is_active) {
            DB::table('personal_access_tokens')
                ->whereIn('tokenable_id', $company->users()->pluck('id'))
                ->where('tokenable_type', User::class)
                ->delete();
            AuditLog::record('deactivated', $company, $old, $company->only(['name', 'phone', 'is_active']));
        } else {
            AuditLog::record('updated', $company, $old, $company->only(['name', 'phone', 'is_active']));
        }

        return response()->json($company);
    }

    // ── Branch Management ──

    public function storeBranch(Request $request, int $companyId): JsonResponse
    {
        Company::findOrFail($companyId);

        $request->validate([
            'name' => 'required|string|max:200',
            'code' => 'required|string|max:20|unique:branches,code,NULL,id,company_id,' . $companyId,
            'phone' => 'nullable|string|max:20',
            'location' => 'nullable|string|max:300',
            'license' => 'nullable|string|max:100',
            'tin' => 'nullable|string|max:50',
        ]);

        $branch = Branch::withoutGlobalScopes()->create([
            'company_id' => $companyId,
            'name' => $request->name,
            'code' => $request->code,
            'phone' => $request->phone,
            'location' => $request->location,
            'license' => $request->license,
            'tin' => $request->tin,
            'sms_template_en' => 'Dear {customer_name}, your vehicle ({plate}) inspection is due in {days_left} days. Please visit {center_name} to renew. Thank you!',
            'sms_template_am' => 'ውድ {customer_name}፣ የተሽከርካሪዎ ({plate}) ምርመራ በ{days_left} ቀናት ውስጥ ያበቃል። እባክዎ ለማደስ ወደ {center_name} ይምጡ። እናመሰግናለን!',
        ]);

        AuditLog::record('created', $branch, null, ['name' => $branch->name, 'code' => $branch->code]);

        return response()->json(['message' => 'Branch created', 'branch' => $branch], 201);
    }

    public function updateBranch(Request $request, int $companyId, int $branchId): JsonResponse
    {
        $branch = Branch::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->findOrFail($branchId);

        $old = $branch->toArray();

        $request->validate([
            'name' => 'sometimes|string|max:200',
            'code' => 'sometimes|string|max:20',
            'phone' => 'sometimes|nullable|string|max:20',
            'location' => 'sometimes|nullable|string|max:300',
            'license' => 'sometimes|nullable|string|max:100',
            'tin' => 'sometimes|nullable|string|max:50',
            'is_active' => 'sometimes|boolean',
        ]);

        $branch->update($request->only(['name', 'code', 'phone', 'location', 'license', 'tin', 'is_active']));

        AuditLog::record('updated', $branch, $old, $branch->toArray());

        return response()->json($branch);
    }
}
