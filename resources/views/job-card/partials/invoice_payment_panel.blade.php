<style>
    .inv-pay-method-tile {
        flex: 1 1 90px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fff;
        color: #1e293b;
        padding: 10px 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
    }
    .inv-pay-method-tile:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .inv-pay-method-tile.active {
        background: #0f172a;
        color: #fff;
        border-color: #0f172a;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
    }
    .inv-pay-method-tile i {
        display: block;
        font-size: 16px;
        margin-bottom: 4px;
    }
    .inv-pay-method-tile span {
        display: block;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }
</style>

<div class="card border mt-3 mb-2 shadow-none" id="invoicePaymentSection">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h6 class="mb-0 fw-bold text-dark">
                <i class="fas fa-wallet me-1 text-primary"></i> Payment Options
            </h6>
            <span class="badge bg-light text-dark border" id="invPaymentSummaryBadge" style="font-size: 12px;">
                Total: ₹<span id="invPayableTotalText">0.00</span> &nbsp;|&nbsp; Pending: ₹<span id="invPendingTotalText">0.00</span>
            </span>
        </div>

        {{-- Payment Method Tiles --}}
        <div class="d-flex flex-wrap gap-2 mb-3" id="invPaymentMethodTiles">
            <div class="inv-pay-method-tile active" data-tile="pending" data-mode="pending">
                <i class="fas fa-history"></i>
                <span>Pay Later</span>
            </div>
            <div class="inv-pay-method-tile" data-tile="cash" data-mode="cash">
                <i class="fas fa-money-bill-wave"></i>
                <span>Cash</span>
            </div>
            <div class="inv-pay-method-tile" data-tile="debit" data-mode="online">
                <i class="fas fa-credit-card"></i>
                <span>Debit</span>
            </div>
            <div class="inv-pay-method-tile" data-tile="cashonline" data-mode="cashonline">
                <i class="fas fa-wallet"></i>
                <span>Cash+Online</span>
            </div>
            <div class="inv-pay-method-tile" data-tile="scan" data-mode="online">
                <i class="fas fa-qrcode"></i>
                <span>Scan</span>
            </div>
            <div class="inv-pay-method-tile" data-tile="emi" data-mode="emi">
                <i class="fas fa-calendar-alt"></i>
                <span>EMI</span>
            </div>
        </div>

        {{-- Hidden fields consumed by JobCardController::resolvePaymentData --}}
        <input type="hidden" name="payment_mode" id="inv_payment_mode" value="pending">
        <input type="hidden" name="paid_type" id="inv_paid_type" value="full">
        <input type="hidden" name="payable_amount" id="inv_payable_amount" value="0">
        <input type="hidden" name="amount" id="inv_amount" value="0">
        <input type="hidden" name="cash_amount" id="inv_cash_amount" value="0">
        <input type="hidden" name="upi_amount" id="inv_upi_amount" value="0">
        <input type="hidden" name="emi_duration" id="inv_emi_duration" value="">
        <input type="hidden" name="calculated_emi" id="inv_calculated_emi" value="">

        {{-- Dynamic Payment Details --}}
        <div id="invPaymentDetailsPanel" class="d-none border-top pt-3">
            {{-- Paid Type (Cash / Debit / Scan / Cash+Online) --}}
            <div class="row g-2 mb-2" id="invPaidTypeRow">
                <div class="col-md-12">
                    <label class="form-label small fw-semibold mb-1">Paid Type</label>
                    <select id="invPaidTypeSelect" class="form-select form-control form-control-sm">
                        <option value="full">Fully</option>
                        <option value="partial">Partially</option>
                    </select>
                </div>
            </div>

            {{-- Single Amount Row (Cash / Debit / Scan) --}}
            <div class="row g-2 mb-2" id="invSingleAmountRow">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Enter Amount</label>
                    <input type="number" step="0.01" min="0" id="invEnterAmountInput" class="form-control form-control-sm" value="0.00" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Pending Amount</label>
                    <input type="number" step="0.01" min="0" id="invPendingAmountInput" class="form-control form-control-sm" value="0.00" readonly>
                </div>
            </div>

            {{-- Cash + Online Split Row --}}
            <div class="row g-2 mb-2 d-none" id="invSplitAmountRow">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Cash Amount</label>
                    <input type="number" step="0.01" min="0" id="invSplitCashInput" class="form-control form-control-sm" value="0.00">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Online Amount</label>
                    <input type="number" step="0.01" min="0" id="invSplitOnlineInput" class="form-control form-control-sm" value="0.00">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Pending Amount</label>
                    <input type="number" step="0.01" min="0" id="invSplitPendingInput" class="form-control form-control-sm" value="0.00" readonly>
                </div>
            </div>

            {{-- EMI Row --}}
            <div class="row g-2 mb-2 d-none" id="invEmiRow">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">EMI Duration (Months)</label>
                    <input type="number" min="1" max="36" id="invEmiMonthsInput" class="form-control form-control-sm" value="3">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Monthly Installment</label>
                    <input type="number" step="0.01" id="invEmiMonthlyInput" class="form-control form-control-sm" value="0.00" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Pending Amount</label>
                    <input type="number" step="0.01" id="invEmiPendingInput" class="form-control form-control-sm" value="0.00" readonly>
                </div>
            </div>

            {{-- Remark --}}
            <div class="row g-2">
                <div class="col-md-12">
                    <label class="form-label small fw-semibold mb-1">Remark</label>
                    <input type="text" name="payment_remark" id="invPaymentRemark" class="form-control form-control-sm" placeholder="Enter remark">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__invoicePaymentPanelInitialized) return;
        window.__invoicePaymentPanelInitialized = true;

        function initInvoicePaymentPanel() {
            const tiles = document.querySelectorAll('.inv-pay-method-tile');
            const detailsPanel = document.getElementById('invPaymentDetailsPanel');
            const paidTypeRow = document.getElementById('invPaidTypeRow');
            const paidTypeSelect = document.getElementById('invPaidTypeSelect');
            const singleRow = document.getElementById('invSingleAmountRow');
            const splitRow = document.getElementById('invSplitAmountRow');
            const emiRow = document.getElementById('invEmiRow');

            const enterInput = document.getElementById('invEnterAmountInput');
            const pendingInput = document.getElementById('invPendingAmountInput');
            const splitCashInput = document.getElementById('invSplitCashInput');
            const splitOnlineInput = document.getElementById('invSplitOnlineInput');
            const splitPendingInput = document.getElementById('invSplitPendingInput');
            const emiMonthsInput = document.getElementById('invEmiMonthsInput');
            const emiMonthlyInput = document.getElementById('invEmiMonthlyInput');
            const emiPendingInput = document.getElementById('invEmiPendingInput');

            const hMode = document.getElementById('inv_payment_mode');
            const hPaidType = document.getElementById('inv_paid_type');
            const hPayable = document.getElementById('inv_payable_amount');
            const hAmount = document.getElementById('inv_amount');
            const hCash = document.getElementById('inv_cash_amount');
            const hUpi = document.getElementById('inv_upi_amount');
            const hEmiDur = document.getElementById('inv_emi_duration');
            const hCalcEmi = document.getElementById('inv_calculated_emi');
            const totalText = document.getElementById('invPayableTotalText');
            const pendingText = document.getElementById('invPendingTotalText');

            if (!tiles.length || !hMode) return;

            let activeMode = 'pending';

            function getGrandTotal() {
                const summaryEl = document.getElementById('grand_total_summary');
                return Math.max(0, parseFloat(summaryEl ? summaryEl.value : 0) || 0);
            }

            function syncCalculations() {
                const total = getGrandTotal();
                if (totalText) totalText.textContent = total.toFixed(2);
                hPayable.value = total.toFixed(2);
                hMode.value = activeMode;

                const paidType = paidTypeSelect.value || 'full';
                hPaidType.value = paidType;

                if (activeMode === 'pending') {
                    detailsPanel.classList.add('d-none');
                    if (pendingText) pendingText.textContent = total.toFixed(2);
                    hAmount.value = '0';
                    hCash.value = '0';
                    hUpi.value = '0';
                    hEmiDur.value = '';
                    hCalcEmi.value = '';
                    return;
                }

                detailsPanel.classList.remove('d-none');

                if (activeMode === 'cash' || activeMode === 'online') {
                    paidTypeRow.classList.remove('d-none');
                    singleRow.classList.remove('d-none');
                    splitRow.classList.add('d-none');
                    emiRow.classList.add('d-none');
                    hEmiDur.value = '';
                    hCalcEmi.value = '';

                    if (paidType === 'full') {
                        enterInput.value = total.toFixed(2);
                        enterInput.readOnly = true;
                        pendingInput.value = '0.00';
                        if (pendingText) pendingText.textContent = '0.00';
                        hAmount.value = total.toFixed(2);
                        hCash.value = activeMode === 'cash' ? total.toFixed(2) : '0';
                        hUpi.value = activeMode === 'online' ? total.toFixed(2) : '0';
                    } else {
                        enterInput.readOnly = false;
                        const paid = Math.max(0, parseFloat(enterInput.value) || 0);
                        const pending = Math.max(0, total - paid);
                        pendingInput.value = pending.toFixed(2);
                        if (pendingText) pendingText.textContent = pending.toFixed(2);
                        hAmount.value = paid.toFixed(2);
                        hCash.value = activeMode === 'cash' ? paid.toFixed(2) : '0';
                        hUpi.value = activeMode === 'online' ? paid.toFixed(2) : '0';
                    }
                } else if (activeMode === 'cashonline') {
                    paidTypeRow.classList.remove('d-none');
                    singleRow.classList.add('d-none');
                    splitRow.classList.remove('d-none');
                    emiRow.classList.add('d-none');
                    hEmiDur.value = '';
                    hCalcEmi.value = '';

                    const cashVal = Math.max(0, parseFloat(splitCashInput.value) || 0);
                    let onlineVal = Math.max(0, parseFloat(splitOnlineInput.value) || 0);
                    if (paidType === 'full') {
                        onlineVal = Math.max(0, total - cashVal);
                        splitOnlineInput.value = onlineVal.toFixed(2);
                        splitOnlineInput.readOnly = true;
                    } else {
                        splitOnlineInput.readOnly = false;
                    }
                    const pending = Math.max(0, total - (cashVal + onlineVal));
                    splitPendingInput.value = pending.toFixed(2);
                    if (pendingText) pendingText.textContent = pending.toFixed(2);
                    hCash.value = cashVal.toFixed(2);
                    hUpi.value = onlineVal.toFixed(2);
                    hAmount.value = (cashVal + onlineVal).toFixed(2);
                } else if (activeMode === 'emi') {
                    paidTypeRow.classList.add('d-none');
                    singleRow.classList.add('d-none');
                    splitRow.classList.add('d-none');
                    emiRow.classList.remove('d-none');

                    const months = Math.max(1, parseInt(emiMonthsInput.value, 10) || 1);
                    const monthly = total / months;
                    const pending = Math.max(0, total - monthly);
                    emiMonthlyInput.value = monthly.toFixed(2);
                    emiPendingInput.value = pending.toFixed(2);
                    if (pendingText) pendingText.textContent = pending.toFixed(2);
                    hPaidType.value = 'partial';
                    hEmiDur.value = String(months);
                    hCalcEmi.value = monthly.toFixed(2);
                    hAmount.value = monthly.toFixed(2);
                    hCash.value = '0';
                    hUpi.value = '0';
                }
            }

            tiles.forEach(function (tile) {
                tile.addEventListener('click', function () {
                    tiles.forEach(t => t.classList.remove('active'));
                    tile.classList.add('active');
                    activeMode = tile.dataset.mode || 'pending';
                    if (activeMode === 'cash' || activeMode === 'online') {
                        paidTypeSelect.value = 'full';
                    } else if (activeMode === 'cashonline') {
                        paidTypeSelect.value = 'full';
                        splitCashInput.value = getGrandTotal().toFixed(2);
                    }
                    syncCalculations();
                });
            });

            paidTypeSelect.addEventListener('change', function () {
                if (this.value === 'partial') {
                    enterInput.value = '';
                    splitCashInput.value = '0.00';
                    splitOnlineInput.value = '0.00';
                }
                syncCalculations();
            });

            [enterInput, splitCashInput, splitOnlineInput, emiMonthsInput].forEach(function (inp) {
                inp.addEventListener('input', syncCalculations);
            });

            // Observe grand_total_summary updates
            const summaryInput = document.getElementById('grand_total_summary');
            if (summaryInput) {
                const origDescriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
                setInterval(function () {
                    if (hPayable.value !== (parseFloat(summaryInput.value) || 0).toFixed(2)) {
                        syncCalculations();
                    }
                }, 400);
            }

            syncCalculations();
            window.syncInvoicePaymentPanel = syncCalculations;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initInvoicePaymentPanel);
        } else {
            initInvoicePaymentPanel();
        }
    })();
</script>
