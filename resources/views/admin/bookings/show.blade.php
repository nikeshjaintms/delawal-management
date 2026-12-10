@extends('admin.layouts.app')
@section('title', 'Booking Details')
@section('page-title', 'Booking Management')
@section('content')
<style>
/* ── Luxury Dark Glass System ── */
.crud-header { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; margin-bottom: 24px; flex-wrap: wrap; gap: 15px; }
.crud-title h2 { font-size: 26px; font-weight: 800; color: #FFFFFF !important; margin-bottom: 6px; letter-spacing: -0.3px; }
.crud-title p { font-size: 14px; color: #CBD5E1 !important; font-weight: 500; margin: 0; }

.card-box {
    background: rgba(20, 27, 41, 0.60) !important;
    backdrop-filter: blur(20px) saturate(160%) !important;
    -webkit-backdrop-filter: blur(20px) saturate(160%) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 24px !important; padding: 32px !important;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35) !important; margin-bottom: 28px;
    max-width: 900px; margin-left: auto; margin-right: auto;
}

.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; margin-bottom: 24px; }
@media(max-width:576px){ .detail-grid { grid-template-columns: 1fr; } }
.detail-item { border-bottom: 1px solid rgba(255, 255, 255, 0.08); padding-bottom: 12px; }
.detail-label { font-size: 11px; font-weight: 800; color: #94A3B8 !important; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 5px; }
.detail-value { font-size: 15px; font-weight: 700; color: #FFFFFF !important; }

.badge { display: inline-flex; align-items: center; gap: 4px; padding: 5px 12px; font-size: 11px; font-weight: 700; border-radius: 20px; text-transform: uppercase; }
.badge-pending { background: rgba(245, 158, 11, 0.18) !important; color: #FBBF24 !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
.badge-confirmed { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
.badge-cancelled { background: rgba(239, 68, 68, 0.18) !important; color: #F87171 !important; border: 1px solid rgba(239, 68, 68, 0.35) !important; }

.badge-unpaid { background: rgba(239, 68, 68, 0.18) !important; color: #F87171 !important; border: 1px solid rgba(239, 68, 68, 0.35) !important; }
.badge-partial { background: rgba(245, 158, 11, 0.18) !important; color: #FBBF24 !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
.badge-paid { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }

.badge-type-booking { background: rgba(59, 130, 246, 0.18) !important; color: #60A5FA !important; border: 1px solid rgba(59, 130, 246, 0.35) !important; }
.badge-type-selling { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
.badge-type-buying  { background: rgba(168, 85, 247, 0.18) !important; color: #C084FC !important; border: 1px solid rgba(168, 85, 247, 0.35) !important; }

/* Financial Summary Dark Glass */
.financial-summary {
    background: rgba(16, 22, 34, 0.55) !important;
    border: 1.5px solid rgba(245, 158, 11, 0.35) !important;
    border-radius: 16px !important;
    padding: 20px !important;
    margin-bottom: 26px !important;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3) !important;
}
.financial-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 14px; }
.fin-box {
    background: rgba(16, 22, 34, 0.75) !important;
    backdrop-filter: blur(12px) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 12px !important;
    padding: 14px 12px !important;
    text-align: center;
}
.fin-title { font-size: 11px; font-weight: 800; color: #94A3B8 !important; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 6px; }
.fin-amount { font-size: 17px; font-weight: 800; letter-spacing: -0.2px; }
.fin-amount.gold { color: #FBBF24 !important; }
.fin-amount.green { color: #34D399 !important; }
.fin-amount.red { color: #F87171 !important; }
.fin-amount.blue { color: #60A5FA !important; }

.form-actions { display: flex; gap: 12px; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.10); }
.btn-gold {
    background: #2563EB !important; color: #FFFFFF !important; padding: 11px 24px;
    border-radius: 10px; font-size: 14px; font-weight: 700; border: 1px solid #3B82F6 !important;
    cursor: pointer; transition: all .25s ease; box-shadow: 0 4px 16px rgba(37,99,235,0.35);
    display: inline-flex; align-items: center; gap: 8px; text-decoration: none !important;
}
.btn-gold:hover { background: #1D4ED8 !important; transform: translateY(-2px); box-shadow: 0 6px 22px rgba(37,99,235,0.50); }
.btn-outline {
    border: 1px solid rgba(255, 255, 255, 0.15) !important; background: rgba(255, 255, 255, 0.05) !important;
    color: #CBD5E1 !important; padding: 11px 24px; border-radius: 10px; text-decoration: none !important;
    font-size: 14px; font-weight: 600; transition: all .2s ease;
}
.btn-outline:hover { background: rgba(255, 255, 255, 0.10) !important; color: #FFFFFF !important; }
</style>

<div class="crud-header">
    <div class="crud-title">
        <h2>Booking Details</h2>
        <p>Complete booking information, discount calculation and payment tracking.</p>
    </div>
</div>

<div class="card-box">
    <!-- Financial Overview Summary -->
    <div class="financial-summary">
        <div class="financial-grid">
            <div class="fin-box">
                <div class="fin-title">Total Price</div>
                <div class="fin-amount blue">{{ $booking->total_amount ? formatIndianCurrency($booking->total_amount) : ($booking->property?->price ? formatIndianCurrency($booking->property->price) : '-') }}</div>
            </div>
            <div class="fin-box">
                <div class="fin-title">Discount (-)</div>
                <div class="fin-amount gold">
                    @if($booking->discount_amount > 0)
                        {{ formatIndianCurrency($booking->discount_amount) }}
                        @if($booking->discount_type === 'percentage') ({{ $booking->discount_value }}%) @endif
                    @else
                        ₹0.00
                    @endif
                </div>
            </div>
            <div class="fin-box">
                <div class="fin-title">Net Payable</div>
                <div class="fin-amount blue">{{ $booking->final_amount ? formatIndianCurrency($booking->final_amount) : ($booking->booking_amount ? formatIndianCurrency($booking->booking_amount) : '-') }}</div>
            </div>
            <div class="fin-box">
                <div class="fin-title">Paid / Booking</div>
                <div class="fin-amount green">{{ $booking->booking_amount ? formatIndianCurrency($booking->booking_amount) : '₹0.00' }}</div>
            </div>
            <div class="fin-box">
                <div class="fin-title">Balance Due</div>
                <div class="fin-amount red">{{ $booking->remaining_amount !== null ? formatIndianCurrency($booking->remaining_amount) : '₹0.00' }}</div>
            </div>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <div class="detail-label">Transaction Type</div>
            <div class="detail-value">
                @php $bType = $booking->booking_type ?? 'booking'; @endphp
                @if($bType === 'selling')
                    <span class="badge badge-type-selling"><i class="fa-solid fa-arrow-trend-up"></i> Selling</span>
                @elseif($bType === 'buying')
                    <span class="badge badge-type-buying"><i class="fa-solid fa-cart-shopping"></i> Buying</span>
                @else
                    <span class="badge badge-type-booking"><i class="fa-solid fa-bookmark"></i> Booking</span>
                @endif
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Firm</div>
            <div class="detail-value">{{ $booking->firm->firm_name ?? '-' }}</div>
        </div>
        @php
            $allProps = $booking->properties->isNotEmpty() ? $booking->properties : ($booking->property ? collect([$booking->property]) : collect([]));
        @endphp
        <div class="detail-item" @if($allProps->count() > 1) style="grid-column:span 2;" @endif>
            <div class="detail-label">
                Booked Property / Unit(s)
                @if($allProps->count() > 1)
                    <span style="background: rgba(59,130,246,0.2); color: #60A5FA; border: 1px solid rgba(59,130,246,0.35); padding: 1px 7px; border-radius: 6px; font-size: 11px; margin-left: 6px; text-transform:none;">{{ $allProps->count() }} Units</span>
                @endif
            </div>
            <div class="detail-value">
                @if($allProps->count() > 1)
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; margin-top: 8px;">
                        @foreach($allProps as $p)
                            <div style="background: rgba(16, 22, 34, 0.7); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px; padding: 8px 12px; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                <div>
                                    <div style="font-size: 13.5px; font-weight: 700; color: #FFFFFF;">
                                        {{ $p->property_name }}
                                        @if($p->unit_no) <span style="font-size: 11px; color: #94A3B8;">(Unit: {{ $p->unit_no }})</span> @endif
                                    </div>
                                    @if($p->property_code)
                                        <div style="font-size: 11px; color: #93C5FD; font-weight: 600;">{{ $p->property_code }}</div>
                                    @endif
                                </div>
                                @if($p->price)
                                    <div style="font-size: 12px; font-weight: 700; color: #34D399; white-space: nowrap;">
                                        {{ formatIndianCurrency($p->price) }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    {{ $booking->property->property_name ?? '-' }}
                    @if($booking->property?->unit_no) <span style="font-size:12px;color:#94A3B8;">(Unit: {{ $booking->property->unit_no }})</span> @endif
                @endif
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-user"></i> Customer</div>
            <div class="detail-value">{{ $booking->customer->name ?? '-' }}</div>
            @if($booking->customer && ($booking->customer->mobile ?: $booking->customer->phone))
                <div style="font-size:12px; color:#CBD5E1; margin-top:4px;"><i class="fa-solid fa-phone" style="font-size:11px;"></i> {{ $booking->customer->mobile ?: $booking->customer->phone }}</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-user-tie"></i> Seller / Land Owner</div>
            <div class="detail-value">
                @if($booking->seller || $booking->seller_name)
                    <span style="color:#93C5FD; font-weight:700;">{{ $booking->seller->name ?? $booking->seller_name }}</span>
                    @if($booking->seller && ($booking->seller->mobile ?: $booking->seller->phone))
                        <div style="font-size:12px; color:#CBD5E1; margin-top:4px;"><i class="fa-solid fa-phone" style="font-size:11px;"></i> {{ $booking->seller->mobile ?: $booking->seller->phone }}</div>
                    @endif
                @else
                    <span style="color: #64748B; font-weight: 500; font-style: italic;">Not specified</span>
                @endif
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-handshake"></i> Broker / Agent</div>
            <div class="detail-value">
                @if($booking->broker || $booking->broker_name)
                    <span style="color:#C4B5FD; font-weight:700;">{{ $booking->broker->name ?? $booking->broker_name }}</span>
                    @if($booking->broker && ($booking->broker->mobile ?: $booking->broker->phone))
                        <div style="font-size:12px; color:#CBD5E1; margin-top:4px;"><i class="fa-solid fa-phone" style="font-size:11px;"></i> {{ $booking->broker->mobile ?: $booking->broker->phone }}</div>
                    @endif
                @else
                    <span style="color: #64748B; font-weight: 500; font-style: italic;">No broker assigned (Direct)</span>
                @endif
            </div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-regular fa-calendar"></i> Booking Date</div>
            <div class="detail-value">{{ $booking->booking_date ? \Carbon\Carbon::parse($booking->booking_date)->format('d M Y') : '-' }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-regular fa-calendar-check"></i> Agreement Date</div>
            <div class="detail-value">{{ $booking->agreement_date ? \Carbon\Carbon::parse($booking->agreement_date)->format('d M Y') : '-' }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Payment Mode</div>
            <div class="detail-value">{{ $booking->paymentMode->name ?? ($booking->payment_mode ?: '-') }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Transaction Reference</div>
            <div class="detail-value">{{ $booking->transaction_ref ?: '-' }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Booking Status</div>
            <div class="detail-value"><span class="badge badge-{{ $booking->status }}">{{ ucfirst($booking->status) }}</span></div>
        </div>
        <div class="detail-item">
            <div class="detail-label">Payment Status</div>
            <div class="detail-value"><span class="badge badge-{{ $booking->payment_status }}">{{ ucfirst($booking->payment_status) }}</span></div>
        </div>
        <div class="detail-item" style="grid-column:span 2;">
            <div class="detail-label">Remarks</div>
            <div class="detail-value" style="font-weight:500;color:#CBD5E1;">{{ $booking->remarks ?: '-' }}</div>
        </div>
    </div>
    @php
        $linkedInvoice = \App\Models\Invoice::where('customer_id', $booking->customer_id)
            ->where('project_id', $booking->property?->project_id)
            ->where('notes', 'like', '%BK-' . $booking->id . '%')
            ->first();
    @endphp
    <div class="form-actions" style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
        @if($linkedInvoice)
            <a href="{{ route('invoices.show', $linkedInvoice->id) }}" class="btn-gold" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important; border: 1px solid #34D399 !important; color: #FFFFFF !important; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.40);" title="View Generated Invoice">
                <i class="fa-solid fa-file-invoice"></i> View Invoice ({{ $linkedInvoice->invoice_no }})
            </a>
        @else
            {{-- Option 1: GST Invoice --}}
            <a href="{{ route('invoices.auto-generate', ['source_type' => 'booking', 'source_id' => $booking->id, 'gst_mode' => 'with_gst']) }}" class="btn-gold" style="background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important; border: 1px solid #3B82F6 !important; color: #FFFFFF !important; box-shadow: 0 4px 14px rgba(37, 99, 235, 0.40);" title="Generate Tax Invoice with 18% GST">
                <i class="fa-solid fa-file-invoice-dollar"></i> Generate GST Invoice
            </a>
            {{-- Option 2: Non-GST Invoice --}}
            <a href="{{ route('invoices.auto-generate', ['source_type' => 'booking', 'source_id' => $booking->id, 'gst_mode' => 'without_gst']) }}" class="btn-gold" style="background: linear-gradient(135deg, #0D9488 0%, #0F766E 100%) !important; border: 1px solid #2DD4BF !important; color: #FFFFFF !important; box-shadow: 0 4px 14px rgba(13, 148, 136, 0.40);" title="Generate Regular Invoice without GST (0% Tax)">
                <i class="fa-solid fa-file-lines"></i> Generate Non-GST Invoice
            </a>
        @endif
        <a href="{{ route('bookings.receipt-pdf', $booking->id) }}" target="_blank" class="btn-gold" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%) !important; border: 1px solid #FB923C !important; color: #FFFFFF !important; box-shadow: 0 4px 14px rgba(249, 115, 22, 0.40);">
            <i class="fa-solid fa-file-pdf"></i> Print / PDF Slip
        </a>
        <a href="{{ route('bookings.edit', $booking->id) }}" class="btn-gold"><i class="fa-regular fa-pen-to-square"></i> Edit Booking</a>
        <a href="{{ route('bookings.index') }}" class="btn-outline">Back to List</a>
    </div>
</div>
@endsection
