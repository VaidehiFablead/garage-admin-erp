@extends('layout.app')

@section('title', 'My Plan Details')

@section('content')
<style>
    /* Ensure modal close buttons always show cross icon clearly, with and without hover */
    .modal .btn-close-custom {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        border-radius: 50% !important;
        border: none !important;
        outline: none !important;
        font-size: 15px !important;
        cursor: pointer !important;
        transition: all 0.2s ease-in-out !important;
        padding: 0 !important;
        line-height: 1 !important;
        text-decoration: none !important;
    }

    /* White close button variant (for colored/dark headers) */
    .modal .btn-close-custom.btn-close-white-style {
        background-color: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
    }
    .modal .btn-close-custom.btn-close-white-style:hover {
        background-color: rgba(255, 255, 255, 0.35) !important;
        color: #ffffff !important;
        transform: scale(1.08);
    }

    /* Dark/Light close button variant (for white/light headers) */
    .modal .btn-close-custom.btn-close-dark-style {
        background-color: #f1f3f5 !important;
        color: #495057 !important;
    }
    .modal .btn-close-custom.btn-close-dark-style:hover {
        background-color: #e9ecef !important;
        color: #212529 !important;
        transform: scale(1.08);
    }

    #renewPlanModal,
    #upgradePlanModal,
    #planHistoryModal,
    #invoicesListModal {
        z-index: 10050 !important;
    }

    .modal-backdrop {
        z-index: 10040 !important;
    }

    .renewal-mode-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        cursor: pointer;
        background: #fff;
        transition: all 0.15s ease;
    }

    .renewal-mode-card.active {
        border-color: #ff9f43;
        background: #fffaf3;
        box-shadow: 0 2px 8px rgba(255, 159, 67, 0.14);
    }

    .renewal-mode-card .mode-title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 2px;
    }

    .renewal-mode-card .mode-sub {
        font-size: 11px;
        color: #64748b;
    }
