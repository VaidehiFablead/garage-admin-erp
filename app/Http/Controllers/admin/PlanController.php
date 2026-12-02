<?php

namespace App\Http\Controllers\admin;

use App\Models\Plan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::latest()->get();

        return view('plans.planlist', compact('plans'));
    }

    public function create()
    {
        return view('plans.addplan');
    }

    public function store(Request $request)
    {
        $validated = $this->validatePlan($request);
        $featuresArray = [];
        if (!empty($validated['features'])) {
            $featuresArray = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $validated['features']))));
        }

        DB::transaction(function () use ($validated, $featuresArray) {
            $plan = Plan::create([
                'name'          => $validated['name'],
                'price'         => $validated['price']         ?? null,
                'renewal_price' => $validated['renewal_price'] ?? null,
                'total_amount'  => $validated['total_amount']  ?? null,
                'duration'      => $validated['duration'],
                'subtitle'      => $validated['subtitle']      ?? null,
                'user_limit'    => $validated['user_limit']    ?? null,
                'branch_limit'  => $validated['branch_limit']  ?? null,
                'storage_limit' => $validated['storage_limit'] ?? null,
                'is_active'     => $validated['is_active'],
                'features'      => $featuresArray,
            ]);
        });

        return redirect()->route('plans.planlist')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan)
    {
        return view('plans.editplan', compact('plan'));
    }

    public function show(Plan $plan)
    {
        return redirect()->route('plans.edit', $plan);
    }

    public function update(Request $request, Plan $plan)
    {
        $validated = $this->validatePlan($request);
        $featuresArray = [];
        if (!empty($validated['features'])) {
            $featuresArray = array_values(array_filter(array_map('trim', preg_split('/[\n,]+/', $validated['features']))));
        }

        DB::transaction(function () use ($plan, $validated, $featuresArray) {
            $updateData = $validated;
            $updateData['features'] = $featuresArray;
            $plan->update($updateData);
        });

        return redirect()->route('plans.planlist')->with('success', 'Plan updated successfully.');
    }

    public function destroy(Plan $plan)
    {
        DB::transaction(function () use ($plan) {
            $plan->delete();
        });

        return redirect()->route('plans.planlist')->with('success', 'Plan deleted successfully.');
    }

    public function myplan()
    {
        $user = auth()->user();
        $plan = $user->getActivePlan();

        if (!$plan) {
            return redirect()->route('auth.profile')->with('error', 'No active plan found.');
        }

        $tenant = tenant();
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        // Fetch latest central admin subscription details if available
        $subDetails = null;
        try {
            $adminService = app(\App\Services\AdminProductService::class);
            $subDetails = $adminService->getSubscriptionDetails($user->email, request()->getHost());
        } catch (\Throwable $e) {}

        $sourceData = (!empty($subDetails['current_subscription'])) 
            ? $subDetails['current_subscription'] 
            : ($tenant ?: []);

        // Sync latest validated subscription dates & GST details into local Plan model
        if (!empty($sourceData) && $plan) {
            $tenantExpiry = !empty($sourceData['expiry_date']) ? \Carbon\Carbon::parse($sourceData['expiry_date'])->format('Y-m-d') : null;
            $tenantStart = !empty($sourceData['start_date']) ? \Carbon\Carbon::parse($sourceData['start_date'])->format('Y-m-d') : null;
            
            $currentEndDate = $plan->end_date ? ($plan->end_date instanceof \Carbon\Carbon ? $plan->end_date->format('Y-m-d') : substr((string)$plan->end_date, 0, 10)) : null;
            $currentStartDate = $plan->start_date ? ($plan->start_date instanceof \Carbon\Carbon ? $plan->start_date->format('Y-m-d') : substr((string)$plan->start_date, 0, 10)) : null;

            $needsUpdate = false;
            $updateData = [];

            if ($tenantExpiry && $currentEndDate !== $tenantExpiry) {
                $updateData['end_date'] = $tenantExpiry;
                $needsUpdate = true;
            }
            if ($tenantStart && $currentStartDate !== $tenantStart) {
                $updateData['start_date'] = $tenantStart;
                $needsUpdate = true;
            }
            if (!empty($sourceData['billing_cycle']) && $plan->duration !== (str_contains(strtolower($sourceData['billing_cycle']), 'month') ? 'month' : 'year')) {
                $updateData['duration'] = str_contains(strtolower($sourceData['billing_cycle']), 'month') ? 'month' : 'year';
                $needsUpdate = true;
            }

            $tenantUserLimit = $sourceData['user_limit'] ?? ($sourceData['max_user'] ?? ($sourceData['staff_limit'] ?? null));
            $tenantBranchLimit = $sourceData['branch_limit'] ?? ($sourceData['max_branch'] ?? null);

            if ($tenantUserLimit !== null && (int)$plan->user_limit !== (int)$tenantUserLimit) {
                $updateData['user_limit'] = (int)$tenantUserLimit;
                $needsUpdate = true;
            }
            if ($tenantBranchLimit !== null && (int)$plan->branch_limit !== (int)$tenantBranchLimit) {
                $updateData['branch_limit'] = (int)$tenantBranchLimit;
                $needsUpdate = true;
            }

            // Sync total_amount and GST details from Central Admin (both With GST and Without GST)
            $isSourceWithGst = false;
            if (isset($sourceData['is_gst'])) {
                $rawGst = $sourceData['is_gst'];
                $isSourceWithGst = ($rawGst === 1 || $rawGst === true || $rawGst === '1' || strtolower((string)$rawGst) === 'true' || strtolower((string)$rawGst) === 'withgst');
            } elseif (!empty($sourceData['gst_type'])) {
                $isSourceWithGst = (strtolower(str_replace('_', '', (string)$sourceData['gst_type'])) === 'withgst');
            }

            $sourceGstType = $isSourceWithGst ? 'withGst' : 'withoutGst';
            $sourceGstRate = $isSourceWithGst ? (float)($sourceData['gst_rate'] ?? ($sourceData['gst_percentage'] ?? 0)) : 0.0;
            $sourceTaxAmount = $isSourceWithGst ? (float)($sourceData['tax_amount'] ?? ($sourceData['gst_amount'] ?? 0)) : 0.0;
            $sourceBaseAmount = !empty($sourceData['base_amount']) ? (float)$sourceData['base_amount'] : (float)($sourceData['amount'] ?? 0);
            $sourceTotalAmount = !empty($sourceData['total_amount']) ? (float)$sourceData['total_amount'] : ($isSourceWithGst ? ($sourceBaseAmount + $sourceTaxAmount) : $sourceBaseAmount);
            if ($sourceTotalAmount <= 0 && $sourceBaseAmount > 0) {
                $sourceTotalAmount = $sourceBaseAmount;
            }

            if ((bool)$plan->is_gst !== $isSourceWithGst) {
                $updateData['is_gst'] = $isSourceWithGst ? 1 : 0;
                $needsUpdate = true;
            }
            if ($plan->gst_type !== $sourceGstType) {
                $updateData['gst_type'] = $sourceGstType;
                $needsUpdate = true;
            }
            if (abs((float)($plan->gst_rate ?? 0) - $sourceGstRate) > 0.01) {
                $updateData['gst_rate'] = $sourceGstRate;
                $updateData['gst_percentage'] = $sourceGstRate;
                $needsUpdate = true;
            }
            if (abs((float)($plan->tax_amount ?? 0) - $sourceTaxAmount) > 0.01) {
                $updateData['tax_amount'] = $sourceTaxAmount;
                $updateData['gst_amount'] = $sourceTaxAmount;
                $needsUpdate = true;
            }
            if ($sourceBaseAmount > 0 && abs((float)($plan->base_amount ?? 0) - $sourceBaseAmount) > 0.01) {
                $updateData['base_amount'] = $sourceBaseAmount;
                $updateData['price'] = $sourceBaseAmount;
                $updateData['final_price'] = $sourceBaseAmount;
                $needsUpdate = true;
            }
            if ($sourceTotalAmount > 0 && abs((float)($plan->total_amount ?? 0) - $sourceTotalAmount) > 0.01) {
                $updateData['total_amount'] = $sourceTotalAmount;
                $needsUpdate = true;
            }
            if ($isSourceWithGst && !empty($sourceData['gst_number']) && $plan->gst_number !== $sourceData['gst_number']) {
                $updateData['gst_number'] = $sourceData['gst_number'];
                $needsUpdate = true;
            } elseif (!$isSourceWithGst && !empty($plan->gst_number)) {
                $updateData['gst_number'] = null;
                $needsUpdate = true;
            }
            if ($isSourceWithGst && !empty($sourceData['state']) && $plan->state !== $sourceData['state']) {
                $updateData['state'] = $sourceData['state'];
                $needsUpdate = true;
            } elseif (!$isSourceWithGst && !empty($plan->state)) {
                $updateData['state'] = null;
                $needsUpdate = true;
            }
            if (!empty($sourceData['renewal_amount'])) {
                $candidateRenewal = (float) $sourceData['renewal_amount'];
                // Never sync a GST-inclusive total as the pre-GST renewal_price
                if ($isSourceWithGst && $sourceGstRate > 0 && $sourceBaseAmount > 0 && $sourceTotalAmount > $sourceBaseAmount && abs($candidateRenewal - $sourceTotalAmount) < 0.01) {
                    $candidateRenewal = $sourceBaseAmount;
                }
                if (abs((float)($plan->renewal_price ?? 0) - $candidateRenewal) > 0.01) {
                    $updateData['renewal_price'] = $candidateRenewal;
                    $needsUpdate = true;
                }
            } elseif ($sourceBaseAmount > 0 && $isSourceWithGst && $sourceTotalAmount > $sourceBaseAmount && abs((float)($plan->renewal_price ?? 0) - $sourceTotalAmount) < 0.01) {
                $updateData['renewal_price'] = $sourceBaseAmount;
                $needsUpdate = true;
            }

            if ($needsUpdate && !empty($updateData)) {
                try {
                    $existingColumns = \Illuminate\Support\Facades\Schema::getColumnListing('plans');
                    if (!empty($existingColumns)) {
                        $safeUpdateData = array_intersect_key($updateData, array_flip($existingColumns));
                    } else {
                        $safeUpdateData = $updateData;
                    }

                    if (!empty($safeUpdateData)) {
                        $plan->update($safeUpdateData);
                        $plan->refresh();

                        // Also synchronize any other active plan in tenant database
                        \App\Models\Plan::where('is_active', 1)
                            ->where('id', '!=', $plan->id)
                            ->update($safeUpdateData);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Plan sync update skipped: ' . $e->getMessage());
                }
            }
        }

        // Calculate automatic renewal schedule and overdue cycles
        $anchorService = app(\App\Services\BillingAnchorService::class);
        $renewalSchedule = $anchorService->calculateRenewalSchedule($plan);

        $paymentHistory = [];

        // 1. Fetch official transactions/payments from Super Admin for this client
        if ($clientId) {
            try {
                $resp = \Illuminate\Support\Facades\Http::timeout(6)->withHeaders([
                    'X-Tenant-Secret' => config('tenant.secret'),
                ])->post("{$superAdminBase}/api/tenant/billing-history", [
                    'client_id' => $clientId,
                ]);

                if ($resp->successful() && !empty($resp->json('data'))) {
                    $paymentHistory = $resp->json('data');
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed fetching billing history from Super Admin: ' . $e->getMessage());
            }
        }

        // 2. Local fallback if Super Admin transactions could not be fetched
        if (empty($paymentHistory)) {
            if (!empty($user->branch_id)) {
                $planHistory = \App\Models\Plan::where('sub_branch_id', $user->branch_id)->latest('id')->get();
            } else {
                $planHistory = \App\Models\Plan::whereNull('sub_branch_id')->orWhere('sub_branch_id', $user->id)->latest('id')->get();
            }
        } else {
            $planHistory = [];
        }


        // Calculate accurate pre-GST base renewal price and GST
        $isRenewalWithGst = (bool) (
            $plan->hasGst()
            || (!empty($tenant['is_gst']))
            || (strtolower(str_replace('_', '', (string)($plan->gst_type ?? ''))) === 'withgst')
            || (strtolower(str_replace('_', '', (string)($tenant['gst_type'] ?? ''))) === 'withgst')
        );

        $rawGstRate = $sourceData['gst_rate'] ?? ($sourceData['gst_percentage'] ?? ($plan->gst_rate ?? ($tenant['gst_rate'] ?? ($tenant['gst_percentage'] ?? null))));
        $renewalGstRate = $isRenewalWithGst ? (float) ($rawGstRate !== null ? $rawGstRate : 18.0) : 0.0;

        $baseRenewalPrice = (float)($renewalSchedule['unit_renewal_price'] ?? 0);

        if ($baseRenewalPrice <= 0) {
            try {
                $adminService = app(\App\Services\AdminProductService::class);
                $planDetails = $adminService->getPlanDetails($user->email, request()->getHost());
                if (!empty($planDetails['renewal_amount']) && (float)$planDetails['renewal_amount'] > 0) {
                    $baseRenewalPrice = (float)$planDetails['renewal_amount'];
                }
            } catch (\Throwable $e) {}
        }

        if ($baseRenewalPrice <= 0) {
            if (!empty($plan->base_amount) && (float)$plan->base_amount > 0) {
                $baseRenewalPrice = (float)$plan->base_amount;
            } elseif (!empty($plan->renewal_price) && (float)$plan->renewal_price > 0) {
                $baseRenewalPrice = (float)$plan->renewal_price;
            } elseif (!empty($tenant['renewal_amount']) && (float)$tenant['renewal_amount'] > 0) {
                $baseRenewalPrice = (float)$tenant['renewal_amount'];
            } elseif (!empty($plan->price) && (float)$plan->price > 0) {
                $baseRenewalPrice = (float)$plan->price;
            }
        }

        $renewalTaxAmount = ($isRenewalWithGst && $renewalGstRate > 0 && $baseRenewalPrice > 0)
            ? round(($baseRenewalPrice * $renewalGstRate) / 100, 2)
            : 0.0;

        $renewalPrice = $isRenewalWithGst ? round($baseRenewalPrice + $renewalTaxAmount, 2) : $baseRenewalPrice;

        $adminService = app(\App\Services\AdminProductService::class);
        $transactions = $adminService->getTransactionHistory($user);

        if (empty($paymentHistory) && !empty($transactions)) {
            $paymentHistory = $transactions;
        }

        return view('plans.myplan', compact(
            'user',
            'plan',
            'planHistory',
            'paymentHistory',
            'transactions',
            'renewalPrice',
            'baseRenewalPrice',
            'renewalTaxAmount',
            'renewalGstRate',
            'isRenewalWithGst',
            'renewalSchedule'
        ));
    }

    /**
     * Get transaction history as JSON.
     */
    public function getTransactions()
    {
        $user = auth()->user();
        $adminService = app(\App\Services\AdminProductService::class);
        $transactions = $adminService->getTransactionHistory($user);

        return response()->json([
            'success' => true,
            'count'   => count($transactions),
            'data'    => $transactions,
        ]);
    }

    /**
     * Get available upgrade plans from Super Admin (or local plans fallback).
     */
    public function getUpgradePlans(Request $request)
    {
        $tenant = tenant();
        $apiUrl = config('tenant.api_url');
        $secret = config('tenant.secret');
        $productCode = config('tenant.product_code');
        $projectCode = config('tenant.project_code');

        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);
        $memberships = [];

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(6)->get("{$superAdminBase}/api/memberships", [
                'status' => 'Active',
            ]);

            if ($resp->successful() && !empty($resp->json('data'))) {
                $memberships = $resp->json('data');
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed fetching memberships from Super Admin: ' . $e->getMessage());
        }

        // Current active plan
        $currentPlan = auth()->user()->getActivePlan();

        return response()->json([
            'success' => true,
            'current_plan' => $currentPlan,
            'tenant' => $tenant,
            'available_plans' => $memberships,
        ]);
    }

    /**
     * Create Razorpay order via Super Admin's Razorpay API.
     */
    public function createRazorpayOrder(Request $request)
    {
        $validated = $request->validate([
            'payment_type' => 'required|in:renewal,upgrade',
            'amount' => 'required|numeric|min:0',
            'membership_id' => 'nullable|integer',
            'billing_cycle' => 'nullable|string',
        ]);

        $user = auth()->user();
        $amount = (float) $validated['amount'];

        // If amount was sent as 0 for renewal, fall back to active plan's price/amount
        if ($amount <= 0 && $validated['payment_type'] === 'renewal') {
            $activePlan = $user->getActivePlan();
            $amount = (float) ($activePlan?->renewal_price ?: ($activePlan?->total_amount ?: ($activePlan?->price ?: 0)));
        }

        // If still 0 (genuine free plan renewal)
        if ($amount <= 0) {
            return response()->json([
                'success' => true,
                'is_free' => true,
                'message' => 'Free plan renewal. No payment required.',
            ]);
        }

        // 1. Try AdminProductService first (connects to central admin DB & direct Razorpay API)
        try {
            $adminService = app(\App\Services\AdminProductService::class);
            $desc = $validated['payment_type'] === 'renewal'
                ? ('Plan renewal for ' . ($user->name ?? 'Client'))
                : ('Plan upgrade for ' . ($user->name ?? 'Client'));

            $order = $adminService->createRazorpayOrder($user, $amount, $desc, false);

            if (!empty($order) && !empty($order['key_id'])) {
                return response()->json([
                    'success' => true,
                    'order'   => [
                        'id'          => $order['order_id'],
                        'order_id'    => $order['order_id'],
                        'amount'      => $order['amount'],
                        'currency'    => $order['currency'] ?? 'INR',
                        'key'         => $order['key_id'],
                        'key_id'      => $order['key_id'],
                        'name'        => $order['name'] ?? 'Plan Renewal',
                        'description' => $order['description'] ?? 'Renewing active subscription',
                        'prefill'     => $order['prefill'] ?? [
                            'name'    => $user->name,
                            'email'   => $user->email,
                            'contact' => $user->mobile ?? ($user->phone ?? '9824734531'),
                        ],
                    ],
                ]);
            }
        } catch (\Throwable $adminEx) {
            \Illuminate\Support\Facades\Log::warning('AdminProductService createOrder notice: ' . $adminEx->getMessage());
        }

        $tenant = tenant();
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        $payload = [
            'amount' => $amount,
            'client_id' => $clientId,
            'payment_type' => $validated['payment_type'],
            'name' => $tenant['client_name'] ?? $user->name,
            'email' => $user->email,
            'contact' => $user->mobile ?? $user->phone ?? '',
            'description' => $validated['payment_type'] === 'renewal' 
                ? 'Plan renewal payment for ' . ($tenant['client_name'] ?? $user->name)
                : 'Plan upgrade payment for ' . ($tenant['client_name'] ?? $user->name),
        ];

        if ($validated['payment_type'] === 'upgrade' && !empty($validated['membership_id'])) {
            $payload['membership_id'] = $validated['membership_id'];
            $payload['billing_cycle'] = $validated['billing_cycle'] ?? 'yearly';
        }

        try {
            if (!empty($superAdminBase) && !str_contains($superAdminBase, '127.0.0.1:8000')) {
                $resp = \Illuminate\Support\Facades\Http::timeout(10)->post("{$superAdminBase}/api/razorpay/create-order", $payload);

                if ($resp->successful() && !empty($resp->json('data'))) {
                    return response()->json([
                        'success' => true,
                        'order' => $resp->json('data'),
                    ]);
                }
            }

            $errMsg = isset($adminEx) ? $adminEx->getMessage() : 'Failed to initialize payment gateway order.';
            return response()->json([
                'success' => false,
                'message' => $errMsg,
            ], 400);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to connect to payment gateway: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify payment with Super Admin and synchronously sync client's local DB.
     */
    public function verifyRazorpayPayment(Request $request)
    {
        $validated = $request->validate([
            'razorpay_order_id' => 'nullable|string',
            'razorpay_payment_id' => 'nullable|string',
            'razorpay_signature' => 'nullable|string',
            'payment_type' => 'required|in:renewal,upgrade',
            'amount' => 'required|numeric',
            'membership_id' => 'nullable|integer',
            'billing_cycle' => 'nullable|string',
            'is_free' => 'nullable|boolean',
        ]);

        $user = auth()->user();

        // 1. If payment is renewal, complete renewal via AdminProductService across dual databases
        if ($validated['payment_type'] === 'renewal') {
            try {
                $adminService = app(\App\Services\AdminProductService::class);
                $result = $adminService->completeRenewal($user, $request->all());

                return response()->json([
                    'success' => true,
                    'message' => $result['message'] ?? 'Plan renewed successfully!',
                ]);
            } catch (\Throwable $renewalEx) {
                \Illuminate\Support\Facades\Log::warning('AdminProductService renewal verify fallback: ' . $renewalEx->getMessage());
            }
        }

        $tenant = tenant();
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        try {
            // 1. Verify payment with Super Admin API
            $verifyResp = \Illuminate\Support\Facades\Http::timeout(12)->post("{$superAdminBase}/api/razorpay/verify-payment", [
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
                'razorpay_signature' => $validated['razorpay_signature'],
                'client_id' => $clientId,
                'payment_type' => $validated['payment_type'],
                'amount' => $validated['amount'],
                'billing_cycle' => $validated['billing_cycle'] ?? null,
            ]);

            if (!$verifyResp->successful() || !$verifyResp->json('success')) {
                \Illuminate\Support\Facades\Log::warning('Super Admin Razorpay verification rejected', [
                    'status' => $verifyResp->status(),
                    'response' => $verifyResp->json() ?? $verifyResp->body(),
                    'payload' => [
                        'order_id' => $validated['razorpay_order_id'],
                        'payment_id' => $validated['razorpay_payment_id'],
                    ]
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $verifyResp->json('message') ?? 'Payment verification failed at Super Admin.',
                ], 400);
            }

            // 2. Clear tenant lookup cache so next request fetches fresh dates from Super Admin
            if ($tenant && !empty($tenant['domain'])) {
                app(\App\Services\Tenancy\TenantManager::class)->forgetCachedHost($tenant['domain']);
            }

            // 3. Update the local client tenant database immediately & accurately
            $currentPlan = auth()->user()->getActivePlan() 
                ?? auth()->user()->getLatestPlan() 
                ?? \App\Models\Plan::latest('id')->first();
            $now = \Carbon\Carbon::now();

            if ($validated['payment_type'] === 'renewal') {
                $cycle = $currentPlan ? strtolower(trim((string)$currentPlan->duration)) : 'year';
                if (!empty($validated['billing_cycle'])) {
                    $cycle = strtolower(trim((string)$validated['billing_cycle']));
                }

                $today = \Carbon\Carbon::today();
                $currentEndDate = ($currentPlan && !empty($currentPlan->end_date)) 
                    ? \Carbon\Carbon::parse($currentPlan->end_date)->startOfDay() 
                    : null;

                // 1. If currently active (end_date >= today): extend from existing end_date
                // 2. If expired (end_date < today or null): start from today
                $isActivePlan = ($currentEndDate && $currentEndDate->greaterThanOrEqualTo($today));

                $renewalStartDate = $isActivePlan
                    ? $currentEndDate->toDateString()
                    : $today->toDateString();

                $baseDateForExpiry = \Carbon\Carbon::parse($renewalStartDate);

                $newEndDate = (str_contains($cycle, 'month')) 
                    ? $baseDateForExpiry->copy()->addMonth()->toDateString()
                    : $baseDateForExpiry->copy()->addYear()->toDateString();

                if ($currentPlan) {
                    $isPlanWithGst = (bool)($currentPlan->is_gst || strtolower(str_replace('_', '', (string)($currentPlan->gst_type ?? ''))) === 'withgst');
                    $planGstRate = (float)($currentPlan->gst_rate ?? 0);
                    $paidTotal = (float)$validated['amount'];

                    $renewalBase = $paidTotal;
                    $renewalTax = 0.0;
                    if ($isPlanWithGst && $planGstRate > 0) {
                        $renewalBase = round(($paidTotal * 100) / (100 + $planGstRate), 2);
                        $renewalTax = round($paidTotal - $renewalBase, 2);
                    }

                    $renewalUpdate = [
                        'is_active' => 1,
                        'duration' => str_contains($cycle, 'month') ? 'month' : 'year',
                        'start_date' => $renewalStartDate,
                        'end_date' => $newEndDate,
                        'price' => $renewalBase,
                        'final_price' => $renewalBase,
                        'renewal_price' => $renewalBase,
                        'base_amount' => $renewalBase,
                        'tax_amount' => $renewalTax,
                        'gst_amount' => $renewalTax,
                        'total_amount' => $paidTotal,
                        'total_price' => $paidTotal,
                        'is_gst' => $isPlanWithGst ? 1 : 0,
                        'gst_type' => $isPlanWithGst ? 'withGst' : 'withoutGst',
                        'gst_rate' => $planGstRate,
                        'gst_percentage' => $planGstRate,
                    ];

                    $existingCols = \Illuminate\Support\Facades\Schema::getColumnListing('plans');
                    if (!empty($existingCols)) {
                        $renewalUpdate = array_intersect_key($renewalUpdate, array_flip($existingCols));
                    }
                    $currentPlan->update($renewalUpdate);

                    // Ensure admin user is linked to this active plan
                    \App\Models\User::where('role', 'admin')->orWhere('id', auth()->id())->update([
                        'plan_id' => $currentPlan->id,
                    ]);
                }
            } elseif ($validated['payment_type'] === 'upgrade' && !empty($validated['membership_id'])) {
                // Fetch the upgraded membership info
                $membershipResp = \Illuminate\Support\Facades\Http::timeout(6)->get("{$superAdminBase}/api/memberships/{$validated['membership_id']}");
                $membershipData = $membershipResp->successful() ? $membershipResp->json('data') : null;

                $planName = $membershipData['plan_name'] ?? 'Upgraded Plan';
                $features = [];
                if (!empty($membershipData['project_modules_data'])) {
                    $features = array_column($membershipData['project_modules_data'], 'name');
                }

                $cycle = strtolower(trim((string) ($validated['billing_cycle'] ?? 'year')));
                $newEndDate = (str_contains($cycle, 'month'))
                    ? $now->copy()->addMonth()->format('Y-m-d')
                    : $now->copy()->addYear()->format('Y-m-d');

                // Deactivate old plans
                \App\Models\Plan::where('is_active', 1)->update(['is_active' => 0]);

                // Create new upgraded plan in tenant database
                $newPlanData = [
                    'name' => $planName,
                    'price' => $validated['amount'],
                    'final_price' => $validated['amount'],
                    'total_amount' => $validated['amount'],
                    'renewal_price' => !empty($membershipData['renewal_amount']) ? (is_array($membershipData['renewal_amount']) ? reset($membershipData['renewal_amount']) : $membershipData['renewal_amount']) : null,
                    'duration' => (str_contains($cycle, 'month')) ? 'month' : 'year',
                    'start_date' => $now->format('Y-m-d'),
                    'end_date' => $newEndDate,
                    'subtitle' => 'Upgraded via Razorpay Checkout',
                    'user_limit' => $membershipData['max_user'] ?? null,
                    'branch_limit' => $membershipData['max_branch'] ?? null,
                    'is_active' => 1,
                    'features' => $features,
                ];

                try {
                    $existingCols = \Illuminate\Support\Facades\Schema::getColumnListing('plans');
                    if (!empty($existingCols)) {
                        $newPlanData = array_intersect_key($newPlanData, array_flip($existingCols));
                    }
                } catch (\Throwable $e) {}

                $newPlan = \App\Models\Plan::create($newPlanData);

                // Link to current admin user
                \App\Models\User::where('role', 'admin')->orWhere('id', auth()->id())->update([
                    'plan_id' => $newPlan->id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment verified and plan updated successfully!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error during payment processing: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process renewal directly (Cash / Offline payment or Admin confirmation).
     */
    public function processRenewalDirect(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'anchor_mode' => 'nullable|string',
            'new_end_date' => 'nullable|date',
            'renewal_date' => 'nullable|date',
            'cycles_count' => 'nullable|integer',
            'cycles_charged' => 'nullable|integer',
            'discount_amount' => 'nullable|numeric',
            'base_amount' => 'nullable|numeric',
            'tax_amount' => 'nullable|numeric',
            'total_amount' => 'nullable|numeric',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $tenant = tenant();
        $clientId = $tenant['client_id'] ?? null;
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);

        $today = \Carbon\Carbon::today();
        $anchorMode = $request->input('anchor_mode', 'keep_anchor_charge_all');
        $renewalDate = $request->input('renewal_date') ? \Carbon\Carbon::parse($request->input('renewal_date'))->toDateString() : $today->toDateString();

        $currentPlan = auth()->user()->getActivePlan()
            ?? auth()->user()->getLatestPlan()
            ?? \App\Models\Plan::latest('id')->first();

        $cycle = $currentPlan ? strtolower(trim((string)$currentPlan->duration)) : 'month';
        $anchorService = app(\App\Services\BillingAnchorService::class);
        $schedule = $currentPlan ? $anchorService->calculateRenewalSchedule($currentPlan, $today) : null;

        $newEndDate = $request->input('new_end_date')
            ? \Carbon\Carbon::parse($request->input('new_end_date'))->toDateString()
            : ($schedule ? $schedule['suggested_end_date'] : $today->copy()->addMonth()->toDateString());

        $anchorDay = ($anchorMode === 'reset_anchor')
            ? (int)\Carbon\Carbon::parse($renewalDate)->day
            : ($schedule ? $schedule['billing_anchor_day'] : (int)($currentPlan->billing_anchor_day ?? $today->day));

        // 1. Update local Plan in client DB
        if ($currentPlan) {
            $paidTotal = (float)$validated['amount'];
            $cyclesCharged = max(1, (int)($request->input('cycles_charged') ?? 1));
            $reqBase = $request->filled('base_amount') ? (float)$request->input('base_amount') : $paidTotal;
            $reqTax = $request->filled('tax_amount') ? (float)$request->input('tax_amount') : 0.0;
            $reqUnit = $request->filled('unit_amount') && (float)$request->input('unit_amount') > 0
                ? (float)$request->input('unit_amount')
                : ($cyclesCharged > 1 ? round($reqBase / $cyclesCharged, 2) : $reqBase);

            $planUpdates = [
                'is_active' => 1,
                'duration' => str_contains($cycle, 'month') ? 'month' : 'year',
                'end_date' => $newEndDate,
                'billing_anchor_day' => $anchorDay,
                'price' => $reqUnit,
                'final_price' => $reqUnit,
                'renewal_price' => $reqUnit,
                'base_amount' => $reqBase,
                'tax_amount' => $reqTax,
                'gst_amount' => $reqTax,
                'total_amount' => $paidTotal,
                'total_price' => $paidTotal,
            ];

            if ($anchorMode === 'reset_anchor') {
                $planUpdates['start_date'] = $renewalDate;
            } elseif (empty($currentPlan->start_date)) {
                $planEnd = \Carbon\Carbon::parse($newEndDate);
                $cycleStart = str_contains($cycle, 'month') ? $planEnd->copy()->subMonth() : $planEnd->copy()->subYear();
                $planUpdates['start_date'] = $cycleStart->toDateString();
            }

            $currentPlan->update($planUpdates);

            \App\Models\User::where('role', 'admin')->orWhere('id', auth()->id())->update([
                'plan_id' => $currentPlan->id,
            ]);
        }

        // 2. Synchronize to Super Admin
        try {
            \Illuminate\Support\Facades\Http::timeout(10)->post("{$superAdminBase}/api/tenant/record-renewal", [
                'client_id' => $clientId,
                'tenant_id' => $tenant['id'] ?? null,
                'domain' => $tenant['domain'] ?? request()->getHost(),
                'amount' => (float)$validated['amount'],
                'base_amount' => (float)($request->input('base_amount') ?? $validated['amount']),
                'tax_amount' => (float)($request->input('tax_amount') ?? 0),
                'unit_amount' => (float)($request->input('unit_amount') ?? 0),
                'discount_amount' => (float)($request->input('discount_amount') ?? 0),
                'cycles_count' => (int)($request->input('cycles_count') ?? 1),
                'cycles_charged' => (int)($request->input('cycles_charged') ?? 1),
                'anchor_mode' => $anchorMode,
                'start_date' => $currentPlan->start_date ?? $renewalDate,
                'end_date' => $newEndDate,
                'renewal_date' => $renewalDate,
                'payment_method' => $request->input('payment_method', 'Cash'),
                'notes' => $request->input('notes', 'Direct renewal from client CRM'),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('processRenewalDirect sync error: ' . $e->getMessage());
        }

        // 3. Clear tenant host cache
        if ($tenant && !empty($tenant['domain'])) {
            app(\App\Services\Tenancy\TenantManager::class)->forgetCachedHost($tenant['domain']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Plan renewed successfully!',
            'new_end_date' => $newEndDate,
            'billing_anchor_day' => $anchorDay,
        ]);
    }

    /**
     * Generate Tax Invoice / Receipt PDF for a subscription plan matching the design.
     */
    public function downloadInvoicePdf($id = null)
    {
        $user = auth()->user();
        $plan = $user->getActivePlan() ?? \App\Models\Plan::latest('id')->first();

        if (!$plan) {
            return redirect()->back()->with('error', 'Plan not found.');
        }

        // Fetch company details and terms from Super Admin API (InvoiceController::getInvoiceDetails)
        $apiUrl = config('tenant.api_url');
        $superAdminBase = preg_replace('#/api/tenant/?$#i', '', $apiUrl);
        $tenant = tenant() ?? [];
        $productId = $tenant['product_id'] ?? null;
        $projectId = $tenant['project_id'] ?? null;
        $clientId = $tenant['client_id'] ?? null;

        $companyDetails = [];
        $termsList = [];

        try {
            $resp = \Illuminate\Support\Facades\Http::timeout(5)->get($superAdminBase . '/api/invoice-details', [
                'product_id' => $productId,
                'project_id' => $projectId,
            ]);
            if ($resp->successful() && !empty($resp->json('data'))) {
                $data = $resp->json('data');
                $companyDetails = $data['company_details'] ?? [];
                $termsList = $data['terms'] ?? [];
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Invoice details fetch error: ' . $e->getMessage());
        }

        // Check if an explicit transaction is requested (e.g. from Plan & Payment History)
        $transactionId = request('transaction_id') ?: ($id && is_numeric($id) && $id > 10 ? $id : null);
        $transactionData = null;

        if ($clientId && $transactionId) {
            try {
                $txResp = \Illuminate\Support\Facades\Http::timeout(5)->withHeaders([
                    'X-Tenant-Secret' => config('tenant.secret'),
                ])->post("{$superAdminBase}/api/tenant/billing-history", [
                    'client_id' => $clientId,
                    'transaction_id' => $transactionId,
                ]);

                if ($txResp->successful() && !empty($txResp->json('data'))) {
                    $transactionData = $txResp->json('data')[0] ?? null;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed fetching specific transaction: ' . $e->getMessage());
            }
        }

        // Fallbacks for company details if Super Admin is not configured
        if (empty($companyDetails['company_name']) || $companyDetails['company_name'] === 'Fablead Developers') {
            $companyDetails['company_name'] = 'FABLEAD DEVELOPERS TECHNOLAB';
        }
        if (empty($companyDetails['address'])) {
            $companyDetails['address'] = 'Ascon Plaza, A/5001, nr. bhulka bhavan school, Behind Bulka Bhavan School, Adajan Gam, Adajan, Surat, Gujarat 395009';
        }
        if (empty($companyDetails['contact'])) {
            $companyDetails['contact'] = '1111111111';
        }
        if (empty($companyDetails['email'])) {
            $companyDetails['email'] = 'info@fableadtechnolabs.com';
        }

        // Fallback default terms if not configured
        if (empty($termsList)) {
            $termsList = [
                'This invoice is valid for the period mentioned in the order details.',
                'Payment is non-refundable once the service is activated.',
                'Renewal will be applicable as per the mentioned amount and validity.',
                'For any support or query, please contact us at the provided email or phone number.',
            ];
        }

        // Customer details
        $customerName = $tenant['client_name'] ?? $user->name;
        $companyName = $tenant['brand_name'] ?? $tenant['client_name'] ?? $user->company_name ?? $customerName;
        $customerPhone = $user->mobile ?? $user->phone ?? ($tenant['phone'] ?? '');
        $customerEmail = $user->email;

        // Invoice Number format INV-YYYY-XXXX
        $invoiceYear = date('Y');
        $invoiceNo = $transactionData && !empty($transactionData['id'])
            ? 'INV-' . \Carbon\Carbon::parse($transactionData['created_at'])->format('Y') . '-' . str_pad((string)$transactionData['id'], 4, '0', STR_PAD_LEFT)
            : 'INV-' . $invoiceYear . '-' . str_pad((string)$plan->id, 4, '0', STR_PAD_LEFT);

        $orderId = $transactionData['razorpay_order_id'] ?? ($transactionData['id'] ?? (string)$plan->id);
        $orderDate = $transactionData && !empty($transactionData['created_at'])
            ? \Carbon\Carbon::parse($transactionData['created_at'])->format('d M Y')
            : ($plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('d M Y') : date('d M Y'));

        $paymentMethod = $transactionData['payment_method'] ?? 'Razorpay';
        $paymentStatus = (!empty($transactionData['status']) && in_array(strtolower($transactionData['status']), ['paid', 'completed', 'success']))
            ? 'Completed (Paid)'
            : 'Completed (Paid)';

        // Override plan details if this is a specific transaction
        if ($transactionData) {
            $plan = clone $plan;
            if (!empty($transactionData['amount'])) {
                $plan->total_amount = (float) $transactionData['amount'];
            }
            if (!empty($transactionData['base_amount'])) {
                $plan->base_amount = (float) $transactionData['base_amount'];
                $plan->price = (float) $transactionData['base_amount'];
            }
            if (!empty($transactionData['tax_amount'])) {
                $plan->tax_amount = (float) $transactionData['tax_amount'];
                $plan->gst_amount = (float) $transactionData['tax_amount'];
            }
            if (!empty($transactionData['cgst_amount'])) {
                $plan->cgst_amount = (float) $transactionData['cgst_amount'];
            }
            if (!empty($transactionData['sgst_amount'])) {
                $plan->sgst_amount = (float) $transactionData['sgst_amount'];
            }
            if (!empty($transactionData['igst_amount'])) {
                $plan->igst_amount = (float) $transactionData['igst_amount'];
            }
            if (!empty($transactionData['gst_rate'])) {
                $plan->gst_rate = (float) $transactionData['gst_rate'];
            }
            if (!empty($transactionData['gst_type'])) {
                $plan->gst_type = $transactionData['gst_type'];
                $plan->is_gst = (strtolower(str_replace('_', '', (string)$transactionData['gst_type'])) === 'withgst');
            }
            if (!empty($transactionData['client_gstin'])) {
                $plan->gst_number = $transactionData['client_gstin'];
            }
            if (!empty($transactionData['plan_name'])) {
                $plan->name = $transactionData['plan_name'];
            }
            if (!empty($transactionData['billing_cycle'])) {
                $plan->duration = $transactionData['billing_cycle'];
            }
            if (!empty($transactionData['period_start'])) {
                $plan->start_date = $transactionData['period_start'];
            }
            if (!empty($transactionData['period_end'])) {
                $plan->end_date = $transactionData['period_end'];
            }
            if (!empty($transactionData['payment_type'])) {
                $plan->subtitle = ucfirst($transactionData['payment_type']) . ' Payment';
            }
        }

        $validity = ($plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('Y-m-d') : date('Y-m-d')) . ' to ' . ($plan->end_date ? \Carbon\Carbon::parse($plan->end_date)->format('Y-m-d') : date('Y-m-d'));

        // Featured modules
        $featuredModules = [];
        if (!empty($tenant['modules']) && is_array($tenant['modules'])) {
            $featuredModules = array_values($tenant['modules']);
        } elseif (!empty($plan->features) && is_array($plan->features)) {
            $featuredModules = array_values($plan->features);
        } else {
            $featuredModules = ['Products', 'Purchases', 'Follow Ups', 'Dashboard', 'Vendors', 'Settings', 'Sales & Bills', 'Customers'];
        }

        // Product description
        $productTitle = $tenant['product_code'] ?? 'ERP';

        // Load PDF using Barryvdh\DomPDF
        $pdfData = [
            'company' => $companyDetails,
            'customer' => [
                'name' => $customerName,
                'company' => $companyName,
                'phone' => $customerPhone,
                'email' => $customerEmail,
            ],
            'order' => [
                'status' => $paymentStatus,
                'invoice_no' => $invoiceNo,
                'order_id' => $orderId,
                'date' => $orderDate,
                'payment_method' => $paymentMethod,
                'validity' => $validity,
            ],
            'plan' => $plan,
            'product_title' => $productTitle,
            'featured_modules' => $featuredModules,
            'terms' => $termsList,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('plans.invoice_pdf', $pdfData)
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        return $pdf->stream('Invoice_' . $invoiceNo . '.pdf');
    }

    public function myPlanDetails()
    {
        return $this->myplan();
    }

    private function validatePlan(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['nullable', 'numeric'],
            'renewal_price' => ['nullable', 'numeric'],
            'total_amount' => ['nullable', 'numeric'],
            'duration' => ['required', 'string', 'in:month,year'],
            'subtitle' => ['nullable', 'string'],
            'user_limit' => ['nullable', 'integer'],
            'branch_limit' => ['nullable', 'integer'],
            'storage_limit' => ['nullable', 'integer'],
            'is_active' => ['required', 'boolean'],
            'features' => ['nullable', 'string'],
        ]);
    }
}

