<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminProductService
{
    /**
     * Get Razorpay credentials dynamically from Central Admin (or fallback).
     */
    public function getRazorpayCredentials(): array
    {
        $keyId = null;
        $keySecret = null;
        $isActive = true;

        // 0. Check dynamic API keys configured on tenant
        if (function_exists('tenant_api_key')) {
            $tenantKey = tenant_api_key('RAZORPAY_KEY_ID') ?: tenant_api_key('RAZORPAY');
            if (!empty($tenantKey)) {
                $keyId = $tenantKey;
                $keySecret = tenant_api_key('RAZORPAY_KEY_SECRET') ?: tenant_api_key('RAZORPAY_SECRET');
            }
        }

        // 1. Direct query on central admin_erp DB if accessible
        try {
            if ($this->isAdminDbConnected()) {
                $settings = DB::connection('admin_erp')->table('settings')->pluck('value', 'key')->toArray();
                $keyId = trim((string)($settings['key_id'] ?? ''));
                $keySecret = trim((string)($settings['key_secret'] ?? ''));
                $statusVal = strtolower((string)($settings['status'] ?? ($settings['razorpay_active'] ?? 'active')));
                $isActive = in_array($statusVal, ['active', '1', 'true', 'enabled'], true);
            }
        } catch (\Throwable $e) {
            Log::warning('AdminProductService DB error for settings: ' . $e->getMessage());
        }

        // 2. HTTP API if not resolved
        if (empty($keyId)) {
            try {
                $apiUrl = $this->getAdminApiUrl();
                $domain = $this->getDynamicDomain();
                $response = Http::timeout(4)->get($apiUrl . '/client/subscription-details', [
                    'domain' => $domain,
                ]);
                if ($response->successful()) {
                    $data = $response->json();
                    if (!empty($data['razorpay_key_id'])) {
                        $keyId = trim((string)$data['razorpay_key_id']);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore API lookup error
            }
        }

        // 3. Fallback to local .env if available
        if (empty($keyId)) {
            $keyId = env('RAZORPAY_KEY', 'rzp_test_Tm7w1UBQW7LImt');
        }
        if (empty($keySecret)) {
            $keySecret = env('RAZORPAY_SECRET', '');
        }

        return [
            'key_id'     => $keyId,
            'key_secret' => $keySecret,
            'is_active'  => $isActive,
        ];
    }

    /**
     * Get Subscription details for tenant application.
     */
    public function getSubscriptionDetails(?string $userEmail = null, ?string $domain = null): array
    {
        $domain = $domain ?: $this->getDynamicDomain();
        $userEmail = $userEmail ?: (auth()->user()?->email);

        // 1. Direct DB lookup on central admin_erp
        try {
            if ($this->isAdminDbConnected()) {
                $client = null;
                $setup = null;

                if (!empty($userEmail)) {
                    $client = DB::connection('admin_erp')->table('clients')
                        ->where('work_email', trim($userEmail))
                        ->first();
                }

                if ($client) {
                    $setup = DB::connection('admin_erp')->table('setups')
                        ->where('client_id', $client->id)
                        ->first();
                }

                if (!$setup && !empty($domain)) {
                    $cleanHost = $this->normalizeDomain($domain);
                    $setup = DB::connection('admin_erp')->table('setups')
                        ->where('domain', $cleanHost)
                        ->orWhere('domain', 'like', '%' . $cleanHost . '%')
                        ->first();
                    if ($setup && !$client && !empty($setup->client_id)) {
                        $client = DB::connection('admin_erp')->table('clients')->find($setup->client_id);
                    }
                }

                if (!$setup) {
                    $currentDb = config('database.connections.mysql.database');
                    if (!empty($currentDb)) {
                        $setup = DB::connection('admin_erp')->table('setups')
                            ->where('database_name', $currentDb)
                            ->first();
                        if ($setup && !$client && !empty($setup->client_id)) {
                            $client = DB::connection('admin_erp')->table('clients')->find($setup->client_id);
                        }
                    }
                }

                if ($setup || $client) {
                    $creds = $this->getRazorpayCredentials();
                    $today = Carbon::today('Asia/Kolkata');
                    $startDate = $client?->start_date ? Carbon::parse($client->start_date)->format('Y-m-d') : null;
                    $expiryDate = $client?->expiry_date ? Carbon::parse($client->expiry_date)->format('Y-m-d') : null;

                    $daysRemaining = null;
                    $isExpired = false;
                    if ($expiryDate) {
                        $endCarbon = Carbon::parse($expiryDate)->startOfDay();
                        $daysRemaining = (int) $today->diffInDays($endCarbon, false);
                        $isExpired = ($daysRemaining < 0);
                    }

                    $planName = $setup?->plan_name ?: ($client?->billing_title ?: 'Standard ERP Plan');
                    $billingCycle = !empty($client?->billing_title) ? $client->billing_title : ($setup?->billing_cycle ?: 'Monthly');

                    $isWithGst = (strtolower(str_replace('_', '', (string)($client?->gst_type ?? ''))) === 'withgst' || (int)($client?->is_gst ?? 0) === 1);
                    $baseAmount = (float)($client?->base_amount ?: ($setup?->amount ?? (is_array($client?->amount) ? (reset($client->amount) ?: 0) : ($client?->amount ?? 350.00))));
                    $taxAmount = (float)($client?->tax_amount ?: ($client?->gst_amount ?: ($isWithGst && !empty($client?->gst_rate) ? round(($baseAmount * (float)$client->gst_rate) / 100, 2) : 0)));
                    $totalAmount = (float)($client?->total_amount ?: ($isWithGst ? ($baseAmount + $taxAmount) : $baseAmount));
                    $gstRate = (float)($client?->gst_rate ?? $client?->gst_percentage ?? 0);
                    $gstNumber = $client?->gst_number ?? null;
                    $state = $client?->state ?? ($client?->location ?? null);

                    $renewalAmount = (float)($setup?->renewal_amount ?? ($client?->renewal_amount ?? $baseAmount));
                    if ($renewalAmount <= 0) {
                        $renewalAmount = $baseAmount;
                    } elseif ($isWithGst && $gstRate > 0 && $baseAmount > 0 && $totalAmount > $baseAmount && abs($renewalAmount - $totalAmount) < 0.01) {
                        // Recover pre-GST base amount if setups.renewal_amount previously stored GST-inclusive total
                        $renewalAmount = $baseAmount;
                    }

                    $availablePlans = DB::connection('admin_erp')->table('memberships')->where('status', 'Active')->get();

                    return [
                        'success'         => true,
                        'razorpay_key_id' => $creds['key_id'],
                        'company_name'    => 'Fablead Developers Technolab',
                        'client'          => $client ? (array) $client : null,
                        'current_subscription' => [
                            'plan_name'      => $planName,
                            'billing_cycle'  => $billingCycle,
                            'amount'         => $baseAmount,
                            'base_amount'    => $baseAmount,
                            'tax_amount'     => $taxAmount,
                            'gst_amount'     => $taxAmount,
                            'total_amount'   => $totalAmount,
                            'is_gst'         => $isWithGst ? 1 : 0,
                            'gst_type'       => $client?->gst_type ?? ($isWithGst ? 'withGst' : 'withoutGst'),
                            'gst_rate'       => $gstRate,
                            'gst_number'     => $gstNumber,
                            'state'          => $state,
                            'renewal_amount' => $renewalAmount,
                            'start_date'     => $startDate,
                            'expiry_date'    => $expiryDate,
                            'days_remaining' => $daysRemaining !== null ? max(0, $daysRemaining) : null,
                            'is_expired'     => $isExpired,
                            'status'         => $isExpired ? 'Expired' : ($client?->status ?: 'Active'),
                        ],
                        'available_plans' => $availablePlans->map(fn($p) => (array)$p)->toArray(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AdminProductService DB error for subscription details: ' . $e->getMessage());
        }

        // 2. HTTP API lookup
        try {
            $apiUrl = $this->getAdminApiUrl();
            $response = Http::timeout(5)->get($apiUrl . '/client/subscription-details', [
                'domain' => $domain,
                'email'  => $userEmail,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (!empty($data['success']) || !empty($data['current_subscription'])) {
                    return $data;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AdminProductService API subscription details error: ' . $e->getMessage());
        }

        // 3. Local fallback from tenant plans table
        $localPlan = auth()->user()?->getActivePlan() ?: Plan::latest('id')->first();
        $creds = $this->getRazorpayCredentials();

        $startDate = $localPlan?->start_date ? Carbon::parse($localPlan->start_date)->format('Y-m-d') : null;
        $expiryDate = $localPlan?->end_date ? Carbon::parse($localPlan->end_date)->format('Y-m-d') : null;

        $daysRemaining = null;
        $isExpired = false;
        if ($expiryDate) {
            $endCarbon = Carbon::parse($expiryDate)->startOfDay();
            $daysRemaining = (int) Carbon::today('Asia/Kolkata')->diffInDays($endCarbon, false);
            $isExpired = ($daysRemaining < 0);
        }

        return [
            'success'         => true,
            'razorpay_key_id' => $creds['key_id'],
            'company_name'    => 'Fablead Developers Technolab',
            'client'          => null,
            'current_subscription' => [
                'plan_name'      => $localPlan?->name ?? 'Inventory & Billing Plan',
                'billing_cycle'  => $localPlan?->duration ?? 'Monthly',
                'amount'         => (float)($localPlan?->total_amount ?? ($localPlan?->price ?? 350.00)),
                'renewal_amount' => (float)($localPlan?->renewal_price ?? ($localPlan?->total_amount ?? 200.00)),
                'start_date'     => $startDate,
                'expiry_date'    => $expiryDate,
                'days_remaining' => $daysRemaining !== null ? max(0, $daysRemaining) : null,
                'is_expired'     => $isExpired,
                'status'         => $isExpired ? 'Expired' : 'Active',
            ],
            'available_plans' => [],
        ];
    }

    /**
     * Get plan details helper.
     */
    public function getPlanDetails(?string $userEmail = null, ?string $domain = null): array
    {
        $sub = $this->getSubscriptionDetails($userEmail, $domain);
        $curr = $sub['current_subscription'] ?? [];

        return [
            'plan_name'            => $curr['plan_name'] ?? 'Inventory & Billing Plan',
            'renewal_amount'       => (float)($curr['renewal_amount'] ?? 200.00),
            'amount'               => (float)($curr['amount'] ?? 350.00),
            'billing_cycle'        => $curr['billing_cycle'] ?? 'Monthly',
            'client_id'            => $sub['client']['id'] ?? null,
            'expiry_date'          => !empty($curr['expiry_date']) ? Carbon::parse($curr['expiry_date'])->format('d-m-Y') : null,
            'days_remaining'       => $curr['days_remaining'] ?? null,
            'is_expired'           => $curr['is_expired'] ?? false,
            'current_subscription' => $curr,
        ];
    }

    /**
     * Create Razorpay Order dynamically.
     */
    public function createRazorpayOrder(?User $user = null, ?float $amount = null, ?string $planName = null, bool $allowClientMode = false): array
    {
        $user = $user ?: auth()->user();
        $creds = $this->getRazorpayCredentials();
        $domain = $this->getDynamicDomain($user);
        $planDetails = $this->getPlanDetails($user?->email, $domain);

        $renewalAmount = $amount ?: ($planDetails['renewal_amount'] ?: 200.00);
        $amountInPaise = (int) round($renewalAmount * 100);
        $planName = $planName ?: ($planDetails['plan_name'] ?: 'Inventory & Billing Plan');

        if (empty($creds['key_id'])) {
            throw new \Exception('Razorpay Key ID is not configured. Please add Key ID in Admin Settings.');
        }

        $orderId = null;

        // 1. Try central API /client/create-order
        try {
            $apiUrl = $this->getAdminApiUrl();
            $apiResp = Http::timeout(8)->post($apiUrl . '/client/create-order', [
                'amount'       => $renewalAmount,
                'currency'     => 'INR',
                'domain'       => $domain,
                'email'        => $user?->email,
                'name'         => $user?->name,
                'contact'      => $user?->mobile ?? ($user?->phone ?? '9824734531'),
                'payment_type' => 'renewal',
                'description'  => 'Plan renewal for ' . ($user?->name ?? 'Client') . ' (' . $planName . ')',
            ]);

            if ($apiResp->successful()) {
                $apiData = $apiResp->json();
                $orderId = $apiData['order_id'] ?? ($apiData['data']['order_id'] ?? null);
            }
        } catch (\Throwable $e) {
            Log::warning('Central API create-order call: ' . $e->getMessage());
        }

        // 2. Direct Razorpay API call if central API didn't return an order and secret is available
        if (empty($orderId) && !empty($creds['key_secret']) && !$allowClientMode) {
            try {
                $response = Http::withBasicAuth($creds['key_id'], $creds['key_secret'])
                    ->timeout(10)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount'   => $amountInPaise,
                        'currency' => 'INR',
                        'receipt'  => 'rcpt_' . uniqid(),
                        'notes'    => [
                            'email'        => $user?->email,
                            'client_name'  => $user?->name,
                            'plan_name'    => $planName,
                            'payment_type' => 'renewal',
                        ],
                    ]);

                if ($response->successful()) {
                    $orderData = $response->json();
                    $orderId = $orderData['id'];
                }
            } catch (\Throwable $e) {
                Log::warning('Direct Razorpay create order error: ' . $e->getMessage());
            }
        }

        return [
            'order_id'         => $orderId,
            'amount'           => $amountInPaise,
            'amount_in_rupees' => $renewalAmount,
            'currency'         => 'INR',
            'key_id'           => $creds['key_id'],
            'name'             => 'Fablead Developers Technolab',
            'description'      => 'Renewal for ' . $planName,
            'prefill'          => [
                'name'    => $user?->name ?? 'Valued Client',
                'email'   => $user?->email ?? '',
                'contact' => $user?->mobile ?? ($user?->phone ?? '9824734531'),
            ],
        ];
    }

    /**
     * Record renewal and sync dual database.
     */
    public function recordRenewal(array $paymentData): array
    {
        $user = auth()->user();
        if (!$user && !empty($paymentData['email'])) {
            $user = User::where('email', trim($paymentData['email']))->first();
        }

        return $this->completeRenewal($user, $paymentData);
    }

    /**
     * Complete renewal: update local tenant database AND central admin_products database.
     */
    public function completeRenewal(?User $user, array $paymentData): array
    {
        $creds = $this->getRazorpayCredentials();
        $domain = $this->getDynamicDomain($user);
        $planDetails = $this->getPlanDetails($user?->email, $domain);

        $orderId = $paymentData['razorpay_order_id'] ?? null;
        $paymentId = $paymentData['razorpay_payment_id'] ?? ('pay_' . uniqid());
        $signature = $paymentData['razorpay_signature'] ?? null;

        // Verify Razorpay signature if secret is present and not a free renewal
        $isFree = ((float)($paymentData['amount'] ?? 0) <= 0) || !empty($paymentData['is_free']);
        if (!$isFree && !empty($creds['key_secret']) && !empty($orderId) && !empty($signature) && !str_starts_with((string)$signature, 'free_')) {
            $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $creds['key_secret']);
            if (!hash_equals($expectedSignature, $signature)) {
                throw new \Exception('Invalid Razorpay payment signature.');
            }
        }

        $renewalAmount = (float)($paymentData['amount'] ?? ($planDetails['renewal_amount'] ?? 200.00));
        $planName = $paymentData['plan_name'] ?? ($planDetails['plan_name'] ?? 'Inventory & Billing Plan');
        $billingCycle = strtolower((string)($paymentData['billing_cycle'] ?? ($planDetails['billing_cycle'] ?? 'monthly')));

        // Calculate new start_date and end_date
        $today = Carbon::today('Asia/Kolkata');
        $localPlan = $user?->getActivePlan() ?: Plan::latest('id')->first();
        $existingExpiry = $localPlan && !empty($localPlan->end_date)
            ? Carbon::parse($localPlan->end_date, 'Asia/Kolkata')->startOfDay()
            : null;

        $isActive = ($existingExpiry && $existingExpiry->gte($today));
        $newStartDate = $isActive ? $existingExpiry->toDateString() : $today->toDateString();
        $baseDate = Carbon::parse($newStartDate, 'Asia/Kolkata');

        $newEndDate = str_contains($billingCycle, 'year')
            ? $baseDate->copy()->addYear()->toDateString()
            : $baseDate->copy()->addMonth()->toDateString();

        // Calculate tax breakdown if GST is configured BEFORE updating local/central plans
        $isWithGst = !empty($planDetails['current_subscription']['is_gst'])
            || !empty($localPlan?->is_gst)
            || strtolower(str_replace('_', '', (string)($localPlan?->gst_type ?? ''))) === 'withgst';
        $rawGstRate = $planDetails['current_subscription']['gst_rate'] ?? ($localPlan?->gst_rate ?? null);
        $gstRate = $isWithGst ? (float) ($rawGstRate !== null ? $rawGstRate : 18.0) : 0.0;

        $baseAmount = $renewalAmount;
        $taxAmount = 0.00;
        $cgstAmount = 0.00;
        $sgstAmount = 0.00;
        $igstAmount = 0.00;

        if ($isWithGst && $gstRate > 0) {
            if (!empty($paymentData['base_amount']) && (float)$paymentData['base_amount'] > 0 && (float)$paymentData['base_amount'] < $renewalAmount) {
                $baseAmount = round((float)$paymentData['base_amount'], 2);
            } else {
                $baseAmount = round($renewalAmount / (1 + ($gstRate / 100)), 2);
            }
            $taxAmount = round($renewalAmount - $baseAmount, 2);
            $cgstAmount = round($taxAmount / 2, 2);
            $sgstAmount = round($taxAmount - $cgstAmount, 2);
        }

        $cyclesCharged = max(1, (int)($paymentData['cycles_charged'] ?? 1));
        $unitBaseAmount = !empty($paymentData['unit_amount']) && (float)$paymentData['unit_amount'] > 0
            ? round((float)$paymentData['unit_amount'], 2)
            : ($cyclesCharged > 1 ? round($baseAmount / $cyclesCharged, 2) : $baseAmount);

        // 1. UPDATE LOCAL DATABASE
        DB::beginTransaction();
        try {
            if ($localPlan) {
                $localUpdate = [
                    'name'          => $planName,
                    'price'         => $unitBaseAmount,
                    'final_price'   => $unitBaseAmount,
                    'base_amount'   => $baseAmount,
                    'tax_amount'    => $taxAmount,
                    'gst_amount'    => $taxAmount,
                    'total_amount'  => $renewalAmount,
                    'total_price'   => $renewalAmount,
                    'renewal_price' => $unitBaseAmount,
                    'start_date'    => $newStartDate,
                    'end_date'      => $newEndDate,
                    'is_active'     => 1,
                    'duration'      => str_contains($billingCycle, 'year') ? 'year' : 'month',
                ];
                $existingPlanCols = \Illuminate\Support\Facades\Schema::getColumnListing('plans');
                if (!empty($existingPlanCols)) {
                    $localUpdate = array_intersect_key($localUpdate, array_flip($existingPlanCols));
                }
                $localPlan->update($localUpdate);
                $activePlanId = $localPlan->id;
            } else {
                $newPlanData = [
                    'name'          => $planName,
                    'price'         => $unitBaseAmount,
                    'final_price'   => $unitBaseAmount,
                    'base_amount'   => $baseAmount,
                    'tax_amount'    => $taxAmount,
                    'gst_amount'    => $taxAmount,
                    'total_amount'  => $renewalAmount,
                    'total_price'   => $renewalAmount,
                    'renewal_price' => $unitBaseAmount,
                    'start_date'    => $newStartDate,
                    'end_date'      => $newEndDate,
                    'is_active'     => 1,
                    'duration'      => str_contains($billingCycle, 'year') ? 'year' : 'month',
                    'sub_branch_id' => $user?->branch_id ?? 1,
                ];
                $existingPlanCols = \Illuminate\Support\Facades\Schema::getColumnListing('plans');
                if (!empty($existingPlanCols)) {
                    $newPlanData = array_intersect_key($newPlanData, array_flip($existingPlanCols));
                }
                $newPlan = Plan::create($newPlanData);
                $activePlanId = $newPlan->id;
            }

            if ($user) {
                $user->update([
                    'plan_id' => $activePlanId,
                    'status'  => 1,
                ]);
            }

            // 1b. INSERT TRANSACTION RECORD IN LOCAL TRANSACTIONS TABLE
            $txn = Transaction::create([
                'user_id'             => $user?->id,
                'plan_id'             => $activePlanId,
                'client_id'           => $planDetails['client_id'] ?? ($user?->id ?? 1),
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature,
                'amount'              => $renewalAmount,
                'currency'            => 'INR',
                'status'              => 'paid',
                'payment_method'      => $paymentData['payment_method'] ?? 'Razorpay',
                'payment_type'        => 'renewal',
                'period_start'        => $newStartDate,
                'period_end'          => $newEndDate,
                'description'         => 'Plan renewal for ' . ($user?->name ?? 'Client') . ' (' . $planName . ')',
                'gst_type'            => $isWithGst ? 'withGst' : 'withoutGst',
                'gst_rate'            => $gstRate,
                'base_amount'         => $baseAmount,
                'tax_amount'          => $taxAmount,
                'cgst_amount'         => $cgstAmount,
                'sgst_amount'         => $sgstAmount,
                'igst_amount'         => $igstAmount,
                'total_amount'        => $renewalAmount,
                'client_gstin'        => $planDetails['current_subscription']['gst_number'] ?? null,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Local Plan Renewal DB update error: ' . $e->getMessage());
            throw $e;
        }

        // 2. UPDATE CENTRAL DATABASE (admin_erp) DIRECTLY IF CONNECTED
        try {
            if ($this->isAdminDbConnected()) {
                $adminDb = DB::connection('admin_erp');

                $clientId = $planDetails['client_id'] ?? null;
                if (!$clientId && $user && !empty($user->email)) {
                    $c = $adminDb->table('clients')->where('work_email', trim($user->email))->first();
                    $clientId = $c?->id;
                }

                if (!$clientId) {
                    $currentDb = config('database.connections.mysql.database');
                    $s = $adminDb->table('setups')
                        ->where('database_name', $currentDb)
                        ->orWhere('domain', $domain)
                        ->first();
                    $clientId = $s?->client_id;
                }

                if (!$clientId) {
                    $clientId = 1;
                }

                if ($clientId) {
                    $adminDb->table('clients')->where('id', $clientId)->update([
                        'status'      => 'Active',
                        'start_date'  => $newStartDate,
                        'expiry_date' => $newEndDate,
                        'updated_at'  => now(),
                    ]);
                }

                $resolvedDomain = $this->getDynamicDomain($user);
                $currentDb = config('database.connections.mysql.database');
                $adminDb->table('setups')
                    ->where(function ($q) use ($clientId, $resolvedDomain, $currentDb) {
                        if ($clientId) {
                            $q->where('client_id', $clientId);
                        }
                        if (!empty($resolvedDomain)) {
                            $q->orWhere('domain', $resolvedDomain);
                        }
                        if (!empty($currentDb)) {
                            $q->orWhere('database_name', $currentDb);
                        }
                    })
                    ->update([
                        'status'         => 'Active',
                        'plan_name'      => $planName,
                        'renewal_amount' => $unitBaseAmount,
                        'updated_at'     => now(),
                    ]);

                // Renewal record
                $existingRenewal = $clientId
                    ? $adminDb->table('renewals')
                        ->where('client_id', $clientId)
                        ->whereIn('renewal_status', ['Upcoming', 'Overdue', 'Pending'])
                        ->first()
                    : null;

                $periodDesc = 'Period: ' . $newStartDate . ' to ' . $newEndDate;

                if ($existingRenewal) {
                    $adminDb->table('renewals')->where('id', $existingRenewal->id)->update([
                        'renewal_status'    => 'Completed',
                        'amount'            => $renewalAmount,
                        'previous_end_date' => $existingExpiry?->toDateString(),
                        'renewal_date'      => $today->toDateString(),
                        'new_end_date'      => $newEndDate,
                        'notes'             => 'Renewed via Client ERP Razorpay Checkout (' . $periodDesc . ')',
                        'updated_at'        => now(),
                    ]);
                } elseif ($clientId) {
                    $adminDb->table('renewals')->insert([
                        'client_id'         => $clientId,
                        'renewal_status'    => 'Completed',
                        'amount'            => $renewalAmount,
                        'previous_end_date' => $existingExpiry?->toDateString(),
                        'renewal_date'      => $today->toDateString(),
                        'new_end_date'      => $newEndDate,
                        'notes'             => 'Renewed via Client ERP Razorpay Checkout (' . $periodDesc . ')',
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                // Central transaction record
                $existingTx = null;
                if (!empty($paymentId)) {
                    $existingTx = $adminDb->table('transactions')->where('razorpay_payment_id', $paymentId)->first();
                }
                if (!$existingTx && !empty($orderId)) {
                    $existingTx = $adminDb->table('transactions')->where('razorpay_order_id', $orderId)->first();
                }

                $adminTxData = [
                    'user_id'             => null,
                    'client_id'           => $clientId,
                    'razorpay_order_id'   => $orderId,
                    'razorpay_payment_id' => $paymentId,
                    'razorpay_signature'  => $signature,
                    'amount'              => $renewalAmount,
                    'currency'            => 'INR',
                    'status'              => 'paid',
                    'payment_method'      => $paymentData['payment_method'] ?? 'Razorpay',
                    'payment_type'        => 'renewal',
                    'description'         => 'Plan renewal for ' . ($user?->name ?? 'Client') . ' (' . $periodDesc . ')',
                    'gst_type'            => $isWithGst ? 'withGst' : 'withoutGst',
                    'gst_rate'            => $gstRate,
                    'base_amount'         => $baseAmount,
                    'tax_amount'          => $taxAmount,
                    'cgst_amount'         => $cgstAmount,
                    'sgst_amount'         => $sgstAmount,
                    'igst_amount'         => $igstAmount,
                    'total_amount'        => $renewalAmount,
                    'client_gstin'        => $planDetails['current_subscription']['gst_number'] ?? null,
                    'updated_at'          => now(),
                ];

                $existingTxCols = \Illuminate\Support\Facades\Schema::connection('admin_erp')->getColumnListing('transactions');
                if (!empty($existingTxCols)) {
                    $adminTxData = array_intersect_key($adminTxData, array_flip($existingTxCols));
                }

                if ($existingTx) {
                    $adminDb->table('transactions')->where('id', $existingTx->id)->update($adminTxData);
                } else {
                    $adminTxData['created_at'] = now();
                    $adminDb->table('transactions')->insert($adminTxData);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Central admin_products DB direct sync error: ' . $e->getMessage());
        }

        // 3. CALL HTTP API OF CENTRAL ADMIN TO ENSURE SYNC
        try {
            $apiUrl = $this->getAdminApiUrl();
            $domain = $this->getDynamicDomain($user);
            $currentDb = config('database.connections.mysql.database');

            $apiPayload = [
                'client_id'           => $planDetails['client_id'] ?? null,
                'domain'              => $domain,
                'database_name'       => $currentDb,
                'email'               => $user?->email,
                'amount'              => $renewalAmount,
                'base_amount'         => $baseAmount,
                'tax_amount'          => $taxAmount,
                'unit_amount'         => $unitBaseAmount,
                'cycles_charged'      => $cyclesCharged,
                'plan_name'           => $planName,
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature,
                'billing_cycle'       => $billingCycle,
                'start_date'          => $newStartDate,
                'end_date'            => $newEndDate,
                'notes'               => 'Client ERP Online Renewal',
            ];

            Http::timeout(8)->post($apiUrl . '/client/record-renewal', $apiPayload);
        } catch (\Throwable $e) {
            Log::error('Central admin_products HTTP sync error: ' . $e->getMessage());
        }

        return [
            'success'        => true,
            'message'        => 'Plan renewed successfully until ' . Carbon::parse($newEndDate)->format('d-m-Y'),
            'plan_name'      => $planName,
            'new_end_date'   => Carbon::parse($newEndDate)->format('d-m-Y'),
            'amount_paid'    => $renewalAmount,
            'transaction_id' => $txn->id ?? null,
            'plan_id'        => $activePlanId ?? null,
        ];
    }

    /**
     * Get transaction history for tenant client.
     */
    public function getTransactionHistory(?User $user = null): array
    {
        $user = $user ?: auth()->user();
        $domain = $this->getDynamicDomain($user);

        // 1. Fetch from local transactions table
        $localTransactions = [];
        try {
            $localTransactions = Transaction::orderBy('id', 'desc')->get()->map(function ($tx) {
                $item = $tx->toArray();
                if (empty($item['period_start']) && $tx->created_at) {
                    $item['period_start'] = Carbon::parse($tx->created_at)->format('Y-m-d');
                    $item['period_end']   = Carbon::parse($tx->created_at)->addYear()->format('Y-m-d');
                }
                return $item;
            })->toArray();
        } catch (\Throwable $e) {
            Log::warning('Local transaction fetch notice: ' . $e->getMessage());
        }

        // 2. Direct admin DB connection if reachable
        $centralTransactions = [];
        try {
            if ($this->isAdminDbConnected()) {
                $clientId = null;
                if ($user && !empty($user->email)) {
                    $c = DB::connection('admin_erp')->table('clients')->where('work_email', trim($user->email))->first();
                    $clientId = $c?->id;
                }
                if (!$clientId && !empty($domain)) {
                    $cleanHost = $this->normalizeDomain($domain);
                    $s = DB::connection('admin_erp')->table('setups')
                        ->where('domain', $cleanHost)
                        ->orWhere('domain', 'like', '%' . $cleanHost . '%')
                        ->first();
                    $clientId = $s?->client_id;
                }
                if (!$clientId) {
                    $clientId = 1;
                }

                if ($clientId) {
                    $txs = DB::connection('admin_erp')->table('transactions')
                        ->where('client_id', $clientId)
                        ->orderBy('id', 'desc')
                        ->get();

                    if ($txs->isNotEmpty()) {
                        $client = DB::connection('admin_erp')->table('clients')->find($clientId);
                        $latestTxId = $txs->first()->id;

                        $centralTransactions = $txs->map(function ($tx) use ($client, $latestTxId) {
                            $item = (array) $tx;
                            $pStart = null;
                            $pEnd = null;

                            if (!empty($item['description']) && preg_match('/Period:\s*([0-9]{4}-[0-9]{2}-[0-9]{2})\s*to\s*([0-9]{4}-[0-9]{2}-[0-9]{2})/i', $item['description'], $m)) {
                                $pStart = $m[1];
                                $pEnd = $m[2];
                            }

                            if (!$pStart && $item['id'] === $latestTxId && $client && !empty($client->start_date) && !empty($client->expiry_date)) {
                                $pStart = Carbon::parse($client->start_date)->format('Y-m-d');
                                $pEnd = Carbon::parse($client->expiry_date)->format('Y-m-d');
                            }

                            if (!$pStart) {
                                $created = $item['created_at'] ? Carbon::parse($item['created_at']) : Carbon::today();
                                $pStart = $created->format('Y-m-d');
                                $pEnd = $created->copy()->addYear()->format('Y-m-d');
                            }

                            $item['period_start'] = $pStart;
                            $item['period_end'] = $pEnd;

                            return $item;
                        })->toArray();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Direct admin DB transaction fetch error: ' . $e->getMessage());
        }

        // 3. Fallback to central HTTP API if direct DB didn't return any
        if (empty($centralTransactions)) {
            try {
                $apiUrl = $this->getAdminApiUrl();
                $email = $user?->email;
                $currentDb = config('database.connections.mysql.database');

                $response = Http::timeout(6)->get($apiUrl . '/client/billing-history', [
                    'email'         => $email,
                    'domain'        => $domain,
                    'database_name' => $currentDb,
                ]);

                if ($response->successful()) {
                    $resData = $response->json();
                    if (!empty($resData['data']) && is_array($resData['data'])) {
                        $centralTransactions = $resData['data'];
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Central API billing-history fetch error: ' . $e->getMessage());
            }
        }

        // 4. Sync central transactions to local transactions table if local has missing records
        if (!empty($centralTransactions)) {
            try {
                foreach ($centralTransactions as $ctx) {
                    $ref = !empty($ctx['razorpay_payment_id']) ? $ctx['razorpay_payment_id'] : ('admin_tx_' . ($ctx['id'] ?? uniqid()));
                    $alreadyExists = Transaction::where('razorpay_payment_id', $ref)
                        ->orWhere(function ($q) use ($ctx) {
                            if (!empty($ctx['razorpay_order_id'])) {
                                $q->where('razorpay_order_id', $ctx['razorpay_order_id']);
                            }
                        })->exists();

                    if (!$alreadyExists) {
                        Transaction::create([
                            'user_id'             => $user?->id,
                            'plan_id'             => $user?->plan_id,
                            'client_id'           => $ctx['client_id'] ?? 1,
                            'razorpay_order_id'   => $ctx['razorpay_order_id'] ?? null,
                            'razorpay_payment_id' => $ref,
                            'razorpay_signature'  => $ctx['razorpay_signature'] ?? null,
                            'amount'              => (float)($ctx['amount'] ?? 0),
                            'currency'            => $ctx['currency'] ?? 'INR',
                            'status'              => $ctx['status'] ?? 'paid',
                            'payment_method'      => $ctx['payment_method'] ?? 'Razorpay',
                            'payment_type'        => $ctx['payment_type'] ?? 'renewal',
                            'period_start'        => $ctx['period_start'] ?? null,
                            'period_end'          => $ctx['period_end'] ?? null,
                            'description'         => $ctx['description'] ?? 'Plan Subscription',
                            'gst_type'            => $ctx['gst_type'] ?? null,
                            'gst_rate'            => $ctx['gst_rate'] ?? null,
                            'base_amount'         => $ctx['base_amount'] ?? null,
                            'tax_amount'          => $ctx['tax_amount'] ?? null,
                            'cgst_amount'         => $ctx['cgst_amount'] ?? null,
                            'sgst_amount'         => $ctx['sgst_amount'] ?? null,
                            'igst_amount'         => $ctx['igst_amount'] ?? null,
                            'total_amount'        => $ctx['total_amount'] ?? $ctx['amount'] ?? null,
                            'client_gstin'        => $ctx['client_gstin'] ?? null,
                            'created_at'          => $ctx['created_at'] ?? now(),
                            'updated_at'          => $ctx['updated_at'] ?? now(),
                        ]);
                    }
                }
                // Reload fresh local list
                $localTransactions = Transaction::orderBy('id', 'desc')->get()->map(function ($tx) {
                    $item = $tx->toArray();
                    if (empty($item['period_start']) && $tx->created_at) {
                        $item['period_start'] = Carbon::parse($tx->created_at)->format('Y-m-d');
                        $item['period_end']   = Carbon::parse($tx->created_at)->addYear()->format('Y-m-d');
                    }
                    return $item;
                })->toArray();
            } catch (\Throwable $e) {
                Log::warning('Sync central transactions to local failed: ' . $e->getMessage());
            }
        }

        if (!empty($localTransactions)) {
            return $localTransactions;
        }

        if (!empty($centralTransactions)) {
            return $centralTransactions;
        }

        return [];
    }

    /**
     * Get Central Admin Products API URL dynamically.
     */
    public function getAdminApiUrl(): string
    {
        $url = env('ADMIN_PRODUCTS_API_URL') ?: env('TENANT_API_URL');
        if (!empty($url) && !in_array(rtrim((string)$url, '/'), ['http://127.0.0.1:8000/api', 'http://localhost:8000/api'], true)) {
            $cleaned = rtrim((string)$url, '/');
            return preg_replace('#/tenant/?$#i', '', $cleaned);
        }

        $host = request()->getHost();
        if ($host && !in_array($host, ['localhost', '127.0.0.1', '::1'], true) && !str_ends_with($host, '.test')) {
            return 'https://admin-products.fableadtech.com/services/public/api';
        }

        return !empty($url) ? rtrim((string)$url, '/') : 'http://127.0.0.1:8000/api';
    }

    /**
     * Detect domain dynamically via request host.
     */
    public function getDynamicDomain(?User $user = null): string
    {
        // 1. From active incoming request host
        $host = request()->getHost();
        if (!empty($host) && !in_array($host, ['localhost', '127.0.0.1', '::1'], true) && !str_ends_with($host, '.test')) {
            return $this->normalizeDomain($host);
        }

        // 2. Direct DB lookup on central setups table by current database_name or client email
        try {
            if ($this->isAdminDbConnected()) {
                $currentDb = config('database.connections.mysql.database');
                if (!empty($currentDb)) {
                    $domain = DB::connection('admin_erp')->table('setups')
                        ->where('database_name', $currentDb)
                        ->value('domain');
                    if (!empty($domain)) {
                        return $this->normalizeDomain($domain);
                    }
                }

                if ($user && !empty($user->email)) {
                    $client = DB::connection('admin_erp')->table('clients')
                        ->where('work_email', trim($user->email))
                        ->first();
                    if ($client) {
                        $domain = DB::connection('admin_erp')->table('setups')
                            ->where('client_id', $client->id)
                            ->value('domain');
                        if (!empty($domain)) {
                            return $this->normalizeDomain($domain);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Dynamic domain lookup via admin DB error: ' . $e->getMessage());
        }

        // 3. From config app.url
        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        if (!empty($appHost) && !in_array($appHost, ['localhost', '127.0.0.1'], true)) {
            return $this->normalizeDomain($appHost);
        }

        return request()->getHost() ?: 'localhost';
    }

    /**
     * Normalize domain string.
     */
    public function normalizeDomain(string $domain): string
    {
        $clean = strtolower(trim(preg_replace('~^[a-z]+://~i', '', preg_replace('~[/?#].*$~', '', $domain))));
        $clean = preg_replace('#^www\.#i', '', $clean);
        return preg_replace('/:\d+$/', '', $clean);
    }

    /**
     * Check whether direct admin_erp connection is reachable.
     */
    private function isAdminDbConnected(): bool
    {
        try {
            DB::connection('admin_erp')->getPdo();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
