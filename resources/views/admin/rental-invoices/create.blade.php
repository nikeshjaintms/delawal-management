@extends('admin.layouts.app')

@section('title', 'Create Rental Invoice - Delawala Management')
@section('page-title', 'Create Rental Invoice')

@section('content')
@php
    $activeRental = $selectedRental;
    $initFirmId = old('firm_id', $activeRental?->firm_id ?? $defaultFirm?->id);
    $initDueDate = old('due_date', $activeRental ? \App\Http\Controllers\RentalInvoiceController::computeDueDate($activeRental, $selectedMonth, $selectedYear)->format('Y-m-d') : now()->addDays(7)->format('Y-m-d'));
    $initRentAmt = (float) ($linkedRentalPayment?->rent_amount ?? $activeRental?->rent_amount ?? 0);
    $initMaintAmt = (float) ($linkedRentalPayment?->maintenance_amount ?? $activeRental?->maintenance_amount ?? 0);
    $initPaidAmt = old('initial_payment_amount', $linkedRentalPayment?->paid_amount ?? 0);
    $initProps = $activeRental ? $activeRental->units_display : 'Rental Unit';
    $initAgreement = $activeRental ? ($activeRental->agreement_no ?: ('RA-' . $activeRental->id)) : '';
@endphp

<style>
.ric-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px; }
.ric-header h2 { font-size: 25px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 4px; }
.ric-header p { font-size: 13.5px; color: #CBD5E1; margin: 0; }

.ric-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 22px; align-items: start; }
@media (max-width: 992px) { .ric-grid { grid-template-columns: 1fr; } }

.ric-card {
    background: rgba(20, 27, 41, 0.65) !important; backdrop-filter: blur(20px) saturate(160%);
    border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 20px; padding: 24px;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35); margin-bottom: 20px;
}
.ric-sec-title {
    font-size: 12px; font-weight: 800; color: #60A5FA; text-transform: uppercase; letter-spacing: 0.9px;
    margin-bottom: 14px; padding-bottom: 8px; border-bottom: 1px solid rgba(255, 255, 255, 0.10);
    display: flex; align-items: center; gap: 8px;
}
.form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
@media (max-width: 700px) { .form-row-2, .form-row-3 { grid-template-columns: 1fr; } }

