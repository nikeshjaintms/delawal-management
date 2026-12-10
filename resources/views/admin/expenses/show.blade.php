@extends('admin.layouts.app')
@section('title', 'View Expense')
@section('page-title', 'Expense Management')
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
    max-width: 950px; margin-left: auto; margin-right: auto;
}

.exp-hero { display: flex; align-items: flex-start; gap: 20px; padding-bottom: 24px; margin-bottom: 24px; border-bottom: 1px solid rgba(255, 255, 255, 0.10); flex-wrap: wrap; }
.exp-icon { width: 64px; height: 64px; border-radius: 16px; background: rgba(239, 68, 68, 0.18) !important; border: 2px solid rgba(239, 68, 68, 0.40) !important; display: flex; align-items: center; justify-content: center; font-size: 26px; color: #F87171 !important; flex-shrink: 0; }
.exp-hero-info h3 { font-size: 22px; font-weight: 800; color: #FFFFFF !important; margin-bottom: 5px; }
.exp-hero-info p { font-size: 14px; color: #CBD5E1 !important; margin-bottom: 8px; }
.hero-badges { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 8px; }

.section-title {
    font-size: 12px; font-weight: 800; color: #60A5FA !important; text-transform: uppercase;
    letter-spacing: 1px; margin-bottom: 16px; margin-top: 24px; padding-bottom: 8px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.10); display: flex; align-items: center; gap: 8px;
}

.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.detail-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; }
@media(max-width:768px){ .detail-grid-3 { grid-template-columns: 1fr 1fr; } }
@media(max-width:576px){ .detail-grid, .detail-grid-3 { grid-template-columns: 1fr; } }

.detail-item {
    padding: 16px 18px; background: rgba(16, 22, 34, 0.65) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.12) !important; border-radius: 16px !important;
    transition: all .25s ease;
}
.detail-item:hover { border-color: rgba(59, 130, 246, 0.40) !important; transform: translateY(-2px); }
.detail-item-full { grid-column: 1 / -1; }

