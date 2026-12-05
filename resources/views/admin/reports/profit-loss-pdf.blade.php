@php
    $pdfFirmObj = resolvePdfFirm(get_defined_vars());
    $plSigFirmName = $pdfFirmObj?->firm_name ?? getActiveFirmName();

    $fromDisplay = request('from_date') ? \Carbon\Carbon::parse(request('from_date'))->format('d M Y') : 'Commencement';
    $toDisplay = request('to_date') ? \Carbon\Carbon::parse(request('to_date'))->format('d M Y') : date('d M Y');

    // ── PART I: TRADING ACCOUNT (Direct Revenue vs Direct Cost of Sales) ──
    $propSalesRev = (float) ($propertySalesRevenue ?? 0);
    $rentRev      = (float) ($rentalRevenue ?? 0);
    $otherIncRev  = (float) ($otherIncome ?? 0);

    $propCost     = (float) ($propertyPurchaseCost ?? 0);
    $matCost      = (float) ($materialPurchaseCost ?? 0);
    $cogsTotal    = (float) ($totalCostOfSales ?? ($propCost + $matCost));

    // Classic Trading A/c balances Direct Operations + Rental; Other Income flows to Cr. of P&L A/c
    $tradingRevenue = $propSalesRev + $rentRev;
    $tradingGross = $tradingRevenue - $cogsTotal;
    $tradingTotal = max($tradingRevenue, $cogsTotal);

    $trDrRows = [
        ['label' => 'To Cost of Sold Properties (Acquisition Cost)', 'type' => 'Real', 'amt' => $propCost, 'bold' => false],
        ['label' => 'To Material Purchases & Construction Inwards', 'type' => 'Nominal', 'amt' => $matCost, 'bold' => false],
    ];
    $trCrRows = [
        ['label' => 'By Property Sales Revenue', 'type' => 'Nominal', 'amt' => $propSalesRev, 'bold' => false],
        ['label' => 'By Rental & Lease Collections', 'type' => 'Nominal', 'amt' => $rentRev, 'bold' => false],
    ];
    if ($tradingGross >= 0) {
        $trDrRows[] = ['label' => 'To Gross Profit c/d (Transferred to P&L A/c)', 'type' => 'Balancing', 'amt' => $tradingGross, 'bold' => true, 'italic' => true];
    } else {
        $trCrRows[] = ['label' => 'By Gross Loss c/d (Transferred to P&L A/c)', 'type' => 'Balancing', 'amt' => abs($tradingGross), 'bold' => true, 'italic' => true];
    }
    $maxTrRows = max(count($trDrRows), count($trCrRows));

    // ── PART II: PROFIT & LOSS ACCOUNT (Indirect Expenses vs Gross Profit & Incomes) ──
    $plDrRows = [];
    $plCrRows = [];

    if ($tradingGross >= 0) {
        $plCrRows[] = ['label' => 'By Gross Profit b/d', 'type' => 'Balancing', 'amt' => $tradingGross, 'bold' => true];
    } else {
        $plDrRows[] = ['label' => 'To Gross Loss b/d', 'type' => 'Balancing', 'amt' => abs($tradingGross), 'bold' => true];
    }
    $plCrRows[] = ['label' => 'By Other Business & Misc. Incomes', 'type' => 'Nominal', 'amt' => $otherIncRev, 'bold' => false];

    $brokerExp = (float) ($brokerCommissions ?? 0);
    $opExp     = (float) ($operatingExpenses ?? 0);
    $emiExp    = (float) ($loanEmiPaid ?? 0);

    $plDrRows[] = ['label' => 'To Brokerage & Selling Commissions', 'type' => 'Nominal', 'amt' => $brokerExp, 'bold' => false];
    if (!empty($expenseByCategory) && count($expenseByCategory) > 0) {
        foreach ($expenseByCategory as $cat) {
            $catName = is_object($cat) ? ($cat->category ?: 'General Expenses') : ($cat['category'] ?? 'General Expenses');
            $catAmt  = (float) (is_object($cat) ? ($cat->total ?? 0) : ($cat['total'] ?? 0));
            $plDrRows[] = ['label' => 'To ' . $catName, 'type' => 'Nominal', 'amt' => $catAmt, 'bold' => false];
        }
    } else {
        $plDrRows[] = ['label' => 'To Administrative & Operating Expenses', 'type' => 'Nominal', 'amt' => $opExp, 'bold' => false];
    }
    $plDrRows[] = ['label' => 'To Finance Charges & Loan EMI Outflows', 'type' => 'Nominal', 'amt' => $emiExp, 'bold' => false];

    $netResult = (float) ($netProfitLoss ?? (($tradingGross + $otherIncRev) - ($brokerExp + $opExp + $emiExp)));
    if ($netResult >= 0) {
        $plDrRows[] = ['label' => 'To Net Profit (Transferred to Capital A/c)', 'type' => 'Net Margin ' . number_format($netProfitMargin ?? 0, 2) . '%', 'amt' => $netResult, 'bold' => true, 'italic' => true];
    } else {
        $plCrRows[] = ['label' => 'By Net Loss (Transferred to Capital A/c)', 'type' => 'Net Margin ' . number_format($netProfitMargin ?? 0, 2) . '%', 'amt' => abs($netResult), 'bold' => true, 'italic' => true];
    }

    $plDrSideSum = array_sum(array_column($plDrRows, 'amt'));
    $plCrSideSum = array_sum(array_column($plCrRows, 'amt'));
    $plBalancedTotal = max($plDrSideSum, $plCrSideSum);
    $maxPlRows = max(count($plDrRows), count($plCrRows));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trading & Profit and Loss Account - {{ $plSigFirmName }}</title>
    @include('admin.components.pdf-styles', ['orientation' => 'portrait'])
    <style>
        .ca-sheet-title {
            text-align: center;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #000000;
            margin: 6px 0 2px 0;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        .ca-sheet-sub {
            text-align: center;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 10px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        table.ca-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.8px solid #000000;
            font-family: Georgia, 'Times New Roman', serif;
            margin-bottom: 10px;
            page-break-inside: auto !important;
            break-inside: auto !important;
        }
        table.ca-table thead {
            display: table-header-group !important;
        }
        table.ca-table tfoot {
            display: table-row-group !important;
        }
        table.ca-table tr {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        table.ca-table thead th {
            background: #F1F5F9 !important;
            color: #000000 !important;
            border: 1px solid #000000;
            border-bottom: 1.8px solid #000000;
            padding: 4px 4.5px;
            font-size: 8px;
            font-weight: 700;
            text-transform: none;
            letter-spacing: 0;
        }
        table.ca-table tbody td {
            border: 1px solid #475569;
            padding: 3px 4.5px;
            font-size: 7.5px;
            line-height: 1.25;
            color: #000000 !important;
            vertical-align: middle;
        }
        table.ca-table .ca-center-split {
            border-right: 2px solid #000000 !important;
        }
        table.ca-table .ca-amt {
            text-align: right;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            white-space: nowrap;
        }
        table.ca-table .ca-type {
            text-align: center;
            font-size: 8px;
            color: #334155 !important;
        }
        table.ca-table tfoot tr.ca-total-row td {
            background: #F1F5F9 !important;
            border-top: 1.5px solid #000000;
            border-bottom: 3px double #000000;
            padding: 5px 8px;
            font-size: 9.5px;
            font-weight: 800;
            color: #000000 !important;
        }
        .ca-summary-bar {
            border: 1.5px solid #000000;
            background: #F8FAFC;
            padding: 7px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 9px;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>
@include('admin.components.pdf-action-bar', [
    'title' => 'Profit & Loss Statement (CA Format)',
    'orientation' => 'portrait',
    'firm' => $pdfFirmObj,
    'backUrl' => route('reports.profit-loss')
])

@include('admin.components.pdf-header', [
    'title' => 'Trading & Profit & Loss Account',
    'subtitle' => 'Horizontal T-Account Financial Performance Statement (Real & Nominal Accounts)',
    'firm' => $pdfFirmObj,
])

<div class="ca-sheet-title">TRADING &amp; PROFIT &amp; LOSS ACCOUNT — {{ strtoupper($plSigFirmName) }}</div>
<div class="ca-sheet-sub">For the Period: {{ $fromDisplay }} to {{ $toDisplay }} &bull; Currency: INR (₹)</div>

{{-- ── PART I: TRADING ACCOUNT ── --}}
<table class="ca-table">
    <thead>
        <tr>
            <th style="width:28%; text-align:left;">Dr. &nbsp; Particulars (Trading Account)</th>
            <th style="width:9%; text-align:center;">Type</th>
            <th class="ca-center-split" style="width:13%; text-align:right;">Amount (₹)</th>
            <th style="width:28%; text-align:left;">Cr. &nbsp; Particulars (Trading Account)</th>
            <th style="width:9%; text-align:center;">Type</th>
            <th style="width:13%; text-align:right;">Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        @for($i = 0; $i < $maxTrRows; $i++)
            @php
                $dr = $trDrRows[$i] ?? null;
                $cr = $trCrRows[$i] ?? null;
            @endphp
            <tr>
                @if($dr)
                    <td style="{{ !empty($dr['bold']) ? 'font-weight:700;' : '' }}{{ !empty($dr['italic']) ? ' font-style:italic;' : '' }}">{{ $dr['label'] }}</td>
                    <td class="ca-type" style="{{ !empty($dr['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">{{ $dr['type'] }}</td>
                    <td class="ca-amt ca-center-split" style="{{ !empty($dr['bold']) ? 'font-weight:800;' : '' }}">{{ formatIndianCurrency($dr['amt']) }}</td>
                @else
                    <td>&nbsp;</td><td>&nbsp;</td><td class="ca-center-split">&nbsp;</td>
                @endif

                @if($cr)
                    <td style="{{ !empty($cr['bold']) ? 'font-weight:700;' : '' }}{{ !empty($cr['italic']) ? ' font-style:italic;' : '' }}">{{ $cr['label'] }}</td>
                    <td class="ca-type" style="{{ !empty($cr['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">{{ $cr['type'] }}</td>
                    <td class="ca-amt" style="{{ !empty($cr['bold']) ? 'font-weight:800;' : '' }}">{{ formatIndianCurrency($cr['amt']) }}</td>
                @else
                    <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                @endif
            </tr>
        @endfor
    </tbody>
    <tfoot>
        <tr class="ca-total-row">
            <td colspan="2" style="text-align:right;">Total Trading (Dr.)</td>
            <td class="ca-amt ca-center-split">{{ formatIndianCurrency($tradingTotal) }}</td>
            <td colspan="2" style="text-align:right;">Total Trading (Cr.)</td>
            <td class="ca-amt">{{ formatIndianCurrency($tradingTotal) }}</td>
        </tr>
    </tfoot>
</table>

{{-- ── PART II: PROFIT & LOSS ACCOUNT ── --}}
<table class="ca-table">
    <thead>
        <tr>
            <th style="width:28%; text-align:left;">Dr. &nbsp; Particulars (Profit &amp; Loss Account)</th>
            <th style="width:9%; text-align:center;">Type</th>
            <th class="ca-center-split" style="width:13%; text-align:right;">Amount (₹)</th>
            <th style="width:28%; text-align:left;">Cr. &nbsp; Particulars (Profit &amp; Loss Account)</th>
            <th style="width:9%; text-align:center;">Type</th>
            <th style="width:13%; text-align:right;">Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        @for($i = 0; $i < $maxPlRows; $i++)
            @php
                $dr = $plDrRows[$i] ?? null;
                $cr = $plCrRows[$i] ?? null;
            @endphp
            <tr>
                @if($dr)
                    <td style="{{ !empty($dr['bold']) ? 'font-weight:700;' : '' }}{{ !empty($dr['italic']) ? ' font-style:italic;' : '' }}">{{ $dr['label'] }}</td>
                    <td class="ca-type" style="{{ !empty($dr['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">{{ $dr['type'] }}</td>
                    <td class="ca-amt ca-center-split" style="{{ !empty($dr['bold']) ? 'font-weight:800;' : '' }}">{{ formatIndianCurrency($dr['amt']) }}</td>
                @else
                    <td>&nbsp;</td><td>&nbsp;</td><td class="ca-center-split">&nbsp;</td>
                @endif

                @if($cr)
                    <td style="{{ !empty($cr['bold']) ? 'font-weight:700;' : '' }}{{ !empty($cr['italic']) ? ' font-style:italic;' : '' }}">{{ $cr['label'] }}</td>
                    <td class="ca-type" style="{{ !empty($cr['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">{{ $cr['type'] }}</td>
                    <td class="ca-amt" style="{{ !empty($cr['bold']) ? 'font-weight:800;' : '' }}">{{ formatIndianCurrency($cr['amt']) }}</td>
                @else
                    <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                @endif
            </tr>
        @endfor
    </tbody>
    <tfoot>
        <tr class="ca-total-row">
            <td colspan="2" style="text-align:right;">Total P&amp;L (Dr.)</td>
            <td class="ca-amt ca-center-split">{{ formatIndianCurrency($plBalancedTotal) }}</td>
            <td colspan="2" style="text-align:right;">Total P&amp;L (Cr.)</td>
            <td class="ca-amt">{{ formatIndianCurrency($plBalancedTotal) }}</td>
        </tr>
    </tfoot>
</table>

<div class="ca-summary-bar">
    <div>
        <strong>NET {{ $netResult >= 0 ? 'PROFIT' : 'LOSS' }}:</strong>
        Gross Margin: <strong>{{ number_format($grossProfitMargin ?? 0, 2) }}%</strong> &bull;
        Net Margin: <strong>{{ number_format($netProfitMargin ?? 0, 2) }}%</strong> &bull;
        Amount in Words: <em>{{ \App\Helpers\AccountingHelper::numberToWordsIndian($netResult) }}</em>
    </div>
    <div style="font-size:10.5px; font-weight:800; white-space:nowrap;">
        {{ formatIndianCurrency($netResult) }}
    </div>
</div>

@php $hasCustomAuthBlock = true; @endphp
@include('admin.components.pdf-signature', [
    'leftRole' => 'Prepared By (Senior Accountant)',
    'rightRole' => 'Verified & Certified (' . $plSigFirmName . ')',
    'firm' => $pdfFirmObj,
])

@include('admin.components.pdf-footer', [
    'firm' => $pdfFirmObj,
    'note' => 'Statutory Trading & Profit & Loss Account (CA Format) • Compliant with Indian Real Estate Accounting Standards',
])
</body>
</html>
