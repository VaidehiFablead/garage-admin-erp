<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Account Ledger</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', 'Helvetica', Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
            background: white;
            color: #000;
        }

        /* HEADER */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .company-info {
            text-align: right;
            padding-left: 15px;
            vertical-align: middle;
        }

        .company-info h3 {
            margin: 0 0 2px 0;
            font-size: 16px;
            color: #000;
        }

        .company-info p {
            margin: 0;
            font-size: 11px;
            line-height: 1.5;
        }

        .logo-cell {
            width: 120px;
            vertical-align: middle;
        }

        hr {
            height: 1px;
            background-color: #ccc;
            border: none;
            margin: 6px 0 10px;
        }

        /* TABLE */
        table.ledger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .ledger-table th {
            background: #FF9F43;
            color: #fff;
            font-weight: 700;
            padding: 7px 8px;
            text-align: center;
            border: 1px solid #e08500;
        }

        .ledger-table td {
            border: 1px solid #dee2e6;
            padding: 5px 8px;
            text-align: center;
        }

        .ledger-table td.text-left {
            text-align: left;
        }

        .ledger-table tr:nth-child(even) td {
            background: #f9f9f9;
        }

        .ledger-table .bold-row td {
            font-weight: bold;
        }

        .ledger-table .total-row td {
            font-weight: bold;
            background: #f5f5f5;
            border-top: 2px solid #333;
        }

        .ledger-table .closing-row td {
            font-weight: bold;
            background: #f1f2f4;
            border-bottom: 2px solid #333;
        }

        .ledger-table .grand-total-row td {
            font-weight: bold;
            color: #d62b2b;
            border-bottom: 2px solid #333;
        }
    </style>
</head>

<body>
    <!-- HEADER -->
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                @if (isset($settings->logo) && file_exists(storage_path('app/public/' . $settings->logo)))
                    @php
                        $logoPath = storage_path('app/public/' . $settings->logo);
                        $logoData = base64_encode(file_get_contents($logoPath));
                        $logoMime = mime_content_type($logoPath);
                    @endphp
                    <img src="data:{{ $logoMime }};base64,{{ $logoData }}" alt="Logo" style="height: 55px; width: auto;">
                @endif
            </td>
            <td class="company-info">
                <h3>{{ $settings->name ?? '' }}</h3>
                <p>{{ $settings->address ?? '' }}</p>
                <p>Phone: {{ $settings->phone ?? '' }} | Email: {{ $settings->email ?? '' }}</p>
            </td>
        </tr>
    </table>

    <hr>

    <!-- PARTY INFO + DATE INFO side by side -->
    <table style="width:100%; margin-bottom: 12px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <strong style="font-size: 14px; text-transform: uppercase;">{{ strtoupper($userName ?? ($customerName ?? '')) }}</strong><br>
                @if(!empty($party) && !empty($party->phone))
                    <span style="font-size: 11px;">Phone: {{ $party->phone }}</span><br>
                @endif
                @if(!empty($gstNum))
                    <span style="font-size: 11px;">GST: {{ $gstNum }}</span>
                @endif
            </td>
            <td style="text-align: right; vertical-align: top; font-size: 11px; font-weight: bold;">
                Date: {{ \Carbon\Carbon::now()->format('d M Y') }}<br>
                Months: {{ !empty($months) && is_array($months)
                    ? implode(', ', array_map(fn($m) => date('F', mktime(0, 0, 0, (int) $m, 1)), $months))
                    : 'All' }}
                @if(!empty($year))
                    <br>Year: {{ $year }}
                @endif
            </td>
        </tr>
    </table>

    <!-- LEDGER TABLE -->
    @php
        $ledgerEntries = $ledgerEntries ?? [];
        $totalDebit = 0;
        $totalCredit = 0;
        foreach ($ledgerEntries as $entry) {
            $totalDebit += $entry['debit'];
            $totalCredit += $entry['credit'];
        }
        $diff = abs($totalDebit - $totalCredit);
        $closingDebit = $totalDebit < $totalCredit ? $diff : 0;
        $closingCredit = $totalCredit < $totalDebit ? $diff : 0;
        $grandTotal = $totalDebit + $closingDebit;
    @endphp

    <table class="ledger-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Particulars</th>
                <th>Vch Type</th>
                <th>Vch No.</th>
                <th>Debit</th>
                <th>Credit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ledgerEntries as $entry)
                <tr class="{{ !empty($entry['bold']) ? 'bold-row' : '' }}">
                    <td>{{ $entry['date'] }}</td>
                    <td class="text-left">{{ $entry['particulars'] }}</td>
                    <td>{{ $entry['vch_type'] }}</td>
                    <td>{{ $entry['vch_no'] }}</td>
                    <td>{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                    <td>{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center;">No records found.</td>
                </tr>
            @endforelse

            @if(count($ledgerEntries) > 0)
                <!-- Total Transactions -->
                <tr class="total-row">
                    <td colspan="4" class="text-left">Total Transactions:</td>
                    <td>{{ number_format($totalDebit, 2) }}</td>
                    <td>{{ number_format($totalCredit, 2) }}</td>
                </tr>

                <!-- Closing Balance -->
                <tr class="closing-row">
                    <td colspan="4" class="text-left">Closing Balance:</td>
                    <td>{{ $closingDebit > 0 ? number_format($closingDebit, 2) : '-' }}</td>
                    <td>{{ $closingCredit > 0 ? number_format($closingCredit, 2) : '-' }}</td>
                </tr>

                <!-- Grand Total -->
                <tr class="grand-total-row">
                    <td colspan="4"></td>
                    <td>{{ number_format($grandTotal, 2) }}</td>
                    <td>{{ number_format($grandTotal, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>

</html>