</style>
<div class="content">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div class="page-title">
            <h4 style="font-weight: 700; color: #333; margin-bottom: 5px;">My Plan Details</h4>
            <h6 style="color: #777; font-weight: 400;">Overview of your active subscription plan and limits</h6>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn text-white fw-semibold" style="background-color: #eb5e28; border-radius: 6px;" data-bs-toggle="modal" data-bs-target="#invoicesListModal" data-toggle="modal" data-target="#invoicesListModal">
                <i class="fas fa-file-pdf me-1"></i> Download Invoice
            </button>
            <button type="button" class="btn btn-outline-success fw-semibold" style="border-radius: 6px;" data-bs-toggle="modal" data-bs-target="#renewPlanModal" data-toggle="modal" data-target="#renewPlanModal">
                <i class="fas fa-sync-alt me-1"></i> Renew Plan
            </button>
            <!-- <button type="button" class="btn text-white fw-semibold" style="background: linear-gradient(135deg, #6366f1, #4f46e5); border-radius: 6px;" data-bs-toggle="modal" data-bs-target="#upgradePlanModal" data-toggle="modal" data-target="#upgradePlanModal" onclick="loadUpgradePlans()">
                <i class="fas fa-arrow-up me-1"></i> Upgrade Plan
            </button> -->
            <button type="button" class="btn" data-bs-toggle="modal" data-bs-target="#planHistoryModal" data-toggle="modal" data-target="#planHistoryModal" style="color: #24355c; border: 1px solid #24355c; background-color: #fff; font-weight: 600; border-radius: 6px;">
                <i class="fas fa-history me-1"></i> Plan History
            </button>
            <a href="javascript:history.back()" class="btn" style="background-color: #d27936; color: #fff; font-weight: 600; border-radius: 6px;">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    @php
        $planDaysRemaining = 0;
        $isFutureOrToday = false;
        if ($plan->end_date) {
            $endDate = \Carbon\Carbon::parse($plan->end_date)->startOfDay();
            $now = \Carbon\Carbon::now()->startOfDay();
            $planDaysRemaining = $now->diffInDays($endDate, false); 
            $isFutureOrToday = $endDate->greaterThanOrEqualTo($now);
        }
        $renewalPrice = (isset($plan->renewal_price) && (float) $plan->renewal_price > 0)
            ? (float) $plan->renewal_price
            : (float) ($plan->total_amount ?? $plan->price ?? 0);
        $currentCycle = strtolower(trim((string)($plan->duration ?? 'year')));
        
        // Exact rule:
        // If plan is active (end_date >= today): renew from existing expiry date
        // If plan is expired (end_date < today): renew from today
        $renewalStartDateCarbon = ($plan->end_date && $isFutureOrToday)
            ? \Carbon\Carbon::parse($plan->end_date)
            : \Carbon\Carbon::today();

        $renewalEndDateCarbon = (str_contains($currentCycle, 'month'))
            ? $renewalStartDateCarbon->copy()->addMonth()
            : $renewalStartDateCarbon->copy()->addYear();

        $extendedRenewalStartDate = $renewalStartDateCarbon->format('d-m-Y');
        $extendedRenewalDate = $renewalEndDateCarbon->format('d-m-Y');

        $anchorDayNum = $plan->start_date ? (int) \Carbon\Carbon::parse($plan->start_date)->format('j') : (int) date('j');
        $anchorSuffix = match ($anchorDayNum % 10) {
            1 => ($anchorDayNum % 100 === 11 ? 'th' : 'st'),
            2 => ($anchorDayNum % 100 === 12 ? 'th' : 'nd'),
            3 => ($anchorDayNum % 100 === 13 ? 'th' : 'rd'),
            default => 'th',
        };
        $billingAnchorLabel = $anchorDayNum . $anchorSuffix . ' of month';
        $activeModulesCount = is_array($plan->features) ? count($plan->features) : 0;
        $txList = !empty($paymentHistory) ? $paymentHistory : (!empty($planHistory) ? $planHistory : collect([$plan]));
        $txCount = is_countable($txList) ? count($txList) : 0;
    @endphp

    <div class="card mb-4 border-0" style="background: linear-gradient(to right, #24355c, #d27936); color: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap">
            <div class="mb-3 mb-md-0" style="flex: 1 1 auto;">
                <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                    <h2 class="mb-0 text-white me-2 text-capitalize" style="font-weight: 700;">{{ $plan->name }}</h2>
                    @if($planDaysRemaining <= 30)
                    <span class="badge rounded-pill" style="background-color: rgba(243, 156, 18, 0.2); color: #ffd166; border: 1px solid #ffd166; padding: 6px 12px; font-weight: 600;">
                        <i class="fas fa-exclamation-triangle me-1"></i> Expiring Soon ({{ $planDaysRemaining > 0 ? $planDaysRemaining . ' days left' : 'Expired' }})
                    </span>
                    @endif
                    <span class="badge rounded-pill" style="background-color: rgba(255, 255, 255, 0.15); color: #fff; border: 1px solid rgba(255, 255, 255, 0.3); padding: 6px 12px; font-weight: 600; font-size: 12px;">
                        Renewal: ₹{{ number_format($renewalPrice, 2) }}
                    </span>
                </div>
                <p class="mb-3 text-capitalize" style="opacity: 0.85; font-size: 14px;">{{ $plan->subtitle ?? '' }}</p>
                <div class="d-flex gap-4 flex-wrap mb-2" style="font-size: 13px; font-weight: 500;">
                    <div><i class="far fa-calendar-alt me-1" style="color: #ffd166;"></i> Start: {{ $plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('d-m-Y') : 'N/A' }}</div>
                    <div><i class="far fa-calendar-alt me-1" style="color: #ffd166;"></i> End: {{ $plan->end_date ? \Carbon\Carbon::parse($plan->end_date)->format('d-m-Y') : 'N/A' }}</div>
                    <div><i class="fas fa-anchor me-1" style="color: #ffd166;"></i> Billing Anchor Day: {{ $billingAnchorLabel }}</div>
                    <div><i class="far fa-calendar-check me-1" style="color: #ffd166;"></i> New Renewal Date: {{ $extendedRenewalDate }}</div>
                </div>
                <div class="d-flex gap-3 align-items-center flex-wrap mt-2" style="font-size: 13px; font-weight: 500;">
                    <span class="badge rounded-pill" style="background-color: rgba(255, 209, 102, 0.16); color: #ffd166; border: 1px solid rgba(255, 209, 102, 0.55); padding: 6px 12px; font-weight: 600;">
                        <i class="fas fa-sync-alt me-1"></i> Renewal Mode: Keep Anchor (₹{{ number_format($renewalPrice, 2) }})
                    </span>
                    @if($plan->user_limit)
                    <div><i class="fas fa-users me-1" style="color: #ffd166;"></i> User Limit: {{ $plan->user_limit }}</div>
                    @endif
                    @if($plan->branch_limit)
                    <div><i class="fas fa-building me-1" style="color: #ffd166;"></i> Branch Limit: {{ $plan->branch_limit }}</div>
                    @endif
                </div>
            </div>
            
            <div style="background-color: rgba(255,255,255,0.15); padding: 15px 30px; border-radius: 8px; text-align: center; border: 1px solid rgba(255,255,255,0.1);">
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85; margin-bottom: 5px; font-weight: 600;">Renewal Amount</div>
                <h2 class="mb-1 text-white" style="font-weight: 700;">₹{{ number_format($renewalPrice, 2) }}</h2>
                <div style="font-size: 13px; color: #ffd166; font-weight: 500; margin-bottom: 5px;">
                    @if($plan->duration == 'month')
                        1 Month
                    @elseif($plan->duration == 'year')
                        1 Year
                    @else
                        {{ $plan->duration }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1px solid #f1f1f1 !important;">
        <div class="card-header bg-white border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0" style="font-weight: 700; color: #333; font-size: 16px;">
                <i class="fas fa-check-circle text-success me-2" style="font-size: 18px;"></i> Included Features
            </h5>
            <span class="badge rounded-pill" style="background-color: #e6f9ed; color: #1e9e4a; border: 1px solid #b7ebc9; padding: 6px 12px; font-weight: 600; font-size: 12px;">
                <i class="fas fa-shield-alt me-1"></i> {{ $activeModulesCount }} Modules Active
            </span>
        </div>
        <div class="card-body p-4">
            <div class="row">
            @if(is_array($plan->features) && count($plan->features) > 0)
                @foreach($plan->features as $feature)
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="p-3 h-100" style="background-color: #fafbfc; border-radius: 8px; border: 1px solid #f1f1f1; color: #555; font-weight: 500;">
                            <i class="fas fa-check text-success me-2" style="background-color: #e6f9ed; padding: 5px; border-radius: 50%; font-size: 10px;"></i> {{ $feature }}
                        </div>
                    </div>
                @endforeach
            @else
                <div class="col-md-12 mb-3">
                    <div class="p-3" style="background-color: #fafbfc; border-radius: 8px; border: 1px solid #f1f1f1; color: #555; font-weight: 500;">
                        <i class="fas fa-check text-success me-2" style="background-color: #e6f9ed; padding: 5px; border-radius: 50%; font-size: 10px;"></i> All standard features active for this plan.
                    </div>
                </div>
            @endif
            </div>
        </div>
    </div>

    <!-- Transaction History Summary Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1px solid #f1f1f1 !important;">
        <div class="card-header bg-white border-bottom pt-3 pb-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1" style="font-weight: 700; color: #333; font-size: 16px;">
                    <i class="fas fa-file-invoice-dollar me-2" style="color: #24355c;"></i> Transaction History
                </h5>
                <small class="text-muted">Verified subscription &amp; renewal payment transactions</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2" style="font-weight: 600;">
                    <i class="fas fa-list-ul me-1"></i> {{ $txCount }} Transactions
                </span>
                <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" style="border-radius: 6px;" data-bs-toggle="modal" data-bs-target="#planHistoryModal" data-toggle="modal" data-target="#planHistoryModal">
                    <i class="fas fa-expand-alt me-1"></i> View Full Details
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Invoice / Order #</th>
                            <th>Payment Date</th>
                            <th>Plan / Description</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-center pe-4">Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(!empty($paymentHistory) && count($paymentHistory) > 0)
                            @foreach(array_slice($paymentHistory, 0, 5) as $tx)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-light text-dark border font-monospace">
                                            {{ !empty($tx['id']) ? 'INV-' . \Carbon\Carbon::parse($tx['created_at'] ?? now())->format('Y') . '-' . str_pad((string)$tx['id'], 4, '0', STR_PAD_LEFT) : 'INV-CURRENT' }}
                                        </span>
                                    </td>
                                    <td>{{ !empty($tx['created_at']) ? \Carbon\Carbon::parse($tx['created_at'])->format('d M Y, h:i A') : 'N/A' }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $plan->name ?? 'Subscription Plan' }}</div>
                                        <small class="text-muted">{{ $tx['description'] ?? ($tx['razorpay_order_id'] ?? 'Subscription') }}</small>
                                    </td>
                                    <td>
                                        <span class="badge {{ ($tx['payment_type'] ?? '') === 'renewal' ? 'bg-info text-white' : 'bg-primary text-white' }}" style="text-transform: uppercase;">
                                            {{ $tx['payment_type'] ?? 'Purchase' }}
                                        </span>
                                    </td>
                                    <td class="fw-bold text-dark">₹{{ number_format((float) ($tx['amount'] ?? 0), 2) }}</td>
                                    <td>
                                        @php $st = strtolower(trim((string) ($tx['status'] ?? 'paid'))); @endphp
                                        @if(in_array($st, ['paid', 'completed', 'success']))
                                            <span class="badge bg-success">Paid</span>
                                        @elseif($st === 'pending')
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @else
                                            <span class="badge bg-danger">{{ ucfirst($st) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-4">
                                        <a href="{{ route('plans.invoice.pdf', ['transaction_id' => $tx['id'] ?? null]) }}" target="_blank" class="btn btn-sm text-white" style="background-color: #eb5e28; border-radius: 6px;">
                                            <i class="fas fa-download me-1"></i> PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-light text-dark border font-monospace">
                                        INV-{{ date('Y') }}-{{ str_pad((string)($plan->id ?? 1), 4, '0', STR_PAD_LEFT) }}
                                    </span>
                                </td>
                                <td>{{ $plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('d M Y') : date('d M Y') }}</td>
                                <td class="fw-semibold text-dark">{{ $plan->name ?? 'Active Plan' }}</td>
                                <td><span class="badge bg-primary text-white">PURCHASE</span></td>
                                <td class="fw-bold text-dark">₹{{ number_format((float)($plan->total_amount ?? $plan->price ?? 0), 2) }}</td>
                                <td><span class="badge bg-success">Active</span></td>
                                <td class="text-center pe-4">
                                    <a href="{{ route('plans.invoice.pdf') }}" target="_blank" class="btn btn-sm text-white" style="background-color: #eb5e28; border-radius: 6px;">
                                        <i class="fas fa-download me-1"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Renew Plan Modal -->
    <div class="modal fade" id="renewPlanModal" tabindex="-1" aria-labelledby="renewPlanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #24355c, #2e4374); border-bottom: none; padding: 18px 24px;">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="renewPlanModalLabel">
                            <i class="fas fa-sync-alt me-2 text-warning"></i> Renew Current Subscription
                        </h5>
                        <small style="opacity: 0.85;">Plan: {{ $plan->name }} | Current Cycle: {{ ucfirst($plan->duration ?? 'Month') }}</small>
                    </div>
                    <button type="button" class="btn-close-custom btn-close-white-style" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label fw-bold text-dark mb-2" style="font-size: 13px;">Billing Anchor &amp; Renewal Mode</label>
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="renewal-mode-card active" data-mode="keep_all" onclick="selectRenewalMode('keep_all', this)">
                                <div class="mode-title">Keep Anchor (All)</div>
                                <div class="mode-sub">1 cycle &middot; Day {{ $anchorDayNum }}</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="renewal-mode-card" data-mode="keep_negotiate" onclick="selectRenewalMode('keep_negotiate', this)">
                                <div class="mode-title">Keep Anchor (Negotiate)</div>
                                <div class="mode-sub">Waive cycles / discount</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="renewal-mode-card" data-mode="reset_anchor" onclick="selectRenewalMode('reset_anchor', this)">
                                <div class="mode-title">Reset Anchor</div>
                                <div class="mode-sub">Fresh start &middot; Day {{ (int) date('j') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Payment / Renewal Date</label>
                            <input type="date" id="renewalStartDateInput" class="form-control" value="{{ $renewalStartDateCarbon->format('Y-m-d') }}" onchange="recalculateRenewalSummary()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">New Validity End Date</label>
                            <input type="date" id="renewalEndDateInput" class="form-control" value="{{ $renewalEndDateCarbon->format('Y-m-d') }}" readonly style="background-color: #f1f5f9;">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Cycles to Charge</label>
                            <select id="renewalCyclesInput" class="form-select" onchange="recalculateRenewalSummary()">
                                <option value="1" selected>1 of 1</option>
                                <option value="2">2 cycles</option>
                                <option value="3">3 cycles</option>
                                <option value="6">6 cycles</option>
                                <option value="12">12 cycles</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Discount (&#8377;)</label>
                            <input type="number" id="renewalDiscountInput" class="form-control" value="0" min="0" step="0.01" readonly style="background-color: #f1f5f9;" oninput="recalculateRenewalSummary()">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Final Base (&#8377;)</label>
                            <input type="text" id="renewalFinalBaseInput" class="form-control" value="{{ number_format($renewalPrice, 2, '.', '') }}" readonly style="background-color: #f1f5f9;">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Unit Cycle Price</label>
                            <input type="text" class="form-control" value="₹{{ number_format($renewalPrice, 2) }} / {{ ucfirst($plan->duration ?? 'Month') }}" readonly style="background-color: #f1f5f9;">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark" style="font-size: 12px;">Payment Method</label>
                            <select id="renewalPaymentMethod" class="form-select">
                                <option value="razorpay" selected>Razorpay Gateway</option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-light rounded p-3 mb-3 border">
                        <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                            <span class="text-muted">Calculated Base Amount:</span>
                            <span class="fw-semibold text-dark" id="renewalSummaryBase">₹{{ number_format($renewalPrice, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" style="font-size: 13px;">
                            <span class="text-muted">GST (18%):</span>
                            <span class="fw-semibold text-dark" id="renewalSummaryGst">₹{{ number_format($renewalPrice * 0.18, 2) }}</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="font-size: 16px;">Total Payable:</span>
                            <span class="fw-bold" id="renewalSummaryTotal" style="font-size: 20px; color: #d27936;">₹{{ number_format($renewalPrice * 1.18, 2) }}</span>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-0">
                        <i class="fas fa-shield-alt text-info me-2 fs-5"></i>
                        <span>Secure checkout powered by Razorpay. Plan updates immediately upon verification.</span>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn text-white fw-bold px-4" id="btnConfirmRenewal" style="background-color: #24355c;" onclick="processRenewalPayment()">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="renewalSpinner"></span>
                        <i class="fas fa-lock me-1"></i> <span id="btnConfirmRenewalText">Pay ₹{{ number_format($renewalPrice * 1.18, 2) }} &amp; Renew</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Upgrade Plan Modal -->
    <div class="modal fade" id="upgradePlanModal" tabindex="-1" aria-labelledby="upgradePlanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #4f46e5, #7c3aed); border-bottom: none; padding: 20px 24px;">
                    <div>
                        <h5 class="modal-title fw-bold" id="upgradePlanModalLabel">
                            <i class="fas fa-rocket me-2 text-warning"></i> Upgrade Your Plan
                        </h5>
                        <p class="mb-0 small text-white-50">Select a membership package to unlock higher user/branch limits and expanded modules.</p>
                    </div>
                    <button type="button" class="btn-close-custom btn-close-white-style" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div id="upgradeLoadingState" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-3 text-muted">Fetching latest available plans from Super Admin...</p>
                    </div>

                    <div id="upgradeErrorState" class="alert alert-danger d-none" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i> <span id="upgradeErrorMessage">Failed to load plans.</span>
                    </div>

                    <div id="upgradePlansContainer" class="row g-3 d-none">
                        <!-- Dynamically populated membership cards -->
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoices List Modal (Triggered by "Download Invoice" button) -->
    <div class="modal fade" id="invoicesListModal" tabindex="-1" aria-labelledby="invoicesListModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
                <div class="modal-header text-white" style="background-color: #eb5e28; padding: 18px 24px;">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle p-2 bg-white bg-opacity-25 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                            <i class="fas fa-file-invoice text-white fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-white mb-0" id="invoicesListModalLabel">Download Subscription Invoices</h5>
                            <p class="mb-0 small text-white-50">Select and download tax invoices & receipts for all your plan purchases and renewals</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close-custom btn-close-white-style" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 140px;">Invoice / Order #</th>
                                    <th>Payment Date</th>
                                    <th>Plan / Description</th>
                                    <th>Type</th>
                                    <th>Amount Paid</th>
                                    <th>Status</th>
                                    <th class="text-center" style="width: 160px;">Download</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(!empty($paymentHistory) && count($paymentHistory) > 0)
                                    @foreach($paymentHistory as $tx)
                                        <tr>
                                            <td>
                                                <span class="badge bg-light text-dark border font-monospace">
                                                    {{ !empty($tx['id']) ? 'INV-' . \Carbon\Carbon::parse($tx['created_at'] ?? now())->format('Y') . '-' . str_pad((string)$tx['id'], 4, '0', STR_PAD_LEFT) : 'INV-CURRENT' }}
                                                </span>
                                            </td>
                                            <td>
                                                <strong>{{ !empty($tx['created_at']) ? \Carbon\Carbon::parse($tx['created_at'])->format('d M Y, h:i A') : 'N/A' }}</strong>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $plan->name ?? 'Subscription Plan' }}</div>
                                                <small class="text-muted">{{ $tx['description'] ?? ($tx['razorpay_order_id'] ?? 'Subscription') }}</small>
                                            </td>
                                            <td>
                                                <span class="badge {{ ($tx['payment_type'] ?? '') === 'renewal' ? 'bg-info text-white' : 'bg-primary text-white' }}" style="text-transform: uppercase;">
                                                    {{ $tx['payment_type'] ?? 'Purchase' }}
                                                </span>
                                            </td>
                                            <td class="fw-bold text-dark">
                                                ₹{{ number_format((float) ($tx['amount'] ?? 0), 2) }}
                                            </td>
                                            <td>
                                                @php
                                                    $st = strtolower(trim((string) ($tx['status'] ?? 'paid')));
                                                @endphp
                                                @if(in_array($st, ['paid', 'completed', 'success']))
                                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Paid</span>
                                                @elseif($st === 'pending')
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> Pending</span>
                                                @else
                                                    <span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> {{ ucfirst($st) }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('plans.invoice.pdf', ['transaction_id' => $tx['id'] ?? null]) }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background-color: #eb5e28; border-radius: 6px; padding: 6px 14px;">
                                                    <i class="fas fa-download me-1"></i> Download PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td>
                                            <span class="badge bg-light text-dark border font-monospace">
                                                INV-{{ date('Y') }}-{{ str_pad((string)($plan->id ?? 1), 4, '0', STR_PAD_LEFT) }}
                                            </span>
                                        </td>
                                        <td><strong>{{ $plan->start_date ? \Carbon\Carbon::parse($plan->start_date)->format('d M Y') : date('d M Y') }}</strong></td>
                                        <td><div class="fw-bold text-dark">{{ $plan->name ?? 'Active Plan' }}</div></td>
                                        <td><span class="badge bg-primary text-white">PURCHASE</span></td>
                                        <td class="fw-bold text-dark">₹{{ number_format((float)($plan->total_amount ?? $plan->price ?? 0), 2) }}</td>
                                        <td><span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Active</span></td>
                                        <td class="text-center">
                                            <a href="{{ route('plans.invoice.pdf') }}" target="_blank" class="btn btn-sm text-white fw-semibold" style="background-color: #eb5e28; border-radius: 6px; padding: 6px 14px;">
                                                <i class="fas fa-download me-1"></i> Download PDF
                                            </a>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 px-4 py-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Plan History Modal -->
    <div class="modal fade" id="planHistoryModal" tabindex="-1" aria-labelledby="planHistoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 12px;">
                <div class="modal-header border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="modal-title" id="planHistoryModalLabel" style="font-weight: 700; color: #333;"><i class="fas fa-history text-secondary me-2"></i> Plan & Payment History</h5>
                    <button type="button" class="btn-close-custom btn-close-dark-style" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Plan / Description</th>
                                    <th>Type</th>
                                    <th>Payment Method</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th class="text-center" style="width: 100px;">Invoice / Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(!empty($paymentHistory) && count($paymentHistory) > 0)
                                    @foreach($paymentHistory as $tx)
                                        <tr>
                                            <td>
                                                <strong>{{ !empty($tx['created_at']) ? \Carbon\Carbon::parse($tx['created_at'])->format('d M Y, h:i A') : 'N/A' }}</strong>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $plan->name ?? 'Subscription Plan' }}</div>
                                                <small class="text-muted">{{ $tx['description'] ?? ($tx['razorpay_order_id'] ?? '-') }}</small>
                                            </td>
                                            <td>
                                                <span class="badge {{ ($tx['payment_type'] ?? '') === 'renewal' ? 'bg-info text-white' : 'bg-primary text-white' }}" style="text-transform: uppercase;">
                                                    {{ $tx['payment_type'] ?? 'Purchase' }}
                                                </span>
                                            </td>
                                            <td>
                                                <i class="fas fa-credit-card me-1 text-muted"></i> {{ $tx['payment_method'] ?? 'Razorpay' }}
                                            </td>
                                            <td class="fw-bold text-dark">
                                                ₹{{ number_format((float) ($tx['amount'] ?? 0), 2) }}
                                            </td>
                                            <td>
                                                @php
                                                    $st = strtolower(trim((string) ($tx['status'] ?? 'pending')));
                                                @endphp
                                                @if(in_array($st, ['paid', 'completed', 'success']))
                                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Paid</span>
                                                @elseif($st === 'pending')
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> Pending</span>
                                                @else
                                                    <span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> {{ ucfirst($st) }}</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('plans.invoice.pdf', ['transaction_id' => $tx['id'] ?? null]) }}" target="_blank" class="btn btn-sm text-white" style="background-color: #eb5e28; border-radius: 4px; padding: 4px 10px;" title="Download PDF Invoice / Receipt">
                                                    <i class="fas fa-file-pdf me-1"></i> PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif(!empty($planHistory) && count($planHistory) > 0)
                                    @foreach($planHistory as $historyItem)
                                        <tr>
                                            <td>{{ $historyItem->created_at ? \Carbon\Carbon::parse($historyItem->created_at)->format('d M Y') : 'N/A' }}</td>
                                            <td>
                                                <div class="fw-bold">{{ $historyItem->name }}</div>
                                                <small class="text-muted">{{ $historyItem->start_date ? \Carbon\Carbon::parse($historyItem->start_date)->format('d-m-Y') : '-' }} to {{ $historyItem->end_date ? \Carbon\Carbon::parse($historyItem->end_date)->format('d-m-Y') : '-' }}</small>
                                            </td>
                                            <td><span class="badge bg-primary text-white">SUBSCRIPTION</span></td>
                                            <td>Online</td>
                                            <td class="fw-bold">₹{{ number_format($historyItem->total_amount ?? $historyItem->price ?? 0, 2) }}</td>
                                            <td>
                                                @if($historyItem->is_active)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ route('plans.invoice.pdf', $historyItem->id) }}" target="_blank" class="btn btn-sm text-white" style="background-color: #eb5e28; border-radius: 4px; padding: 4px 10px;" title="Download PDF Invoice">
                                                    <i class="fas fa-file-pdf me-1"></i> PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">No plan payment history found.</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    const currentPlanId = {{ $plan->id ?? 'null' }};
    const currentRenewalPrice = {{ (float) $renewalPrice }};
    const currentBillingDuration = '{{ $plan->duration ?? "year" }}';
    let currentRenewalMode = 'keep_all';
    let currentRenewalPayable = parseFloat((currentRenewalPrice * 1.18).toFixed(2));
    const defaultAnchorStartDate = '{{ $renewalStartDateCarbon->format("Y-m-d") }}';

    function selectRenewalMode(mode, cardEl) {
        currentRenewalMode = mode;
        document.querySelectorAll('.renewal-mode-card').forEach(c => c.classList.remove('active'));
        if (cardEl) cardEl.classList.add('active');

        const discountInput = document.getElementById('renewalDiscountInput');
        const startInput = document.getElementById('renewalStartDateInput');
        if (mode === 'keep_negotiate') {
            discountInput.readOnly = false;
            discountInput.style.backgroundColor = '#fff';
        } else {
            discountInput.value = 0;
            discountInput.readOnly = true;
            discountInput.style.backgroundColor = '#f1f5f9';
        }

        if (mode === 'reset_anchor') {
            startInput.value = new Date().toISOString().split('T')[0];
        } else {
            startInput.value = defaultAnchorStartDate;
        }
        recalculateRenewalSummary();
    }

    function recalculateRenewalSummary() {
        const cycles = Math.max(1, parseInt(document.getElementById('renewalCyclesInput')?.value || '1', 10));
        const discount = Math.max(0, parseFloat(document.getElementById('renewalDiscountInput')?.value || '0'));
        const startVal = document.getElementById('renewalStartDateInput')?.value || defaultAnchorStartDate;
        const endInput = document.getElementById('renewalEndDateInput');

        if (startVal && endInput) {
            const d = new Date(startVal + 'T00:00:00');
            if (currentBillingDuration.toLowerCase().includes('month')) {
                d.setMonth(d.getMonth() + cycles);
            } else {
                d.setFullYear(d.getFullYear() + cycles);
            }
            endInput.value = d.toISOString().split('T')[0];
        }

        const grossBase = currentRenewalPrice * cycles;
        const finalBase = Math.max(1, grossBase - discount);
        const gst = parseFloat((finalBase * 0.18).toFixed(2));
        const total = parseFloat((finalBase + gst).toFixed(2));
        currentRenewalPayable = total;

        const fmt = (n) => '₹' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (document.getElementById('renewalFinalBaseInput')) document.getElementById('renewalFinalBaseInput').value = finalBase.toFixed(2);
        if (document.getElementById('renewalSummaryBase')) document.getElementById('renewalSummaryBase').textContent = fmt(finalBase);
        if (document.getElementById('renewalSummaryGst')) document.getElementById('renewalSummaryGst').textContent = fmt(gst);
        if (document.getElementById('renewalSummaryTotal')) document.getElementById('renewalSummaryTotal').textContent = fmt(total);
        if (document.getElementById('btnConfirmRenewalText')) document.getElementById('btnConfirmRenewalText').textContent = 'Pay ' + fmt(total) + ' & Renew';
    }

    document.addEventListener('DOMContentLoaded', function () {
        ['renewPlanModal', 'upgradePlanModal', 'planHistoryModal', 'invoicesListModal'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el && el.parentNode !== document.body) {
                document.body.appendChild(el);
            }
        });
    });

    // Helper for SweetAlert
    function notifyAlert(icon, title, text, callback = null) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: icon,
                title: title,
                text: text,
                confirmButtonColor: '#24355c',
                confirmButtonText: 'OK'
            }).then(() => {
                if (callback) callback();
            });
        } else {
            alert(text);
            if (callback) callback();
        }
    }

    // 1. Process Plan Renewal with Razorpay
    function processRenewalPayment() {
        const btn = document.getElementById('btnConfirmRenewal');
        const spinner = document.getElementById('renewalSpinner');
        
        btn.disabled = true;
        spinner.classList.remove('d-none');

        fetch("{{ route('plans.razorpay.createOrder') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                amount: currentRenewalPayable,
                payment_type: 'renewal',
                billing_cycle: currentBillingDuration,
                description: 'Plan Renewal: {{ addslashes($plan->name ?? "Subscription") }}'
            })
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');

            if (!data.success || !data.order) {
                if (data.message && data.message.includes('credentials not configured')) {
                    notifyAlert('warning', 'Super Admin Notice', 'Razorpay credentials (Key ID and Secret) have not been entered into Super Admin Settings yet. Please configure your Razorpay Key ID and Key Secret in Super Admin Panel -> Settings -> Gateway / Razorpay Settings.');
                } else {
                    notifyAlert('error', 'Initialization Failed', data.message || 'Failed to initialize payment gateway.');
                }
                return;
            }

            const order = data.order;
            const options = {
                key: order.key || order.key_id,
                amount: order.amount,
                currency: order.currency || 'INR',
                name: order.name || 'Plan Renewal',
                description: order.description || 'Renewing active subscription',
                order_id: order.id || order.order_id,
                prefill: order.prefill || {},
                theme: { color: '#24355c' },
                modal: {
                    ondismiss: function() {
                        console.log('Payment modal dismissed by user.');
                    }
                },
                handler: function(response) {
                    verifyPayment({
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_signature: response.razorpay_signature,
                        payment_type: 'renewal',
                        amount: currentRenewalPayable,
                        billing_cycle: currentBillingDuration
                    });
                }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(response) {
                notifyAlert('error', 'Payment Failed', response.error.description || 'Transaction declined.');
            });
            rzp.open();
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            notifyAlert('error', 'Payment Error', 'Error initializing payment: ' + err.message);
        });
    }

    // 2. Load Upgrade Plans dynamically from Super Admin
    function loadUpgradePlans() {
        const loadingState = document.getElementById('upgradeLoadingState');
        const errorState = document.getElementById('upgradeErrorState');
        const container = document.getElementById('upgradePlansContainer');

        loadingState.classList.remove('d-none');
        errorState.classList.add('d-none');
        container.classList.add('d-none');
        container.innerHTML = '';

        fetch("{{ route('plans.upgrade.options') }}", {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async res => {
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('Server returned HTML instead of JSON: ' + (text.substring(0, 150) || 'Unknown response'));
            }
        })
        .then(res => {
            loadingState.classList.add('d-none');
            const plans = res.available_plans || res.data || [];
            if (!res.success || plans.length === 0) {
                errorState.classList.remove('d-none');
                document.getElementById('upgradeErrorMessage').textContent = res.message || 'No upgrade plans available at this time.';
                return;
            }

            container.classList.remove('d-none');
            plans.forEach(membership => {
                let amount = 0;
                let renewalAmount = 0;
                let cycleTitle = membership.billing_title || membership.billing_cycle || 'Yearly';

                if (typeof membership.amount === 'object' && membership.amount !== null) {
                    amount = membership.amount.yearly || membership.amount.monthly || Object.values(membership.amount)[0] || 0;
                } else if (Array.isArray(membership.amount)) {
                    amount = membership.amount[0] || 0;
                } else {
                    amount = parseFloat(membership.amount || 0);
                }

                if (typeof membership.renewal_amount === 'object' && membership.renewal_amount !== null) {
                    renewalAmount = membership.renewal_amount.yearly || membership.renewal_amount.monthly || Object.values(membership.renewal_amount)[0] || 0;
                } else if (Array.isArray(membership.renewal_amount)) {
                    renewalAmount = membership.renewal_amount[0] || 0;
                } else {
                    renewalAmount = parseFloat(membership.renewal_amount || 0);
                }

                let modules = membership.project_modules_data || [];

                let modulesHtml = '';
                if (modules.length > 0) {
                    modulesHtml = modules.slice(0, 5).map(m => `
                        <div class="small text-muted mb-1">
                            <i class="fas fa-check text-success me-1"></i> ${m.name || m}
                        </div>
                    `).join('');
                    if (modules.length > 5) {
                        modulesHtml += `<div class="small text-primary fw-semibold">+ ${modules.length - 5} more modules</div>`;
                    }
                } else {
                    modulesHtml = '<div class="small text-muted">All standard modules included</div>';
                }

                const cardHtml = `
                    <div class="col-md-4 col-sm-6">
                        <div class="card h-100 border shadow-sm" style="border-radius: 12px; transition: transform 0.2s, box-shadow 0.2s;">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="fw-bold mb-0 text-dark">${membership.plan_name}</h5>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">Upgrade</span>
                                </div>
                                <div class="my-3">
                                    <span class="fs-2 fw-bold text-dark">₹${parseFloat(amount || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
                                    <span class="text-muted small">/ ${cycleTitle}</span>
                                    ${renewalAmount ? `<div class="text-muted small mt-1">Renewal at ₹${parseFloat(renewalAmount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>` : ''}
                                </div>
                                <hr class="my-2">
                                <div class="mb-3">
                                    <div class="small text-dark fw-semibold mb-2"><i class="fas fa-users text-primary me-2"></i> Users: ${membership.max_user || 'Unlimited'}</div>
                                    <div class="small text-dark fw-semibold mb-2"><i class="fas fa-building text-primary me-2"></i> Branches: ${membership.max_branch || 'Unlimited'}</div>
                                </div>
                                <div class="mb-4 flex-grow-1">
                                    <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.5px;">Included Modules</div>
                                    ${modulesHtml}
                                </div>
                                <button type="button" class="btn text-white w-100 fw-bold mt-auto" style="background: linear-gradient(135deg, #4f46e5, #7c3aed); border-radius: 8px;" onclick="processUpgradePayment(${membership.id}, ${parseFloat(amount || 0)}, '${membership.plan_name}', '${cycleTitle}')">
                                    <i class="fas fa-arrow-up me-1"></i> Choose & Pay
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', cardHtml);
            });
        })
        .catch(err => {
            loadingState.classList.add('d-none');
            errorState.classList.remove('d-none');
            document.getElementById('upgradeErrorMessage').textContent = 'Error contacting Super Admin: ' + err.message;
        });
    }

    // 3. Process Upgrade Payment with Razorpay
    function processUpgradePayment(membershipId, amount, planName, cycle) {
        fetch("{{ route('plans.razorpay.createOrder') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                amount: amount,
                payment_type: 'upgrade',
                membership_id: membershipId,
                billing_cycle: cycle,
                description: 'Upgrade Plan to ' + planName
            })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.order) {
                notifyAlert('error', 'Upgrade Error', data.message || 'Failed to initialize payment gateway.');
                return;
            }

            const order = data.order;
            const options = {
                key: order.key || order.key_id,
                amount: order.amount,
                currency: order.currency || 'INR',
                name: 'Upgrade to ' + planName,
                description: 'Subscription Plan Upgrade',
                order_id: order.id || order.order_id,
                prefill: order.prefill || {},
                theme: { color: '#4f46e5' },
                modal: {
                    ondismiss: function() {
                        console.log('Upgrade payment modal closed.');
                    }
                },
                handler: function(response) {
                    verifyPayment({
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_signature: response.razorpay_signature,
                        payment_type: 'upgrade',
                        amount: amount,
                        membership_id: membershipId,
                        billing_cycle: cycle
                    });
                }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(response) {
                notifyAlert('error', 'Payment Failed', response.error.description || 'Transaction declined.');
            });
            rzp.open();
        })
        .catch(err => {
            notifyAlert('error', 'Upgrade Error', 'Error initiating upgrade payment: ' + err.message);
        });
    }

    // 4. Verify payment with client backend + Super Admin API
    function verifyPayment(paymentDetails) {
        // Show loading overlay
        const loadingDiv = document.createElement('div');
        loadingDiv.id = 'paymentVerifyingOverlay';
        loadingDiv.style.position = 'fixed';
        loadingDiv.style.top = '0';
        loadingDiv.style.left = '0';
        loadingDiv.style.width = '100vw';
        loadingDiv.style.height = '100vh';
        loadingDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
        loadingDiv.style.display = 'flex';
        loadingDiv.style.flexDirection = 'column';
        loadingDiv.style.alignItems = 'center';
        loadingDiv.style.justifyContent = 'center';
        loadingDiv.style.zIndex = '99999';
        loadingDiv.innerHTML = `
            <div class="spinner-border text-light mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
            <h4 class="text-white fw-bold">Verifying Payment & Syncing Subscription...</h4>
            <p class="text-white-50">Please do not refresh or close the page.</p>
        `;
        document.body.appendChild(loadingDiv);

        fetch("{{ route('plans.razorpay.verify') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(paymentDetails)
        })
        .then(res => res.json())
        .then(data => {
            const overlay = document.getElementById('paymentVerifyingOverlay');
            if (overlay) overlay.remove();

            if (data.success) {
                notifyAlert('success', 'Payment Successful!', data.message || 'Payment successfully verified! Your subscription is now updated.', function() {
                    window.location.reload();
                });
            } else {
                notifyAlert('error', 'Verification Failed', data.message || 'Could not verify payment.');
            }
        })
        .catch(err => {
            const overlay = document.getElementById('paymentVerifyingOverlay');
            if (overlay) overlay.remove();
            notifyAlert('error', 'Verification Error', 'Payment verification error: ' + err.message);
        });
    }
</script>
@endpush

