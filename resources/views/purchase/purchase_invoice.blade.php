@extends('layout.app')

@section('title', 'Purchaes Invoice')

@section('content')
    @php
        $totalReturnAmount = 0;
        if (isset($invoice->purchase_returns)) {
            foreach ($invoice->purchase_returns as $ret) {
                foreach ($ret->items as $retItem) {
                    $totalReturnAmount += $retItem->subtotal;
                }
            }
        }

        $subtotal = 0;
        $totalDiscountAmount = 0;
        $totalGST = 0;
        foreach ($invoice->products as $item) {
            $subtotal += $item['price'] * $item['quantity'];
            $totalDiscountAmount += $item['discount_amount'] ?? 0;
            $totalGST += $item['product_gst_total'] ?? 0;
        }

        $afterDiscount = $subtotal - $totalDiscountAmount;
        $shippingCharge = $invoice->shipping ?? 0;
        $invoiceGrandTotal = $afterDiscount + $totalGST + $shippingCharge;
    @endphp

    <style>
        .logo_img {
            max-width: 150px;
            height: auto;
        }

        /* .invoice-box table {
                width: 100%;
                border-collapse: collapse;
            } */

        .invoice-box table td {
            white-space: nowrap;
        }

        .info-column {
            white-space: normal !important;
            word-break: break-word !important;
            vertical-align: top;
            width: 33.33%;
        }

        .info-column table td {
            white-space: normal !important;
            padding: 2px 0;
        }

        /* Product Name Column - Allow Wrapping */
        .invoice-box table tbody tr.details td:first-child,
        .invoice-box table tbody tr.details td:nth-child(1) {
            white-space: normal !important;
            word-wrap: break-word;
            word-break: break-word;
            max-width: 300px;
            min-width: 200px;
        }

        .invoice-box table tbody tr.details td:first-child a,
        .invoice-box table tbody tr.details td:nth-child(1) a {
            word-wrap: break-word;
            word-break: break-word;
            white-space: normal;
            max-width: 100%;
        }

        /* Ensure Product Name header column has proper width */
        .invoice-box table tr.heading td:first-child {
            min-width: 200px;
            max-width: 300px;
        }

        .mobile-purchase-cards {
            display: none;
        }

        /* Adjust columns for mobile, keep same layout */
        @media (max-width: 767px) {
            .content {
                padding: 12px 10px 95px !important;
            }

            .card .card-body {
                padding: 12px !important;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start !important;
                margin-bottom: 12px !important;
            }

            .page-btn {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 8px !important;
                width: 100% !important;
                margin-top: 10px !important;
            }

            .page-btn a,
            .page-btn button {
                margin: 0 !important;
                padding: 8px 10px !important;
                font-size: 12px !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                gap: 5px;
                text-align: center;
                flex: 1 1 calc(50% - 8px) !important;
                min-height: 38px;
                white-space: nowrap !important;
                line-height: 1.2;
                border-radius: 8px;
            }

            .invoice-box {
                overflow-x: visible !important;
                margin: 8px auto !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
            }

            .download_pdf {
                width: 100% !important;
                overflow-x: hidden !important;
            }

            .invoice-box > .row.mb-4 {
                align-items: center !important;
                margin-bottom: 6px !important;
                width: 100% !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            .invoice-box > hr {
                margin: 8px 0 !important;
            }

            .invoice-box > .row.mb-4 h1 {
                font-size: 20px !important;
                line-height: 1.2;
            }

            .invoice-box > .row.mb-4 h4 {
                font-size: 13px !important;
                color: #64748b;
                margin-top: 2px !important;
                margin-bottom: 0 !important;
            }

            .info-table {
                margin-bottom: 8px !important;
                width: 100% !important;
            }

            .info-table,
            .info-table tbody,
            .info-table > tbody > tr {
                display: block !important;
                width: 100% !important;
            }

            .info-table > tbody > tr > td.info-column {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 8px 10px !important;
                margin-bottom: 6px !important;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                line-height: 1.4 !important;
                box-sizing: border-box !important;
            }

            .info-table > tbody > tr > td.info-column > div:first-child {
                line-height: 22px !important;
                margin-bottom: 2px !important;
                font-size: 13px !important;
            }

            .info-table > tbody > tr > td.info-column table {
                font-size: 12px !important;
                line-height: 1.35 !important;
            }

            .info-table > tbody > tr > td.info-column:last-child {
                margin-bottom: 2px !important;
            }

            .product-table {
                display: none !important;
            }

            .mobile-purchase-cards {
                display: block !important;
                margin: 10px 0 14px;
            }

            .mobile-purchase-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 10px 12px;
                margin-bottom: 10px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            }

            .mobile-purchase-top {
                display: flex;
                align-items: flex-start;
                gap: 10px;
            }

            .mobile-purchase-img {
                width: 44px;
                height: 44px;
                border-radius: 8px;
                object-fit: cover;
                flex-shrink: 0;
                border: 1px solid #e2e8f0;
            }

            .mobile-purchase-label {
                display: block;
                font-size: 10.5px;
                font-weight: 600;
                color: #64748b;
                line-height: 1.2;
                margin-bottom: 2px;
            }

            .mobile-purchase-title {
                font-size: 13px;
                font-weight: 600;
                color: #1e293b;
                line-height: 1.3;
                word-break: break-word;
            }

            .mobile-purchase-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 6px 10px;
                margin-top: 8px;
                padding-top: 8px;
                border-top: 1px dashed #e2e8f0;
            }

            .mobile-purchase-field {
                min-width: 0;
            }

            .mobile-purchase-val {
                display: block;
                font-size: 12px;
                font-weight: 600;
                color: #1e293b;
                line-height: 1.3;
                word-break: break-word;
            }

            .mobile-purchase-bottom {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 8px;
                padding-top: 6px;
                border-top: 1px dashed #e2e8f0;
                font-size: 12px;
            }

            .mobile-purchase-total {
                font-size: 14px;
                font-weight: 700;
                color: #1b2850;
            }

            .return-history-section {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .summary-spacer-col {
                display: none !important;
            }

            .card-sales-split {
                flex-direction: row;
            }

            .row {
                display: flex;
                flex-wrap: wrap;
            }

            .col-lg-6.table_view {
                flex: 0 0 50%;
                max-width: 50%;
            }

            .col-lg-6.total-order {
                flex: 0 0 100%;
                max-width: 100%;
            }

            .invoice-box,
            .invoice-box table,
            .invoice-box td,
            .invoice-box h4,
            .invoice-box h5 {
                font-size: 12px;
                line-height: 1.35;
            }

            .total-order {
                margin-top: 0 !important;
                margin-bottom: 12px !important;
            }

            .total-order ul {
                margin: 0 !important;
                padding: 0 !important;
            }

            .total-order ul li {
                padding: 7px 10px !important;
                margin-bottom: 0 !important;
                min-height: auto !important;
                justify-content: space-between !important;
                align-items: center !important;
            }

            .total-order ul li h4,
            .total-order ul li h5 {
                font-size: 13px !important;
                padding: 0 !important;
                margin: 0 !important;
                line-height: 1.35 !important;
                background: transparent !important;
                width: auto !important;
            }

            .thank-you-box {
                margin-top: 24px !important;
                margin-bottom: 10px !important;
            }

            .thank-you-box h2 {
                font-size: 18px !important;
            }

            .thank-you-box p {
                font-size: 13px !important;
            }

            .logo_img {
                max-width: 110px;
                height: auto;
            }

            font {
                line-height: 20px !important;
            }

            :root[data-theme="dark"] .info-table > tbody > tr > td.info-column,
            :root[data-theme="dark"] .mobile-purchase-card {
                background: #1e293b !important;
                border-color: #334155 !important;
            }

            :root[data-theme="dark"] .mobile-purchase-title,
            :root[data-theme="dark"] .mobile-purchase-val,
            :root[data-theme="dark"] .mobile-purchase-total {
                color: #f8fafc !important;
            }

            :root[data-theme="dark"] .mobile-purchase-label {
                color: #94a3b8 !important;
            }
        }
    </style>
    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Purchase Invoice</h4>
                <!-- <h6>View purchase Invoice</h6> -->
            </div>

            <div class="page-btn d-flex gap-2">
                <!-- ✅ Add Sale -->
                <a href="{{ route('purchase.add') }}" class="btn btn-added">
                    <i class="fa fa-plus me-1"></i> Add Purchase
                </a>
                @if (!isset($invoice->purchase_returns) || count($invoice->purchase_returns) == 0)
                    <a href="{{ url('edit-purchase/' . $invoice->id) }}" class="btn btn-primary">
                        <i class="fa fa-edit me-1"></i> Edit
                    </a>
                @endif

                <!-- ✅ Print Invoice -->
                <a href="{{ route('purchase.invoice.pdf', $invoice->id) }}" target="_blank" class="btn btn-primary">
                    <i class="fa fa-print me-1"></i> Print
                </a>

                <!-- Back -->
                <a href="{{ route('purchase.lists') }}" class="btn btn-added">Back</a>
            </div>
        </div>
        <div class="card">
            <div class="card-body">


                <div class="download_pdf">
                    <div class="invoice-box"
                        style="max-width: 1600px;width:100%;margin:15px auto;padding: 0;font-size: 14px;line-height: 24px;color: #555;">
                        <!-- ✅ Header Section -->
                        <div class="row mb-4">
                            <div class="col-6">
                                <img src="{{ $compenyinfo->logo ? env('ImagePath') . 'storage/' . $compenyinfo->logo : env('ImagePath') . '/admin/assets/img/logso.png' }}"
                                    alt="logo" class="logo_img">
                            </div>
                            <div class="col-6 text-end">
                                <h1 style="margin:0;">Invoice</h1>
                                <h4 class="mt-2">#{{ $invoice->invoice_number }}</h4>
                            </div>
                        </div>

                        <hr>

                        <!-- ✅ Info Section -->
                        <table class="info-table mb-4"
                            style="width:100%; line-height:inherit; text-align:left; border-collapse:collapse;">
                            <tr>
                                <td class="info-column" style="padding:5px;">
                                    <div style="font-size:14px; color:#7367F0; font-weight:600; line-height:35px;">Vendor
                                        Info</div>
                                    @if (!empty($vendor->name))
                                        <div>{{ $vendor->name }}</div>
                                    @endif
                                    @if (!empty($vendor->email))
                                        <div>{{ $vendor->email }}</div>
                                    @endif
                                    @if (!empty($vendor->phone))
                                        <div>{{ $vendor->phone }}</div>
                                    @endif
                                </td>
                                <td class="info-column" style="padding:5px;">
                                    <div style="font-size:14px; color:#7367F0; font-weight:600; line-height:35px;">Company
                                        Info</div>
                                    @if (!empty($compenyinfo->name))
                                        <div>{{ $compenyinfo->name }}</div>
                                    @endif
                                    @if (!empty($compenyinfo->email))
                                        <div>{{ $compenyinfo->email }}</div>
                                    @endif
                                    @if (!empty($compenyinfo->phone))
                                        <div>{{ $compenyinfo->phone }}</div>
                                    @endif
                                    @if (!empty($compenyinfo->address))
                                        <div>{{ $compenyinfo->address }}</div>
                                    @endif
                                    @if (!empty($compenyinfo->gst_num))
                                        <div><strong>GST No : </strong> {{ $compenyinfo->gst_num }}</div>
                                    @endif
                                </td>
                                <td class="info-column" style="padding:5px;">
                                    <div style="font-size:14px; color:#7367F0; font-weight:600; line-height:35px;">Invoice
                                        Info</div>
                                    <table style="width:100%; font-size: 14px;">
                                        <tr>
                                            <td>Invoice Number</td>
                                            <td style="text-align:right;">{{ $invoice->invoice_number }}</td>
                                        </tr>
                                        <tr>
                                            <td>Purchase Date</td>
                                            <td style="text-align:right;">{{ $invoice->created_at }}</td>
                                        </tr>
                                        <tr>
                                            <td>Payment Status</td>
                                            <td style="text-align:right;">{{ $invoice->paid ? 'Paid' : 'Unpaid' }}</td>
                                        </tr>
                                        <tr>
                                            <td>Purchase Status</td>
                                            <td style="text-align:right;">{{ ucfirst($invoice->status) }}</td>
                                        </tr>
                                        {{-- <tr>
                                            <td>Return Status</td>
                                            <td style="text-align:right;">
                                                @if ($totalReturnAmount == 0)
                                                    <span style="color: #28c76f; font-weight: bold;">No return</span>
                                                @elseif($totalReturnAmount >= $invoiceGrandTotal)
                                                    <span style="color: #ea5455; font-weight: bold;">Fully Returned</span>
                                                @else
                                                    <span style="color: #ea5455; font-weight: bold;">Returned</span>
                                                @endif
                                            </td>
                                        </tr> --}}
                                    </table>
                                </td>
                            </tr>
                        </table>

                        @php
                            $hasGST = false;
                            foreach ($invoice->products as $item) {
                                if (
                                    (!empty($item['product_gst_total']) && $item['product_gst_total'] > 0) ||
                                    !empty($item['product_gst_details'])
                                ) {
                                    $hasGST = true;
                                    break;
                                }
                            }
                        @endphp

                        <!-- ✅ Product Table -->
                        <table class="product-table mb-4" style="width:100%; border-collapse:collapse; margin-bottom:20px;">
                            <thead>
                                <tr class="heading" style="background: #F3F2F7;">
                                    <th style="padding:10px; text-align:left; font-weight:600;">Item Name</th>
                                    <th class="qty-col" style="padding:10px; font-weight:600;">Qty</th>
                                    <th class="price-col" style="padding:10px; font-weight:600;">Price</th>
                                    <th class="discount-col" style="padding:10px; font-weight:600;">Discount Amount</th>
                                    @if ($hasGST)
                                        <th class="tax-col" style="padding:10px; font-weight:600;">Item Taxes</th>
                                        <th class="taxamount-col" style="padding:10px; font-weight:600;">Tax Amount</th>
                                    @endif
                                    <th class="total-col" style="padding:10px; font-weight:600; text-align:right;">Total
                                        (Excl. Tax)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->products as $product)
                                    <tr class="details" style="border-bottom:1px solid #E9ECEF;">
                                        <td style="padding:10px;">
                                            <div class="product-cell" style="display:flex; align-items:center;">
                                                <img src="{{ $product['product_image'] }}"
                                                    style="width:40px;height:40px; margin-right:10px;">
                                                <span>{{ $product['product_name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="qty-col" style="padding:10px; ">
                                            {{ $product['quantity'] }}</td>
                                        <td class="price-col" style="padding:10px;">
                                            {{ $currencySymbol }}{{ number_format($product['price'], 2) }}</td>
                                        <td class="discount-col" style="padding:10px;">
                                            {{ $currencySymbol }}{{ number_format($product['discount_amount'] ?? 0, 2) }}
                                            <br>
                                            <small>({{ number_format($product['discount_percent'] ?? 0, 2) }}%)</small>
                                        </td>
                                        @if ($hasGST)
                                            <td class="tax-col" style="padding:10px;">
                                                @php
                                                    $gstDetails = $product['product_gst_details'] ?? [];
                                                    if (is_string($gstDetails)) {
                                                        $gstDetails = json_decode($gstDetails, true) ?? [];
                                                    }
                                                @endphp
                                                @if (!empty($gstDetails))
                                                    @foreach ($gstDetails as $tax)
                                                        <div style="font-size:12px;">{{ $tax['name'] ?? 'Tax' }}
                                                            ({{ $tax['rate'] ?? 0 }}%):
                                                            {{ $currencySymbol }}{{ number_format($tax['amount'] ?? 0, 2) }}
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <span style="color:#999;">N/A</span>
                                                @endif
                                            </td>
                                            <td class="taxamount-col" style="padding:10px;">
                                                {{ $currencySymbol }}{{ number_format($product['product_gst_total'] ?? 0, 2) }}
                                            </td>
                                        @endif
                                        <td class="total-col" style="padding:10px; text-align:right;">
                                            {{ $currencySymbol }}{{ number_format($product['total'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <!-- Mobile App-Style Purchase Item Cards -->
                        <div class="mobile-purchase-cards">
                            <div style="font-size: 13px; font-weight: 700; color: #7367F0; margin-bottom: 8px;">
                                Items ({{ count($invoice->products) }})
                            </div>
                            @foreach ($invoice->products as $product)
                                <div class="mobile-purchase-card">
                                    <div class="mobile-purchase-top">
                                        <img src="{{ $product['product_image'] }}" alt="img" class="mobile-purchase-img">
                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <span class="mobile-purchase-label">Item Name</span>
                                            <div class="mobile-purchase-title">{{ $product['product_name'] }}</div>
                                        </div>
                                    </div>
                                    <div class="mobile-purchase-grid">
                                        <div class="mobile-purchase-field">
                                            <span class="mobile-purchase-label">Qty</span>
                                            <span class="mobile-purchase-val">{{ $product['quantity'] }}</span>
                                        </div>
                                        <div class="mobile-purchase-field">
                                            <span class="mobile-purchase-label">Price</span>
                                            <span class="mobile-purchase-val">{{ $currencySymbol }}{{ number_format($product['price'], 2) }}</span>
                                        </div>
                                        @if (($product['discount_amount'] ?? 0) > 0)
                                            <div class="mobile-purchase-field">
                                                <span class="mobile-purchase-label">Discount</span>
                                                <span class="mobile-purchase-val">{{ $currencySymbol }}{{ number_format($product['discount_amount'], 2) }}</span>
                                            </div>
                                        @endif
                                        @if ($hasGST && ($product['product_gst_total'] ?? 0) > 0)
                                            <div class="mobile-purchase-field">
                                                <span class="mobile-purchase-label">Tax</span>
                                                <span class="mobile-purchase-val">{{ $currencySymbol }}{{ number_format($product['product_gst_total'], 2) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="mobile-purchase-bottom">
                                        <span class="mobile-purchase-label mb-0">Total</span>
                                        <div class="mobile-purchase-total">
                                            {{ $currencySymbol }}{{ number_format($product['total'], 2) }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- ✅ Return History Section -->
                        @if (isset($invoice->purchase_returns) && count($invoice->purchase_returns) > 0)
                            @php
                                $hasReturnTax = false;
                                foreach ($invoice->purchase_returns as $ret) {
                                    foreach ($ret->items as $retItem) {
                                        if ($retItem->product_gst_total > 0) {
                                            $hasReturnTax = true;
                                            break 2;
                                        }
                                    }
                                }
                            @endphp
                            <div class="return-history-section mb-4">
                                <div
                                    style="background:#F3F2F7; padding:10px; text-align:center; font-weight:600; color:#7367F0; font-size:16px; margin-bottom:1px;">
                                    Return History
                                </div>
                                <table class="return-table" style="width:100%; border-collapse:collapse;">
                                    <thead>
                                        <tr style="background:#F8F9FA;">
                                            <th style="padding:10px; text-align:left; font-weight:600; font-size:14px;">
                                                Return ID</th>
                                            <th style="padding:10px; text-align:left; font-weight:600; font-size:14px;">
                                                Return Date</th>
                                            <th style="padding:10px; text-align:left; font-weight:600; font-size:14px;">
                                                Item Name</th>
                                            <th style="padding:10px; text-align:center; font-weight:600; font-size:14px;">
                                                Return Qty</th>
                                            <th style="padding:10px; text-align:center; font-weight:600; font-size:14px;">
                                                Price</th>
                                            @if ($hasReturnTax)
                                                <th
                                                    style="padding:10px; text-align:center; font-weight:600; font-size:14px;">
                                                    Tax</th>
                                            @endif
                                            <th style="padding:10px; text-align:right; font-weight:600; font-size:14px;">
                                                Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($invoice->purchase_returns as $ret)
                                            @foreach ($ret->items as $retItem)
                                                <tr style="border-bottom:1px solid #E9ECEF;">
                                                    <td style="padding:10px;">#{{ $ret->return_no }}</td>
                                                    <td style="padding:10px;">
                                                        {{ $ret->created_at->format('d M Y h:i A') }}</td>
                                                    <td style="padding:10px;">{{ $retItem->product->name ?? 'N/A' }}</td>
                                                    <td style="padding:10px; text-align:center;">{{ $retItem->quantity }}
                                                    </td>
                                                    <td style="padding:10px; text-align:center;">
                                                        {{ $currencySymbol }}{{ number_format($retItem->price, 2) }}</td>
                                                    @if ($hasReturnTax)
                                                        <td style="padding:10px; text-align:center;">
                                                            {{ $currencySymbol }}{{ number_format($retItem->product_gst_total, 2) }}
                                                        </td>
                                                    @endif
                                                    <td style="padding:10px; text-align:right;">
                                                        {{ $currencySymbol }}{{ number_format($retItem->subtotal, 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="row">
                        <div class="col-lg-6 summary-spacer-col"></div>
                        <div class="col-lg-6">
                            <div class="total-order w-100 max-widthauto m-auto mb-4">
                                @php
                                    $subtotal = 0;
                                    $totalDiscountAmount = 0;
                                    $totalGST = 0;

                                    foreach ($invoice->products as $item) {
                                        $subtotal += $item['price'] * $item['quantity'];

                                        $totalDiscountAmount += $item['discount_amount'] ?? 0;

                                        $totalGST += $item['product_gst_total'] ?? 0;
                                    }

                                    $afterDiscount = $subtotal - $totalDiscountAmount;

                                    $shippingCharge = $invoice->shipping ?? 0;

                                    $grandTotal = $afterDiscount + $totalGST + $shippingCharge;
                                @endphp

                                <ul>
                                    <li>
                                        <h4>Subtotal</h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($subtotal, 2) }}</h5>
                                    </li>

                                    <li>
                                        <h4>Discount Amount</h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($totalDiscountAmount, 2) }}</h5>
                                    </li>

                                    <li>
                                        <h4>Price after Discount</h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($afterDiscount, 2) }}</h5>
                                    </li>

                                    <!-- <li>
                                        <h4>Total GST</h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($totalGST, 2) }}</h5>
                                    </li> -->
                                    @if ($hasGST)
                                        <li>
                                            <h4>Total GST</h4>
                                            <h5>{{ $currencySymbol }}{{ number_format($totalGST, 2) }}</h5>
                                        </li>
                                    @endif
                                    <li>
                                        <h4>Shipping </h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($shippingCharge, 2) }}</h5>
                                    </li>
                                    @if ($totalReturnAmount > 0)
                                        <li>
                                            <h4 style="color:#ea5455;">Return Amount</h4>
                                            <h5 style="color:#ea5455;">
                                                {{ $currencySymbol }}{{ number_format($totalReturnAmount, 2) }}
                                            </h5>
                                        </li>
                                    @endif
                                    {{-- <li>
                                        <h4>Return Status</h4>
                                        <h5>
                                            @if ($totalReturnAmount == 0)
                                                No return
                                            @elseif($totalReturnAmount >= $invoiceGrandTotal)
                                                Fully Returned
                                            @else
                                                Returned
                                            @endif
                                        </h5>
                                    </li> --}}
                                    <li class="total">
                                        <h4>Grand Total</h4>
                                        <h5>{{ $currencySymbol }}{{ number_format($grandTotal, 2) }}</h5>
                                    </li>
                                    <!-- <li>
                                        <h4 style="color:#C62828;">Pending Amount</h4>
                                        <h5 style="color:#C62828;">
                                            {{-- {{ $currencySymbol }}{{ number_format($grandTotal - $paidAmount, 2) }} --}}
                                        </h5>
                                    </li> -->

                                    {{-- <li style="border-top:1px dashed #ddd;">
                                        <h4 style="color:#2E7D32;">Paid Amount</h4>
                                        <h5 style="color:#2E7D32;">
                                            {{ $currencySymbol }}{{ number_format($paidAmount, 2) }}
                                        </h5>
                                    </li> --}}


                                    {{-- <li>
                                        <h4 style="color:#C62828;">Pending Amount</h4>
                                        <h5 style="color:#C62828;">
                                            {{ $currencySymbol }}{{ number_format($grandTotal - $paidAmount, 2) }}
                                        </h5>
                                    </li> --}}

                                    {{-- @if ($invoice->extra_paid > 0)
                                        <li>
                                            <h4 style="color:#d81414;">Extra Paid</h4>
                                            <h5 style="color:#d81414;font-weight:600;">
                                                {{ $currencySymbol }}{{ number_format($invoice->extra_paid, 2) }}
                                            </h5>
                                        </li>
                                    @endif --}}
                                </ul>

                            </div>
                        </div>
                    </div>
                    <div class="thank-you-box" style="text-align: center; margin-top: 100px;">
                        <h2 style="color: #7367F0; font-size: 24px; margin-bottom: 10px;">Thank You for Your Business!</h2>
                        <p style="font-size: 16px; color: #555;">We appreciate your business and hope to serve you again
                            soon.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            const element = document.querySelector('.download_pdf');
            const opt = {
                margin: 10,
                filename: '{{ $invoice->invoice_number }}',
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2
                },
                jsPDF: {
                    unit: 'mm',
                    format: 'a4',
                    orientation: 'portrait'
                }
            };
            html2pdf().set(opt).from(element).save();
        }
    </script>
@endpush
