@php
    $user = auth()->user();
    $showModal = false;
    $planName = 'Starter Plan';
    $formattedEndDate = '';
    $daysLeft = 0;
    $renewalAmount = 1000.00;
    $billingCycle = 'Monthly';
    $razorpayKeyId = 'rzp_test_Tm7w1UBQW7LImt';

    if ($user && in_array($user->role, ['admin', 'sub-admin']) && request()->routeIs('auth.dashboard')) {
        $plan = $user->getActivePlan();
        if ($plan && !empty($plan->end_date)) {
            $today = \Carbon\Carbon::today('Asia/Kolkata');
            $endDate = \Carbon\Carbon::parse($plan->end_date, 'Asia/Kolkata')->startOfDay();

            // Determine if plan is 1-month plan or yearly plan
            $isMonthly = false;
            if (method_exists($plan, 'isMonthly')) {
                $isMonthly = $plan->isMonthly();
            } else {
                $durationStr = strtolower(trim((string) ($plan->duration ?? '')));
                if ($durationStr !== '') {
                    if (str_contains($durationStr, 'month') || $durationStr === '1' || $durationStr === 'm') {
                        $isMonthly = true;
                    }
                } elseif (function_exists('tenant') && tenant('billing_cycle')) {
                    $cycle = strtolower(trim((string) tenant('billing_cycle')));
                    if (str_contains($cycle, 'month')) {
                        $isMonthly = true;
                    }
                } elseif (!empty($plan->start_date)) {
                    try {
                        $start = \Carbon\Carbon::parse($plan->start_date)->startOfDay();
                        if ($start->diffInDays($endDate) <= 45) {
                            $isMonthly = true;
                        }
                    } catch (\Throwable) {}
                }
            }

            // 1 month plan -> show before 10 days
            // Yearly plan -> show before 1 month (30 days)
            $warningDays = $isMonthly ? 10 : 30;
            $warningStart = $endDate->copy()->subDays($warningDays);

            if ($today->gte($warningStart)) {
                $showModal = true;
                $planName = $plan->name ?? 'Starter Plan';
                $daysLeft = (int) $today->diffInDays($endDate, false);
                $formattedEndDate = $endDate->format('d-m-Y');

                $anchorService = app(\App\Services\BillingAnchorService::class);
                $baseRenewalAmount = $anchorService->getUnitRenewalPrice($plan);
                $planDetails = [];
                $currSub = [];

                try {
                    $adminService = app(\App\Services\AdminProductService::class);
                    $planDetails = $adminService->getPlanDetails($user->email, request()->getHost());
                    $currSub = is_array($planDetails['current_subscription'] ?? null) ? $planDetails['current_subscription'] : [];

                    if (!empty($planDetails['plan_name'])) {
                        $planName = $planDetails['plan_name'];
                    }
                    if (!empty($currSub['renewal_amount']) && (float)$currSub['renewal_amount'] > 0) {
                        $baseRenewalAmount = (float)$currSub['renewal_amount'];
                    } elseif (!empty($currSub['base_amount']) && (float)$currSub['base_amount'] > 0) {
                        $baseRenewalAmount = (float)$currSub['base_amount'];
                    } elseif (isset($planDetails['renewal_amount']) && (float)$planDetails['renewal_amount'] > 0) {
                        $baseRenewalAmount = (float)$planDetails['renewal_amount'];
                    }
                    if (!empty($planDetails['billing_cycle'])) {
                        $billingCycle = $planDetails['billing_cycle'];
                    }
                    if (!empty($planDetails['expiry_date'])) {
                        $formattedEndDate = $planDetails['expiry_date'];
                    }
                    $creds = $adminService->getRazorpayCredentials();
                    if (!empty($creds['key_id'])) {
                        $razorpayKeyId = $creds['key_id'];
                    }
                } catch (\Throwable $e) {}

                if ($baseRenewalAmount <= 0) {
                    $baseRenewalAmount = (float) ($plan->base_amount > 0 ? $plan->base_amount : ($plan->price > 0 ? $plan->price : 1000.00));
                }

                // Prefer live central admin GST configuration when available, else tenant/local plan
                if (!empty($currSub)) {
                    $rawGst = $currSub['is_gst'] ?? null;
                    $isAlertGst = ($rawGst === 1 || $rawGst === true || $rawGst === '1' || strtolower((string)$rawGst) === 'true' || strtolower(str_replace('_', '', (string)($currSub['gst_type'] ?? ''))) === 'withgst');
                    $alertGstRate = $isAlertGst ? (float) ($currSub['gst_rate'] ?? ($currSub['gst_percentage'] ?? 0)) : 0.0;
                } else {
                    $isAlertGst = (bool) (
                        (method_exists($plan, 'hasGst') && $plan->hasGst())
                        || (function_exists('tenant') && (tenant('is_gst') || strtolower(str_replace('_', '', (string)tenant('gst_type'))) === 'withgst'))
                    );
                    $alertGstRate = $isAlertGst ? (float) ($plan->gst_rate ?? (function_exists('tenant') ? (tenant('gst_rate') ?? 18) : 18)) : 0.0;
                }

                $alertTaxAmount = ($isAlertGst && $alertGstRate > 0 && $baseRenewalAmount > 0)
                    ? round(($baseRenewalAmount * $alertGstRate) / 100, 2)
                    : 0.0;
                $renewalAmount = round($baseRenewalAmount + $alertTaxAmount, 2);
            }
        }
    }
