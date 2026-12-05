<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'phone_number' => 'required',
                'password' => 'required',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        $validated['phone_number'] = '+251' . substr($validated['phone_number'], 1);

        if (!Auth::attempt($validated)) {
            return response()->json(['message' => 'Invalid Credentials'], 401);
        }

        $user = User::where('phone_number', $validated['phone_number'])->first();

        if (!$user->is_active) {
            Auth::logout();
            return response()->json(['message' => 'Your account has been deactivated.'], 403);
        }

        if ($user->company_id) {
            $company = $user->company;
            if ($company && !$company->is_active) {
                Auth::logout();
                return response()->json(['message' => 'Your organization has been suspended.'], 403);
            }
        }

        $user->last_login = now();
        $user->save();

        $token = $user->createToken('api_token')->plainTextToken;

        $response = [
            'access_token' => $token,
            'role' => $user->role,
            'permissions' => $user->permissions(),
            'user' => $user,
        ];

        if ($user->company_id && !$user->isSuperAdmin()) {
            $response['company'] = $user->company->only(['id', 'name', 'phone']);
            $response['branches'] = $user->isCenterAdmin()
                ? $user->company->branches()->select('id', 'name', 'code', 'is_active')->get()
                : $user->branches()->select('branches.id', 'name', 'code', 'is_active')->get();
        }

        return response()->json($response, 201);
    }

    public function register(Request $request): JsonResponse
    {
        try {
            $fields = $request->validate([
                'first_name' => 'required|max:100',
                'last_name' => 'required|max:100',
                'phone_number' => 'required|unique:users,phone_number',
                'password' => 'required|min:6',
                'company_name' => 'nullable|string|max:200',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        $fields['phone_number'] = '+251' . substr($fields['phone_number'], 1);
        $fields['password'] = Hash::make($request->password);

        $user = DB::transaction(function () use ($fields, $request) {
            $companyName = $fields['company_name'] ?? null;

            $company = Company::create([
                'name'      => $companyName ?: ($fields['first_name'] . ' ' . $fields['last_name']),
                'phone'     => $fields['phone_number'],
                'is_active' => true,
            ]);

            $branch = Branch::create([
                'company_id'    => $company->id,
                'name'          => $company->name,
                'code'          => 'MAIN',
                'phone'         => $fields['phone_number'],
                'sms_sender_id' => 'YeneMekina',
            ]);

            $user = User::create([
                'first_name'   => $fields['first_name'],
                'last_name'    => $fields['last_name'],
                'phone_number' => $fields['phone_number'],
                'password'     => $fields['password'],
                'company_id'   => $company->id,
                'company_name' => $companyName,
                'role'         => 'center_admin',
                'is_active'    => true,
            ]);

            $user->branches()->attach($branch->id);

            if ($request->hasFile('bolo_ads')) {
                $avatar = $request->file('bolo_ads');
                $adsName = 'bolo_ads_' . $user->first_name . '_' . time() . '.' . $avatar->extension();
                $avatar->storeAs('public/bolo_adss', $adsName);
                $user->bolo_ads = $adsName;
                $user->save();
            }

            $user->assignRole('Bolo');

            return $user;
        });

        $this->sendOtp($fields['phone_number']);

        return response()->json(['message' => 'User created'], 201);
    }

    public function validateOtp(Request $request): JsonResponse
    {
        $phoneNumber = '+251' . substr($request->phone_number, 1);
        $providedOtp = $request->otp;

        $user = User::where('phone_number', $phoneNumber)->first();

        if ($user && $user->otp && $user->otp_timestamp) {
            if ($providedOtp === $user->otp) {
                $currentTimestamp = time();
                $expirationTimestamp = $user->otp_timestamp + (30 * 60);

                if ($currentTimestamp <= $expirationTimestamp) {
                    $user->otp = null;
                    $user->otp_timestamp = null;
                    $user->save();

                    $token = $user->createToken('api_token')->plainTextToken;

                    return response()->json([
                        'access_token' => $token,
                        'user' => $user,
                    ]);
                }

                return response()->json(['message' => 'expired OTP'], 400);
            }
        }

        return response()->json(['message' => 'Invalid OTP'], 400);
    }

    public function forgotPassword(Request $request, string $phone_number): JsonResponse
    {
        $phone_number = '+251' . substr($phone_number, 1);
        $user = User::where('phone_number', $phone_number)->first();

        if (!$user) {
            return response()->json(['error' => 'User does not exist'], 404);
        }

        $this->sendOtp($phone_number);

        return response()->json(['message' => 'user exist']);
    }

    public function updatePassword(Request $request, string $phone_number): JsonResponse
    {
        try {
            $request->validate(['password' => 'required|min:6']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }

        $phoneNumber = '+251' . substr($phone_number, 1);
        $user = User::where('phone_number', $phoneNumber)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['message' => 'Password updated successfully']);
    }

    public function me(Request $request): JsonResponse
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

    private function sendOtp(string $phoneNumber): void
    {
        $token = config('services.afromessage.api_key');
        $userId = config('services.afromessage.user_id');

        if (!$token || !$userId) {
            return;
        }

        try {
            $client = new Client();
            $response = $client->get('https://api.afromessage.com/api/challenge', [
                'headers' => ['Authorization' => 'Bearer ' . $token],
                'query' => [
                    'from' => $userId,
                    'sender' => 'Tewos',
                    'to' => $phoneNumber,
                    'pr' => 'Verification Code',
                    'ps' => '',
                    'sb' => '4',
                    'sa' => '4',
                    'ttl' => '0',
                    'len' => '4',
                    't' => '0',
                    'callback' => '',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (($data['acknowledge'] ?? null) === 'success') {
                $user = User::where('phone_number', $phoneNumber)->first();
                if ($user) {
                    $user->otp = $data['response']['code'];
                    $user->otp_timestamp = time();
                    $user->save();
                }
            }
        } catch (RequestException $e) {
            // OTP sending failed silently
        }
    }
}