.fg { margin-bottom: 14px; }
.fg label { display: block; font-size: 12px; font-weight: 700; color: #CBD5E1; margin-bottom: 6px; }
.fg .ctrl {
    width: 100%; padding: 10px 13px; background: rgba(15, 23, 42, 0.78) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.14) !important; border-radius: 10px;
    color: #FFFFFF !important; font-size: 13.5px; outline: none; box-sizing: border-box;
}
.fg .ctrl:focus { border-color: #3B82F6 !important; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.20); }
.fg select.ctrl option { background: #0F172A; color: #FFFFFF; }

.items-tbl { width: 100%; border-collapse: collapse; margin-top: 8px; }
.items-tbl th {
    text-align: left; font-size: 11px; font-weight: 800; color: #94A3B8; text-transform: uppercase;
    padding: 10px 8px; border-bottom: 1px solid rgba(255, 255, 255, 0.12);
}
.items-tbl td { padding: 8px 6px; vertical-align: middle; }
.items-tbl .ctrl { padding: 8px 10px; font-size: 13px; }

.sum-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; font-size: 13.5px; color: #CBD5E1; }
.sum-total { border-top: 1.5px solid rgba(255, 255, 255, 0.15); margin-top: 8px; padding-top: 12px; font-size: 18px; font-weight: 800; color: #FFFFFF; }

.btn-blue {
    background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); color: #FFFFFF !important;
    padding: 11px 20px; border-radius: 10px; font-size: 13.5px; font-weight: 700;
    border: 1px solid #3B82F6; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    text-decoration: none !important;
}
.btn-emerald {
    background: linear-gradient(135deg, #059669 0%, #047857 100%); color: #FFFFFF !important;
    padding: 11px 20px; border-radius: 10px; font-size: 13.5px; font-weight: 700;
    border: 1px solid #10B981; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px;
}
.btn-soft {
    background: rgba(255, 255, 255, 0.08); color: #FFFFFF !important; padding: 10px 18px;
    border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid rgba(255, 255, 255, 0.16);
    text-decoration: none !important; display: inline-flex; align-items: center; gap: 7px; cursor: pointer;
}
</style>

<div class="ric-header">
    <div>
        <h2><i class="fa-solid fa-file-circle-plus" style="color:#60A5FA;margin-right:8px;"></i>Create Rental Invoice</h2>
        <p>Prepare a monthly rent bill or GST tax invoice and print/download PDF for your tenant.</p>
    </div>
    <a href="{{ route('rental-invoices.index', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" class="btn-soft">
        <i class="fa-solid fa-arrow-left"></i> Back to Rental Invoices
    </a>
</div>

@if($errors->any())
    <div style="background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13px;">
        <strong>Please fix the following errors:</strong>
        <ul style="margin:6px 0 0 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('error'))
    <div style="background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;">
        {{ session('error') }}
    </div>
@endif

<form method="POST" action="{{ route('rental-invoices.store') }}" id="rentalInvoiceForm" autocomplete="off">
    @csrf
    <input type="hidden" name="project_id" id="projectIdInput" value="{{ old('project_id', $activeRental?->property?->project_id) }}">
    <input type="hidden" name="linked_rental_payment_id" value="{{ $linkedRentalPayment?->id ?? '' }}">

    <div class="ric-grid">
        <div>
            {{-- Rental Agreement & Billing Period --}}
            <div class="ric-card">
                <div class="ric-sec-title"><i class="fa-solid fa-house-user"></i> Select Rental Agreement &amp; Coming Rent Period</div>

                <div class="form-row-2">
                    <div class="fg">
                        <label>Active Rental Agreement *</label>
                        <select name="rental_id" id="rentalSelect" class="ctrl" required onchange="onRentalChange()">
                            @foreach($rentals as $rt)
                                <option value="{{ $rt->id }}" {{ (int) old('rental_id', $activeRental?->id) === (int) $rt->id ? 'selected' : '' }}>
                                    {{ $rt->tenant_name }} — {{ $rt->units_display }} ({{ formatIndianCurrency($rt->rent_amount, 0) }}/mo)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>Billing Firm *</label>
                        <select name="firm_id" id="firmSelect" class="ctrl" required onchange="refreshInvoiceNumber()">
                            @foreach($firms as $firm)
                                <option value="{{ $firm->id }}" {{ (int) $initFirmId === (int) $firm->id ? 'selected' : '' }}>
                                    {{ $firm->firm_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-row-3">
                    <div class="fg">
                        <label>Billing Month *</label>
                        <select name="billing_month" id="billingMonth" class="ctrl" required onchange="onPeriodChange()">
                            @foreach($months as $mName)
                                <option value="{{ $mName }}" {{ old('billing_month', $selectedMonth) === $mName ? 'selected' : '' }}>{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fg">
                        <label>Billing Year *</label>
                        <select name="billing_year" id="billingYear" class="ctrl" required onchange="onPeriodChange()">
                            @for($y = (int) now()->format('Y') - 2; $y <= (int) now()->format('Y') + 2; $y++)
                                <option value="{{ $y }}" {{ (int) old('billing_year', $selectedYear) === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="fg">
                        <label>Invoice Number *</label>
                        <input type="text" name="invoice_no" id="invoiceNoInput" class="ctrl" value="{{ old('invoice_no', $suggestedNo) }}" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="fg">
                        <label>Invoice Date *</label>
                        <input type="date" name="invoice_date" id="invoiceDateInput" class="ctrl" value="{{ old('invoice_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="fg">
                        <label>Rent Due Date</label>
                        <input type="date" name="due_date" id="dueDateInput" class="ctrl" value="{{ $initDueDate }}">
                    </div>
                </div>
            </div>

            {{-- Tenant Recipient Details --}}
            <div class="ric-card">
                <div class="ric-sec-title"><i class="fa-solid fa-user-tag"></i> Tenant / Bill To Details</div>
                <div class="form-row-2">
                    <div class="fg">
                        <label>Tenant Name *</label>
                        <input type="text" name="recipient_name" id="recipientName" class="ctrl" value="{{ old('recipient_name', $activeRental?->tenant_name ?? ($activeRental?->tenant?->name ?? '')) }}" required>
                    </div>
                    <div class="fg">
                        <label>Mobile / Phone</label>
                        <input type="text" name="recipient_phone" id="recipientPhone" class="ctrl" value="{{ old('recipient_phone', $activeRental?->tenant_mobile ?? ($activeRental?->tenant?->mobile ?? '')) }}">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="fg">
                        <label>Email</label>
                        <input type="email" name="recipient_email" id="recipientEmail" class="ctrl" value="{{ old('recipient_email', $activeRental?->tenant_email ?? ($activeRental?->tenant?->email ?? '')) }}">
                    </div>
                    <div class="fg">
                        <label>Tenant GSTIN (if applicable)</label>
                        <input type="text" name="recipient_gstin" id="recipientGstin" class="ctrl" value="{{ old('recipient_gstin', $activeRental?->tenant?->gst_no ?? '') }}">
                    </div>
                </div>
                <div class="fg">
                    <label>Billing Address</label>
                    <input type="text" name="recipient_address" id="recipientAddress" class="ctrl" value="{{ old('recipient_address', $activeRental?->tenant?->address ?? 'Dahegam, Bharuch') }}">
                </div>
            </div>

            {{-- Rent & Charges Line Items --}}
            <div class="ric-card">
                <div class="ric-sec-title" style="justify-content:space-between;">
                    <span><i class="fa-solid fa-list-check"></i> Rent &amp; Utility Charges</span>
                    <button type="button" class="btn-soft" style="padding:5px 12px;font-size:12px;" onclick="addItemRow()">
                        <i class="fa-solid fa-plus"></i> Add Charge (Electricity / Water / Arrears)
                    </button>
                </div>

                <div style="overflow-x:auto;">
                    <table class="items-tbl">
                        <thead>
                            <tr>
                                <th style="width:45%;">Particulars / Description</th>
                                <th style="width:13%;">SAC</th>
                                <th style="width:11%;">Qty</th>
                                <th style="width:18%;">Amount (₹)</th>
                                <th style="width:13%;text-align:right;">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="itemsBody">
                            <tr class="item-row">
                                <td>
                                    <input type="hidden" name="items[0][item_type]" value="rental">
                                    <input type="hidden" name="items[0][unit]" value="Month">
                                    <input type="text" name="items[0][item_description]" id="primaryRentDesc" class="ctrl"
                                           value="Monthly Rent for {{ $initProps }} — {{ $selectedMonth }} {{ $selectedYear }} ({{ $initAgreement }})" required>
                                </td>
                                <td><input type="text" name="items[0][hsn_sac_code]" class="ctrl" value="9972"></td>
                                <td><input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="ctrl item-qty" value="1" oninput="recalculateTotals()"></td>
                                <td><input type="number" step="0.01" min="0" name="items[0][unit_price]" id="primaryRentPrice" class="ctrl item-price" value="{{ number_format($initRentAmt, 2, '.', '') }}" oninput="recalculateTotals()"></td>
                                <td style="text-align:right;font-weight:700;color:#60A5FA;" class="row-total">₹0.00</td>
                                <td><button type="button" class="btn-soft" style="padding:6px 10px;color:#FCA5A5 !important;" onclick="removeRow(this)"><i class="fa-solid fa-xmark"></i></button></td>
                            </tr>
                            @if($initMaintAmt > 0)
                                <tr class="item-row">
                                    <td>
                                        <input type="hidden" name="items[1][item_type]" value="rental">
                                        <input type="hidden" name="items[1][unit]" value="Month">
                                        <input type="text" name="items[1][item_description]" id="primaryMaintDesc" class="ctrl"
                                               value="Monthly Maintenance Charges — {{ $selectedMonth }} {{ $selectedYear }}" required>
                                    </td>
                                    <td><input type="text" name="items[1][hsn_sac_code]" class="ctrl" value="9972"></td>
                                    <td><input type="number" step="0.01" min="0.01" name="items[1][quantity]" class="ctrl item-qty" value="1" oninput="recalculateTotals()"></td>
                                    <td><input type="number" step="0.01" min="0" name="items[1][unit_price]" id="primaryMaintPrice" class="ctrl item-price" value="{{ number_format($initMaintAmt, 2, '.', '') }}" oninput="recalculateTotals()"></td>
                                    <td style="text-align:right;font-weight:700;color:#60A5FA;" class="row-total">₹0.00</td>
                                    <td><button type="button" class="btn-soft" style="padding:6px 10px;color:#FCA5A5 !important;" onclick="removeRow(this)"><i class="fa-solid fa-xmark"></i></button></td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <div class="fg" style="margin-top:16px;">
                    <label>Notes / Remarks (printed on invoice)</label>
                    <input type="text" name="notes" class="ctrl" value="{{ old('notes') }}" placeholder="Optional billing note, meter reading, or payment instruction...">
                </div>
            </div>
        </div>

        {{-- Right Column: Tax, Payment & Summary --}}
        <div>
            <div class="ric-card">
                <div class="ric-sec-title"><i class="fa-solid fa-calculator"></i> Tax &amp; Summary</div>

                <div class="fg">
                    <label>GST / Tax Mode</label>
                    <select name="tax_type" id="taxTypeSelect" class="ctrl" onchange="onTaxModeChange()">
                        <option value="none" {{ old('tax_type', 'none') === 'none' ? 'selected' : '' }}>Non-GST Bill (0% Tax)</option>
                        <option value="gst_intra" {{ old('tax_type') === 'gst_intra' ? 'selected' : '' }}>GST Intra-State (CGST + SGST)</option>
                        <option value="gst_inter" {{ old('tax_type') === 'gst_inter' ? 'selected' : '' }}>GST Inter-State (IGST)</option>
                    </select>
                </div>

                <div class="form-row-2">
                    <div class="fg">
                        <label>GST %</label>
                        <input type="number" step="0.01" min="0" name="tax_percent" id="taxPercentInput" class="ctrl" value="{{ old('tax_percent', 0) }}" oninput="recalculateTotals()">
                    </div>
                    <div class="fg">
                        <label>Round Off (₹)</label>
                        <input type="number" step="0.01" name="round_off" id="roundOffInput" class="ctrl" value="{{ old('round_off', 0) }}" oninput="recalculateTotals()">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="fg">
                        <label>Discount Type</label>
                        <select name="discount_type" id="discountType" class="ctrl" onchange="recalculateTotals()">
                            <option value="fixed">Fixed (₹)</option>
                            <option value="percentage">Percent (%)</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Discount Value</label>
                        <input type="number" step="0.01" min="0" name="discount_value" id="discountValue" class="ctrl" value="{{ old('discount_value', 0) }}" oninput="recalculateTotals()">
                    </div>
                </div>

                <div style="background:rgba(15,23,42,0.55);padding:14px;border-radius:12px;border:1px solid rgba(255,255,255,0.08);margin:14px 0;">
                    <div class="sum-row"><span>Subtotal</span><strong id="dispSubtotal">₹0.00</strong></div>
                    <div class="sum-row"><span>Discount</span><strong id="dispDiscount">- ₹0.00</strong></div>
                    <div class="sum-row"><span>GST / Tax</span><strong id="dispTax">₹0.00</strong></div>
                    <div class="sum-row sum-total"><span>Grand Total</span><span id="dispGrand" style="color:#34D399;">₹0.00</span></div>
                </div>

                <div class="ric-sec-title" style="margin-top:18px;"><i class="fa-solid fa-money-bill-wave"></i> Payment Received Now (Optional)</div>

                @if($linkedRentalPayment && (float) $linkedRentalPayment->paid_amount > 0)
                    <div style="background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.35);color:#6EE7B7;padding:10px 12px;border-radius:10px;font-size:12px;margin-bottom:12px;">
                        <i class="fa-solid fa-circle-info"></i> Rent Collection already has <strong>{{ formatIndianCurrency($linkedRentalPayment->paid_amount) }}</strong> paid for {{ $selectedMonth }} {{ $selectedYear }}.
                    </div>
                @endif

                <div class="form-row-2">
                    <div class="fg">
                        <label>Amount Paid (₹)</label>
                        <input type="number" step="0.01" min="0" name="initial_payment_amount" id="initialPaymentAmount" class="ctrl" value="{{ $initPaidAmt }}">
                    </div>
                    <div class="fg">
                        <label>Payment Mode</label>
                        <select name="initial_payment_mode_id" class="ctrl">
                            <option value="">Cash</option>
                            @foreach($paymentModes as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#CBD5E1;margin-bottom:16px;cursor:pointer;">
                    <input type="checkbox" name="already_collected_in_rent" value="1" {{ ($linkedRentalPayment && (float) $linkedRentalPayment->paid_amount > 0) ? 'checked' : '' }}>
                    Already recorded in Rent Collection (skip duplicate Tally entry)
                </label>

                <input type="hidden" name="bank_name" id="bankName" value="{{ $defaultFirm?->bank_name ?? '' }}">
                <input type="hidden" name="bank_account_no" id="bankAccountNo" value="{{ $defaultFirm?->bank_account_no ?? '' }}">
                <input type="hidden" name="bank_ifsc" id="bankIfsc" value="{{ $defaultFirm?->bank_ifsc ?? '' }}">
                <input type="hidden" name="bank_branch" id="bankBranch" value="{{ $defaultFirm?->bank_branch ?? '' }}">

                <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                    <button type="submit" name="submit_action" value="save_and_print" class="btn-emerald" style="width:100%;">
                        <i class="fa-solid fa-print"></i> Save &amp; Open Print / PDF
                    </button>
                    <button type="submit" name="submit_action" value="save" class="btn-blue" style="width:100%;">
                        <i class="fa-solid fa-floppy-disk"></i> Save Rent Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
const rentalsMap = @json($rentalsJson);
let rowIdx = document.querySelectorAll('#itemsBody .item-row').length;

function monthNumber(name) {
    const months = ['january','february','march','april','may','june','july','august','september','october','november','december'];
    const i = months.indexOf((name || '').toLowerCase());
    return i >= 0 ? (i + 1) : (new Date().getMonth() + 1);
}

function onRentalChange() {
    const id = document.getElementById('rentalSelect').value;
    const rt = rentalsMap[id];
    if (!rt) return;

    document.getElementById('firmSelect').value = rt.firm_id || '';
    document.getElementById('projectIdInput').value = rt.project_id || '';
    document.getElementById('recipientName').value = rt.tenant_name || '';
    document.getElementById('recipientPhone').value = rt.tenant_phone || '';
    document.getElementById('recipientEmail').value = rt.tenant_email || '';
    document.getElementById('recipientAddress').value = rt.tenant_address || '';
    document.getElementById('recipientGstin').value = rt.tenant_gstin || '';
    document.getElementById('bankName').value = rt.bank_name || '';
    document.getElementById('bankAccountNo').value = rt.bank_account_no || '';
    document.getElementById('bankIfsc').value = rt.bank_ifsc || '';
    document.getElementById('bankBranch').value = rt.bank_branch || '';

    const rentPriceEl = document.getElementById('primaryRentPrice');
    if (rentPriceEl) rentPriceEl.value = (parseFloat(rt.rent_amount) || 0).toFixed(2);

    updateDescriptionsAndDueDate(rt);
    refreshInvoiceNumber();
    recalculateTotals();
}

function onPeriodChange() {
    const id = document.getElementById('rentalSelect').value;
    const rt = rentalsMap[id];
    if (rt) updateDescriptionsAndDueDate(rt);
}

function updateDescriptionsAndDueDate(rt) {
    const month = document.getElementById('billingMonth').value;
    const year = parseInt(document.getElementById('billingYear').value, 10) || new Date().getFullYear();
    const mNum = monthNumber(month);
    const maxDay = new Date(year, mNum, 0).getDate();
    const day = Math.max(1, Math.min(parseInt(rt.rent_due_day || 1, 10), maxDay));
    const dueStr = `${year}-${String(mNum).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    document.getElementById('dueDateInput').value = dueStr;

    const descEl = document.getElementById('primaryRentDesc');
    if (descEl) {
        descEl.value = `Monthly Rent for ${rt.property_names} — ${month} ${year} (${rt.agreement_no})`;
    }
    const maintEl = document.getElementById('primaryMaintDesc');
    if (maintEl) {
        maintEl.value = `Monthly Maintenance Charges — ${month} ${year}`;
    }
}

function refreshInvoiceNumber() {
    const firmId = document.getElementById('firmSelect').value;
    if (!firmId) return;
    fetch(`{{ route('invoices.ajax-data') }}?type=next_number&firm_id=${firmId}&invoice_type=rental`)
        .then(r => r.json())
        .then(d => {
            if (d.next_invoice_no) {
                document.getElementById('invoiceNoInput').value = d.next_invoice_no;
            }
        }).catch(() => {});
}

function addItemRow() {
    const tbody = document.getElementById('itemsBody');
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td>
            <input type="hidden" name="items[${rowIdx}][item_type]" value="rental">
            <input type="hidden" name="items[${rowIdx}][unit]" value="Nos">
            <input type="text" name="items[${rowIdx}][item_description]" class="ctrl" placeholder="e.g. Electricity / Water / Parking Charges" required>
        </td>
        <td><input type="text" name="items[${rowIdx}][hsn_sac_code]" class="ctrl" value=""></td>
        <td><input type="number" step="0.01" min="0.01" name="items[${rowIdx}][quantity]" class="ctrl item-qty" value="1" oninput="recalculateTotals()"></td>
        <td><input type="number" step="0.01" min="0" name="items[${rowIdx}][unit_price]" class="ctrl item-price" value="0.00" oninput="recalculateTotals()"></td>
        <td style="text-align:right;font-weight:700;color:#60A5FA;" class="row-total">₹0.00</td>
        <td><button type="button" class="btn-soft" style="padding:6px 10px;color:#FCA5A5 !important;" onclick="removeRow(this)"><i class="fa-solid fa-xmark"></i></button></td>
    `;
    tbody.appendChild(tr);
    rowIdx++;
    recalculateTotals();
}

function removeRow(btn) {
    const rows = document.querySelectorAll('#itemsBody .item-row');
    if (rows.length <= 1) return;
    btn.closest('tr').remove();
    recalculateTotals();
}

function onTaxModeChange() {
    const mode = document.getElementById('taxTypeSelect').value;
    const pct = document.getElementById('taxPercentInput');
    if (mode === 'none') {
        pct.value = 0;
    } else if (parseFloat(pct.value) === 0) {
        pct.value = 18;
    }
    recalculateTotals();
}

function fmt(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function recalculateTotals() {
    let subtotal = 0;
    document.querySelectorAll('#itemsBody .item-row').forEach(row => {
        const q = parseFloat(row.querySelector('.item-qty')?.value) || 0;
        const p = parseFloat(row.querySelector('.item-price')?.value) || 0;
        const line = Math.max(0, q * p);
        subtotal += line;
        const totCell = row.querySelector('.row-total');
        if (totCell) totCell.textContent = fmt(line);
    });

    const dType = document.getElementById('discountType').value;
    const dVal = parseFloat(document.getElementById('discountValue').value) || 0;
    const discount = dType === 'percentage' ? (subtotal * dVal / 100) : dVal;
    const taxable = Math.max(0, subtotal - discount);

    const taxMode = document.getElementById('taxTypeSelect').value;
    const taxPct = taxMode === 'none' ? 0 : (parseFloat(document.getElementById('taxPercentInput').value) || 0);
    const taxAmt = taxable * taxPct / 100;
    const roundOff = parseFloat(document.getElementById('roundOffInput').value) || 0;
    const grand = Math.max(0, taxable + taxAmt + roundOff);

    document.getElementById('dispSubtotal').textContent = fmt(subtotal);
    document.getElementById('dispDiscount').textContent = '- ' + fmt(discount);
    document.getElementById('dispTax').textContent = fmt(taxAmt);
    document.getElementById('dispGrand').textContent = fmt(grand);
}

document.addEventListener('DOMContentLoaded', recalculateTotals);
</script>
@endsection
