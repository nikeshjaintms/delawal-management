@extends('admin.layouts.app')

@section('title', 'Invoice Item Type Master - Delawala Management')
@section('page-title', 'Invoice Item Type Master')

@section('content')
<style>
.iit-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 22px; }
.iit-header h2 { font-size: 25px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 4px; }
.iit-header p { font-size: 13.5px; color: #CBD5E1; margin: 0; }

.iit-card {
    background: rgba(20, 27, 41, 0.64) !important; backdrop-filter: blur(20px) saturate(160%);
    border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 20px; padding: 22px;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35); margin-bottom: 22px;
}

.iit-filter {
    display: flex; flex-wrap: wrap; gap: 10px; align-items: center;
    background: rgba(255, 255, 255, 0.04); padding: 14px 16px;
    border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.10); margin-bottom: 20px;
}
.iit-ctrl {
    padding: 9px 13px; background: rgba(15, 23, 42, 0.78) !important;
    border: 1.5px solid rgba(255, 255, 255, 0.14) !important; border-radius: 10px;
    color: #FFFFFF !important; font-size: 13px; outline: none; box-sizing: border-box;
}
.iit-ctrl option { background: #0F172A; color: #FFFFFF; }
.iit-ctrl:focus { border-color: #3B82F6 !important; }

.btn-blue {
    background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%); color: #FFFFFF !important;
    padding: 10px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700;
    border: 1px solid #3B82F6; cursor: pointer; display: inline-flex; align-items: center; gap: 7px;
    text-decoration: none !important;
}
.btn-soft {
    background: rgba(255, 255, 255, 0.08); color: #FFFFFF !important;
    padding: 9px 15px; border-radius: 10px; font-size: 13px; font-weight: 600;
    border: 1px solid rgba(255, 255, 255, 0.15); cursor: pointer;
    display: inline-flex; align-items: center; gap: 7px; text-decoration: none !important;
}
.table-wrap { width: 100%; overflow-x: auto; border-radius: 14px; border: 1px solid rgba(255, 255, 255, 0.10); }
.premium-table { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
.premium-table th {
    padding: 13px 16px; background: rgba(255, 255, 255, 0.05); color: #94A3B8;
    font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px;
    border-bottom: 1.5px solid rgba(255, 255, 255, 0.10); white-space: nowrap;
}
.premium-table td {
    padding: 13px 16px; color: #E2E8F0; border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    vertical-align: middle; white-space: nowrap;
}
.premium-table tbody tr:hover { background: rgba(255, 255, 255, 0.04); }

.pill { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
.pill-active   { background: rgba(16, 185, 129, 0.18); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.35); }
.pill-inactive { background: rgba(239, 68, 68, 0.18); color: #F87171; border: 1px solid rgba(239, 68, 68, 0.35); }
.pill-global   { background: rgba(59, 130, 246, 0.18); color: #93C5FD; border: 1px solid rgba(59, 130, 246, 0.35); }

.modal-backdrop-iit {
    position: fixed; inset: 0; background: rgba(2, 6, 23, 0.75); backdrop-filter: blur(6px);
    display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px;
}
.modal-backdrop-iit.open { display: flex; }
.modal-panel-iit {
    width: 100%; max-width: 520px; background: #0F172A; border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 18px; padding: 24px; box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
}
.fg { margin-bottom: 14px; }
.fg label { display: block; font-size: 12px; font-weight: 700; color: #CBD5E1; margin-bottom: 6px; }
</style>

<div class="iit-header">
    <div>
        <h2><i class="fa-solid fa-tags" style="color:#60A5FA;margin-right:8px;"></i>Invoice Item Type Master</h2>
        <p>Manage item types shown in Generate Invoice &amp; Edit Invoice line items (plus default HSN/SAC &amp; unit).</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="{{ route('invoices.create') }}" class="btn-soft">
            <i class="fa-solid fa-file-invoice-dollar"></i> Go to Generate Invoice
        </a>
        <button type="button" class="btn-blue" onclick="openAddModal()">
            <i class="fa-solid fa-plus"></i> Add Item Type
        </button>
    </div>
</div>

@if(session('success'))
    <div style="background:rgba(16,185,129,0.16);border:1px solid rgba(16,185,129,0.38);color:#34D399;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
        <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div style="background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13.5px;font-weight:600;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i> {{ session('error') }}
    </div>
@endif
@if($errors->any())
    <div style="background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:12px 16px;border-radius:12px;margin-bottom:18px;font-size:13px;">
        <ul style="margin:0 0 0 18px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="GET" action="{{ route('invoice-item-types.index') }}" class="iit-filter">
    @if($isFullAdmin)
        <select name="firm_id" class="iit-ctrl" style="min-width:170px;">
            <option value="">All Scopes (Global + Firms)</option>
            <option value="global" {{ request('firm_id') === 'global' ? 'selected' : '' }}>Global Only</option>
            @foreach($firms as $firm)
                <option value="{{ $firm->id }}" {{ request('firm_id') == $firm->id ? 'selected' : '' }}>{{ $firm->firm_name }}</option>
            @endforeach
        </select>
    @endif
    <select name="status" class="iit-ctrl">
        <option value="">All Status</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
    </select>
    <input type="text" name="search" value="{{ request('search') }}" class="iit-ctrl" style="flex:1;min-width:200px;" placeholder="Search item type name, code, HSN/SAC, unit...">
    <button type="submit" class="btn-blue" style="padding:9px 16px;">Search</button>
    @if(request()->hasAny(['firm_id', 'status', 'search']))
        <a href="{{ route('invoice-item-types.index') }}" class="btn-soft">Reset</a>
    @endif
</form>

<div class="iit-card">
    <div class="table-wrap">
        <table class="premium-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Item Type Name</th>
                    <th>Code</th>
                    <th>Default HSN/SAC</th>
                    <th>Default Unit</th>
                    <th>Scope / Firm</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($itemTypes as $row)
                    @php
                        $canEdit = $isFullAdmin || ($firmId && (int) $row->firm_id === (int) $firmId);
                    @endphp
                    <tr>
                        <td style="color:#94A3B8;font-weight:700;">{{ $row->sort_order }}</td>
                        <td style="font-weight:700;color:#FFFFFF;">{{ $row->name }}</td>
                        <td><code style="background:rgba(255,255,255,0.08);padding:3px 8px;border-radius:6px;color:#93C5FD;">{{ $row->code }}</code></td>
                        <td>{{ $row->default_hsn_sac ?: '—' }}</td>
                        <td>{{ $row->default_unit ?: 'Nos' }}</td>
                        <td>
                            @if($row->firm)
                                <span style="color:#60A5FA;font-weight:600;">{{ $row->firm->firm_name }}</span>
                            @else
                                <span class="pill pill-global">All Firms (Global)</span>
                            @endif
                        </td>
                        <td>
                            <span class="pill pill-{{ $row->status === 'active' ? 'active' : 'inactive' }}">{{ ucfirst($row->status) }}</span>
                        </td>
                        <td>
                            @if($canEdit)
                                <div style="display:inline-flex;gap:8px;align-items:center;">
                                    <button type="button" class="btn-soft" style="padding:6px 12px;font-size:12px;"
                                            data-id="{{ $row->id }}"
                                            data-name="{{ $row->name }}"
                                            data-hsn="{{ $row->default_hsn_sac }}"
                                            data-unit="{{ $row->default_unit }}"
                                            data-firm="{{ $row->firm_id }}"
                                            data-status="{{ $row->status }}"
                                            data-order="{{ $row->sort_order }}"
                                            onclick="openEditModal(this)">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    @if($row->code !== 'custom')
                                        <form method="POST" action="{{ route('invoice-item-types.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete item type {{ $row->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-soft" style="padding:6px 12px;font-size:12px;color:#FCA5A5 !important;">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span style="color:#64748B;font-size:12px;">System Default</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" align="center" style="padding:28px;color:#94A3B8;">No invoice item types found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($itemTypes, 'links') && $itemTypes->hasPages())
        <div style="margin-top:18px;display:flex;justify-content:center;">
            {{ $itemTypes->links() }}
        </div>
    @endif
</div>

{{-- Add / Edit Modal --}}
<div class="modal-backdrop-iit" id="itemTypeModal">
    <div class="modal-panel-iit">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
            <h3 id="modalTitle" style="margin:0;color:#FFFFFF;font-size:18px;font-weight:800;">Add Item Type</h3>
            <button type="button" onclick="closeModal()" style="background:none;border:none;color:#94A3B8;font-size:18px;cursor:pointer;">&times;</button>
        </div>

        <form method="POST" id="itemTypeForm" action="{{ route('invoice-item-types.store') }}">
            @csrf
            <input type="hidden" name="_method" id="modalMethod" value="POST">

            <div class="fg">
                <label>Item Type Name *</label>
                <input type="text" name="name" id="mName" class="iit-ctrl" style="width:100%;" placeholder="e.g. Parking Charge, Maintenance, Extra Work" required>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="fg">
                    <label>Default HSN / SAC</label>
                    <input type="text" name="default_hsn_sac" id="mHsn" class="iit-ctrl" style="width:100%;" placeholder="e.g. 997212">
                </div>
                <div class="fg">
                    <label>Default Unit</label>
                    <input type="text" name="default_unit" id="mUnit" class="iit-ctrl" style="width:100%;" value="Nos" placeholder="Sq.Ft, Month, Nos">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                @if($isFullAdmin)
                    <div class="fg">
                        <label>Firm Scope</label>
                        <select name="firm_id" id="mFirm" class="iit-ctrl" style="width:100%;">
                            <option value="">All Firms (Global)</option>
                            @foreach($firms as $firm)
                                <option value="{{ $firm->id }}">{{ $firm->firm_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="fg">
                    <label>Status</label>
                    <select name="status" id="mStatus" class="iit-ctrl" style="width:100%;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Sort Order</label>
                    <input type="number" min="0" name="sort_order" id="mOrder" class="iit-ctrl" style="width:100%;" value="0">
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                <button type="button" class="btn-soft" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-blue"><i class="fa-solid fa-floppy-disk"></i> Save Item Type</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Item Type';
    document.getElementById('itemTypeForm').action = "{{ route('invoice-item-types.store') }}";
    document.getElementById('modalMethod').value = 'POST';
    document.getElementById('mName').value = '';
    document.getElementById('mHsn').value = '';
    document.getElementById('mUnit').value = 'Nos';
    document.getElementById('mStatus').value = 'active';
    document.getElementById('mOrder').value = '10';
    const f = document.getElementById('mFirm');
    if (f) f.value = '';
    document.getElementById('itemTypeModal').classList.add('open');
}

function openEditModal(btn) {
    const id = btn.dataset.id;
    document.getElementById('modalTitle').textContent = 'Edit Item Type';
    document.getElementById('itemTypeForm').action = "{{ url('invoice-item-types') }}/" + id;
    document.getElementById('modalMethod').value = 'PUT';
    document.getElementById('mName').value = btn.dataset.name || '';
    document.getElementById('mHsn').value = btn.dataset.hsn || '';
    document.getElementById('mUnit').value = btn.dataset.unit || 'Nos';
    document.getElementById('mStatus').value = btn.dataset.status || 'active';
    document.getElementById('mOrder').value = btn.dataset.order || '0';
    const f = document.getElementById('mFirm');
    if (f) f.value = btn.dataset.firm || '';
    document.getElementById('itemTypeModal').classList.add('open');
}

function closeModal() {
    document.getElementById('itemTypeModal').classList.remove('open');
}
</script>
@endsection
