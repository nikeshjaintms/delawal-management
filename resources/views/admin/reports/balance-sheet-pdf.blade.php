@php
    $asOnFormatted = request('as_on_date')
        ? \Carbon\Carbon::parse(request('as_on_date'))->format('d M Y')
        : date('d M Y');
    $pdfFirmObj = resolvePdfFirm(get_defined_vars());
    $bsSigFirmName = $pdfFirmObj?->firm_name ?? getActiveFirmName();

    // ── PART I: COMBINED TRADING & PROFIT & LOSS ACCOUNT (CA Format - Top Table) ──
    $propSalesRev = (float) ($propertySalesRevenue ?? 0);
    $rentRev      = (float) ($rentalRevenue ?? 0);
    $otherIncRev  = (float) ($otherIncome ?? 0);
    $propCost     = (float) ($propertyPurchaseCost ?? 0);
    $matCost      = (float) ($materialPurchaseCost ?? 0);
    $cogsTotal    = (float) ($totalCostOfSales ?? ($propCost + $matCost));
    $grossVal     = ($propSalesRev + $rentRev) - $cogsTotal;

    $brokerExp    = (float) ($brokerCommissions ?? 0);
    $opExp        = (float) ($operatingExpenses ?? 0);
    $emiExp       = (float) ($loanEmiPaid ?? 0);

    $expenseCats = [];
    $catSum = 0.0;
    if (!empty($expenseByCategory) && count($expenseByCategory) > 0) {
        foreach ($expenseByCategory as $cat) {
            $cName = is_object($cat) ? ($cat->category ?: 'General Expenses') : ($cat['category'] ?? 'General Expenses');
            $cAmt  = (float) (is_object($cat) ? ($cat->total ?? 0) : ($cat['total'] ?? 0));
            $expenseCats[] = ['name' => $cName, 'amt' => $cAmt];
            $catSum += $cAmt;
        }
        if (abs($opExp - $catSum) >= 0.01) {
            $expenseCats[] = ['name' => 'Administrative & Other Site Expenses', 'amt' => round($opExp - $catSum, 2)];
        }
    } else {
        $expenseCats[] = ['name' => 'Administrative & Site Operating Expenses', 'amt' => $opExp];
    }

    $indirectExpTotal = $brokerExp + array_sum(array_column($expenseCats, 'amt')) + $emiExp;
    $netVal = ($grossVal + $otherIncRev) - $indirectExpTotal;

    // Build Trading rows symmetrically first, then Gross Profit / Loss, then P&L rows symmetrically
    $plLeftRows = [
        ['label' => 'To Cost of Sold Properties (Acquisition Cost)', 'type' => 'Real', 'amt' => $propCost, 'bold' => true],
        ['label' => 'To Material Purchases & Construction Directs', 'type' => 'Nominal', 'amt' => $matCost],
    ];
    $plRightRows = [
        ['label' => 'By Property Sales Revenue', 'type' => 'Nominal', 'amt' => $propSalesRev],
        ['label' => 'By Rental & Lease Collections', 'type' => 'Nominal', 'amt' => $rentRev],
    ];
    if ($grossVal >= 0) {
        $plLeftRows[]  = ['label' => 'Gross Profit c/d', 'type' => 'Not an Account', 'amt' => $grossVal, 'bold' => true, 'italic' => true];
        $plRightRows[] = ['label' => '', 'type' => '', 'amt' => null];
    } else {
        $plLeftRows[]  = ['label' => '', 'type' => '', 'amt' => null];
        $plRightRows[] = ['label' => 'Gross Loss c/d', 'type' => 'Not an Account', 'amt' => abs($grossVal), 'bold' => true, 'italic' => true];
    }

    // P&L section aligned row-by-row right under Gross Profit divider
    $indirectLeft = [];
    if ($grossVal < 0) {
        $indirectLeft[] = ['label' => 'Gross Loss b/d', 'type' => 'Not an Account', 'amt' => abs($grossVal), 'bold' => true];
    }
    $indirectLeft[] = ['label' => 'Brokerage & Selling Commissions', 'type' => 'Nominal', 'amt' => $brokerExp];
    foreach ($expenseCats as $ec) {
        $indirectLeft[] = ['label' => $ec['name'], 'type' => 'Nominal', 'amt' => $ec['amt']];
    }
    $indirectLeft[] = ['label' => 'Finance Charges & Loan EMI Paid', 'type' => 'Nominal', 'amt' => $emiExp];

    $indirectRight = [];
    if ($grossVal >= 0) {
        $indirectRight[] = ['label' => 'Gross Profit b/d', 'type' => 'Not an Account', 'amt' => $grossVal, 'bold' => true];
    }
    $indirectRight[] = ['label' => 'Other Business & Misc. Incomes', 'type' => 'Nominal', 'amt' => $otherIncRev];

    $maxInd = max(count($indirectLeft), count($indirectRight));
    for ($k = 0; $k < $maxInd; $k++) {
        $plLeftRows[]  = $indirectLeft[$k] ?? ['label' => '', 'type' => '', 'amt' => null];
        $plRightRows[] = $indirectRight[$k] ?? ['label' => '', 'type' => '', 'amt' => null];
    }

    // Final Net Profit / Net Loss row inside P&L T-Account
    if ($netVal >= 0) {
        $plLeftRows[]  = ['label' => 'Net Profit (Transferred to Capital A/c)', 'type' => 'Not an Account', 'amt' => $netVal, 'bold' => true, 'italic' => true];
        $plRightRows[] = ['label' => '', 'type' => '', 'amt' => null];
    } else {
        $plLeftRows[]  = ['label' => '', 'type' => '', 'amt' => null];
        $plRightRows[] = ['label' => 'Net Loss (Transferred to Capital A/c)', 'type' => 'Not an Account', 'amt' => abs($netVal), 'bold' => true, 'italic' => true];
    }

    $plGrandDr = $propCost + $matCost + max(0, $grossVal) + ($grossVal < 0 ? abs($grossVal) : 0) + $indirectExpTotal + max(0, $netVal);
    $plGrandCr = $propSalesRev + $rentRev + ($grossVal < 0 ? abs($grossVal) : 0) + max(0, $grossVal) + $otherIncRev + ($netVal < 0 ? abs($netVal) : 0);

    // ── PART II: BALANCE SHEET (CA Format - Bottom Table) ──
    $closingCapital = (float) ($netWorth ?? 0);
    $openingCapital = round($closingCapital - $netVal, 2);

    $liabRows = [
        ['kind' => 'group', 'label' => 'Non Current Liabilities & Capital'],
        [
            'kind'   => 'item',
            'label'  => 'Share Capital / Opening Capital Account',
            'note'   => 'Proprietor / Partners Equity Prior to Period Result',
            'type'   => 'Personal',
            'amount' => $openingCapital,
        ],
        [
            'kind'   => 'item',
            'label'  => $netVal >= 0 ? 'Reserves & Surplus (Add: Net Profit)' : 'Reserves & Surplus (Less: Net Loss)',
            'note'   => 'Transferred from Profit & Loss Account',
            'type'   => 'Personal',
            'amount' => $netVal,
            'bold'   => true,
        ],
        [
            'kind'   => 'item',
            'label'  => 'Bank & Institutional Loans (Secured/Borrowed)',
            'note'   => 'Sanctioned: ' . formatIndianCurrency($loanTotal ?? 0) . ' | Repaid: ' . formatIndianCurrency($loanPaid ?? 0),
            'type'   => 'Personal',
            'amount' => (float) ($loanOutstanding ?? 0),
        ],
        ['kind' => 'group', 'label' => 'Current Liabilities'],
        [
            'kind'   => 'item',
            'label'  => 'Sundry Creditors / Outstanding Expenses',
            'note'   => 'Pending Vendor & Site Approval Vouchers',
            'type'   => 'Personal',
            'amount' => (float) ($unpaidExpenses ?? 0),
        ],
        [
            'kind'   => 'item',
            'label'  => 'Credit Notes / Customer Refunds Payable',
            'note'   => 'Approved & Pending Customer Credit Notes',
            'type'   => 'Personal',
            'amount' => (float) ($creditNotePayable ?? 0),
        ],
        [
            'kind'   => 'item',
            'label'  => 'Tenant Security Deposits & Advances Held',
            'note'   => 'Refundable Lease Deposits Held',
            'type'   => 'Personal',
            'amount' => (float) ($securityDeposits ?? 0),
        ],
    ];

    $assetRows = [
        ['kind' => 'group', 'label' => 'Non Current Assets'],
        [
            'kind'   => 'item',
            'label'  => 'Land, Buildings & Unsold Property Holdings',
            'note'   => 'Available & Booked Properties at Valuation Cost',
            'type'   => 'Real',
            'amount' => (float) ($propertyValue ?? 0),
            'bold'   => true,
        ],
        ['kind' => 'group', 'label' => 'Current Assets'],
        [
            'kind'   => 'item',
            'label'  => 'Closing Stock (Materials & Site Inventory)',
            'note'   => 'Stock Inward Valuation (Cement, Steel, Bricks, etc.)',
            'type'   => 'Real',
            'amount' => (float) ($materialStockValue ?? 0),
        ],
        [
            'kind'   => 'item',
            'label'  => 'Sundry Debtors (Outstanding Receivables)',
            'note'   => 'Remaining Dues on Property Sales & Bookings',
            'type'   => 'Personal',
            'amount' => (float) ($receivables ?? 0),
        ],
        [
            'kind'   => 'item',
            'label'  => 'Cash in Hand',
            'note'   => 'Sales/Bookings: ' . formatIndianCurrency($cashReceived ?? 0) . ' | Rentals: ' . formatIndianCurrency($rentalCashReceived ?? 0) . (!empty($otherIncomeReceived) ? ' | Other: ' . formatIndianCurrency($otherIncomeReceived) : ''),
            'type'   => 'Real',
            'amount' => (float) ($totalCashAndBank ?? 0),
        ],
        [
            'kind'   => 'item',
            'label'  => 'Security Deposits & Escrow Balance',
            'note'   => 'Tenancy Security Escrow Accounts',
            'type'   => 'Personal',
            'amount' => (float) ($securityDeposits ?? 0),
        ],
    ];

    $maxBsRows = max(count($liabRows), count($assetRows));
    $leftBsTotal = $closingCapital + (float) ($loanOutstanding ?? 0) + (float) ($unpaidExpenses ?? 0) + (float) ($creditNotePayable ?? 0) + (float) ($securityDeposits ?? 0);
    $rightBsTotal = (float) ($totalAssets ?? 0);

    // Smart pagination based on total rows so Header + Statement + Footer always stay together on a page
    $totalPlRows = count($plLeftRows);
    $splitBalanceSheet = ($totalPlRows + $maxBsRows) > 22;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Final Accounts (Trading, P&amp;L &amp; Balance Sheet) - {{ $bsSigFirmName }}</title>
    @include('admin.components.pdf-styles', ['orientation' => 'portrait'])
    <style>
        .ca-sheet-title {
            text-align: center;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #000000;
            margin: 5px 0 3px 0;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        table.ca-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.6px solid #000000;
            font-family: Georgia, 'Times New Roman', serif;
            margin-bottom: 7px;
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
            border-bottom: 1.6px solid #000000;
            padding: 3.5px 4.5px;
            font-size: 8px;
            font-weight: 700;
            text-transform: none;
            letter-spacing: 0;
        }
        table.ca-table tbody td {
            border: 1px solid #475569;
            padding: 2.5px 4.5px;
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
            font-size: 7.5px;
            color: #334155 !important;
        }
        table.ca-table .ca-subnote {
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            font-size: 7px;
            color: #475569 !important;
            margin-top: 1px;
        }
        table.ca-table tr.ca-gross-sep td {
            border-bottom: 1.5px solid #000000 !important;
            background: #F8FAFC !important;
        }
        table.ca-table tfoot tr.ca-total-row td {
            background: #F1F5F9 !important;
            border-top: 1.6px solid #000000;
            border-bottom: 3px double #000000;
            padding: 4.5px 6px;
            font-size: 8.5px;
            font-weight: 800;
            color: #000000 !important;
        }
        .ca-notes {
            margin-top: 6px;
            border: 1px solid #94A3B8;
            background: #F8FAFC;
            padding: 5px 9px;
            font-size: 7.5px;
            color: #334155;
        }
        .ca-closing-group, .ca-page-block {
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .ca-screen-page-sep {
            border-top: 1.5px dashed #94A3B8;
            margin: 16px 0 14px 0;
            padding-top: 4px;
        }
        .ca-single-page .delawala-pdf-header {
            margin-bottom: 8px !important;
            padding-bottom: 6px !important;
        }
        .ca-single-page .delawala-signature-block {
            margin-top: 8px !important;
        }
        .ca-single-page .delawala-signature-block .auth-col > div:first-child {
            min-height: 30px !important;
            max-height: 34px !important;
        }
        .ca-single-page .delawala-pdf-footer {
            margin-top: 8px !important;
        }
    </style>
</head>
<body class="{{ $splitBalanceSheet ? 'ca-two-page' : 'ca-single-page' }}">
@include('admin.components.pdf-action-bar', [
    'title' => 'Final Accounts (P&L + Balance Sheet)',
    'orientation' => 'portrait',
    'firm' => $pdfFirmObj,
    'backUrl' => route('reports.balance-sheet')
])

@include('admin.components.pdf-header', [
    'title' => $splitBalanceSheet ? 'Profit & Loss Account (CA Format)' : 'Final Accounts — Profit & Loss A/c & Balance Sheet',
    'subtitle' => $splitBalanceSheet
        ? ('Trading & Profit & Loss Statement • Up to ' . $asOnFormatted)
        : ('Chartered Accountant (CA) Horizontal T-Account Format • As on ' . $asOnFormatted),
    'firm' => $pdfFirmObj,
])

{{-- ── TOP STATEMENT: PROFIT & LOSS ACCOUNT (FOR THE PERIOD) ── --}}
<div class="ca-sheet-title">PROFIT &amp; LOSS ACCOUNT (Up to {{ $asOnFormatted }})</div>

<table class="ca-table">
    <thead>
        <tr>
            <th style="width:27%; text-align:left;">Particular</th>
            <th style="width:10%; text-align:center;">Type</th>
            <th class="ca-center-split" style="width:13%; text-align:right;">Amount (₹)</th>
            <th style="width:27%; text-align:left;">Particulars</th>
            <th style="width:10%; text-align:center;">Type</th>
            <th style="width:13%; text-align:right;">Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($plLeftRows as $idx => $l)
            @php
                $r = $plRightRows[$idx] ?? ['label' => '', 'type' => '', 'amt' => null];
                $isGrossRow = str_contains($l['label'] ?? '', 'Gross Profit c/d') || str_contains($r['label'] ?? '', 'Gross Loss c/d');
            @endphp
            <tr class="{{ $isGrossRow ? 'ca-gross-sep' : '' }}">
                <td style="{{ !empty($l['bold']) ? 'font-weight:700;' : '' }}{{ !empty($l['italic']) ? ' font-style:italic;' : '' }}{{ !empty($l['underline']) ? ' text-decoration:underline;' : '' }}">
                    {{ $l['label'] !== '' ? $l['label'] : "\u{00A0}" }}
                </td>
                <td class="ca-type" style="{{ !empty($l['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">
                    {{ $l['type'] !== '' ? $l['type'] : "\u{00A0}" }}
                </td>
                <td class="ca-amt ca-center-split" style="{{ !empty($l['bold']) ? 'font-weight:800;' : '' }}">
                    {{ $l['amt'] !== null ? formatIndianCurrency($l['amt']) : "\u{00A0}" }}
                </td>

                <td style="{{ !empty($r['bold']) ? 'font-weight:700;' : '' }}{{ !empty($r['italic']) ? ' font-style:italic;' : '' }}">
                    {{ $r['label'] !== '' ? $r['label'] : "\u{00A0}" }}
                </td>
                <td class="ca-type" style="{{ !empty($r['bold']) ? 'font-weight:700; font-style:italic;' : '' }}">
                    {{ $r['type'] !== '' ? $r['type'] : "\u{00A0}" }}
                </td>
                <td class="ca-amt" style="{{ !empty($r['bold']) ? 'font-weight:800;' : '' }}">
                    {{ $r['amt'] !== null ? formatIndianCurrency($r['amt']) : "\u{00A0}" }}
                </td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="ca-total-row">
            <td colspan="2" style="text-align:right;">Total Debit (Dr.)</td>
            <td class="ca-amt ca-center-split">{{ formatIndianCurrency($plGrandDr) }}</td>
            <td colspan="2" style="text-align:right;">Total Credit (Cr.)</td>
            <td class="ca-amt">{{ formatIndianCurrency($plGrandCr) }}</td>
        </tr>
    </tfoot>
</table>

@if($splitBalanceSheet)
    @include('admin.components.pdf-footer', [
        'firm' => $pdfFirmObj,
        'skipSignature' => true,
        'skipCloseWrapper' => true,
        'note' => 'Page 1 of 2 • Profit & Loss Account (Balance Sheet Continues on Next Page)',
    ])

    <div class="page-break ca-screen-page-sep"></div>

    @include('admin.components.pdf-header', [
        'title' => 'Balance Sheet (CA Format)',
        'subtitle' => 'Statement of Real & Personal Accounts • As on ' . $asOnFormatted,
        'firm' => $pdfFirmObj,
        'skipWrapper' => true,
    ])
@endif

{{-- ── BOTTOM STATEMENT: BALANCE SHEET (ONLY REAL & PERSONAL ACCOUNTS) ── --}}
<div class="{{ $splitBalanceSheet ? 'ca-page-block' : '' }}">
    <div class="ca-sheet-title">BALANCE SHEET (Only Real &amp; Personal Accounts) (As on {{ $asOnFormatted }})</div>

    <table class="ca-table">
        <thead>
            <tr>
                <th style="width:27%; text-align:left;">Liabilities</th>
                <th style="width:10%; text-align:center;">Type</th>
                <th class="ca-center-split" style="width:13%; text-align:right;">Amount (₹)</th>
                <th style="width:27%; text-align:left;">Assets</th>
                <th style="width:10%; text-align:center;">Type</th>
                <th style="width:13%; text-align:right;">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $maxBsRows; $i++)
                @php
                    $l = $liabRows[$i] ?? null;
                    $r = $assetRows[$i] ?? null;
                @endphp
                <tr>
                    @if($l && $l['kind'] === 'group')
                        <td style="background:#F8FAFC; font-weight:700; text-decoration:underline;">{{ $l['label'] }}</td>
                        <td style="background:#F8FAFC;">&nbsp;</td>
                        <td class="ca-center-split" style="background:#F8FAFC;">&nbsp;</td>
                    @elseif($l && $l['kind'] === 'item')
                        <td>
                            <div style="{{ !empty($l['bold']) ? 'font-weight:700;' : 'font-weight:600;' }}">{{ $l['label'] }}</div>
                            @if(!empty($l['note']))
                                <div class="ca-subnote">{{ $l['note'] }}</div>
                            @endif
                        </td>
                        <td class="ca-type">{{ $l['type'] }}</td>
                        <td class="ca-amt ca-center-split" style="{{ !empty($l['bold']) ? 'font-weight:800;' : '' }}">
                            {{ formatIndianCurrency($l['amount']) }}
                        </td>
                    @else
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td class="ca-center-split">&nbsp;</td>
                    @endif

                    @if($r && $r['kind'] === 'group')
                        <td style="background:#F8FAFC; font-weight:700; text-decoration:underline;">{{ $r['label'] }}</td>
                        <td style="background:#F8FAFC;">&nbsp;</td>
                        <td style="background:#F8FAFC;">&nbsp;</td>
                    @elseif($r && $r['kind'] === 'item')
                        <td>
                            <div style="{{ !empty($r['bold']) ? 'font-weight:700;' : 'font-weight:600;' }}">{{ $r['label'] }}</div>
                            @if(!empty($r['note']))
                                <div class="ca-subnote">{{ $r['note'] }}</div>
                            @endif
                        </td>
                        <td class="ca-type">{{ $r['type'] }}</td>
                        <td class="ca-amt" style="{{ !empty($r['bold']) ? 'font-weight:800;' : '' }}">
                            {{ formatIndianCurrency($r['amount']) }}
                        </td>
                    @else
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    @endif
                </tr>
            @endfor
        </tbody>
        <tfoot>
            <tr class="ca-total-row">
                <td colspan="2" style="text-align:right;">Total Liabilities &amp; Capital</td>
                <td class="ca-amt ca-center-split">{{ formatIndianCurrency($leftBsTotal) }}</td>
                <td colspan="2" style="text-align:right;">Total Assets</td>
                <td class="ca-amt">{{ formatIndianCurrency($rightBsTotal) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="ca-closing-group">
        <div class="ca-notes">
            <strong>Auditor's &amp; Accounting Notes:</strong>
            1. Compiled in Combined CA Final Accounts T-Account Format (Profit &amp; Loss Account + Balance Sheet of {{ $bsSigFirmName }} as on {{ $asOnFormatted }}).
            2. Net Profit / (Loss) of <strong>{{ formatIndianCurrency($netVal) }}</strong> from Profit &amp; Loss A/c is transferred directly into Capital &amp; Reserves.
            3. Total Assets (<strong>{{ formatIndianCurrency($rightBsTotal) }}</strong>) = External Liabilities + Closing Capital &amp; Reserves (<strong>{{ formatIndianCurrency($leftBsTotal) }}</strong>).
        </div>

        @php $hasCustomAuthBlock = true; @endphp
        @include('admin.components.pdf-signature', [
            'leftRole' => 'Chartered Accountant / Accounts Head',
            'rightRole' => 'For ' . $bsSigFirmName . ' (Authorized Signatory)',
            'firm' => $pdfFirmObj,
        ])

        @include('admin.components.pdf-footer', [
            'firm' => $pdfFirmObj,
            'note' => $splitBalanceSheet
                ? 'Page 2 of 2 • Statutory Balance Sheet (CA Format) • Verified from General Ledgers'
                : 'Statutory Final Accounts (P&L & Balance Sheet — CA Format) • Verified from General Ledgers',
        ])
    </div>
</div>
</body>
</html>