.detail-label {
    font-size: 11px; font-weight: 800; color: #94A3B8 !important; text-transform: uppercase;
    letter-spacing: 0.8px; margin-bottom: 7px; display: flex; align-items: center; gap: 6px;
}
.detail-label i { color: #60A5FA !important; font-size: 12px; }

.detail-value { font-size: 14.5px; font-weight: 700; color: #FFFFFF !important; word-break: break-word; }
.detail-value.empty { color: #94A3B8 !important; font-weight: 400; font-style: italic; }

.amount-big { font-size: 24px; font-weight: 800; color: #F87171 !important; }

.cat-chip { background: rgba(245, 158, 11, 0.15) !important; color: #FBBF24 !important; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 700; border: 1px solid rgba(245, 158, 11, 0.30) !important; display: inline-block; white-space: nowrap; }
.type-chip { background: rgba(99, 102, 241, 0.15) !important; color: #A5B4FC !important; padding: 4px 10px; border-radius: 6px; font-size: 12.5px; font-weight: 700; border: 1px solid rgba(99, 102, 241, 0.30) !important; display: inline-block; white-space: nowrap; }
.mode-chip { background: rgba(255, 255, 255, 0.08) !important; color: #E2E8F0 !important; padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 600; display: inline-block; border: 1px solid rgba(255, 255, 255, 0.10); white-space: nowrap !important; }
.ref-chip { background: rgba(59, 130, 246, 0.15) !important; color: #60A5FA !important; padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 600; display: inline-block; border: 1px solid rgba(59, 130, 246, 0.30); white-space: nowrap !important; }

.status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; white-space: nowrap !important; }
.status-pending  { background: rgba(245, 158, 11, 0.18) !important; color: #FBBF24 !important; border: 1px solid rgba(245, 158, 11, 0.35) !important; }
.status-approved { background: rgba(16, 185, 129, 0.18) !important; color: #34D399 !important; border: 1px solid rgba(16, 185, 129, 0.35) !important; }
.status-rejected { background: rgba(239, 68, 68, 0.18) !important; color: #F87171 !important; border: 1px solid rgba(239, 68, 68, 0.35) !important; }

.bill-file-box {
    display: flex; align-items: center; gap: 14px;
    background: rgba(59, 130, 246, 0.12) !important;
    border: 1px solid rgba(59, 130, 246, 0.30) !important;
    border-radius: 14px !important; padding: 16px 20px !important;
}
.bill-file-box i { font-size: 26px; color: #60A5FA !important; }
.bill-file-box a { color: #60A5FA !important; font-size: 14px; font-weight: 700; text-decoration: none !important; }
.bill-file-box a:hover { text-decoration: underline !important; color: #93C5FD !important; }

.meta-info { margin-top: 24px; padding-top: 18px; border-top: 1px solid rgba(255, 255, 255, 0.10); display: flex; gap: 24px; flex-wrap: wrap; }
.meta-item { font-size: 12.5px; color: #CBD5E1 !important; display: flex; align-items: center; gap: 6px; font-weight: 500; }
.meta-item i { color: #60A5FA !important; }

.form-actions { display: flex; align-items: center; gap: 14px; margin-top: 32px; padding-top: 24px; border-top: 1px solid rgba(255, 255, 255, 0.10); flex-wrap: wrap; }

.btn-gold {
    background: #2563EB !important; color: #FFFFFF !important; padding: 11px 24px;
    border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #3B82F6 !important;
    cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all .25s ease;
    box-shadow: 0 4px 18px rgba(37,99,235,0.38); text-decoration: none !important;
}
.btn-gold:hover { background: #1D4ED8 !important; color: #FFFFFF !important; transform: translateY(-2px); box-shadow: 0 6px 24px rgba(37,99,235,0.52); }

.btn-outline {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    padding: 10px 22px; background: rgba(255, 255, 255, 0.08) !important;
    color: #FFFFFF !important; font-size: 13.5px; font-weight: 600; border: 1px solid rgba(255, 255, 255, 0.15) !important;
    border-radius: 10px; text-decoration: none !important; transition: all .25s ease; cursor: pointer;
}
.btn-outline:hover { background: rgba(255, 255, 255, 0.15) !important; color: #FFFFFF !important; transform: translateY(-2px); }

.btn-danger {
    border: 1px solid rgba(239, 68, 68, 0.35) !important; background: rgba(239, 68, 68, 0.15) !important;
    color: #F87171 !important; padding: 10px 22px; border-radius: 10px; font-size: 13.5px; font-weight: 700;
    display: inline-flex; align-items: center; gap: 8px; cursor: pointer; transition: all .25s ease;
}
.btn-danger:hover { background: rgba(239, 68, 68, 0.25) !important; transform: translateY(-2px); }
</style>

<div class="crud-header">
    <div class="crud-title">
        <h2>Expense Details</h2>
        <p>Comprehensive record of this expense voucher.</p>
    </div>
</div>

<div class="card-box">
    {{-- Hero Summary --}}
    <div class="exp-hero">
        <div class="exp-icon"><i class="fa-solid fa-receipt"></i></div>
        <div class="exp-hero-info">
            <h3>{{ $expense->expense_title ?? $expense->expense_category }}</h3>
            <p>
                {{ \Carbon\Carbon::parse($expense->expense_date)->format('d F Y') }}
                @if($expense->expense_category) &nbsp;·&nbsp; {{ $expense->expense_category }} @endif
            </p>
            <div class="hero-badges">
                <span class="amount-big">{{ formatIndianCurrency($expense->amount) }}</span>
                @php $st = $expense->approval_status ?? 'Pending'; @endphp
                <span class="status-badge status-{{ strtolower($st) }}">
                    @if($st == 'Approved') <i class="fa-solid fa-circle-check"></i>
                    @elseif($st == 'Rejected') <i class="fa-solid fa-circle-xmark"></i>
                    @else <i class="fa-solid fa-clock"></i>
                    @endif
                    {{ $st }}
                </span>
                @if($expense->payment_mode)
                    <span class="mode-chip"><i class="fa-solid fa-wallet"></i> {{ $expense->payment_mode }}</span>
                @endif
                @if($expense->expense_category)
                    <span class="cat-chip">{{ $expense->expense_category }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- 1. Classification & Hierarchy --}}
    <div class="section-title"><i class="fa-solid fa-sitemap"></i> 1. Expense Classification &amp; Hierarchy</div>
    <div class="detail-grid">
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-building"></i> Firm(s)</div>
            <div class="detail-value">{{ $expense->firm_names }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-regular fa-calendar"></i> Expense Date</div>
            <div class="detail-value">{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-tag"></i> Expense Category</div>
            @if($expense->expense_category)
                <div class="detail-value"><span class="cat-chip">{{ $expense->expense_category }}</span></div>
            @else
                <div class="detail-value empty">Not set</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-city"></i> Project</div>
            @if($expense->project ?? $expense->property?->project)
                @php $proj = $expense->project ?? $expense->property->project; @endphp
                <div class="detail-value">
                    <a href="{{ route('projects.show', $proj->id) }}" style="color:#60A5FA;text-decoration:none;font-weight:700;">
                        {{ $proj->project_name }}
                    </a>
                    @if($proj->propertyMaster)
                        <span style="color:#93C5FD;font-size:12.5px;"> ({{ $proj->propertyMaster->property_name }})</span>
                    @endif
                </div>
            @else
                <div class="detail-value empty">General / Not project-specific</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-building-circle-check"></i> Property / Unit(s)</div>
            @if($expense->relationLoaded('properties') && $expense->properties->isNotEmpty())
                <div class="detail-value" style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px;">
                    @foreach($expense->properties as $prop)
                        <a href="{{ route('properties.show', $prop->id) }}" style="display: inline-flex; align-items: center; gap: 4px; background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.35); padding: 3px 8px; border-radius: 6px; color:#60A5FA; text-decoration:none; font-weight:700; font-size:12.5px;">
                            <i class="fa-solid fa-house" style="font-size: 11px;"></i> {{ $prop->property_name }}
                            @if($prop->unit_no)
                                <span style="color:#93C5FD; font-size:11.5px;">(Unit {{ $prop->unit_no }})</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @elseif($expense->property)
                <div class="detail-value">
                    <a href="{{ route('properties.show', $expense->property->id) }}" style="color:#60A5FA;text-decoration:none;font-weight:700;">
                        {{ $expense->property->property_name }}
                    </a>
                    @if($expense->property->unit_no)
                        <span style="color:#93C5FD;font-size:12.5px;"> (Unit {{ $expense->property->unit_no }})</span>
                    @endif
                    @if($expense->property->property_code)
                        <span style="color:#CBD5E1;font-size:12px;"> · {{ $expense->property->property_code }}</span>
                    @endif
                </div>
            @else
                <div class="detail-value empty">General / Not property-specific</div>
            @endif
        </div>
    </div>

    {{-- Rental Management & Tenant Recovery Details --}}
    @if($expense->rental_id || $expense->tenant_id || $expense->expense_type === 'Rental' || $expense->is_tenant_recoverable)
    <div class="section-title" style="color: #38BDF8 !important;"><i class="fa-solid fa-house-user"></i> Rental Management &amp; Tenant Recovery</div>
    <div class="detail-grid" style="background: rgba(15, 23, 42, 0.60); border: 1px solid rgba(56, 189, 248, 0.25); border-radius: 16px; padding: 18px; margin-bottom: 20px;">
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-file-contract"></i> Linked Rental Agreement</div>
            @if($expense->rental)
                <div class="detail-value">
                    <a href="{{ route('rentals.show', $expense->rental->id) }}" style="color: #60A5FA; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i>
                        {{ $expense->rental->agreement_no ?: 'AGR-'.$expense->rental->id }}
                    </a>
                    <span style="font-size: 11.5px; color: #10B981; font-weight: 700; margin-left: 6px;">[{{ ucfirst($expense->rental->rental_status) }}]</span>
                </div>
            @else
                <div class="detail-value empty">Direct Property Expense (No Agreement Linked)</div>
            @endif
        </div>

        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-user"></i> Tenant Profile</div>
            @php $tenantObj = $expense->tenant ?? $expense->rental?->tenant; @endphp
            @if($tenantObj)
                <div class="detail-value" style="color: #FFFFFF;">
                    {{ $tenantObj->name }}
                    @if($tenantObj->phone)
                        <span style="font-size: 12px; color: #60A5FA;">(📞 {{ $tenantObj->phone }})</span>
                    @endif
                </div>
            @elseif($expense->rental && $expense->rental->tenant_name)
                <div class="detail-value">{{ $expense->rental->tenant_name }} {{ $expense->rental->tenant_mobile ? '('.$expense->rental->tenant_mobile.')' : '' }}</div>
            @else
                <div class="detail-value empty">No Tenant Linked</div>
            @endif
        </div>

        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-hand-holding-dollar"></i> Tenant Recovery</div>
            <div class="detail-value">
                @if($expense->is_tenant_recoverable)
                    <span style="color: #34D399; font-weight: 800;">{{ formatIndianCurrency($expense->recovery_amount ?: $expense->amount) }}</span>
                    <span style="font-size: 11px; color: #CBD5E1; margin-left: 6px;">(Recoverable)</span>
                @else
                    <span style="color: #94A3B8; font-weight: 500;">Non-Recoverable (Owner/Firm Expense)</span>
                @endif
            </div>
        </div>

        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-clock-rotate-left"></i> Recovery Status</div>
            <div class="detail-value">
                @if($expense->is_tenant_recoverable)
                    @php
                        $rSt = $expense->recovery_status ?: 'Pending';
                        $rColor = match($rSt) {
                            'Recovered' => '#34D399',
                            'Partially Recovered' => '#60A5FA',
                            'Deducted from Deposit' => '#C084FC',
                            'Waived' => '#94A3B8',
                            default => '#FBBF24',
                        };
                    @endphp
                    <span style="color: {{ $rColor }}; font-weight: 800; font-size: 13.5px;">{{ $rSt }}</span>
                @else
                    <span class="detail-value empty">N/A</span>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- 2. Payment Details --}}
    <div class="section-title"><i class="fa-solid fa-indian-rupee-sign"></i> 2. Amount &amp; Payment Details</div>
    <div class="detail-grid-3">
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-indian-rupee-sign"></i> Amount</div>
            <div class="detail-value amount-big">{{ formatIndianCurrency($expense->amount) }}</div>
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-wallet"></i> Payment Mode</div>
            @if($expense->payment_mode)
                <div class="detail-value"><span class="mode-chip">{{ $expense->payment_mode }}</span></div>
            @else
                <div class="detail-value empty">Not specified</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-building-user"></i> Paid To / Vendor</div>
            @if($expense->vendor)
                <div class="detail-value">
                    <a href="{{ route('vendors.show', $expense->vendor_id) }}" style="color: #60A5FA; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i> {{ $expense->vendor->name }}
                    </a>
                    @if($expense->paid_to && $expense->paid_to !== $expense->vendor->name)
                        <div style="font-size: 12px; color: #94A3B8; margin-top: 2px;">Payee Note: {{ $expense->paid_to }}</div>
                    @endif
                </div>
            @elseif($expense->paid_to)
                <div class="detail-value">{{ $expense->paid_to }}</div>
            @else
                <div class="detail-value empty">Not provided</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-hashtag"></i> Reference Number</div>
            @if($expense->reference_no)
                <div class="detail-value"><span class="ref-chip">{{ $expense->reference_no }}</span></div>
            @else
                <div class="detail-value empty">Not provided</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-building-columns"></i> Payment Account</div>
            @if($expense->payment_account)
                <div class="detail-value" style="color:#60A5FA;">{{ $expense->payment_account }}</div>
            @else
                <div class="detail-value empty">Not provided</div>
            @endif
        </div>
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-file-invoice"></i> Bill / Invoice No</div>
            @if($expense->bill_no)
                <div class="detail-value"><span class="ref-chip">{{ $expense->bill_no }}</span></div>
            @else
                <div class="detail-value empty">Not provided</div>
            @endif
        </div>
    </div>

    {{-- 3. Description & Notes --}}
    <div class="section-title"><i class="fa-solid fa-align-left"></i> 3. Description &amp; Notes</div>
    <div class="detail-grid">
        <div class="detail-item {{ empty($expense->notes) && empty($expense->remarks) ? 'detail-item-full' : '' }}">
            <div class="detail-label"><i class="fa-solid fa-file-lines"></i> Description</div>
            @if($expense->description)
                <div class="detail-value" style="font-weight:400;font-size:14px;line-height:1.7;color:#CBD5E1 !important;">
                    {!! nl2br(e($expense->description)) !!}
                </div>
            @else
                <div class="detail-value empty">No description entered</div>
            @endif
        </div>

        @if($expense->notes || $expense->remarks)
        <div class="detail-item">
            <div class="detail-label"><i class="fa-solid fa-note-sticky"></i> Notes / Remarks</div>
            <div class="detail-value" style="font-weight:400;font-size:14px;line-height:1.7;color:#CBD5E1 !important;">
                {!! nl2br(e($expense->notes ?: $expense->remarks)) !!}
            </div>
        </div>
        @endif
    </div>

    {{-- 4. Attached File --}}
    @if($expense->bill_file)
        <div class="section-title"><i class="fa-solid fa-paperclip"></i> 4. Attached Bill / Invoice / Receipt</div>
        <div class="bill-file-box">
            @php $ext = pathinfo($expense->bill_file, PATHINFO_EXTENSION); @endphp
            @if(in_array(strtolower($ext), ['jpg','jpeg','png']))
                <i class="fa-regular fa-image"></i>
            @else
                <i class="fa-solid fa-file-pdf"></i>
            @endif
            <div>
                <div style="font-size:12px;color:#94A3B8;margin-bottom:3px;">Attached File ({{ basename($expense->bill_file) }})</div>
                <a href="{{ asset('storage/'.$expense->bill_file) }}" target="_blank">
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:11px;"></i>
                    View / Download Attachment
                </a>
            </div>
        </div>
    @endif

    <div class="meta-info">
        <div class="meta-item"><i class="fa-regular fa-calendar-plus"></i> Created: {{ $expense->created_at ? $expense->created_at->format('d M Y, h:i A') : '—' }}</div>
        <div class="meta-item"><i class="fa-regular fa-calendar-check"></i> Updated: {{ $expense->updated_at ? $expense->updated_at->format('d M Y, h:i A') : '—' }}</div>
    </div>

    <div class="form-actions">
        <a href="{{ route('expenses.detail-pdf', $expense->id) }}" target="_blank" class="btn-gold" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%) !important; border: 1px solid #FB923C !important; color: #FFFFFF !important; box-shadow: 0 4px 14px rgba(249, 115, 22, 0.40);">
            <i class="fa-solid fa-file-pdf"></i> Print / PDF Voucher
        </a>
        <a href="{{ route('expenses.edit', $expense->id) }}" class="btn-gold">
            <i class="fa-regular fa-pen-to-square"></i> Edit Expense
        </a>
        <a href="{{ route('expenses.index') }}" class="btn-outline">
            <i class="fa-solid fa-arrow-left"></i> Back to List
        </a>
        <form action="{{ route('expenses.destroy', $expense->id) }}" method="POST"
              style="margin-left:auto;" id="del-show-{{ $expense->id }}">
            @csrf @method('DELETE')
            <button type="button" class="btn-danger"
                data-id="{{ $expense->id }}"
                data-title="{{ $expense->expense_title ?? $expense->expense_category }}"
                onclick="confirmDelete(this.dataset.id, this.dataset.title)">
                <i class="fa-regular fa-trash-can"></i> Delete
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDelete(id, title) {
    Swal.fire({
        title: 'Delete Expense?',
        html: 'Delete <strong>' + title + '</strong>?<br><small style="color:#64748B;">This action cannot be undone.</small>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#64748B',
        confirmButtonText: '<i class="fa-regular fa-trash-can"></i> Yes, Delete',
        cancelButtonText: 'Cancel',
        customClass: { popup: 'swal-exp-popup' }
    }).then(r => { if (r.isConfirmed) document.getElementById('del-show-' + id).submit(); });
}
</script>
<style>.swal-exp-popup{font-family:'Outfit',sans-serif!important;border-radius:14px!important;}</style>
@endsection
