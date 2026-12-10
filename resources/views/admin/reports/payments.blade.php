@extends('admin.layouts.app')
@section('title','Payment Report')
@section('page-title','Reports')
@section('content')
<style>
/* ── Luxury Dark Glass System ── */
.rpt-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; flex-wrap: wrap; gap: 14px; }
.rpt-title-block h2 { font-size: 26px; font-weight: 800; color: #FFFFFF !important; margin-bottom: 6px; letter-spacing: -0.3px; }
.rpt-title-block p { font-size: 14px; color: #FFFFFF !important; font-weight: 700 !important; margin: 0; }
.rpt-action-btns { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

.btn-pdf {
    padding: 10px 18px; border: 1px solid #EF4444 !important; border-radius: 10px;
    font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px;
    color: #FFFFFF !important; background: #DC2626 !important; text-decoration: none !important;
    transition: all .2s ease; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.40);
}
.btn-pdf:hover { background: #B91C1C !important; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(220, 38, 38, 0.60); }

.btn-excel {
    padding: 10px 18px; border: 1px solid #10B981 !important; border-radius: 10px;
    font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px;
    color: #FFFFFF !important; background: #059669 !important; text-decoration: none !important;
    transition: all .2s ease; box-shadow: 0 4px 14px rgba(5, 150, 105, 0.40);
}
.btn-excel:hover { background: #047857 !important; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(5, 150, 105, 0.60); }

.btn-print {
    padding: 10px 18px; border: 1px solid #6366F1 !important; border-radius: 10px;
    font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px;
    color: #FFFFFF !important; background: #4F46E5 !important; cursor: pointer;
    font-family: inherit; transition: all .2s ease; box-shadow: 0 4px 14px rgba(79, 70, 229, 0.40);
}
.btn-print:hover { background: #4338CA !important; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(79, 70, 229, 0.60); }

/* ── Interactive Payment Type Toggle Pills ── */
.pay-type-toggle-bar {
    display: flex; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; align-items: center;
    background: rgba(16, 22, 34, 0.65); padding: 8px 10px; border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.12); backdrop-filter: blur(16px);
}
.type-pill {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px;
    border-radius: 12px; font-size: 13.5px; font-weight: 800; text-decoration: none !important;
    color: #94A3B8 !important; background: transparent; border: 1px solid transparent;
    transition: all .2s ease; cursor: pointer;
}
.type-pill:hover {
    color: #FFFFFF !important; background: rgba(255, 255, 255, 0.06);
    border-color: rgba(255, 255, 255, 0.15);
}
.type-pill.active {
    color: #FFFFFF !important;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.35);
}
.type-pill.active-all {
    background: linear-gradient(135deg, #2563EB, #1D4ED8) !important;
    border-color: #3B82F6 !important;
    box-shadow: 0 4px 18px rgba(37, 99, 235, 0.45);
}
.type-pill.active-received {
    background: linear-gradient(135deg, #059669, #047857) !important;
    border-color: #10B981 !important;
    box-shadow: 0 4px 18px rgba(16, 185, 129, 0.45);
}
.type-pill.active-paid {
    background: linear-gradient(135deg, #DC2626, #B91C1C) !important;
    border-color: #EF4444 !important;
    box-shadow: 0 4px 18px rgba(239, 68, 68, 0.45);
}
.type-count {
    display: inline-flex; align-items: center; justify-content: center;
    padding: 2px 9px; border-radius: 20px; font-size: 11.5px; font-weight: 800;
    background: rgba(0, 0, 0, 0.30); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.20);
}

/* ── Direction Badges (Received / Paid) ── */
.dir-badge {
    display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px;
    border-radius: 8px; font-size: 11.5px; font-weight: 800; text-transform: uppercase;
    letter-spacing: .4px; white-space: nowrap !important;
}
.dir-received {
    background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important;
    border: 1px solid rgba(16, 185, 129, 0.35) !important;
}
.dir-paid {
    background: rgba(239, 68, 68, 0.18) !important; color: #F87171 !important;
    border: 1px solid rgba(239, 68, 68, 0.35) !important;
}

.stat-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}
@media (max-width: 1100px) {
    .stat-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 680px) {
    .stat-grid { grid-template-columns: 1fr; }
}

.stat-card {
    position: relative;
    background: rgba(15, 23, 42, 0.72) !important;
    backdrop-filter: blur(24px) saturate(180%) !important;
    -webkit-backdrop-filter: blur(24px) saturate(180%) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 20px !important;
    padding: 22px 24px;
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.35);
    transition: all .28s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3.5px;
}
.stat-card.card-green::before  { background: linear-gradient(90deg, #10B981, #34D399); }
.stat-card.card-red::before    { background: linear-gradient(90deg, #EF4444, #F87171); }
.stat-card.card-cyan::before   { background: linear-gradient(90deg, #06B6D4, #22D3EE); }
.stat-card.card-blue::before   { background: linear-gradient(90deg, #3B82F6, #60A5FA); }
.stat-card.card-amber::before  { background: linear-gradient(90deg, #F59E0B, #FBBF24); }
.stat-card.card-purple::before { background: linear-gradient(90deg, #A855F7, #C084FC); }

.stat-card:hover {
    transform: translateY(-4px);
    border-color: rgba(255, 255, 255, 0.25) !important;
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.50);
}
.stat-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}
.stat-card .sc-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    margin-bottom: 0;
}
.sc-blue   { background: rgba(59, 130, 246, 0.18) !important; color: #60A5FA !important; border: 1px solid rgba(59, 130, 246, 0.35) !important; }
.sc-green  { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
.sc-amber  { background: rgba(245, 158, 11, 0.18) !important; color: #FBBF24 !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
.sc-red    { background: rgba(239, 68, 68, 0.18) !important;  color: #F87171 !important; border: 1px solid rgba(239, 68, 68, 0.35) !important; }
.sc-purple { background: rgba(168, 85, 247, 0.18) !important; color: #C084FC !important; border: 1px solid rgba(168, 85, 247, 0.35) !important; }
.sc-cyan   { background: rgba(6, 182, 212, 0.18) !important; color: #22D3EE !important; border: 1px solid rgba(6, 182, 212, 0.35) !important; }

.sc-tag {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    padding: 3px 10px;
    border-radius: 20px;
}
.sc-tag-green  { background: rgba(16, 185, 129, 0.16); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.3); }
.sc-tag-red    { background: rgba(239, 68, 68, 0.16);  color: #F87171; border: 1px solid rgba(239, 68, 68, 0.3); }
.sc-tag-cyan   { background: rgba(6, 182, 212, 0.16); color: #22D3EE; border: 1px solid rgba(6, 182, 212, 0.3); }
.sc-tag-blue   { background: rgba(59, 130, 246, 0.16); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.3); }
.sc-tag-amber  { background: rgba(245, 158, 11, 0.16); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.3); }
.sc-tag-purple { background: rgba(168, 85, 247, 0.16); color: #C084FC; border: 1px solid rgba(168, 85, 247, 0.3); }

.stat-card .sc-label {
    font-size: 11.5px;
    font-weight: 800;
    color: #94A3B8 !important;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-bottom: 6px;
}
.stat-card .sc-value-wrap {
    display: flex;
    align-items: baseline;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 6px;
}
.stat-card .sc-value {
    font-size: clamp(17px, 1.35vw, 24px);
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: -0.3px;
    word-break: break-word;
    font-variant-numeric: tabular-nums;
}
.stat-card .sc-sub {
    font-size: 12px;
    color: #94A3B8 !important;
    font-weight: 600;
    line-height: 1.4;
}

.card-box {
    background: rgba(20, 27, 41, 0.60) !important;
    backdrop-filter: blur(20px) saturate(160%) !important;
    -webkit-backdrop-filter: blur(20px) saturate(160%) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 24px !important; padding: 24px !important;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35) !important; margin-bottom: 24px;
}

.filter-bar {
    display: flex !important; gap: 12px !important; align-items: flex-end !important;
    background: rgba(255, 255, 255, 0.04) !important; padding: 16px 20px !important;
    border-radius: 16px !important; border: 1px solid rgba(255, 255, 255, 0.10) !important;
    width: 100% !important; flex-wrap: wrap !important;
}
.filter-group { display: flex; flex-direction: column; gap: 6px; }
.filter-label { font-size: 11px; font-weight: 800; color: #94A3B8 !important; text-transform: uppercase; letter-spacing: .8px; }
.filter-ctrl {
    padding: 10px 14px !important; background: rgba(16, 22, 34, 0.65) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.15) !important; border-radius: 10px !important;
    font-size: 13.5px; color: #FFFFFF !important; outline: none; transition: all .2s ease; min-width: 140px; box-sizing: border-box;
}
select.filter-ctrl option { background: #101622 !important; color: #FFFFFF !important; }
.filter-ctrl:focus { border-color: #3B82F6 !important; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important; }

.btn-filter {
    background: #2563EB !important; color: #FFFFFF !important; padding: 10px 20px !important;
    border-radius: 10px; border: 1px solid #3B82F6 !important; font-size: 13.5px; font-weight: 700;
    cursor: pointer; font-family: inherit; align-self: flex-end; display: inline-flex; align-items: center;
    gap: 6px; transition: all .25s ease; box-shadow: 0 4px 14px rgba(37, 99, 255, 0.35); height: 42px; white-space: nowrap !important;
}
.btn-filter:hover { background: #1D4ED8 !important; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.50); }

.btn-reset {
    color: #CBD5E1 !important; text-decoration: none; font-size: 13.5px; font-weight: 700; padding: 10px 12px;
    align-self: flex-end; display: inline-flex; align-items: center; gap: 5px; transition: color .15s; height: 42px; white-space: nowrap !important;
}
.btn-reset:hover { color: #FFFFFF !important; }

.table-wrap { width: 100%; overflow-x: auto; border-radius: 16px; border: 1px solid rgba(255, 255, 255, 0.10); background: rgba(16, 22, 34, 0.70); }
.pay-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.pay-table thead th {
    padding: 13px 14px !important; background: rgba(255, 255, 255, 0.05) !important;
    color: #94A3B8 !important; font-weight: 800; font-size: 11.5px;
    text-transform: uppercase; letter-spacing: .8px; border-bottom: 1.5px solid rgba(255, 255, 255, 0.10) !important;
    white-space: nowrap !important;
}
.pay-table tbody td {
    padding: 13px 14px !important; border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
    font-size: 13.5px; color: #FFFFFF !important; font-weight: 600; vertical-align: middle; white-space: nowrap !important;
}
.pay-table tbody tr { transition: background .14s ease; }
.pay-table tbody tr:hover { background: rgba(255, 255, 255, 0.04) !important; }

/* ── TFOOT LUXURY DARK GLASS STYLING ── */
.pay-table tfoot td {
    padding: 14px 16px !important; background: rgba(255, 255, 255, 0.08) !important;
    font-weight: 800; border-top: 2px solid rgba(255, 255, 255, 0.15) !important;
    color: #FFFFFF !important; white-space: nowrap !important;
}
.amt { text-align: right; font-variant-numeric: tabular-nums; font-family: monospace; }

.pay-badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .3px; white-space: nowrap !important; }
.pb-paid      { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
.pb-pending   { background: rgba(245, 158, 11, 0.18) !important; color: #FBBF24 !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
.pb-partial   { background: rgba(59, 130, 246, 0.18) !important; color: #60A5FA !important; border: 1px solid rgba(59, 130, 246, 0.35) !important; }
.pb-cancelled { background: rgba(239, 68, 68, 0.18) !important; color: #F87171 !important; border: 1px solid rgba(239, 68, 68, 0.35) !important; }

.mode-chip { background: rgba(255, 255, 255, 0.08) !important; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; color: #CBD5E1 !important; border: 1px solid rgba(255, 255, 255, 0.12); }
.tbl-action { color: #60A5FA !important; font-size: 13px; font-weight: 700; text-decoration: none !important; display: inline-flex; align-items: center; gap: 5px; transition: color .15s; }
.tbl-action:hover { color: #93C5FD !important; }
.empty-state { text-align: center; padding: 52px 20px; color: #94A3B8; }
.empty-state i { font-size: 40px; margin-bottom: 14px; display: block; opacity: .4; color: #60A5FA; }
.date-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(59, 130, 246, 0.15) !important; border: 1px solid rgba(59, 130, 246, 0.30) !important; border-radius: 8px; padding: 6px 12px; font-size: 12.5px; color: #60A5FA !important; font-weight: 700; margin-top: 8px; }

/* ── Print header (screen: hidden, print: visible) ── */
.print-header{display:none;border-bottom:2.5px solid #3B82F6;padding-bottom:12px;margin-bottom:20px;flex-direction:row;justify-content:space-between;align-items:flex-start;}
.print-header .ph-left .ph-company{font-size:20px;font-weight:800;color:#0F172A;}
.print-header .ph-left .ph-sub{font-size:10px;color:#3B82F6;font-weight:700;letter-spacing:2px;text-transform:uppercase;margin-top:2px;}
.print-header .ph-right{text-align:right;}
.print-header .ph-right .ph-title{font-size:15px;font-weight:700;color:#0F172A;margin-bottom:3px;}
.print-header .ph-right .ph-meta{font-size:11px;color:#64748B;}
.print-header .ph-filter-strip{width:100%;margin-top:10px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:5px;padding:7px 12px;font-size:11px;color:#1E40AF;font-weight:600;}
@media print{
    .sidebar, .topbar, .rpt-action-btns, .card-box.filter-card, .btn-action, .tbl-action, .btn-filter, .btn-reset, .empty-state a, .pay-type-toggle-bar { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .content-body  { padding: 6px 0 0 !important; }
    body           { background: #fff !important; }
    .stat-card, .gst-stat-card, .card-box, .section-card { box-shadow: none !important; border: 1px solid #E2E8F0 !important; }
    .stat-grid, .gst-stat-grid { grid-template-columns: repeat(4, 1fr) !important; gap: 10px !important; }
    .table-wrap    { overflow: visible !important; }
    .pay-table     { font-size: 10.5px !important; }
    thead tr { background: #0F172A !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    thead th { color: #fff !important; }
    .print-header  { display: flex !important; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; }
    .date-badge    { display: none !important; }
    @page { margin: 12mm; }
}
</style>

{{-- ── Print-only Header (hidden on screen) ── --}}
<div class="print-header">
    <div class="ph-left">
        <div class="ph-company">{{ resolvePdfFirm(get_defined_vars())?->firm_name ?? getActiveFirmName() }}</div>
        <div class="ph-sub">Properties &amp; Management</div>
    </div>
    <div class="ph-right">
        <div class="ph-title">Payment Report ({{ ucfirst($paymentType ?? 'All') }})</div>
        <div class="ph-meta">Generated: {{ now()->format('d M Y, h:i A') }}</div>
        @if(request()->hasAny(['from_date','to_date','filter_customer','filter_property','filter_mode','filter_status','payment_type']))
        <div class="ph-meta" style="margin-top:4px;">
            @if(request('from_date') || request('to_date'))
                Period: {{ request('from_date') ? \Carbon\Carbon::parse(request('from_date'))->format('d M Y') : 'All time' }}
                → {{ request('to_date') ? \Carbon\Carbon::parse(request('to_date'))->format('d M Y') : 'Today' }}
            @endif
            @if(request('payment_type')) &nbsp;·&nbsp; Type: {{ ucfirst(request('payment_type')) }} @endif
            @if(request('filter_mode')) &nbsp;·&nbsp; Mode: {{ request('filter_mode') }} @endif
            @if(request('filter_status')) &nbsp;·&nbsp; Status: {{ ucfirst(request('filter_status')) }} @endif
        </div>
        @endif
    </div>
</div>

{{-- ── Header ── --}}
<div class="rpt-header">
    <div class="rpt-title-block">
        <h2><i class="fa-solid fa-money-bill-transfer" style="color:#60A5FA;margin-right:9px;"></i>Payment Report</h2>
        <p>Customer receipts, rental collections, vendor expenses, and loan repayments cash flow statement.</p>
        @if(request('from_date') || request('to_date'))
            <div>
                <span class="date-badge">
                    <i class="fa-regular fa-calendar"></i>
                    {{ request('from_date') ? \Carbon\Carbon::parse(request('from_date'))->format('d M Y') : 'All time' }}
                    &nbsp;→&nbsp;
                    {{ request('to_date') ? \Carbon\Carbon::parse(request('to_date'))->format('d M Y') : 'Today' }}
                </span>
            </div>
        @endif
    </div>
    <div class="rpt-action-btns">
        <a href="{{ route('reports.payments.pdf', request()->query()) }}" target="_blank" class="btn-pdf">
            <i class="fa-solid fa-file-pdf"></i> Export PDF
        </a>
        <a href="{{ route('reports.payments.excel', request()->query()) }}" class="btn-excel">
            <i class="fa-solid fa-file-csv"></i> Export Excel
        </a>
        <button onclick="window.print()" class="btn-print">
            <i class="fa-solid fa-print"></i> Print
        </button>
    </div>
</div>

{{-- ── Interactive Payment Type Toggle Pills ── --}}
<div class="pay-type-toggle-bar">
    <a href="{{ route('reports.payments', array_merge(request()->query(), ['payment_type' => 'all'])) }}"
       class="type-pill {{ ($paymentType ?? 'all') === 'all' ? 'active active-all' : '' }}">
        <i class="fa-solid fa-layer-group"></i>
        <span>All Payments</span>
        <span class="type-count">{{ number_format($countAll ?? 0) }}</span>
    </a>
    <a href="{{ route('reports.payments', array_merge(request()->query(), ['payment_type' => 'received'])) }}"
       class="type-pill {{ ($paymentType ?? '') === 'received' ? 'active active-received' : '' }}">
        <i class="fa-solid fa-arrow-down-long" style="color:#34D399;"></i>
        <span>Payments Received (Inflow)</span>
        <span class="type-count" style="background:rgba(16, 185, 129, 0.35);">{{ number_format($countReceived ?? 0) }}</span>
    </a>
    <a href="{{ route('reports.payments', array_merge(request()->query(), ['payment_type' => 'paid'])) }}"
       class="type-pill {{ ($paymentType ?? '') === 'paid' ? 'active active-paid' : '' }}">
        <i class="fa-solid fa-arrow-up-long" style="color:#F87171;"></i>
        <span>Payments Paid (Outflow)</span>
        <span class="type-count" style="background:rgba(239, 68, 68, 0.35);">{{ number_format($countPaid ?? 0) }}</span>
    </a>
</div>

{{-- ── KPI Cards ── --}}
<div class="stat-grid">
    {{-- 1. Total Received --}}
    <div class="stat-card card-green">
        <div class="stat-card-top">
            <div class="sc-icon sc-green"><i class="fa-solid fa-arrow-down-long"></i></div>
            <span class="sc-tag sc-tag-green"><i class="fa-solid fa-circle-arrow-down" style="font-size:9px;"></i> INFLOW</span>
        </div>
        <div>
            <div class="sc-label">Total Received</div>
            <div class="sc-value-wrap">
                <div class="sc-value" style="color:#34D399 !important;" title="Exact: {{ formatIndianCurrency($totalReceived) }}">
                    {{ formatIndianCurrency($totalReceived) }}
                </div>
            </div>
            <div class="sc-sub">Customer Sales &amp; Rental Inflow</div>
        </div>
    </div>

    {{-- 2. Total Paid --}}
    <div class="stat-card card-red">
        <div class="stat-card-top">
            <div class="sc-icon sc-red"><i class="fa-solid fa-arrow-up-long"></i></div>
            <span class="sc-tag sc-tag-red"><i class="fa-solid fa-circle-arrow-up" style="font-size:9px;"></i> OUTFLOW</span>
        </div>
        <div>
            <div class="sc-label">Total Paid</div>
            <div class="sc-value-wrap">
                <div class="sc-value" style="color:#F87171 !important;" title="Exact: {{ formatIndianCurrency($totalPaid) }}">
                    {{ formatIndianCurrency($totalPaid) }}
                </div>
            </div>
            <div class="sc-sub">Vendor Expenses &amp; Loan EMIs</div>
        </div>
    </div>

    {{-- 3. Net Balance --}}
    <div class="stat-card card-cyan">
        <div class="stat-card-top">
            <div class="sc-icon sc-cyan"><i class="fa-solid fa-scale-balanced"></i></div>
            <span class="sc-tag sc-tag-cyan"><i class="fa-solid fa-chart-pie" style="font-size:9px;"></i> DIFFERENCE</span>
        </div>
        <div>
            <div class="sc-label">Net Balance</div>
            <div class="sc-value-wrap">
                <div class="sc-value" style="color:{{ $netBalance >= 0 ? '#22D3EE' : '#F87171' }} !important;" title="Exact: {{ formatIndianCurrency($netBalance) }}">
                    {{ $netBalance < 0 ? '− ' : '' }}{{ formatIndianCurrency(abs($netBalance)) }}
                </div>
            </div>
            <div class="sc-sub">Net Cash Flow (Inflow − Outflow)</div>
        </div>
    </div>

    {{-- 4. Total Transactions --}}
    <div class="stat-card card-blue">
        <div class="stat-card-top">
            <div class="sc-icon sc-blue"><i class="fa-solid fa-receipt"></i></div>
            <span class="sc-tag sc-tag-blue"><i class="fa-solid fa-list-check" style="font-size:9px;"></i> VOLUME</span>
        </div>
        <div>
            <div class="sc-label">Total Transactions</div>
            <div class="sc-value-wrap">
                <div class="sc-value" style="color:#60A5FA !important;">
                    {{ number_format($totalTransactions) }} <span style="font-size:14px;color:#94A3B8;font-weight:600;">Entries</span>
                </div>
            </div>
            <div class="sc-sub">
                @if(($paymentType ?? 'all') === 'received') Received Only
                @elseif(($paymentType ?? 'all') === 'paid') Paid Only
                @else Inflows &amp; Outflows
                @endif
            </div>
        </div>
    </div>

    {{-- 5. Pending Due --}}
    <div class="stat-card card-amber">
        <div class="stat-card-top">
            <div class="sc-icon sc-amber"><i class="fa-solid fa-clock"></i></div>
            @if($totalPending > 0)
                <span class="sc-tag sc-tag-amber"><i class="fa-solid fa-triangle-exclamation" style="font-size:9px;"></i> RECEIVABLE</span>
            @else
                <span class="sc-tag sc-tag-green"><i class="fa-solid fa-circle-check" style="font-size:9px;"></i> ALL CLEAR</span>
            @endif
        </div>
        <div>
            <div class="sc-label">Pending Due</div>
            <div class="sc-value-wrap">
                <div class="sc-value" style="color:{{ $totalPending > 0 ? '#FBBF24' : '#34D399' }} !important;" title="Exact: {{ formatIndianCurrency($totalPending) }}">
                    {{ formatIndianCurrency($totalPending) }}
                </div>
            </div>
            <div class="sc-sub">
                @if($totalPending > 0)
                    Pending on Sales Bookings &amp; Rentals
                @else
                    All Dues &amp; Installments Cleared
                @endif
            </div>
        </div>
    </div>

    {{-- 6. Today's Activity --}}
    <div class="stat-card card-purple">
        <div class="stat-card-top">
            <div class="sc-icon sc-purple"><i class="fa-solid fa-calendar-day"></i></div>
            <span class="sc-tag sc-tag-purple"><i class="fa-solid fa-bolt" style="font-size:9px;"></i> TODAY</span>
        </div>
        <div>
            <div class="sc-label">Today's Activity</div>
            <div style="display:flex;flex-direction:column;gap:5px;margin-top:4px;">
                <div style="display:flex;align-items:center;justify-content:space-between;background:rgba(16, 185, 129, 0.12);border:1px solid rgba(16, 185, 129, 0.25);border-radius:8px;padding:4px 10px;">
                    <span style="font-size:11.5px;color:#94A3B8;font-weight:700;"><i class="fa-solid fa-arrow-down-long" style="color:#34D399;font-size:10px;"></i> Inflow</span>
                    <span style="font-size:13px;font-weight:800;color:#34D399;">+ {{ formatIndianCurrency($todayReceived ?? 0) }}</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;background:rgba(239, 68, 68, 0.12);border:1px solid rgba(239, 68, 68, 0.25);border-radius:8px;padding:4px 10px;">
                    <span style="font-size:11.5px;color:#94A3B8;font-weight:700;"><i class="fa-solid fa-arrow-up-long" style="color:#F87171;font-size:10px;"></i> Outflow</span>
                    <span style="font-size:13px;font-weight:800;color:#F87171;">− {{ formatIndianCurrency($todayPaid ?? 0) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Filter Card ── --}}
<div class="card-box">
    <form method="GET" action="{{ route('reports.payments') }}" class="filter-bar">
        {{-- Payment Type Selector --}}
        <div class="filter-group">
            <span class="filter-label">Payment Type</span>
            <select name="payment_type" class="filter-ctrl" onchange="this.form.submit()">
                <option value="all" {{ ($paymentType ?? 'all') == 'all' ? 'selected' : '' }}>All Payments (Inflow + Outflow)</option>
                <option value="received" {{ ($paymentType ?? '') == 'received' ? 'selected' : '' }}>Received (Inflow Only)</option>
                <option value="paid" {{ ($paymentType ?? '') == 'paid' ? 'selected' : '' }}>Paid (Outflow Only)</option>
            </select>
        </div>

        @if(isset($firms) && Auth::user()?->isAdmin())
        <div class="filter-group">
            <span class="filter-label">Firm</span>
            <select name="firm_id" class="filter-ctrl" onchange="this.form.submit()">
                <option value="">All Firms</option>
                @foreach($firms as $f)
                    <option value="{{ $f->id }}" {{ request('firm_id')==$f->id?'selected':'' }}>{{ $f->firm_name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-group">
            <span class="filter-label">Project</span>
            <select name="filter_project" id="rpt_filter_project" class="filter-ctrl" onchange="onProjectFilterChange(this.value)">
                <option value="">All Projects</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" {{ request('filter_project') == $p->id ? 'selected' : '' }}>{{ $p->project_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">Property</span>
            <select name="filter_property" id="rpt_filter_property" class="filter-ctrl @error('filter_property') is-invalid @enderror" onchange="this.form.submit()">
                <option value="">All Properties</option>
                @if(isset($propertyMasters) && $propertyMasters->isNotEmpty())
                    <optgroup label="── Property Masters (Whole Properties) ──">
                        @foreach($propertyMasters as $pm)
                            @php
                                $pmProjId = $projects->firstWhere('property_id', $pm->id)?->id ?? '';
                            @endphp
                            <option value="pm_{{ $pm->id }}" data-project-id="{{ $pmProjId }}" {{ request('filter_property') == 'pm_'.$pm->id ? 'selected' : '' }}>
                                ★ {{ $pm->property_name }} @if($pm->property_code) ({{ $pm->property_code }}) @endif
                            </option>
                        @endforeach
                    </optgroup>
                @endif
                <optgroup label="── Individual Units / Plots ──">
                    @foreach($properties as $prop)
                        @php
                            $propProjId = $prop->project_id ?: ($projects->firstWhere('property_id', $prop->property_master_id)?->id ?? '');
                        @endphp
                        <option value="{{ $prop->id }}" data-project-id="{{ $propProjId }}" {{ request('filter_property') == (string)$prop->id ? 'selected' : '' }}>
                            {{ $prop->property_name }} @if($prop->property_code) ({{ $prop->property_code }}) @endif
                        </option>
                    @endforeach
                </optgroup>
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">From Date</span>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="filter-ctrl @error('from_date') is-invalid @enderror" onchange="this.form.submit()">
        </div>
        <div class="filter-group">
            <span class="filter-label">To Date</span>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="filter-ctrl @error('to_date') is-invalid @enderror" onchange="this.form.submit()">
        </div>
        <div class="filter-group">
            <span class="filter-label">Customer / Party</span>
            <select name="filter_customer" class="filter-ctrl @error('filter_customer') is-invalid @enderror" onchange="this.form.submit()">
                <option value="">All Parties</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ request('filter_customer')==$c->id?'selected':'' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">Payment Mode</span>
            <select name="filter_mode" class="filter-ctrl @error('filter_mode') is-invalid @enderror" onchange="this.form.submit()">
                <option value="">All Modes</option>
                @foreach(['Cash','Cheque','Bank Transfer','UPI','Other'] as $m)
                    <option value="{{ $m }}" {{ request('filter_mode')==$m?'selected':'' }}>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-group">
            <span class="filter-label">Status</span>
            <select name="filter_status" class="filter-ctrl @error('filter_status') is-invalid @enderror" onchange="this.form.submit()">
                <option value="">All Status</option>
                @foreach(['paid','pending','partial','cancelled'] as $s)
                    <option value="{{ $s }}" {{ request('filter_status')==$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-filter">
            <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>
        @if(request()->hasAny(['from_date','to_date','filter_customer','filter_property','filter_mode','filter_status','firm_id','filter_project','payment_type']))
            <a href="{{ route('reports.payments') }}" class="btn-reset">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
        @endif
    </form>
</div>

{{-- ── Data Table ── --}}
<div class="card-box">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
        <div style="font-size:16px;font-weight:800;color:#FFFFFF !important;">
            <i class="fa-solid fa-table-list" style="color:#60A5FA;margin-right:8px;"></i>
            Payment Records
            <span style="font-size:13px;font-weight:700;color:#94A3B8;margin-left:8px;">
                {{ $totalTransactions }} record{{ $totalTransactions!=1?'s':'' }}
                @if(($paymentType ?? 'all') === 'received')
                    (Received Only)
                @elseif(($paymentType ?? 'all') === 'paid')
                    (Paid Only)
                @else
                    (All Transactions)
                @endif
            </span>
        </div>
        @if(request()->hasAny(['from_date','to_date','filter_customer','filter_property','filter_mode','filter_status','firm_id','filter_project','payment_type']))
            <span style="font-size:13px;font-weight:700;color:#60A5FA;display:flex;align-items:center;gap:5px;">
                <i class="fa-solid fa-filter" style="color:#60A5FA;"></i> Filtered results
            </span>
        @endif
    </div>

    <div class="table-wrap">
        <table class="pay-table">
            <thead>
                <tr>
                    <th style="width:36px;">#</th>
                    <th>Payment Date</th>
                    <th>Type</th>
                    <th>Party Name (Customer / Payee)</th>
                    <th>Property / Project</th>
                    <th>Particular / Ref</th>
                    <th>Mode</th>
                    <th class="amt">Amount (₹)</th>
                    <th class="amt">Pending</th>
                    <th style="text-align:center;">Status</th>
                    <th style="text-align:center;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $i => $p)
                <tr>
                    <td style="color:#94A3B8;font-size:12.5px;font-weight:700;">{{ $i + 1 }}</td>
                    <td style="white-space:nowrap;font-weight:700;font-size:13px;color:#CBD5E1;">
                        {{ $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d M Y') : '—' }}
                    </td>
                    <td>
                        @if(($p->direction ?? '') === 'received')
                            <span class="dir-badge dir-received">
                                <i class="fa-solid fa-arrow-down-long"></i> Received
                            </span>
                        @else
                            <span class="dir-badge dir-paid">
                                <i class="fa-solid fa-arrow-up-long"></i> Paid
                            </span>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight:700;font-size:13.5px;color:#FFFFFF;">{{ $p->party_name ?? '—' }}</div>
                        @if(!empty($p->party_sub))
                            <div style="font-size:11.5px;color:#94A3B8;font-weight:500;">{{ $p->party_sub }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="font-weight:700;font-size:13.5px;color:#FFFFFF;">
                            {{ $p->property_name ?? '—' }}
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:12.5px;color:#E2E8F0;">{{ $p->particular ?? '—' }}</div>
                        @if(!empty($p->reference))
                            <span style="background:rgba(59, 130, 246, 0.15);border:1px solid rgba(59, 130, 246, 0.3);padding:2px 7px;border-radius:5px;font-size:11px;color:#93C5FD;font-weight:600;">
                                {{ $p->reference }}
                            </span>
                        @endif
                    </td>
                    <td>
                        @if(!empty($p->payment_mode))
                            <span class="mode-chip">{{ $p->payment_mode }}</span>
                        @else
                            <span style="color:#94A3B8;">—</span>
                        @endif
                    </td>
                    <td class="amt" style="font-weight:800;font-size:14.5px;">
                        @if(($p->direction ?? '') === 'received')
                            <span style="color:#34D399 !important;">+ {{ formatIndianCurrency($p->amount) }}</span>
                        @else
                            <span style="color:#F87171 !important;">− {{ formatIndianCurrency($p->amount) }}</span>
                        @endif
                    </td>
                    <td class="amt" style="font-weight:700;font-size:13.5px;color:{{ ($p->pending_amount ?? 0) > 0 ? '#FBBF24' : '#94A3B8' }} !important;">
                        {{ ($p->pending_amount ?? 0) > 0 ? formatIndianCurrency($p->pending_amount) : '—' }}
                    </td>
                    <td style="text-align:center;">
                        <span class="pay-badge {{ $p->status_class ?? 'pb-paid' }}">
                            {{ ucfirst($p->status ?? 'paid') }}
                        </span>
                    </td>
                    <td style="text-align:center;">
                        @if(!empty($p->view_url))
                            <a href="{{ $p->view_url }}" class="tbl-action" title="View Transaction">
                                <i class="fa-regular fa-eye"></i> View
                            </a>
                        @else
                            <span style="color:#64748B;">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11">
                        <div class="empty-state">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                            <p style="color:#CBD5E1;font-weight:600;">No payment records found for the selected filters.</p>
                            @if(request()->hasAny(['from_date','to_date','filter_customer','filter_property','filter_mode','filter_status','payment_type','firm_id','filter_project']))
                                <a href="{{ route('reports.payments') }}" style="color:#60A5FA;font-weight:700;font-size:13px;margin-top:8px;display:inline-block;text-decoration:none;">
                                    Clear all filters
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($records->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="7" style="font-size:13.5px;color:#FFFFFF !important;font-weight:800;">
                        <i class="fa-solid fa-calculator" style="color:#60A5FA;margin-right:6px;"></i>
                        Total ({{ $totalTransactions }} transaction{{ $totalTransactions!=1?'s':'' }})
                        &nbsp;·&nbsp;
                        <span style="color:#34D399;">Received: +{{ formatIndianCurrency($totalReceived) }}</span>
                        &nbsp;·&nbsp;
                        <span style="color:#F87171;">Paid: −{{ formatIndianCurrency($totalPaid) }}</span>
                    </td>
                    <td class="amt" style="color:{{ $netBalance >= 0 ? '#34D399' : '#F87171' }} !important;font-size:14.5px;font-weight:800;">
                        Net: {{ $netBalance < 0 ? '− ' : '' }}{{ formatIndianCurrency(abs($netBalance)) }}
                    </td>
                    <td class="amt" style="color:#FBBF24 !important;font-size:13.5px;font-weight:800;">
                        {{ $totalPending > 0 ? formatIndianCurrency($totalPending) : '—' }}
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    @if($records->count() > 0)
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;
                margin-top:18px;padding-top:16px;border-top:1px solid rgba(255,255,255,0.12);">
        <span style="font-size:13.5px;color:#FFFFFF !important;font-weight:700 !important;">
            <strong>{{ $totalTransactions }}</strong> record{{ $totalTransactions!=1?'s':'' }}
            &nbsp;·&nbsp; Total Received: <strong style="color:#34D399 !important;">+ {{ formatIndianCurrency($totalReceived) }}</strong>
            &nbsp;·&nbsp; Total Paid: <strong style="color:#F87171 !important;">− {{ formatIndianCurrency($totalPaid) }}</strong>
            &nbsp;·&nbsp; Net Balance: <strong style="color:{{ $netBalance >= 0 ? '#22D3EE' : '#F87171' }} !important;">{{ formatIndianCurrency($netBalance) }}</strong>
        </span>
        <span style="font-size:13px;color:#FFFFFF !important;font-weight:700 !important;">
            <i class="fa-regular fa-clock" style="color:#60A5FA;"></i> Generated: {{ now()->format('d M Y, h:i A') }}
        </span>
    </div>
    @endif
</div>

<script>
let _allRptPropertyOptions = null;

function onProjectFilterChange(selectedProjectId) {
    const propSelect = document.getElementById('rpt_filter_property');
    if (!propSelect) return;

    if (!_allRptPropertyOptions) {
        _allRptPropertyOptions = Array.from(propSelect.querySelectorAll('option'));
    }

    const currentVal = propSelect.value;
    propSelect.innerHTML = '';
    let matchedCurrent = false;

    _allRptPropertyOptions.forEach((opt, idx) => {
        if (idx === 0) {
            propSelect.appendChild(opt.cloneNode(true));
            return;
        }
        const optProjId = opt.getAttribute('data-project-id') || '';
        if (!selectedProjectId || optProjId === String(selectedProjectId) || !optProjId) {
            const newOpt = opt.cloneNode(true);
            if (newOpt.value === currentVal) {
                newOpt.selected = true;
                matchedCurrent = true;
            }
            propSelect.appendChild(newOpt);
        }
    });

    if (!matchedCurrent && currentVal) {
        propSelect.value = '';
    }

    // Direct fetch / instant submit
    propSelect.form.submit();
}

document.addEventListener('DOMContentLoaded', function() {
    const propSelect = document.getElementById('rpt_filter_property');
    if (propSelect && !_allRptPropertyOptions) {
        _allRptPropertyOptions = Array.from(propSelect.querySelectorAll('option'));
    }

    // If project was already selected, filter properties to match
    const projSelect = document.getElementById('rpt_filter_project');
    if (projSelect && projSelect.value && propSelect && _allRptPropertyOptions) {
        const selectedProjectId = projSelect.value;
        const currentVal = propSelect.value;
        propSelect.innerHTML = '';
        _allRptPropertyOptions.forEach((opt, idx) => {
            if (idx === 0) {
                propSelect.appendChild(opt.cloneNode(true));
                return;
            }
            const optProjId = opt.getAttribute('data-project-id') || '';
            if (!selectedProjectId || optProjId === String(selectedProjectId) || !optProjId) {
                const newOpt = opt.cloneNode(true);
                if (newOpt.value === currentVal) {
                    newOpt.selected = true;
                }
                propSelect.appendChild(newOpt);
            }
        });
    }
});
</script>
@endsection