@endphp

@if ($showModal)
    <script>
        window.willShowCustomPlanExpiry = true;
    </script>
    <div class="modal fade" id="customPlanExpiryModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div class="modal-content border-0" style="border-radius: 20px; padding: 28px 24px 24px; position: relative; box-shadow: 0 20px 50px rgba(0,0,0,0.25);">
                
                {{-- Close Button (X) --}}
                <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; top: 16px; right: 20px; background: none; border: none; font-size: 22px; font-weight: 700; color: #ff5252; cursor: pointer; line-height: 1;">
                    &times;
                </button>

                <div class="modal-body p-0 text-center">
                    {{-- Warning Red Circle Icon (!) --}}
                    <div style="width: 58px; height: 58px; border-radius: 50%; background: #ff5252; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 800; margin: 0 auto 16px; box-shadow: 0 8px 20px rgba(255, 82, 82, 0.35);">
                        !
                    </div>

                    {{-- Title --}}
                    <h3 style="font-size: 22px; font-weight: 800; color: #1e293b; margin-bottom: 8px; font-family: 'Outfit', sans-serif;">
                        {{ $daysLeft <= 0 ? 'Subscription Plan Expired' : 'Plan Expiration Warning' }}
                    </h3>

                    {{-- Subtitle --}}
                    <p style="font-size: 14px; color: #64748b; margin-bottom: 20px; line-height: 1.5;">
                        @if($daysLeft <= 0)
                            Your subscription has expired. Please renew it to continue.
                        @else
                            Your subscription plan will expire in <strong style="color: #334155;">{{ $daysLeft }} days</strong>. Please renew it to avoid interruption in service.
                        @endif
                    </p>

                    {{-- Detail Card (Matching Screenshot style with green left border) --}}
                    <div style="background: #f8fafc; border-left: 4px solid #22c55e; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; text-align: left;">
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Plan:</span>
                            <strong style="color: #f43f5e; font-weight: 700;">{{ $planName }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Expires On:</span>
                            <strong style="color: #f43f5e; font-weight: 700;">{{ $formattedEndDate }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Days Remaining:</span>
                            <strong style="color: #f43f5e; font-weight: 700;">
                                {{ $daysLeft <= 0 ? 'Expired' : ($daysLeft === 1 ? '1 day' : $daysLeft . ' days') }}
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Renewal Price:</span>
                            <strong style="color: #f43f5e; font-weight: 700;">₹{{ number_format($renewalAmount, 2) }}</strong>
                        </div>
                    </div>

                    {{-- Renew Button --}}
                    <button type="button" id="btnDashboardRenewPlan" class="btn w-100" style="background: linear-gradient(135deg, #ff7a00, #ff5252); color: #fff; font-size: 16px; font-weight: 700; border-radius: 12px; padding: 13px 18px; border: none; box-shadow: 0 8px 20px rgba(255, 122, 0, 0.35); transition: all 0.3s ease; margin-bottom: 18px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-sync-alt"></i> Renew Plan Now (₹{{ number_format($renewalAmount, 2) }})
                    </button>

                    {{-- Contact Info (Matching Screenshot dashed container) --}}
                    <div style="background: #fff8f5; border: 1px dashed #fdba74; border-radius: 12px; padding: 12px 16px; text-align: left;">
                        <h5 style="color: #f97316; font-size: 14px; font-weight: 700; margin-bottom: 8px;">
                            Contact us to Renew:
                        </h5>
                        <p style="font-size: 13px; color: #475569; margin-bottom: 4px; font-weight: 500;">
                            <i class="fas fa-phone me-2" style="color: #f97316; width: 16px;"></i> +91 9824734531
                        </p>
                        <p style="font-size: 13px; color: #475569; margin-bottom: 0; font-weight: 500;">
                            <i class="fas fa-envelope me-2" style="color: #f97316; width: 16px;"></i> info@fableadtechnolabs.com
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('customPlanExpiryModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                var myModal = new bootstrap.Modal(modalEl, {
                    backdrop: 'static',
                    keyboard: true
                });
                myModal.show();
            }

            var renewalConfig = {
                email: @json($user->email ?? ''),
                name: @json($user->name ?? ''),
                mobile: @json($user->mobile ?? ($user->phone ?? '9824734531')),
                plan_name: @json($planName),
                renewal_amount: {{ (float)$renewalAmount }},
                base_amount: {{ (float)($baseRenewalAmount ?? $renewalAmount) }},
                tax_amount: {{ (float)($alertTaxAmount ?? 0) }},
                billing_cycle: @json($billingCycle),
                razorpay_key_id: @json($razorpayKeyId)
            };

            function startDashboardPaymentProcess(allowClientMode = false) {
                var $btn = $("#btnDashboardRenewPlan");
                var origBtnHtml = '<i class="fas fa-sync-alt"></i> Renew Plan Now (₹' + Number(renewalConfig.renewal_amount).toFixed(2) + ')';
                $btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="margin-right: 8px;"></span> Initializing Payment...');

                var csrfToken = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';

                $.ajax({
                    url: "{{ route('plan.renewal.createOrder') }}",
                    type: "POST",
                    dataType: "json",
                    data: {
                        email: renewalConfig.email,
                        amount: renewalConfig.renewal_amount,
                        allow_client_mode: allowClientMode ? 1 : 0,
                        _token: csrfToken
                    },
                    success: function(orderRes) {
                        if (!orderRes.status || !orderRes.data) {
                            $btn.prop("disabled", false).html(origBtnHtml);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Order Initialization Error',
                                    text: orderRes.message || 'Failed to initialize payment order.'
                                });
                            } else {
                                alert(orderRes.message || 'Failed to initialize payment order.');
                            }
                            return;
                        }

                        var order = orderRes.data;
                        var rzpKey = order.key_id || renewalConfig.razorpay_key_id;

                        var options = {
                            "key": rzpKey,
                            "amount": order.amount,
                            "currency": order.currency || "INR",
                            "name": order.name || "Fablead Developers Technolab",
                            "description": order.description || ("Plan Renewal - " + renewalConfig.plan_name),
                            "image": "{{ function_exists('image_path') ? image_path('admin/assets/img/shop-logo.png') : '' }}",
                            "prefill": {
                                "name": (order.prefill && order.prefill.name) ? order.prefill.name : renewalConfig.name,
                                "email": (order.prefill && order.prefill.email) ? order.prefill.email : renewalConfig.email,
                                "contact": (order.prefill && order.prefill.contact) ? order.prefill.contact : renewalConfig.mobile
                            },
                            "theme": {
                                "color": "#ff7a00"
                            },
                            "handler": function (payResponse) {
                                $btn.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="margin-right: 8px;"></span> Verifying & Renewing Plan...');

                                $.ajax({
                                    url: "{{ route('plan.renewal.verifyPayment') }}",
                                    type: "POST",
                                    dataType: "json",
                                    data: {
                                        email: renewalConfig.email,
                                        razorpay_order_id: payResponse.razorpay_order_id || (order.order_id || ''),
                                        razorpay_payment_id: payResponse.razorpay_payment_id,
                                        razorpay_signature: payResponse.razorpay_signature || '',
                                        amount: renewalConfig.renewal_amount,
                                        base_amount: renewalConfig.base_amount,
                                        tax_amount: renewalConfig.tax_amount,
                                        unit_amount: renewalConfig.base_amount,
                                        plan_name: renewalConfig.plan_name,
                                        billing_cycle: renewalConfig.billing_cycle,
                                        _token: csrfToken
                                    },
                                    success: function (verifyRes) {
                                        if (verifyRes.status) {
                                            var modalEl = document.getElementById('customPlanExpiryModal');
                                            if (modalEl) {
                                                var modalInstance = bootstrap.Modal.getInstance(modalEl);
                                                if (modalInstance) {
                                                    modalInstance.hide();
                                                }
                                            }

                                            if (typeof Swal !== 'undefined') {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Plan Renewed Successfully!',
                                                    html: 'Your plan <strong>' + (verifyRes.plan_name || renewalConfig.plan_name) + '</strong> has been renewed until <strong>' + (verifyRes.new_end_date || '') + '</strong>.<br><br>Updating dashboard...',
                                                    showConfirmButton: false,
                                                    timer: 2500
                                                }).then(function() {
                                                    window.location.reload();
                                                });
                                            } else {
                                                alert('Plan Renewed Successfully until ' + verifyRes.new_end_date);
                                                window.location.reload();
                                            }
                                        } else {
                                            $btn.prop("disabled", false).html(origBtnHtml);
                                            if (typeof Swal !== 'undefined') {
                                                Swal.fire('Renewal Failed', verifyRes.message || 'Payment verification could not be completed.', 'error');
                                            } else {
                                                alert(verifyRes.message || 'Payment verification failed.');
                                            }
                                        }
                                    },
                                    error: function (xhr) {
                                        $btn.prop("disabled", false).html(origBtnHtml);
                                        var errMsg = xhr.responseJSON?.message || 'Payment verification failed. Please contact support.';
                                        if (typeof Swal !== 'undefined') {
                                            Swal.fire('Verification Error', errMsg, 'error');
                                        } else {
                                            alert(errMsg);
                                        }
                                    }
                                });
                            },
                            "modal": {
                                "ondismiss": function() {
                                    $btn.prop("disabled", false).html(origBtnHtml);
                                }
                            }
                        };

                        if (order.order_id && !order.order_id.startsWith('client_ord_')) {
                            options.order_id = order.order_id;
                        }

                        try {
                            var rzp = new Razorpay(options);
                            rzp.on('payment.failed', function (failRes) {
                                $btn.prop("disabled", false).html(origBtnHtml);
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Payment Failed', failRes.error?.description || 'Payment was declined or cancelled.', 'warning');
                                } else {
                                    alert(failRes.error?.description || 'Payment failed.');
                                }
                            });
                            rzp.open();
                        } catch (err) {
                            $btn.prop("disabled", false).html(origBtnHtml);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Checkout Error', 'Failed to open Razorpay checkout: ' + err.message, 'error');
                            } else {
                                alert('Failed to open Razorpay: ' + err.message);
                            }
                        }
                    },
                    error: function(xhr) {
                        $btn.prop("disabled", false).html(origBtnHtml);
                        var rawErr = xhr.responseJSON?.message || 'Could not connect to payment server.';

                        if (rawErr.includes('Merchant key not authorized') && !allowClientMode) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Payment Gateway Notice',
                                    text: 'Central Razorpay order creation restricted. Switch to client checkout mode?',
                                    showCancelButton: true,
                                    confirmButtonText: 'Direct Checkout',
                                    cancelButtonText: 'Cancel',
                                    confirmButtonColor: '#ff7a00'
                                }).then(function(result) {
                                    if (result.isConfirmed) {
                                        startDashboardPaymentProcess(true);
                                    }
                                });
                            } else {
                                startDashboardPaymentProcess(true);
                            }
                        } else {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Payment Error', rawErr, 'error');
                            } else {
                                alert(rawErr);
                            }
                        }
                    }
                });
            }

            $(document).on('click', '#btnDashboardRenewPlan', function(e) {
                e.preventDefault();
                startDashboardPaymentProcess(false);
            });
        });
    </script>
@endif
