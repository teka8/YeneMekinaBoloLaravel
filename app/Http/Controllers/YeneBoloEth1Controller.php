<?php

namespace App\Http\Controllers;

use App\Http\Resources\YeneBoloEth1Resource;
use App\Models\CustomerContact;
use App\Models\SmsLog;
use App\Models\User;
use App\Models\YeneBoloEth1;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class YeneBoloEth1Controller extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'customer_name' => 'required',
            'plate_number' => 'required',
            'phone_number' => 'required',
            'inspect_date' => 'required|date',
        ]);

        try {
            $phone_number = $this->normalizePhone($request->phone_number);

            $existingRecord = YeneBoloEth1::where('user_id', $user->id)
                ->where('plate_number', $request->plate_number)
                ->first();

            if ($existingRecord) {
                $existingRecord->update([
                    'customer_name' => $request->customer_name,
                    'phone_number' => $phone_number,
                    'inspect_date' => $request->inspect_date,
                ]);

                return response()->json(['message' => 'YeneBoloEth1 updated successfully', 'data' => $existingRecord]);
            }

            $newRecord = YeneBoloEth1::create([
                'user_id' => $user->id,
                'customer_name' => $request->customer_name,
                'plate_number' => $request->plate_number,
                'phone_number' => $phone_number,
                'inspect_date' => $request->inspect_date,
            ]);

            return response()->json(['message' => 'YeneBoloEth1 created successfully', 'data' => $newRecord]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error creating or updating YeneBoloEth1', 'error' => $e->getMessage()], 500);
        }
    }

    public function store2(Request $request): JsonResponse
    {
        $request->validate([
            'customer_name' => 'required',
            'plate_number' => 'required',
            'phone_number' => 'required',
            'inspect_date' => 'required|date',
        ]);

        try {
            $phone_number = $this->normalizePhone($request->phone_number);

            $existingRecord = YeneBoloEth1::where('user_id', $request->user_id)
                ->where('plate_number', $request->plate_number)
                ->first();

            if ($existingRecord) {
                $existingRecord->update([
                    'customer_name' => $request->customer_name,
                    'phone_number' => $phone_number,
                    'inspect_date' => $request->inspect_date,
                ]);

                return response()->json(['message' => 'YeneBoloEth1 updated successfully', 'data' => $existingRecord]);
            }

            $newRecord = YeneBoloEth1::create([
                'user_id' => $request->user_id,
                'customer_name' => $request->customer_name,
                'plate_number' => $request->plate_number,
                'phone_number' => $phone_number,
                'inspect_date' => $request->inspect_date,
            ]);

            return response()->json(['message' => 'YeneBoloEth1 created successfully', 'data' => $newRecord]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error creating or updating YeneBoloEth1', 'error' => $e->getMessage()], 500);
        }
    }

    public function edit(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'customer_name' => 'required',
            'plate_number' => 'required',
            'phone_number' => 'required',
            'inspect_date' => 'required|date',
        ]);

        try {
            $yeneBoloEth1 = YeneBoloEth1::findOrFail($id);

            $yeneBoloEth1->update([
                'customer_name' => $request->customer_name,
                'plate_number' => $request->plate_number,
                'phone_number' => $request->phone_number,
                'inspect_date' => $request->inspect_date,
            ]);

            return response()->json(['message' => 'updated successfully', 'data' => $yeneBoloEth1]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error updating YeneBoloEth1', 'error' => $e->getMessage()], 500);
        }
    }

    public function delete(int $id): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        try {
            $yeneBoloEth1 = YeneBoloEth1::findOrFail($id);
            $yeneBoloEth1->delete();

            return response()->json(['message' => 'deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error deleting YeneBoloEth1', 'error' => $e->getMessage()], 500);
        }
    }

    public function sendSms(): JsonResponse
    {
        $today = Carbon::today('Africa/Addis_Ababa');
        $cutoffDate = $today->copy()->subDays(345)->toDateString();

        $vehicles = YeneBoloEth1::whereDate('inspect_date', '=', $cutoffDate)
            ->where('sms_count', 0)
            ->get();

        if ($vehicles->isEmpty()) {
            return response()->json(['message' => 'No vehicles need a 20-day reminder']);
        }

        $successful = 0;
        $failed = 0;

        foreach ($vehicles as $vehicle) {
            $daysRemaining = $this->daysUntilExpiry($vehicle->inspect_date);

            if ($daysRemaining !== 20) {
                continue;
            }

            try {
                $this->sendSmsMessage(
                    $vehicle->phone_number,
                    $vehicle->customer_name,
                    $vehicle->user->company_name,
                    $vehicle->plate_number,
                    $vehicle->user->phone_number,
                    $daysRemaining
                );

                $vehicle->update([
                    'sms_count' => 1,
                    'sms_sent_date' => $today->toDateString(),
                ]);

                $successful++;
            } catch (\Throwable $e) {
                Log::error("SMS failure ({$vehicle->phone_number}): {$e->getMessage()}");
                $failed++;
            }
        }

        return response()->json([
            'message' => '20-day SMS reminder run completed',
            'successful_sends' => $successful,
            'failed_sends' => $failed,
        ]);
    }

    public function smsReport(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated user'], 401);
        }

        $today = Carbon::now()->toDateString();
        $user_id = $user->id;

        return response()->json([
            'daily_sent_sms' => YeneBoloEth1::whereDate('sms_sent_date', $today)->where('user_id', $user_id)->count(),
            'monthly_sent_sms' => YeneBoloEth1::whereYear('sms_sent_date', Carbon::now()->year)->whereMonth('sms_sent_date', Carbon::now()->month)->where('user_id', $user_id)->count(),
            'yearly_sent_sms' => YeneBoloEth1::whereYear('sms_sent_date', Carbon::now()->year)->where('user_id', $user_id)->count(),
            'total_sms' => YeneBoloEth1::whereNotNull('sms_sent_date')->where('user_id', $user_id)->count(),
            'daily_new' => YeneBoloEth1::whereDate('inspect_date', $today)->where('user_id', $user_id)->count(),
            'monthly_new' => YeneBoloEth1::whereYear('inspect_date', Carbon::now()->year)->whereMonth('inspect_date', Carbon::now()->month)->where('user_id', $user_id)->count(),
            'yearly_new' => YeneBoloEth1::whereYear('inspect_date', Carbon::now()->year)->where('user_id', $user_id)->count(),
            'total_new' => YeneBoloEth1::where('user_id', $user_id)->count(),
        ]);
    }

    public function customerReport(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $user_id = auth()->user()->id;

        return response()->json([
            'daily_new' => YeneBoloEth1::whereDate('inspect_date', $today)->where('user_id', $user_id)->count(),
            'monthly_new' => YeneBoloEth1::whereYear('inspect_date', $today->year)->whereMonth('inspect_date', $today->month)->where('user_id', $user_id)->count(),
            'yearly_new' => YeneBoloEth1::whereYear('inspect_date', $today->year)->where('user_id', $user_id)->count(),
            'total_new' => YeneBoloEth1::where('user_id', $user_id)->count(),
        ]);
    }

    public function getDailyCustomers(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $data = YeneBoloEth1::whereDate('inspect_date', $today)
            ->where('user_id', auth()->user()->id)
            ->orderBy('inspect_date', 'desc')
            ->paginate(10);

        return response()->json([
            'count' => $data->total(),
            'next' => $data->nextPageUrl(),
            'previous' => $data->previousPageUrl(),
            'results' => YeneBoloEth1Resource::collection($data),
        ]);
    }

    public function getMonthlyCustomers(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $data = YeneBoloEth1::whereYear('inspect_date', $today->year)
            ->whereMonth('inspect_date', $today->month)
            ->where('user_id', auth()->user()->id)
            ->orderBy('inspect_date', 'desc')
            ->paginate(10);

        return response()->json([
            'count' => $data->total(),
            'next' => $data->nextPageUrl(),
            'previous' => $data->previousPageUrl(),
            'results' => YeneBoloEth1Resource::collection($data),
        ]);
    }

    public function getYearlyCustomers(Request $request): JsonResponse
    {
        $today = Carbon::today();
        $data = YeneBoloEth1::whereYear('inspect_date', $today->year)
            ->where('user_id', auth()->user()->id)
            ->orderBy('inspect_date', 'desc')
            ->paginate(10);

        return response()->json([
            'count' => $data->total(),
            'next' => $data->nextPageUrl(),
            'previous' => $data->previousPageUrl(),
            'results' => YeneBoloEth1Resource::collection($data),
        ]);
    }

    public function getAlltimeCustomers(Request $request): JsonResponse
    {
        $query = YeneBoloEth1::where('user_id', auth()->user()->id);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%");
            });
        }

        if ($filter = $request->query('filter')) {
            $today = Carbon::today();
            if ($filter === 'due_soon') {
                // Expiry within next 30 days, checking up to 5 annual cycles
                $query->where(function ($q) use ($today) {
                    for ($y = 1; $y <= 5; $y++) {
                        $from = $today->copy()->subYears($y)->toDateString();
                        $to = $today->copy()->subYears($y)->addDays(30)->toDateString();
                        $q->orWhereBetween('inspect_date', [$from, $to]);
                    }
                });
            } elseif ($filter === 'expired') {
                // Expired within the last 90 days of any annual cycle
                $query->where(function ($q) use ($today) {
                    for ($y = 1; $y <= 5; $y++) {
                        $end = $today->copy()->subYears($y)->toDateString();
                        $start = $today->copy()->subYears($y)->subDays(90)->toDateString();
                        $q->orWhere(function ($inner) use ($start, $end) {
                            $inner->where('inspect_date', '>=', $start)
                                  ->where('inspect_date', '<', $end);
                        });
                    }
                });
            } elseif ($filter === 'called') {
                $query->whereIn('id', function ($q) {
                    $q->select('customer_id')->from('customer_contacts');
                });
            }
        }

        $data = $query->orderBy('inspect_date', 'desc')->paginate(20);

        return response()->json([
            'count' => $data->total(),
            'next' => $data->nextPageUrl(),
            'previous' => $data->previousPageUrl(),
            'results' => YeneBoloEth1Resource::collection($data),
        ]);
    }

    public function getCustomerReport(Request $request): JsonResponse
    {
        $user = auth()->user();
        $today = Carbon::today();
        $param = $request->query('report');

        $query = match ($param) {
            'daily-customers' => YeneBoloEth1::whereDate('inspect_date', $today)->where('user_id', $user->id),
            'monthly-customers' => YeneBoloEth1::whereYear('inspect_date', $today->year)->whereMonth('inspect_date', $today->month)->where('user_id', $user->id),
            'yearly-customers' => YeneBoloEth1::whereYear('inspect_date', $today->year)->where('user_id', $user->id),
            default => YeneBoloEth1::where('user_id', $user->id),
        };

        $data = $query->orderBy('inspect_date', 'desc')->paginate(10);

        return response()->json([
            'count' => $data->total(),
            'next' => $data->nextPageUrl(),
            'previous' => $data->previousPageUrl(),
            'results' => YeneBoloEth1Resource::collection($data),
        ]);
    }

    // --- Admin endpoints ---

    public function adminReports(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $today = Carbon::now()->toDateString();

        return Response::json([
            'daily_sent_sms' => YeneBoloEth1::whereDate('sms_sent_date', $today)->count(),
            'monthly_sent_sms' => YeneBoloEth1::whereYear('sms_sent_date', Carbon::now()->year)->whereMonth('sms_sent_date', Carbon::now()->month)->count(),
            'yearly_sent_sms' => YeneBoloEth1::whereYear('sms_sent_date', Carbon::now()->year)->count(),
            'total_sms' => YeneBoloEth1::whereNotNull('sms_sent_date')->count(),
            'daily_new' => YeneBoloEth1::whereDate('inspect_date', $today)->count(),
            'monthly_new' => YeneBoloEth1::whereYear('inspect_date', Carbon::now()->year)->whereMonth('inspect_date', Carbon::now()->month)->count(),
            'yearly_new' => YeneBoloEth1::whereYear('inspect_date', Carbon::now()->year)->count(),
            'total_new' => YeneBoloEth1::count(),
        ]);
    }

    public function adminDailyList(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereDate('inspect_date', Carbon::now()->toDateString())
            ->orderBy('inspect_date', 'desc')
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        return Response::json($data);
    }

    public function adminMonthlyList(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $today = Carbon::now();
        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereYear('inspect_date', $today->year)
            ->whereMonth('inspect_date', $today->month)
            ->orderBy('inspect_date', 'desc')
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        return Response::json($data);
    }

    public function adminYearlyList(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereYear('inspect_date', Carbon::now()->year)
            ->orderBy('inspect_date', 'desc')
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        return Response::json($data);
    }

    public function adminTotalList(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->orderBy('inspect_date', 'desc')
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        return Response::json($data);
    }

    public function detail_dailysmsreport(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereDate('sms_sent_date', Carbon::now()->toDateString())
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        $data->each(fn ($item) => $item->remaining_days = $this->getDaysRemaining($item->inspect_date));

        return response()->json(['daily_sms_count' => $data]);
    }

    public function detail_monthlysmsreport(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereMonth('sms_sent_date', Carbon::now()->month)
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        $data->each(fn ($item) => $item->remaining_days = $this->getDaysRemaining($item->inspect_date));

        return response()->json(['monthly_sms_count' => $data]);
    }

    public function detail_yearlysmsreport(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereYear('yene_bolo_eth1s.sms_sent_date', Carbon::now()->year)
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        $data->each(fn ($item) => $item->remaining_days = $this->getDaysRemaining($item->inspect_date));

        return response()->json(['yearly_sms_count' => $data]);
    }

    public function detail_totalsmsreport(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Access denied'], 403);
        }

        $data = YeneBoloEth1::join('users', 'yene_bolo_eth1s.user_id', '=', 'users.id')
            ->whereNotNull('yene_bolo_eth1s.sms_sent_date')
            ->orderBy('yene_bolo_eth1s.id', 'desc')
            ->select('yene_bolo_eth1s.*', 'users.company_name')
            ->paginate(10);

        $data->each(fn ($item) => $item->remaining_days = $this->getDaysRemaining($item->inspect_date));

        return response()->json(['total_sms_count' => $data]);
    }

    public function alluser(Request $request): JsonResponse
    {
        if (!Auth::user()?->hasRole('Admin')) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json(User::all());
    }

    // --- SMS Logs ---

    public function createSmsLog(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => 'required|integer|exists:yene_bolo_eth1s,id',
            'cycle_key' => 'required|date',
            'phone_number' => 'required|string|max:20',
            'message' => 'required|string',
            'segments' => 'required|integer|min:1',
            'status' => 'required|in:queued,sending,sent,delivered,failed,cancelled',
        ]);

        $log = SmsLog::create([
            'customer_id' => $request->customer_id,
            'cycle_key' => $request->cycle_key,
            'phone_number' => $request->phone_number,
            'message' => $request->message,
            'segments' => $request->segments,
            'status' => $request->status,
            'sent_by' => auth()->id(),
            'queued_at' => now(),
        ]);

        return response()->json(['sms_log' => $log]);
    }

    public function updateSmsLog(Request $request, int $id): JsonResponse
    {
        $log = SmsLog::where('sent_by', auth()->id())->findOrFail($id);

        $request->validate([
            'status' => 'sometimes|in:queued,sending,sent,delivered,failed,cancelled',
            'attempts' => 'sometimes|integer',
            'sent_at' => 'sometimes|nullable|date',
            'delivered_at' => 'sometimes|nullable|date',
            'error_code' => 'sometimes|nullable|string|max:50',
            'error_message' => 'sometimes|nullable|string|max:500',
        ]);

        $log->update($request->only([
            'status', 'attempts', 'sent_at', 'delivered_at', 'error_code', 'error_message',
        ]));

        return response()->json(['sms_log' => $log->fresh()]);
    }

    public function getSmsLogs(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $query = SmsLog::where('sent_by', $userId);

        if ($customerIds = $request->query('customer_ids')) {
            $ids = array_map('intval', explode(',', $customerIds));
            $query->whereIn('customer_id', $ids);
        }
        if ($cycleKey = $request->query('cycle_key')) {
            $query->where('cycle_key', $cycleKey);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json([
            'sms_logs' => $query->orderBy('created_at', 'desc')->limit(500)->get(),
        ]);
    }

    public function getSmsStats(Request $request): JsonResponse
    {
        $userId = auth()->id();
        $today = Carbon::today();
        $sentOrDelivered = ['sent', 'delivered'];

        return response()->json([
            'daily_sms' => SmsLog::where('sent_by', $userId)
                ->whereIn('status', $sentOrDelivered)
                ->whereDate('sent_at', $today)
                ->count(),
            'monthly_sms' => SmsLog::where('sent_by', $userId)
                ->whereIn('status', $sentOrDelivered)
                ->whereYear('sent_at', $today->year)
                ->whereMonth('sent_at', $today->month)
                ->count(),
            'total_sms' => SmsLog::where('sent_by', $userId)
                ->whereIn('status', $sentOrDelivered)
                ->count(),
        ]);
    }

    // --- Private helpers ---

    private function normalizePhone(string $phone): string
    {
        if (str_starts_with($phone, '9') || str_starts_with($phone, '7')) {
            return '0' . $phone;
        }
        if (str_starts_with($phone, '+251')) {
            return '0' . substr($phone, 4);
        }
        return $phone;
    }

    private function daysUntilExpiry(string $inspectDate): int
    {
        $expiry = Carbon::parse($inspectDate)->addYear();
        $today = Carbon::today('Africa/Addis_Ababa');
        return $today->diffInDays($expiry);
    }

    private function getDaysRemaining($inspectDate): ?int
    {
        if (!$inspectDate) {
            return null;
        }

        $currentDate = Carbon::now()->toDateString();
        $expireDate = Carbon::parse($inspectDate)->addDays(365)->toDateString();

        if ($expireDate < $currentDate) {
            return 0;
        }

        return Carbon::parse($expireDate)->diffInDays($currentDate);
    }

    private function sendSmsMessage(
        string $phoneNumber,
        string $customerName,
        string $companyName,
        string $plateNumber,
        string $boloPhoneNumber,
        int $daysRemaining,
    ): void {
        $token = config('services.afromessage.api_key');
        $userId = config('services.afromessage.user_id');

        $msg = "ውድ {$customerName} ሰሌዳ {$plateNumber} ተሽከርካሪዎ "
            . "ቦሎ ለማድርግ {$daysRemaining} ቀን ስለቀረው "
            . "እባክዎ ወደ {$companyName} በመሄድ ቦሎ ያድርጉ "
            . "ለበለተ መረጃ {$boloPhoneNumber}";

        $client = new Client();
        $response = $client->get('https://api.afromessage.com/api/send', [
            'headers' => ['Authorization' => 'Bearer ' . $token],
            'query' => [
                'from' => $userId,
                'sender' => 'Tewos',
                'to' => $phoneNumber,
                'message' => $msg,
                'template' => 0,
                'callback' => '',
            ],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);

        if (($data['acknowledge'] ?? null) !== 'success') {
            throw new \RuntimeException('AfroMessage acknowledged failure: ' . json_encode($data));
        }
    }

    // ── Customer Contact Tracking ──

    public function logContact(Request $request): JsonResponse
    {
        $request->validate([
            'customer_id' => 'required|integer|exists:yene_bolo_eth1s,id',
            'status' => 'required|in:no_answer,will_come,inspected,other_center,wrong_number',
            'expected_visit_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $contact = CustomerContact::create([
            'customer_id' => $request->customer_id,
            'contacted_by' => auth()->id(),
            'status' => $request->status,
            'expected_visit_date' => $request->expected_visit_date,
            'notes' => $request->notes,
            'contacted_at' => now(),
        ]);

        return response()->json([
            'message' => 'Contact logged',
            'contact' => $contact,
        ]);
    }

    public function getContacts(Request $request): JsonResponse
    {
        $user = auth()->user();

        $customerIds = $request->query('customer_ids');
        if (!$customerIds) {
            return response()->json(['contacts' => []]);
        }

        $ids = array_map('intval', explode(',', $customerIds));

        // Latest contact per customer (only for customers owned by this user)
        $ownedIds = YeneBoloEth1::where('user_id', $user->id)
            ->whereIn('id', $ids)
            ->pluck('id');

        $contacts = CustomerContact::whereIn('customer_id', $ownedIds)
            ->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')
                  ->from('customer_contacts')
                  ->groupBy('customer_id');
            })
            ->get()
            ->map(function ($c) {
                return [
                    'customer_id' => $c->customer_id,
                    'status' => $c->status,
                    'contacted_by' => $c->contacted_by,
                    'contacted_at' => $c->contacted_at->toIso8601String(),
                    'expected_visit_date' => $c->expected_visit_date?->toDateString(),
                    'attempt_count' => CustomerContact::where('customer_id', $c->customer_id)
                        ->where('status', 'no_answer')
                        ->count(),
                ];
            });

        return response()->json(['contacts' => $contacts]);
    }
}
