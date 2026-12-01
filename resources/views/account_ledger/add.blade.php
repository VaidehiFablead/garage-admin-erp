@extends('layout.app')
@section('title', 'Account Ledger')
@section('content')
    <style>
        @media screen and (max-width: 767px) {
            .form-group {
                margin-bottom: 10px;
            }
        }

        /* Global Select2 improvements */
        .select2-dropdown {
            z-index: 9999 !important;
            background: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .select2-container--open .select2-selection {
            z-index: 9998 !important;
        }

        /* Desktop: show all columns normally */
        @media (min-width: 769px) {

            table thead th,
            table tbody td {
                display: table-cell !important;
            }

            /* Hide the Details toggle column on desktop */
            table thead th.details-column,
            table tbody td.details-cell {
                display: none !important;
            }
        }

        /* Mobile: hide non-essential columns, show Details toggle */
        @media (max-width: 768px) {

            table thead th:nth-child(n+3),
            table tbody td:nth-child(n+3) {
                display: none !important;
            }

            table thead th.details-column,
            table tbody td.details-cell {
                display: table-cell !important;
                text-align: center;
                vertical-align: middle;
                width: 50px;
            }

            .toggle-details i {
                font-size: 18px;
            }

            .toggle-details {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 18px;
                height: 18px;
                border-radius: 50%;
                background: #ff9f43;
            }

            .toggle-details i {
                color: #fff;
                font-size: 12px;
                line-height: 1;
            }

            .toggle-details.is-open {
                background: #dc3545;
            }

            /* Style for first column wrapping */
            table tbody td:first-child {
                display: block !important;
                max-width: calc(100vw - 100px) !important;
            }

            table tbody td:first-child .collapse,
            table tbody td:first-child .collapse .card {
                width: 100% !important;
            }
        }

        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            /* Match Bootstrap form-control height */
            border: 1px solid #ced4da;
            border-radius: 4px;
            display: flex;
            align-items: center;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #f1f2f3;
            /* Bootstrap primary */
            color: #474747;
            border: none;
            border-radius: 3px;
            padding: 2px 6px;
            margin-top: 4px;
        }

        /* Mobile only: wrap long vendor/customer names in collapse detail cards */
        @media (max-width: 575.98px) {
            .collapse .card-body p {
                word-break: break-word;
                overflow-wrap: break-word;
            }
        }
        @media (max-width: 575.98px) {
            .collapse .card-body p,
            .collapse .card-body span {
                word-break: break-word;
                overflow-wrap: break-word;
                white-space: normal;
            }
        }

        /* iPad Pro (1024x1366) and Nest Hub (1024x600) - Tablet Optimization */
        @media only screen and (width: 1024px) {
            /* Filter form row optimization */
            #appointmentForm .row {
                gap: 0;
            }

            /* Adjust filter field columns for tablet */
            #appointmentForm .col-lg-3 {
                flex: 0 0 25%;
                max-width: 25%;
                padding-right: 8px;
                padding-left: 8px;
            }

            #appointmentForm .col-lg-2 {
                flex: 0 0 16.66%;
                max-width: 16.66%;
                padding-right: 8px;
                padding-left: 8px;
            }

            /* Ensure buttons stay on same row */
            .d-flex.justify-content-end {
                gap: 8px;
            }

            .btn-sm {
                white-space: nowrap;
                font-size: 13px;
                padding: 6px 10px;
            }

            /* Remove extra padding on form groups */
            #appointmentForm .form-group {
                margin-bottom: 0;
            }

            /* Optimize Select2 dropdown width */
            #appointmentForm .select2-container {
                width: 100% !important;
            }

            /* Vehicle number field styling */
            .v_num {
                padding-right: 8px;
                padding-left: 8px;
            }

            .v_num .form-group {
                margin-bottom: 0;
            }

            /* Ensure proper alignment in filter row */
            #appointmentForm .form-control,
            #appointmentForm .select2-container--default .select2-selection--single {
                height: 38px;
                font-size: 13px;
            }
        }

        /* iPad Pro Landscape (1366x1024) adjustment */
        @media only screen and (width: 1366px) and (height: 1024px) {
            #appointmentForm .col-lg-3 {
                flex: 0 0 20%;
                max-width: 20%;
            }

            #appointmentForm .col-lg-2 {
                flex: 0 0 15%;
                max-width: 15%;
            }
        }

        /* Nest Hub specific (1024x600) - more horizontal layout */
        @media only screen and (width: 1024px) and (height: 600px) {
            #appointmentForm .row {
                display: flex;
                flex-wrap: nowrap;
                gap: 8px;
            }

            #appointmentForm .col-lg-3 {
                flex: 0 0 auto;
                max-width: none;
                min-width: 180px;
                padding: 0;
            }

            #appointmentForm .col-lg-2 {
                flex: 0 0 auto;
                max-width: none;
                min-width: 130px;
                padding: 0;
            }

            .v_num {
                flex: 0 0 auto;
                max-width: none;
                min-width: 150px;
                padding: 0;
            }

            /* Buttons on Nest Hub */
            .d-flex.justify-content-end {
                flex: 1;
                justify-content: flex-end !important;
                margin-left: auto;
                gap: 6px;
            }

            .btn-sm {
                font-size: 12px;
                padding: 5px 8px;
            }
        }

        /* Nest Hub Max (1280x800) - wider horizontal layout */
        @media only screen and (width: 1280px) and (height: 800px) {
            #appointmentForm .row {
                display: flex;
                flex-wrap: nowrap;
                gap: 12px;
                align-items: flex-end;
            }

            #appointmentForm .col-lg-3 {
                flex: 0 0 auto;
                max-width: none;
                min-width: 200px;
                padding: 0;
            }

            #appointmentForm .col-lg-2 {
                flex: 0 0 auto;
                max-width: none;
                min-width: 150px;
                padding: 0;
            }

            .v_num {
                flex: 0 0 auto;
                max-width: none;
                min-width: 180px;
                padding: 0;
            }

            /* Buttons on Nest Hub Max */
            .d-flex.justify-content-end {
                flex: 1;
                justify-content: flex-end !important;
                margin-left: auto;
                gap: 8px;
            }

            .btn-sm {
                font-size: 13px;
                padding: 6px 10px;
            }

            /* Filter form styling for Max */
            #appointmentForm .form-control,
            #appointmentForm .select2-container--default .select2-selection--single {
                height: 38px;
                font-size: 13px;
            }
        }

    </style>
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Account Ledger</h4>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <!-- View PDF & Excel buttons -->
                <div class="d-flex justify-content-end mb-3">
                    <button type="button" class="btn btn-sm text-white btn-success me-2" id="viewCsvBtn">
                        <i class="fas fa-file-csv"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-sm text-white btn-danger" id="viewPdfBtn">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                </div>
                <form id="appointmentForm">
                    <div class="row">
                        <div class="col-lg-3 col-sm-6 col-6">
                            <div class="form-group">
                                <label>Select Type</label>
                                <select id="type_selector" class="form-control select2">
                                    <option value="">-- Select Type --</option>
                                    <option value="customer">Customer</option>
                                    <option value="vendor">Vendor</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6 col-6">
                            <div class="form-group">
                                <label>Customer Name</label>
                                <select name="customer_id" id="customer_id" class="form-control select2">
                                    <option value="">Select Customer</option>
                                    <option value="all">All Customers</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id ?? 'null' }}|{{ ucwords($customer->name) }}"
                                            data-subbranch-id="{{ $customer->subbranch_id }}">
                                            {{ ucwords($customer->name) }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="text-danger error-customer_id"></span>
                            </div>
                        </div>

                        <div class="col-lg-3 col-sm-6 col-6">
                            <div class="form-group">
                                <label>Vendor Name</label>
                                <select name="vendor_id" id="vendor_id" class="form-control select2">
                                    <option value="">Select Vendor</option>
                                    <option value="all">All Vendors</option>
                                    @foreach ($vendors as $vendor)
                                        <option value="{{ $vendor->id ?? 'null' }}|{{ ucwords($vendor->name) }}"
                                            data-branch-id="{{ $vendor->branch_id }}">
                                            {{ ucwords($vendor->name) }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="text-danger error-vendor_id"></span>
                            </div>
                        </div>

                        <div class="col-lg-2 col-sm-6 col-6" style="overflow: hidden;">
                            <div class="form-group">
                                <label>Month</label>
                                <select name="month[]" id="month" class="form-control select2" multiple>
                                    {{-- ✅ Multiple select --}}
                                    <option value="all">All Months</option>
                                    @for ($i = 1; $i <= 12; $i++)
                                        <option value="{{ $i }}">
                                            {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                                        </option>
                                    @endfor
                                </select>
                                <span class="text-danger error-month"></span>
                            </div>
                        </div>


                        <div class="col-lg-2 col-sm-6 col-6">
                            <div class="form-group">
                                <label>Year</label>
                                @php
                                    $currentYear = date('Y');
                                    $years = range($currentYear, $currentYear - 5);
                                @endphp

                                <select name="year" id="year" class="form-control select2">
                                    <option value="">Select Year</option>
                                    @foreach ($years as $year)
                                        <option value="{{ $year }}" {{ $year == $currentYear ? 'selected' : '' }}>
                                            {{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="text-danger error-year"></span>
                            </div>
                        </div>
                        @php
                            $subAdminId = session('selectedSubAdminId');
                        @endphp
                        @if(empty($subAdminId))
                            <div class="col-lg-2 col-sm-6 col-6 v_num">
                                <div class="form-group">
                                    <label>Vehicle Number</label>
                                    <input type="text" name="vehicle_number" id="vehicle_number" class="form-control">
                                    <span class="text-danger error-vehicle_number"></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </form>
                <div id="paymentDetails">
                    <!-- Payment details will be displayed here -->
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function () {
            // Detect if device is iPad Pro, Nest Hub, or Nest Hub Max
            const isTabletDevice = () => {
                const width = window.innerWidth;
                const height = window.innerHeight;
                // iPad Pro: 1024x1366, Nest Hub: 1024x600, Nest Hub Max: 1280x800
                return (width === 1024 && (height === 1366 || height === 600)) || 
                       (width === 1024 && height === 1024) ||
                       (width === 1280 && height === 800);
            };

            const isTablet = isTabletDevice();

            // Function to position Select2 dropdown properly
            const positionSelect2Dropdown = (selectElement) => {
                if (!isTablet) return;

                selectElement.on('select2:open', function() {
                    setTimeout(() => {
                        const dropdown = $('.select2-dropdown--below');
                        if (dropdown.length) {
                            const select2Container = selectElement.next('.select2-container');
                            const offset = select2Container.offset();
                            const height = select2Container.height();

                            dropdown.css({
                                'position': 'fixed',
                                'top': (offset.top + height + 8) + 'px',
                                'left': offset.left + 'px',
                                'width': select2Container.width() + 'px',
                                'z-index': 9999
                            });
                        }
                    }, 50);
                });
            };

            const select2Config = {
                placeholder: 'Select an option',
                width: '100%',
                dropdownParent: isTablet ? $(document.body) : undefined
            };

            $('.select2').select2(select2Config);
            $('.select2').each(function() {
                positionSelect2Dropdown($(this));
            });

            $("#customer_id").closest(".col-lg-3").hide();
            $("#vendor_id").closest(".col-lg-3").hide();

            // Show dropdown based on type selector
            $("#type_selector").on("change", function () {
                let type = $(this).val();
                if (type === "customer") {
                    $("#customer_id").closest(".col-lg-3").show();
                    $("#vendor_id").closest(".col-lg-3").hide().val("");
                    $(".v_num").show();
                } else if (type === "vendor") {
                    $("#vendor_id").closest(".col-lg-3").show();
                    $("#customer_id").closest(".col-lg-3").hide().val("");
                    $(".v_num").hide();
                } else {
                    $("#customer_id, #vendor_id").closest(".col-lg-3").hide().val("");
                    $(".v_num").show();
                }

                fetchPayments(); // call after selecting type
            });

            // Handle customer or vendor selection
            $("#customer_id, #vendor_id, #month, #year").on("change", fetchPayments);

            // Vehicle input with debounce
            let debounceTimer;
            $("#vehicle_number").on("input", function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(fetchPayments, 500);
            });
            var selectedSubAdminId1 = localStorage.getItem("selectedSubAdminId");

            function fetchPayments() {
                var authToken = localStorage.getItem("authToken");
                var months = $("#month").val();
                var year = $("#year").val();
                var vehicleNumber = $("#vehicle_number").val()?.trim() || "";


                let type = $("#type_selector").val(); // dynamically get type
                if (!type) return; // do nothing if type not selected

                let selectedValue = type === "customer" ? $("#customer_id").val() : $("#vendor_id").val();
                if (!selectedValue) return;

                let parts = selectedValue.split("|");
                let userId = parts[0] !== "null" ? parts[0] : null;
                let name = parts[1] || null;

                // Store branch/subbranch dynamically
                let branchKey = type === "customer" ? "selectedSubBranchId" : "selectedBranchId";
                let branchId = $("#" + (type === "customer" ? "customer_id" : "vendor_id")).find(":selected").data(type === "customer" ? "subbranch-id" : "branch-id");
                if (branchId) localStorage.setItem(branchKey, branchId);

                $.ajax({
                    url: "/api/get-payment-details",
                    type: "GET",
                    headers: { "Authorization": "Bearer " + authToken },
                    data: {
                        type: type,
                        id: userId,
                        name: name,
                        month: months,
                        year: year,
                        selectedSubAdminId1: selectedSubAdminId1,
                        vehicle_number: vehicleNumber,
                    },
                    success: function (response) {
                        displayPaymentDetails(response);
                    },
                    error: function (xhr, status, error) {
                        console.error(error);
                        $("#paymentDetails").html('<div class="text-danger">Failed to fetch payment details.</div>');
                    },
                });
            }


            function displayPaymentDetails(data) {
                const currency = (data.settings && data.settings.currency_symbol) ? data.settings.currency_symbol : '₹';
                const currencyPosition = (data.settings && data.settings.currency_position) ? data.settings.currency_position : 'left';

                function formatCurrency(amount) {
                    const formatted = parseFloat(amount || 0).toFixed(2);
                    return currencyPosition === 'left' ? `${currency}${formatted}` : `${formatted}${currency}`;
                }

                function escapeHtml(text) {
                    return String(text ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                function capitalize(str) {
                    if (!str) return '-';
                    return String(str).charAt(0).toUpperCase() + String(str).slice(1);
                }

                function formatDate(dateStr) {
                    if (!dateStr || dateStr === '-') return '-';
                    const raw = String(dateStr).split('T')[0].split(' ')[0];
                    const parts = raw.split('-');
                    if (parts.length === 3 && parts[0].length === 4) {
                        return `${parts[2]}-${parts[1]}-${parts[0]}`;
                    }
                    return raw;
                }

                const type = data.type || $('#type_selector').val(); // 'customer' or 'vendor'
                const ledgerEntries = [];

                if (type === 'customer') {
                    const bills = {};

                    (data.paidPayments || []).forEach(p => {
                        const doc = p.jobcard || p.order;
                        if (doc) {
                            const key = p.jobcard ? `jc_${doc.id || doc.job_card_number}` : `ord_${doc.id || doc.order_number}`;
                            if (!bills[key]) {
                                bills[key] = {
                                    isJobCard: !!p.jobcard,
                                    vchNo: doc.job_card_number || doc.order_number || '-',
                                    amount: parseFloat(doc.total_subtotal_amount ?? doc.total_amount ?? 0),
                                    date: doc.date || doc.created_at || '-',
                                    vehicleNo: doc.vehicle_no || '',
                                };
                            }
                        }
                    });

                    (data.pendingPayments || []).forEach(p => {
                        const isJobCard = !!p.job_card_number;
                        const key = isJobCard ? `jc_${p.id || p.job_card_number}` : `ord_${p.id || p.order_number}`;
                        if (!bills[key]) {
                            bills[key] = {
                                isJobCard: isJobCard,
                                vchNo: p.job_card_number || p.order_number || '-',
                                amount: parseFloat(p.total_subtotal_amount ?? p.total_amount ?? 0),
                                date: p.date || p.created_at || '-',
                                vehicleNo: p.vehicle_no || '',
                            };
                        }
                    });

                    Object.values(bills).forEach(bill => {
                        ledgerEntries.push({
                            date: bill.date,
                            displayDate: formatDate(bill.date),
                            particulars: bill.isJobCard
                                ? ('Job Card' + (bill.vehicleNo ? ` (${bill.vehicleNo})` : ''))
                                : 'Tax Invoice',
                            vchType: bill.isJobCard ? 'Job Card' : 'Sale',
                            vchNo: bill.vchNo,
                            debit: bill.amount,
                            credit: 0,
                        });
                    });

                    (data.paidPayments || []).forEach(p => {
                        const paidAmt = parseFloat(p.payment_amount || 0);
                        if (paidAmt <= 0) return;
                        const doc = p.jobcard || p.order;
                        const vchNo = doc ? (doc.job_card_number || doc.order_number || '-') : '-';
                        const payDate = p.payment_date || (doc ? (doc.date || doc.created_at) : null) || '-';
                        const method = capitalize(p.payment_method || 'Payment');

                        ledgerEntries.push({
                            date: payDate,
                            displayDate: formatDate(payDate),
                            particulars: `${method} Payment`,
                            vchType: 'Payment',
                            vchNo: vchNo,
                            debit: 0,
                            credit: paidAmt,
                        });
                    });
                } else if (type === 'vendor') {
                    const bills = {};

                    (data.paidPayments || []).forEach(p => {
                        const key = `pur_${p.invoice_id || p.invoice_number || p.id}`;
                        if (!bills[key]) {
                            bills[key] = {
                                vchNo: p.invoice_number || p.invoice_id || '-',
                                amount: parseFloat(p.total_amount || p.grand_total || 0),
                                date: p.date || p.purchase_date || p.created_at || '-',
                            };
                        }
                    });

                    (data.pendingPayments || []).forEach(p => {
                        const key = `pur_${p.invoice_id || p.invoice_number || p.id}`;
                        if (!bills[key]) {
                            bills[key] = {
                                vchNo: p.invoice_number || p.id || '-',
                                amount: parseFloat(p.total_amount || p.grand_total || 0),
                                date: p.date || p.purchase_date || p.created_at || '-',
                            };
                        }
                    });

                    Object.values(bills).forEach(bill => {
                        ledgerEntries.push({
                            date: bill.date,
                            displayDate: formatDate(bill.date),
                            particulars: 'Purchase Invoice',
                            vchType: 'Purchase',
                            vchNo: bill.vchNo,
                            debit: 0,
                            credit: bill.amount,
                        });
                    });

                    (data.paidPayments || []).forEach(p => {
                        const paidAmt = parseFloat(p.paid_amount || 0);
                        if (paidAmt <= 0) return;
                        const payDate = p.date || p.payment_date || p.created_at || '-';
                        const method = capitalize(p.payment_mode || p.payment_method || 'Payment');

                        ledgerEntries.push({
                            date: payDate,
                            displayDate: formatDate(payDate),
                            particulars: `${method} Payment`,
                            vchType: 'Payment',
                            vchNo: p.invoice_number || p.invoice_id || '-',
                            debit: paidAmt,
                            credit: 0,
                        });
                    });
                }

                ledgerEntries.sort((a, b) => {
                    const d1 = new Date(a.date);
                    const d2 = new Date(b.date);
                    if (isNaN(d1) && isNaN(d2)) return 0;
                    if (isNaN(d1)) return 1;
                    if (isNaN(d2)) return -1;
                    return d1 - d2;
                });

                let totalDebit = 0;
                let totalCredit = 0;

                let html = `
                    <div class="card shadow mb-4">
                        <div class="card-header text-dark">
                            <h5 class="mb-0 fw-bold">Account Ledger</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped mb-0" id="unified-ledger-table">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Particulars</th>
                                            <th>Vch Type</th>
                                            <th>Vch No.</th>
                                            <th>Debit</th>
                                            <th>Credit</th>
                                        </tr>
                                    </thead>
                                    <tbody>`;

                if (ledgerEntries.length > 0) {
                    ledgerEntries.forEach(entry => {
                        totalDebit += entry.debit;
                        totalCredit += entry.credit;

                        html += `
                            <tr>
                                <td>${escapeHtml(entry.displayDate)}</td>
                                <td>${escapeHtml(entry.particulars)}</td>
                                <td>${escapeHtml(entry.vchType)}</td>
                                <td>${escapeHtml(entry.vchNo)}</td>
                                <td>${entry.debit > 0 ? formatCurrency(entry.debit) : '-'}</td>
                                <td>${entry.credit > 0 ? formatCurrency(entry.credit) : '-'}</td>
                            </tr>`;
                    });

                    const diff = Math.abs(totalDebit - totalCredit);
                    let closingDebit = 0;
                    let closingCredit = 0;
                    if (totalDebit < totalCredit) {
                        closingDebit = diff;
                    } else if (totalCredit < totalDebit) {
                        closingCredit = diff;
                    }

                    const grandTotalDebit = totalDebit + closingDebit;
                    const grandTotalCredit = totalCredit + closingCredit;

                    html += `
                        <tr style="border-top: 2px solid #333; border-bottom: 1px solid #333;">
                            <td colspan="4" class="fw-bold text-dark">Total Transactions</td>
                            <td class="fw-bold text-dark">${formatCurrency(totalDebit)}</td>
                            <td class="fw-bold text-dark">${formatCurrency(totalCredit)}</td>
                        </tr>
                        <tr style="background-color: #f1f2f4; border-bottom: 2px solid #333;">
                            <td colspan="4" class="fw-bold text-dark">Closing Balance</td>
                            <td class="text-dark">${closingDebit > 0 ? formatCurrency(closingDebit) : '-'}</td>
                            <td class="text-dark">${closingCredit > 0 ? formatCurrency(closingCredit) : '-'}</td>
                        </tr>
                        <tr style="border-bottom: 2px solid #333;">
                            <td colspan="4"></td>
                            <td class="fw-bold text-dark">${formatCurrency(grandTotalDebit)}</td>
                            <td class="fw-bold text-dark">${formatCurrency(grandTotalCredit)}</td>
                        </tr>`;
                } else {
                    html += `<tr><td colspan="6" class="text-center text-muted">No record available</td></tr>`;
                }

                html += `
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>`;

                $('#paymentDetails').html(html);
            }


            $('#viewCsvBtn').on('click', function () {
                const type = $('#type_selector').val(); // 'customer' or 'vendor'
                if (!type) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Missing Type',
                        text: 'Please select Customer or Vendor before generating PDF.',
                    });
                    return;
                }

                let id, name, gstNum = '';
                if (type === 'customer') {
                    const selectedValue = $('#customer_id').val();
                    if (!selectedValue) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Missing Customer',
                            text: 'Please select a customer before generating PDF.',
                        });
                        return;
                    }
                    const parts = selectedValue.split('|');
                    id = parts[0] !== 'null' ? parts[0] : '';
                    name = parts[1] || '';
                    gstNum = $('#customer_id option:selected').data('gst') || '';
                } else if (type === 'vendor') {
                    const selectedValue = $('#vendor_id').val();
                    if (!selectedValue) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Missing Vendor',
                            text: 'Please select a vendor before generating PDF.',
                        });
                        return;
                    }
                    const parts = selectedValue.split('|');
                    id = parts[0] !== 'null' ? parts[0] : '';
                    name = parts[1] || '';
                }

                const months = $('#month').val();
                const year = $('#year').val();
                const vehicleNumber = $('#vehicle_number').length ? $('#vehicle_number').val().trim() : '';
                const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
                const authToken = localStorage.getItem("authToken");

                Swal.fire({
                    title: 'Generating Excel...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '/api/export-account-ledger',
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                    },
                    data: {
                        type: type,               // send type to backend
                        id: id,                   // customer_id or vendor_id
                        name: name,               // customer_name or vendor_name
                        gst_num: gstNum,          // only for customer
                        month: months,
                        year: year,
                        vehicle_number: vehicleNumber,
                        selectedSubAdminId: selectedSubAdminId
                    },
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function (blob, status, xhr) {
                        Swal.close(); // close the loading modal

                        const disposition = xhr.getResponseHeader('Content-Disposition');
                        let filename = "account_ledger.csv";
                        if (disposition && disposition.indexOf('filename=') !== -1) {
                            filename = disposition.split('filename=')[1].replace(/['"]/g, '');
                        }

                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = filename;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        window.URL.revokeObjectURL(url);

                        Swal.fire({
                            icon: 'success',
                            title: 'Download Ready',
                            text: 'The Excel file has been successfully downloaded.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function (xhr, status, error) {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Download Failed',
                            text: 'Failed to generate Excel file. Please try again.',
                        });
                        console.error(error);
                    }
                });
            });


            $('#viewPdfBtn').on('click', function () {
                const type = $('#type_selector').val(); // 'customer' or 'vendor'
                if (!type) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Missing Type',
                        text: 'Please select Customer or Vendor before generating PDF.',
                    });
                    return;
                }

                let id, name, gstNum = '';
                if (type === 'customer') {
                    const selectedValue = $('#customer_id').val();
                    if (!selectedValue) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Missing Customer',
                            text: 'Please select a customer before generating PDF.',
                        });
                        return;
                    }
                    const parts = selectedValue.split('|');
                    id = parts[0] !== 'null' ? parts[0] : '';
                    name = parts[1] || '';
                    gstNum = $('#customer_id option:selected').data('gst') || '';
                } else if (type === 'vendor') {
                    const selectedValue = $('#vendor_id').val();
                    if (!selectedValue) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Missing Vendor',
                            text: 'Please select a vendor before generating PDF.',
                        });
                        return;
                    }
                    const parts = selectedValue.split('|');
                    id = parts[0] !== 'null' ? parts[0] : '';
                    name = parts[1] || '';
                }

                const months = $('#month').val();
                const year = $('#year').val();
                const vehicleNumber = $('#vehicle_number').length ? $('#vehicle_number').val().trim() : '';
                const selectedSubAdminId = localStorage.getItem("selectedSubAdminId");
                console.log(selectedSubAdminId);
                
                const authToken = localStorage.getItem("authToken");

                Swal.fire({
                    title: 'Generating PDF...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: '/api/account-ledger/download-pdf',
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        type: type,               // send type to backend
                        id: id,                   // customer_id or vendor_id
                        name: name,               // customer_name or vendor_name
                        gst_num: gstNum,          // only for customer
                        month: months,
                        year: year,
                        vehicle_number: vehicleNumber,
                        selectedSubAdminId: selectedSubAdminId
                    },
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function (blob, status, xhr) {
                        Swal.close(); // Close the loading popup

                        const contentType = xhr.getResponseHeader('Content-Type');
                        if (contentType && contentType.includes('application/json')) {
                            const reader = new FileReader();
                            reader.onload = function() {
                                const json = JSON.parse(reader.result);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Download Failed',
                                    text: json.message
                                });
                            };
                            reader.readAsText(blob);
                            return;
                        }

                        const disposition = xhr.getResponseHeader('Content-Disposition');
                        let filename = "account_ledger.pdf";
                        if (disposition && disposition.indexOf('filename=') !== -1) {
                            filename = disposition.split('filename=')[1].replace(/['"]/g, '');
                        }

                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = filename;
                        document.body.appendChild(a);
                        a.click();
                        a.remove();
                        window.URL.revokeObjectURL(url);

                        Swal.fire({
                            icon: 'success',
                            title: 'Download Ready',
                            text: 'PDF has been successfully downloaded.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function (xhr, status, error) {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Download Failed',
                            text: 'Total records (paid + pending) exceed 1000. Please refine your filter.',
                        });
                        console.error(error);
                    }
                });
            });
        });
    </script>
@endpush