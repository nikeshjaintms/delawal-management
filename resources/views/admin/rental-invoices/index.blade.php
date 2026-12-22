@extends('admin.layouts.app')

@section('title', 'Rental Invoices - Delawala Management')
@section('page-title', 'Rental Invoices')

@section('content')
<style>
.ri-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px; }
.ri-title h2 { font-size: 26px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 6px; letter-spacing: -0.3px; }
.ri-title p { font-size: 14px; color: #CBD5E1 !important; margin: 0; font-weight: 500; }

.btn-primary-ri {
    background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
    color: #FFFFFF !important; padding: 10px 20px; border-radius: 10px;
    font-size: 13.5px; font-weight: 700; text-decoration: none !important;
    display: inline-flex; align-items: center; gap: 8px;
    border: 1px solid #3B82F6 !important; cursor: pointer;
    box-shadow: 0 4px 16px rgba(37, 99, 235, 0.35); transition: all .2s ease;
}
.btn-primary-ri:hover { transform: translateY(-2px); box-shadow: 0 6px 22px rgba(37, 99, 235, 0.50); color: #FFFFFF !important; }

.btn-soft-ri {
    background: rgba(255, 255, 255, 0.08) !important; color: #FFFFFF !important;
    padding: 9px 16px; border-radius: 10px; font-size: 13px; font-weight: 600;
    text-decoration: none !important; display: inline-flex; align-items: center; gap: 7px;
    border: 1px solid rgba(255, 255, 255, 0.16) !important; cursor: pointer; transition: all .2s ease;
}
.btn-soft-ri:hover { background: rgba(255, 255, 255, 0.15) !important; color: #FFFFFF !important; }

.ri-stats-grid {
    display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px;
}
@media (max-width: 1100px) { .ri-stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 600px) { .ri-stats-grid { grid-template-columns: 1fr; } }

.ri-stat-card {
    background: rgba(20, 27, 41, 0.65) !important; backdrop-filter: blur(18px) saturate(160%);
    border: 1px solid rgba(255, 255, 255, 0.12) !important; border-radius: 18px;
    padding: 18px 20px; box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
}
.ri-stat-lbl { font-size: 11px; font-weight: 800; color: #94A3B8; text-transform: uppercase; letter-spacing: 0.7px; margin-bottom: 6px; }
.ri-stat-val { font-size: 22px; font-weight: 800; color: #FFFFFF; margin-bottom: 4px; }
.ri-stat-sub { font-size: 12px; color: #CBD5E1; }

.card-box {
    background: rgba(20, 27, 41, 0.62) !important; backdrop-filter: blur(20px) saturate(160%) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important; border-radius: 22px !important;
    padding: 22px !important; box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35) !important; margin-bottom: 24px;
}

.section-heading {
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;
    margin-bottom: 16px;
}
.section-heading h3 { font-size: 17px; font-weight: 800; color: #FFFFFF !important; margin: 0; display: flex; align-items: center; gap: 9px; }
.section-heading p { font-size: 12.5px; color: #94A3B8; margin: 2px 0 0; }

.ri-filter-bar {
    display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
    background: rgba(255, 255, 255, 0.04); padding: 14px 16px;
    border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.10); margin-bottom: 22px;
}
.ri-ctrl {
    padding: 9px 13px; background: rgba(16, 22, 34, 0.72) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.15) !important; border-radius: 10px;
    color: #FFFFFF !important; font-size: 13px; outline: none;
}
.ri-ctrl option { background: #0F172A; color: #FFFFFF; }
.ri-ctrl:focus { border-color: #3B82F6 !important; }

.table-container { width: 100%; overflow-x: auto; border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.10); }
.premium-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
.premium-table th {
    padding: 13px 15px !important; background: rgba(255, 255, 255, 0.05) !important;
    color: #94A3B8 !important; font-weight: 800; font-size: 11px; text-transform: uppercase;
    letter-spacing: 0.7px; border-bottom: 1.5px solid rgba(255, 255, 255, 0.10) !important; white-space: nowrap;
}
.premium-table td {
    padding: 13px 15px !important; border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
    color: #E2E8F0 !important; vertical-align: middle; white-space: nowrap;
}
.premium-table tbody tr:hover { background: rgba(255, 255, 255, 0.04) !important; }

.pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; font-size: 11px; font-weight: 700; border-radius: 20px; text-transform: uppercase; white-space: nowrap; }
.pill-overdue  { background: rgba(239, 68, 68, 0.18); color: #F87171; border: 1px solid rgba(239, 68, 68, 0.35); }
.pill-due      { background: rgba(245, 158, 11, 0.18); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.35); }
.pill-upcoming { background: rgba(59, 130, 246, 0.18); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.35); }
.pill-paid     { background: rgba(16, 185, 129, 0.18); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.35); }
.pill-partial  { background: rgba(59, 130, 246, 0.18); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.35); }
.pill-unpaid   { background: rgba(245, 158, 11, 0.18); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.35); }

.act-wrap { display: inline-flex; gap: 6px; align-items: center; flex-wrap: nowrap; }
.btn-xs {
    padding: 6px 11px; border-radius: 8px; font-size: 12px; font-weight: 700;
    display: inline-flex; align-items: center; gap: 5px; text-decoration: none !important;
    cursor: pointer; border: 1px solid transparent; white-space: nowrap; transition: all .18s ease;
}
.btn-xs-blue  { background: rgba(37, 99, 235, 0.22); color: #93C5FD !important; border-color: rgba(59, 130, 246, 0.40); }
.btn-xs-blue:hover { background: #2563EB; color: #FFFFFF !important; }
.btn-xs-teal  { background: rgba(13, 148, 136, 0.22); color: #5EEAD4 !important; border-color: rgba(45, 212, 191, 0.40); }
.btn-xs-teal:hover { background: #0D9488; color: #FFFFFF !important; }
.btn-xs-green { background: rgba(16, 185, 129, 0.20); color: #34D399 !important; border-color: rgba(16, 185, 129, 0.40); }
.btn-xs-green:hover { background: #059669; color: #FFFFFF !important; }
.btn-xs-red   { background: rgba(239, 68, 68, 0.18); color: #FCA5A5 !important; border-color: rgba(239, 68, 68, 0.35); }
.btn-xs-red:hover { background: #DC2626; color: #FFFFFF !important; }
.btn-xs-amber { background: rgba(245, 158, 11, 0.18); color: #FCD34D !important; border-color: rgba(245, 158, 11, 0.35); }
.btn-xs-amber:hover { background: #D97706; color: #FFFFFF !important; }
</style>

<div class="ri-header">
    <div class="ri-title">
        <h2><i class="fa-solid fa-file-invoice-dollar" style="color:#60A5FA;margin-right:8px;"></i>Rental Invoices</h2>
        <p>Track coming monthly rents, raise GST or Non-GST rent invoices, and print/share PDFs with tenants.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('rentals.index', ['collect' => 1]) }}" class="btn-soft-ri">
            <i class="fa-solid fa-hand-holding-dollar"></i> Rent Collection
        </a>
        <a href="{{ route('rental-invoices.create', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" class="btn-primary-ri">
            <i class="fa-solid fa-plus"></i> Create Rent Invoice
        </a>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16,185,129,0.16);border:1px solid rgba(16,185,129,0.38);color:#34D399;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
        <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i> {{ session('success') }}
    </div>
@endif
@if(session('info'))
    <div style="background:rgba(59,130,246,0.16);border:1px solid rgba(59,130,246,0.38);color:#93C5FD;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
        <i class="fa-solid fa-circle-info" style="margin-right:6px;"></i> {{ session('info') }}
    </div>
@endif
@if(session('error'))
    <div style="background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i> {{ session('error') }}
    </div>
@endif

{{-- Filter Bar --}}
<form method="GET" action="{{ route('rental-invoices.index') }}" class="ri-filter-bar">
    <div style="display:flex;align-items:center;gap:6px;">
        <span style="font-size:11.5px;font-weight:700;color:#94A3B8;text-transform:uppercase;">Billing Month:</span>
        <select name="month" class="ri-ctrl">
            @foreach($months as $mName)
                <option value="{{ $mName }}" {{ $selectedMonth === $mName ? 'selected' : '' }}>{{ $mName }}</option>
            @endforeach
        </select>
        <select name="year" class="ri-ctrl">
            @for($y = (int) now()->format('Y') - 2; $y <= (int) now()->format('Y') + 2; $y++)
                <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
            @endfor
        </select>
    </div>

    @if(auth()->user() && auth()->user()->isAdmin() && session('login_type') !== 'firm')
        <select name="firm_id" class="ri-ctrl" style="min-width:170px;">
            <option value="">All Firms</option>
            @foreach($firms as $firm)
                <option value="{{ $firm->id }}" {{ request('firm_id') == $firm->id ? 'selected' : '' }}>{{ $firm->firm_name }}</option>
            @endforeach
        </select>
    @endif

    <select name="payment_status" class="ri-ctrl">
        <option value="">All Invoice Status</option>
        <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
        <option value="partially_paid" {{ request('payment_status') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
        <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
    </select>

    <input type="text" name="search" value="{{ request('search') }}" class="ri-ctrl" style="flex:1;min-width:200px;" placeholder="Search tenant, invoice no, unit, agreement...">

    <button type="submit" class="btn-primary-ri" style="padding:9px 18px;">
        <i class="fa-solid fa-magnifying-glass"></i> Apply
    </button>
    @if(request()->hasAny(['firm_id', 'payment_status', 'search']) || $selectedMonth !== now()->format('F') || $selectedYear !== (int) now()->format('Y'))
        <a href="{{ route('rental-invoices.index') }}" class="btn-soft-ri">Reset</a>
    @endif
</form>

{{-- Summary Cards --}}
<div class="ri-stats-grid">
    <div class="ri-stat-card">
        <div class="ri-stat-lbl">Coming Rent ({{ $periodLabel }})</div>
        <div class="ri-stat-val" style="color:#60A5FA;">{{ formatIndianCurrency($expectedMonthlyTotal) }}</div>
        <div class="ri-stat-sub">{{ $activeCount }} active agreement(s)</div>
    </div>
    <div class="ri-stat-card">
        <div class="ri-stat-lbl">Pending to Invoice</div>
        <div class="ri-stat-val" style="color:{{ $pendingInvoiceCount > 0 ? '#FBBF24' : '#34D399' }};">{{ $pendingInvoiceCount }} Tenant(s)</div>
        <div class="ri-stat-sub">Unbilled: {{ formatIndianCurrency($pendingInvoiceAmount) }}</div>
    </div>
    <div class="ri-stat-card">
        <div class="ri-stat-lbl">Invoiced ({{ $periodLabel }})</div>
        <div class="ri-stat-val" style="color:#34D399;">{{ $invoicedThisPeriodCount }} / {{ $activeCount }}</div>
        <div class="ri-stat-sub">Period bills ready for tenants</div>
    </div>
    <div class="ri-stat-card">
        <div class="ri-stat-lbl">Total Rental Invoices Balance</div>
        <div class="ri-stat-val" style="color:{{ $totalBalanceAmount > 0 ? '#F87171' : '#34D399' }};">{{ formatIndianCurrency($totalBalanceAmount) }}</div>
        <div class="ri-stat-sub">{{ $totalInvoicedCount }} total | Paid: {{ formatIndianCurrency($totalCollectedAmount) }}</div>
    </div>
</div>

{{-- Section 1: Coming / Upcoming Rents Ready to Invoice --}}
<div class="card-box">
    <div class="section-heading">
        <div>
            <h3><i class="fa-solid fa-calendar-check" style="color:#FBBF24;"></i> Coming / Due Rents — {{ $periodLabel }}</h3>
            <p>Active tenants with rent due in {{ $periodLabel }}. Make an invoice in 1 click or customize charges and hand/print the PDF.</p>
        </div>
    </div>

    <div class="table-container">
        <table class="premium-table">
            <thead>
                <tr>
                    <th>Tenant &amp; Agreement</th>
                    <th>Firm / Property Unit</th>
                    <th>Due Date</th>
                    <th>Monthly Rent</th>
                    <th>Maintenance</th>
                    <th>Total Coming</th>
                    <th>Collection Status</th>
                    <th>Invoice ({{ $periodLabel }})</th>
                    <th>Make / Give Invoice</th>
                </tr>
            </thead>
            <tbody>
                @forelse($upcomingRentals as $row)
                    @php
                        $r = $row->rental;
                        $inv = $row->invoice;
                        $pay = $row->payment;
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:700;color:#FFFFFF;">{{ $r->tenant_name }}</div>
                            <div style="font-size:11.5px;color:#94A3B8;">{{ $r->tenant_mobile ?: '—' }} @if($r->agreement_no) · #{{ $r->agreement_no }} @endif</div>
                        </td>
                        <td>
                            <div style="font-weight:600;color:#E2E8F0;">{{ $r->units_display }}</div>
                            <div style="font-size:11.5px;color:#60A5FA;">{{ $r->firm->firm_name ?? '—' }}</div>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#FFFFFF;margin-bottom:4px;">{{ $row->due_date->format('d M Y') }}</div>
                            @if(!$inv && (!$pay || $pay->payment_status !== 'paid'))
                                @if($row->due_state === 'overdue')
                                    <span class="pill pill-overdue">Overdue</span>
                                @elseif($row->due_state === 'due_today')
                                    <span class="pill pill-due">Due Today</span>
                                @else
                                    <span class="pill pill-upcoming">Day {{ $r->rent_due_date ?: 1 }}</span>
                                @endif
                            @else
                                <span style="font-size:11px;color:#94A3B8;">Due Day {{ $r->rent_due_date ?: 1 }}</span>
                            @endif
                        </td>
                        <td style="font-weight:700;color:#93C5FD;">{{ formatIndianCurrency($row->rent_amount) }}</td>
                        <td style="color:{{ $row->maint_amount > 0 ? '#FBBF24' : '#64748B' }};">{{ $row->maint_amount > 0 ? formatIndianCurrency($row->maint_amount) : '—' }}</td>
                        <td style="font-weight:800;color:#FFFFFF;">{{ formatIndianCurrency($row->total_monthly) }}</td>
                        <td>
                            @if($pay)
                                <span class="pill pill-{{ $pay->payment_status === 'paid' ? 'paid' : ($pay->payment_status === 'partial' ? 'partial' : 'unpaid') }}">
                                    {{ ucfirst($pay->payment_status) }} ({{ formatIndianCurrency($pay->paid_amount, 0) }})
                                </span>
                            @else
                                <span class="pill pill-unpaid">Not Collected</span>
                            @endif
                        </td>
                        <td>
                            @if($inv)
                                <div style="font-weight:800;color:#34D399;">#{{ $inv->invoice_no }}</div>
                                <span class="pill pill-{{ $inv->payment_status === 'paid' ? 'paid' : ($inv->payment_status === 'partially_paid' ? 'partial' : 'unpaid') }}" style="margin-top:3px;">
                                    {{ str_replace('_', ' ', $inv->payment_status) }} · {{ formatIndianCurrency($inv->total_amount, 0) }}
                                </span>
                            @else
                                <span class="pill pill-unpaid">Pending Invoice</span>
                            @endif
                        </td>
                        <td>
                            <div class="act-wrap">
                                @if($inv)
                                    <a href="{{ route('invoices.print', $inv->id) }}" target="_blank" class="btn-xs btn-xs-red" title="Print or Download PDF to give to tenant">
                                        <i class="fa-solid fa-file-pdf"></i> Print / Give PDF
                                    </a>
                                    <a href="{{ route('invoices.show', $inv->id) }}" class="btn-xs btn-xs-green" title="View Invoice & Collect Payment">
                                        <i class="fa-solid fa-eye"></i> View / Pay
                                    </a>
                                @else
                                    <a href="{{ route('rental-invoices.create', ['rental_id' => $r->id, 'month' => $selectedMonth, 'year' => $selectedYear]) }}"
                                       class="btn-xs btn-xs-blue" title="Customize items, GST & create invoice">
                                        <i class="fa-solid fa-pen-to-square"></i> Make Invoice
                                    </a>
                                    <form method="POST" action="{{ route('rental-invoices.quick-generate') }}" style="display:inline;" target="_blank">
                                        @csrf
                                        <input type="hidden" name="rental_id" value="{{ $r->id }}">
                                        <input type="hidden" name="month" value="{{ $selectedMonth }}">
                                        <input type="hidden" name="year" value="{{ $selectedYear }}">
                                        <input type="hidden" name="gst_mode" value="without_gst">
                                        <input type="hidden" name="open_print" value="1">
                                        <button type="submit" class="btn-xs btn-xs-teal" title="1-Click Generate Non-GST Bill & Open PDF">
                                            <i class="fa-solid fa-bolt"></i> Non-GST PDF
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('rental-invoices.quick-generate') }}" style="display:inline;" target="_blank">
                                        @csrf
                                        <input type="hidden" name="rental_id" value="{{ $r->id }}">
                                        <input type="hidden" name="month" value="{{ $selectedMonth }}">
                                        <input type="hidden" name="year" value="{{ $selectedYear }}">
                                        <input type="hidden" name="gst_mode" value="with_gst">
                                        <input type="hidden" name="open_print" value="1">
                                        <button type="submit" class="btn-xs btn-xs-amber" title="1-Click Generate 18% GST Tax Invoice & Open PDF">
                                            <i class="fa-solid fa-percent"></i> GST PDF
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" align="center" style="padding:28px;color:#94A3B8;">
                            No active rental agreements matched for {{ $periodLabel }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Section 2: Generated Rental Invoices History --}}
<div class="card-box">
    <div class="section-heading">
        <div>
            <h3><i class="fa-solid fa-receipt" style="color:#34D399;"></i> Generated Rental Invoices</h3>
            <p>All rent invoices raised so far — download/print PDF to give to tenants, record rent payments, or edit.</p>
        </div>
        <a href="{{ route('rental-invoices.create', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" class="btn-soft-ri">
            <i class="fa-solid fa-plus"></i> New Rent Invoice
        </a>
    </div>

    <div class="table-container">
        <table class="premium-table">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Invoice Date</th>
                    <th>Due Date</th>
                    <th>Tenant</th>
                    <th>Firm / Unit</th>
                    <th>Tax</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td>
                            <a href="{{ route('invoices.show', $inv->id) }}" style="font-weight:800;color:#60A5FA;text-decoration:none;">
                                {{ $inv->invoice_no }}
                            </a>
                        </td>
                        <td>{{ $inv->invoice_date ? $inv->invoice_date->format('d M Y') : '—' }}</td>
                        <td>{{ $inv->due_date ? $inv->due_date->format('d M Y') : '—' }}</td>
                        <td>
                            <div style="font-weight:700;color:#FFFFFF;">{{ $inv->recipient_name }}</div>
                            <div style="font-size:11.5px;color:#94A3B8;">{{ $inv->recipient_phone ?: '—' }}</div>
                        </td>
                        <td>
                            <div style="color:#E2E8F0;font-weight:600;">{{ $inv->rental?->units_display ?: ($inv->project->project_name ?? '—') }}</div>
                            <div style="font-size:11.5px;color:#60A5FA;">{{ $inv->firm->firm_name ?? '—' }}</div>
                        </td>
                        <td>
                            @if((float) $inv->tax_amount > 0)
                                <span style="color:#FBBF24;font-weight:700;">{{ formatIndianCurrency($inv->tax_amount) }} ({{ number_format((float) $inv->tax_percent, 0) }}%)</span>
                            @else
                                <span style="color:#94A3B8;">Non-GST</span>
                            @endif
                        </td>
                        <td style="font-weight:800;color:#FFFFFF;">{{ formatIndianCurrency($inv->total_amount) }}</td>
                        <td style="font-weight:700;color:#34D399;">{{ formatIndianCurrency($inv->paid_amount) }}</td>
                        <td style="font-weight:700;color:{{ (float) $inv->balance_amount > 0 ? '#F87171' : '#34D399' }};">
                            {{ formatIndianCurrency($inv->balance_amount) }}
                        </td>
                        <td>
                            <span class="pill pill-{{ $inv->payment_status === 'paid' ? 'paid' : ($inv->payment_status === 'partially_paid' ? 'partial' : 'unpaid') }}">
                                {{ str_replace('_', ' ', $inv->payment_status) }}
                            </span>
                        </td>
                        <td>
                            <div class="act-wrap">
                                <a href="{{ route('invoices.print', $inv->id) }}" target="_blank" class="btn-xs btn-xs-red" title="Print / PDF">
                                    <i class="fa-solid fa-file-pdf"></i> PDF
                                </a>
                                <a href="{{ route('invoices.show', $inv->id) }}" class="btn-xs btn-xs-green" title="View & Record Payment">
                                    <i class="fa-solid fa-eye"></i> View / Pay
                                </a>
                                <a href="{{ route('invoices.edit', $inv->id) }}" class="btn-xs btn-xs-blue" title="Edit Invoice">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" align="center" style="padding:30px;color:#94A3B8;">
                            No rental invoices generated yet. Use <strong>Make Invoice</strong> or <strong>Non-GST PDF / GST PDF</strong> above for any coming rent.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($invoices, 'links') && $invoices->hasPages())
        <div style="margin-top:20px;display:flex;justify-content:center;">
            {{ $invoices->links() }}
        </div>
    @endif
</div>
@endsection
