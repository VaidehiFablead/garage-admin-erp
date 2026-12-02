<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdminProductService;
use Illuminate\Http\Request;

class RenewalPaymentController extends Controller
{
    protected AdminProductService $adminService;

    public function __construct(AdminProductService $adminService)
    {
        $this->adminService = $adminService;
    }

    /**
     * Get plan renewal details and dynamic Razorpay key.
     */
    public function getRenewalDetails(Request $request)
    {
        $email = $request->input('email') ?: (auth()->user()?->email);
        $user = $email ? User::where('email', $email)->first() : auth()->user();

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found.',
            ], 404);
        }

        $planDetails = $this->adminService->getPlanDetails($user->email, $request->getHost());
        $creds = $this->adminService->getRazorpayCredentials();

        $plan = $user->getActivePlan() ?: \App\Models\Plan::latest('id')->first();
        $planCheck = $user->checkPlanExpiryStatus();

        return response()->json([
            'status'          => true,
            'plan_name'       => $planDetails['plan_name'] ?: ($plan?->name ?? 'Standard ERP Plan'),
            'renewal_amount'  => (float)($planDetails['renewal_amount'] ?: ($plan?->renewal_price ?: ($plan?->total_amount ?: ($plan?->price ?: 1000)))),
            'amount'          => (float)($planDetails['amount'] ?: ($plan?->total_amount ?: ($plan?->price ?: 1000))),
            'billing_cycle'   => $planDetails['billing_cycle'] ?: 'Monthly',
            'end_date'        => $planCheck['end_date'] ?: ($planDetails['expiry_date'] ?: 'N/A'),
            'razorpay_key_id' => $creds['key_id'],
            'user_email'      => $user->email,
            'user_name'       => $user->name,
            'user_mobile'     => $user->mobile ?? ($user->phone ?? '9824734531'),
        ]);
    }

    /**
     * Create Razorpay Order.
     */
    public function createOrder(Request $request)
    {
        $email = $request->input('email') ?: (auth()->user()?->email);
        $user = $email ? User::where('email', $email)->first() : auth()->user();

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User account not found for renewal.',
            ], 404);
        }

        try {
            $amount = $request->filled('amount') ? (float)$request->amount : null;
            $allowClientMode = filter_var($request->input('allow_client_mode', false), FILTER_VALIDATE_BOOLEAN);
            $order = $this->adminService->createRazorpayOrder($user, $amount, null, $allowClientMode);

            return response()->json([
                'status'  => true,
                'message' => 'Order created successfully.',
                'data'    => $order,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Verify payment and update database in both projects.
     */
    public function verifyPayment(Request $request)
    {
        $email = $request->input('email') ?: (auth()->user()?->email);
        $user = $email ? User::where('email', $email)->first() : auth()->user();

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'User not found.',
            ], 404);
        }

        $paymentId = $request->input('razorpay_payment_id');
        if (empty($paymentId)) {
            return response()->json([
                'status'  => false,
                'message' => 'Payment ID is missing.',
            ], 422);
        }

        try {
            $result = $this->adminService->completeRenewal($user, $request->all());

            return response()->json([
                'status'         => true,
                'message'        => $result['message'],
                'plan_name'      => $result['plan_name'],
                'new_end_date'   => $result['new_end_date'],
                'amount_paid'    => $result['amount_paid'],
                'transaction_id' => $result['transaction_id'] ?? null,
                'plan_id'        => $result['plan_id'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Payment verification failed: ' . $e->getMessage(),
            ], 400);
        }
    }
}
